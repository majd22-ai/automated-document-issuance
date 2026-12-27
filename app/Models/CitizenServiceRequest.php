<?php

namespace App\Models;

use App\Casts\EncryptedJsonArray;
use App\Enums\ServiceRequestStatus;
use App\Http\Requests\PreviewServiceRequest;
use App\Services\BirthCertificate\BirthCertificateWitnessService;
use App\Services\BirthCertificate\ParentCivilLookup;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\Issuance\IssuanceLifecycle;
use App\Services\LostCardWorkflow;
use App\Services\Operations\AppointmentBookings;
use App\Services\Operations\RequestCharges;
use App\Services\Oversight\AuditTrail;
use App\Services\Review\ReviewActions;
use App\Services\Review\ReviewDeficiencies;
use App\Services\ServiceEligibility;
use App\Services\Tracking\ApplicationTimeline;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class CitizenServiceRequest extends Model
{
    protected $fillable = ['reference', 'service_code', 'status'];

    protected $hidden = ['submission_token', 'active_request_key'];

    private bool $transitioning = false;

    private bool $correcting = false;

    public static function activeKey(int $userId, int $serviceId, string $operation): string
    {
        return hash('sha256', $userId.':'.$serviceId.':'.$operation);
    }

    public function statusLabel(): string
    {
        if ($this->status === 'accepted' && IdentityJourney::applies($this)) {
            return 'مقبول مبدئيًا';
        }

        return ServiceRequestStatus::tryFrom($this->status ?? '')?->label() ?? ($this->status ?: 'غير متوفرة');
    }

    public function detailedStatus(): array
    {
        return app(ApplicationTimeline::class)->summary($this);
    }

    public function transitionTo(ServiceRequestStatus $next, User $actor, ?string $visibleReason = null, array $context = []): self
    {
        Gate::forUser($actor)->authorize('transition', [$this, $next]);

        return DB::transaction(function () use ($next, $visibleReason, $actor, $context) {
            $citizen = User::whereKey($this->user_id)->lockForUpdate()->firstOrFail();
            $service = GovernmentService::whereKey($this->government_service_id)->lockForUpdate()->first();
            $locked = static::whereKey($this->id)->lockForUpdate()->firstOrFail();
            $actor = $actor->fresh();
            Gate::forUser($actor)->authorize('transition', [$locked, $next]);
            $actions = app(ReviewActions::class);
            $action = $actions->action($next);
            if ($actions->replay($locked, $actor, $action, $visibleReason, $context)) {
                return $locked;
            }
            $actions->assertCurrent($locked, $context);
            $current = ServiceRequestStatus::tryFrom($locked->status ?? '');
            $administrativeReturn = IdentityJourney::applies($locked) && in_array($current, [ServiceRequestStatus::Accepted, ServiceRequestStatus::Approved], true)
                && in_array($next, [ServiceRequestStatus::RequiresCorrection, ServiceRequestStatus::Rejected], true)
                && $locked->identityCardForm->administrativeDecisions()->where('decision_token', $context['decision_token'] ?? '')
                    ->where('action', $next === ServiceRequestStatus::Rejected ? 'rejected' : 'correction_required')->exists();
            if (! $current?->canTransitionTo($next) && ! $administrativeReturn) {
                throw ValidationException::withMessages(['status' => 'الانتقال غير مسموح أو يحتاج تكامل إصدار الوثائق قبل الاكتمال.']);
            }
            if (in_array($next, [ServiceRequestStatus::Processing, ServiceRequestStatus::Completed], true)) {
                app(IssuanceLifecycle::class)->assertTransition($locked, $next);
            }
            if (in_array($next, [ServiceRequestStatus::Rejected, ServiceRequestStatus::RequiresCorrection], true) && ! filled($visibleReason)) {
                throw ValidationException::withMessages(['citizen_visible_reason' => 'سبب النقص أو الرفض المسموح بعرضه مطلوب.']);
            }
            if ($next === ServiceRequestStatus::RequiresCorrection) {
                app(ReviewDeficiencies::class)->validateReturn($locked, $context['deficiencies'] ?? []);
            }
            if (in_array($next, [ServiceRequestStatus::Accepted, ServiceRequestStatus::Approved], true)) {
                app(ReviewDeficiencies::class)->assertResolved($locked);
            }
            if ($next === ServiceRequestStatus::Accepted && $locked->service_code === 'birth-certificate-first-issue') {
                $parentLookup = app(ParentCivilLookup::class);
                if ($parentLookup->shouldEnforce()) {
                    $reqData = is_array($locked->request_data) ? $locked->request_data : [];
                    $verified = $parentLookup->enforceAuthoritativeParents($reqData);
                    $storedParents = is_array($reqData['parent_snapshots'] ?? null) ? $reqData['parent_snapshots'] : [];
                    foreach (['father', 'mother'] as $pRole) {
                        $authParent = $verified['parent_snapshots'][$pRole] ?? null;
                        $snap = $storedParents[$pRole] ?? null;
                        if (! $authParent || ! is_array($snap)
                            || (string) ($snap['national_id'] ?? '') !== (string) $authParent['national_id']
                            || (string) ($snap['name'] ?? '') !== (string) $authParent['name']) {
                            throw ValidationException::withMessages([
                                $pRole.'_national_id' => 'بيانات '.($pRole === 'father' ? 'الأب' : 'الأم').' المحفوظة في الطلب لا تطابق السجل المدني الرسمي أو تم التلاعب بها.',
                            ]);
                        }
                    }

                    $witnesses = BirthCertificateWitness::where('citizen_service_request_id', $locked->id)
                        ->where('user_id', $locked->user_id)
                        ->orderBy('position')
                        ->lockForUpdate()
                        ->get();
                    $witnessService = app(BirthCertificateWitnessService::class);
                    $seenPersons = [];
                    foreach ($witnesses as $witness) {
                        if (! $witness->selfieIntact()) {
                            throw ValidationException::withMessages([
                                'witness' => 'صورة الشاهد غير سليمة أو مفقودة أو تم التلاعب بها.',
                            ]);
                        }
                        $wRecord = $witnessService->lookupByNationalId($citizen, $witness->national_id, $seenPersons);
                        $seenPersons[] = $wRecord['person_id'];
                        if ((string) $witness->name !== (string) $wRecord['name']
                            || (string) $witness->document_number !== (string) $wRecord['document_number']) {
                            throw ValidationException::withMessages([
                                'witness' => 'بيانات الشاهد المحفوظة لا تطابق الوثيقة الرسمية في السجل المدني.',
                            ]);
                        }
                    }
                }
            }
            if ($next === ServiceRequestStatus::Accepted && ($locked->identityCardForm?->isRenewal()
                && app(IdentityRenewals::class)->requiresCardBack($locked->identityCardForm)
                || $locked->identityCardForm?->isLostReplacement())) {
                validator($context, ['renewal_review_confirmed' => ['required', 'accepted']], [
                    'renewal_review_confirmed' => 'أكد مراجعة الصور ومطابقتها وتحديد موعد الاستلام.',
                ])->validate();
            }
            if ($next === ServiceRequestStatus::Approved && $locked->service_code === 'license-first-issue') {
                $medical = $locked->examinations()->latest('id')->first();
                if (! $medical || $medical->result !== 'passed') {
                    throw ValidationException::withMessages(['medical' => 'لا يمكن اعتماد الطلب قبل تسجيل اجتياز الفحص الطبي.']);
                }
                foreach (['theory' => 'النظري', 'practical' => 'العملي'] as $testType => $label) {
                    $latestAttempt = $locked->drivingTestAttempts()->where('test_type', $testType)->latest('attempt_number')->first();
                    if (! $latestAttempt || $latestAttempt->result !== 'passed') {
                        throw ValidationException::withMessages(['tests' => 'لا يمكن اعتماد الطلب قبل اجتياز الاختبار '.$label.'.']);
                    }
                }
                $charge = $locked->charge()->first();
                $paymentRequired = (bool) ($service?->workflow_rules['payment']['required'] ?? false) || ((float) ($service?->fee ?? 0) > 0);
                if ($paymentRequired && (! $charge || $charge->status !== 'paid')) {
                    throw ValidationException::withMessages(['charge' => 'لا يمكن اعتماد الطلب قبل سداد الرسوم المحددة والمعتمدة.']);
                }
            }
            if ($next === ServiceRequestStatus::Approved && ! $locked->reviewDecisions()->where('action', 'accept')->exists()) {
                throw ValidationException::withMessages(['review' => 'لا يوجد قرار قبول موثق يسبق الاعتماد.']);
            }
            if ($next === ServiceRequestStatus::Submitted) {
                if (IdentityJourney::applies($locked) && $locked->identityCardForm->correctionIsOpen()) {
                    throw ValidationException::withMessages(['identity_form' => 'أكمل تصحيح استمارة الهوية ومصادقتها وأعد تقديمها من مسار الاستمارة.']);
                }
                $locked->original_request_data ??= $locked->request_data ?? [];
                $locked->request_data = app(ReviewDeficiencies::class)->correctionData($locked, $context);
                if (IdentityJourney::applies($locked)) {
                    $schema = new GovernmentService;
                    $schema->code = $locked->service_snapshot['code'] ?? $locked->service_code;
                    $schema->application_fields = $locked->service_snapshot['application_fields'] ?? [];
                    $formData = Arr::except($locked->identityCardForm->data, ['residence_official_id', 'photo_print_copies', 'renewal_card_sides']);
                    $validated = Validator::make(['data' => $formData, 'notes' => $locked->notes], PreviewServiceRequest::payloadRules($schema))->validate();
                    $locked->request_data = $validated['data'];
                }
                $locked->correcting = true;
            }
            $report = null;
            if (in_array($next, [ServiceRequestStatus::Submitted, ServiceRequestStatus::Accepted, ServiceRequestStatus::Approved], true)) {
                if (! $service) {
                    throw ValidationException::withMessages(['requirements' => 'الخدمة المرتبطة غير متاحة للتحقق.']);
                }
                $eligibility = app(ServiceEligibility::class);
                // Final review approval must satisfy even prerequisites deferred to processing.
                $report = $eligibility->evaluate($citizen, $service, $locked, $next === ServiceRequestStatus::Approved ? ServiceRequestStatus::Processing : $next);
                $eligibility->audit($report, $citizen, $service, $locked);
                if (! $report->eligible()) {
                    throw ValidationException::withMessages(['requirements' => $report->reasons()]);
                }
                $locked->requirements_result = $report->toArray();
                $locked->requirements_checked_at = now();
            }
            $locked->transitioning = true;
            try {
                if ($next === ServiceRequestStatus::UnderReview && ! $locked->assigned_to) {
                    $locked->assigned_to = $actor->id;
                    $locked->assigned_by = $actor->id;
                    $locked->assigned_at = now();
                }
                $locked->status = $next->value;
                $locked->citizen_visible_reason = $visibleReason;
                $locked->active_request_key = $next->isTerminal() ? null : self::activeKey($locked->user_id, $locked->government_service_id, $locked->request_type ?? $service?->operation ?? 'unknown');
                $locked->review_version++;
                if ($next === ServiceRequestStatus::Completed) {
                    $locked->completed_at = now();
                    $locked->completed_by = $actor->id;
                }
                $locked->save();
                if ($next === ServiceRequestStatus::Approved && DocumentRenewal::applies($locked)) {
                    app(AppointmentBookings::class)->reserveForAcceptance($actor, $citizen, $service, $locked, $context);
                    $charge = app(RequestCharges::class)->ensure($locked);
                    if (! $charge || ! in_array($charge->status, ['due', 'paid'], true) || ! $charge->invoice_number) {
                        throw ValidationException::withMessages(['charge' => 'تعذر إنشاء فاتورة التجديد.']);
                    }
                    if ($charge->status === 'paid') {
                        $locked->appointments()->where('status', 'booked')->update(['status' => 'confirmed']);
                        app(IdentityJourney::class)->notify($citizen, $locked, 'renewal-approved-paid:'.$charge->id,
                            'تم اعتماد طلب التجديد بنجاح', 'تم اعتماد طلب التجديد رقم '.$locked->reference.' والسداد مؤكد مسبقًا، وجارٍ تجهيز الوثيقة المجددة للاستلام.', 'renewal_paid');
                    } else {
                        app(IdentityJourney::class)->notify($citizen, $locked, 'renewal-invoice:'.$charge->id,
                            'تم قبول طلبك للاستكمال', 'يرجى دفع رسوم الخدمة عبر المحفظة الإلكترونية أو مكتب البريد التجريبي باستخدام رقم الفاتورة '.$charge->invoice_number.'.', 'renewal_invoice');
                    }
                }
                if ($next === ServiceRequestStatus::Approved && LostCardWorkflow::applies($locked)) {
                    $old = app(LostCardWorkflow::class)->previousCard($locked, $citizen, true);
                    if ($old) {
                        app(AuditTrail::class)->record('lost_card.invalidated', 'citizen_document', $old->id, $actor, changes: ['status' => 'lost']);
                    }
                    app(RequestCharges::class)->ensure($locked);
                }
                if ($next === ServiceRequestStatus::Accepted && IdentityJourney::applies($locked)) {
                    $charge = app(RequestCharges::class)->ensure($locked);
                    if (! $charge) {
                        throw ValidationException::withMessages(['charge' => 'الرسم المعتمد غير معروف؛ لا يمكن إنشاء الفاتورة.']);
                    }
                    if (in_array($locked->service_code, ['identity-renewal', 'identity-lost'], true) || (! empty($context['appointment_slot_id']) || ! empty($context['visit_starts_at']))) {
                        app(AppointmentBookings::class)->reserveForAcceptance($actor, $citizen, $service, $locked, $context);
                    }
                    $form = $locked->identityCardForm;
                    $securityPending = $form->attestation?->security_required && $form->attestation->security_status === 'pending';
                    $skipFingerprintAttendance = $form->isLostReplacement();
                    $form->forceFill(['status' => $skipFingerprintAttendance ? 'pending_administrative_review' : ($securityPending ? 'pending_security_review' : 'pending_fingerprint_attendance'),
                        'version' => $form->version + 1])->save();
                    $firstIssue = $locked->service_code === 'identity-first-issue';
                    $postalInvoice = $firstIssue && $charge->status === 'due';
                    $docActionLabel = $locked->service_code === 'identity-lost' ? 'طلب إصدار بدل فاقد لوثيقتك' : 'طلب تجديد وثيقتك';
                    app(IdentityJourney::class)->notify($citizen, $locked, 'invoice:'.$charge->id,
                        $firstIssue ? ($postalInvoice ? 'تم قبول طلب إصدار البطاقة الشخصية' : 'تم قبول طلبك وتأكيد السداد') : 'تم قبول طلبك مبدئيًا',
                        match (true) {
                            $postalInvoice => 'يرجى دفع رسوم الخدمة عبر الرقم '.$charge->invoice_number.' من أقرب مكتب بريد. للدفع داخل المنصة، افتح مكتب البريد التجريبي من المحاكاة والأنظمة المتكاملة.',
                            $firstIssue => 'تم قبول طلبك، ويمكنك فتح التفاصيل لعرض موعد الحضور وتعليمات الزيارة.',
                            $charge->status === 'due' => 'تم قبول '.$docActionLabel.' بعد مراجعة البيانات والصورة. يرجى سداد الرسوم المطلوبة لاستكمال الخدمة.',
                            default => 'تم قبول '.$docActionLabel.' بعد مراجعة البيانات والصورة. تابع تفاصيل الطلب من الإشعارات.',
                        },
                        $postalInvoice ? 'identity_first_issue_invoice' : ($firstIssue ? 'identity_first_issue_paid' : ($charge->status === 'due' ? 'renewal_invoice' : 'request_activity')));
                }
                if ($next === ServiceRequestStatus::Accepted && $locked->service_code === 'identity-lost' && ! IdentityJourney::applies($locked)) {
                    $charge = app(RequestCharges::class)->ensure($locked);
                    if (! empty($context['appointment_slot_id']) || ! empty($context['visit_starts_at'])) {
                        app(AppointmentBookings::class)->reserveForAcceptance($actor, $citizen, $service, $locked, $context);
                    }
                    app(IdentityJourney::class)->notify(
                        $citizen,
                        $locked,
                        'lost-card-invoice:'.($charge?->id ?? $locked->id),
                        'تم مراجعة طلبك',
                        'تم مراجعة طلبك، ادفع رسوم الخدمة لاستكمال إصدار بطاقة بدل فاقد.'
                            .($charge?->invoice_number ? ' رقم القيد للسداد عبر مكتب البريد: '.$charge->invoice_number : ''),
                        'lost_card_invoice'
                    );
                }
                if ($next === ServiceRequestStatus::Accepted && $locked->service_code === 'license-first-issue' && $locked->service_fee !== null) {
                    app(RequestCharges::class)->ensure($locked);
                }
                if ($next === ServiceRequestStatus::Accepted && $locked->service_code === 'birth-certificate-first-issue') {
                    $charge = app(RequestCharges::class)->ensure($locked);
                    $body = $charge && $charge->status === 'due'
                        ? 'تم قبول طلب إصدار شهادة الميلاد. يرجى سداد رسوم الخدمة لاستكمال حجز الموعد والإصدار.'
                            .($charge->invoice_number ? ' رقم الفاتورة: '.$charge->invoice_number : '')
                        : 'تم قبول طلب إصدار شهادة الميلاد. تابع تفاصيل الطلب من الإشعارات.';
                    app(IdentityJourney::class)->notify(
                        $citizen,
                        $locked,
                        'birth-cert-invoice:'.($charge?->id ?? $locked->id),
                        'تم قبول طلب إصدار شهادة الميلاد',
                        $body,
                        $charge && $charge->status === 'due' ? 'birth_certificate_invoice' : 'request_activity'
                    );
                }
                $reviewDetails = [];
                if ($next === ServiceRequestStatus::Accepted && IdentityJourney::applies($locked)) {
                    $reviewDetails['initial_identity_review_version'] = 1;
                    if (($locked->identityCardForm->isRenewal() || $locked->identityCardForm->isLostReplacement()) && ! empty($context['renewal_review_confirmed'])) {
                        $reviewDetails['renewal_review_confirmed'] = true;
                    }
                }
                $decision = $actions->save($locked, $actor, $action, $current->value, $visibleReason, $context, $report?->toArray(), $reviewDetails);
                if ($next === ServiceRequestStatus::RequiresCorrection) {
                    app(ReviewDeficiencies::class)->create($locked, $decision, $context['deficiencies']);
                    if (IdentityJourney::applies($locked)) {
                        app(IdentityJourney::class)->openCorrection($locked, $actor, $visibleReason);
                    }
                }
            } finally {
                $locked->transitioning = false;
                $locked->correcting = false;
            }

            return $locked;
        });
    }

    public function syncFromPassport(ServiceRequestStatus $next, User $actor, ?string $activeKey = null, ?string $visibleReason = null): self
    {
        $this->transitioning = true;
        try {
            $this->status = $next->value;
            $this->citizen_visible_reason = $visibleReason;
            $this->active_request_key = $next->isTerminal() ? null : $activeKey;
            $this->review_version = ((int) $this->review_version) + 1;
            if ($next === ServiceRequestStatus::UnderReview && ! $this->assigned_to) {
                $this->assigned_to = $actor->id;
                $this->assigned_by = $actor->id;
                $this->assigned_at = now();
            }
            if ($next === ServiceRequestStatus::Completed) {
                $this->completed_at = now();
                $this->completed_by = $actor->id;
            }
            $this->save();
        } finally {
            $this->transitioning = false;
        }

        return $this;
    }

    public function syncPassportRequestData(array $data): void
    {
        $this->correcting = true;
        try {
            $this->request_data = $data;
            $this->save();
        } finally {
            $this->correcting = false;
        }
    }

    protected function casts(): array
    {
        return ['service_fee' => 'decimal:2', 'service_rules_version' => 'integer', 'service_snapshot' => 'array', 'request_data' => EncryptedJsonArray::class, 'original_request_data' => EncryptedJsonArray::class, 'review_version' => 'integer', 'assigned_at' => 'immutable_datetime', 'completed_at' => 'immutable_datetime', 'declared_at' => 'datetime', 'submitted_at' => 'datetime', 'requirements_result' => 'array', 'requirements_checked_at' => 'datetime'];
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(GovernmentService::class, 'government_service_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(CitizenAttachment::class);
    }

    public function identityCardForm()
    {
        return $this->hasOne(IdentityCardForm::class);
    }

    public function identityDocumentReview()
    {
        return $this->hasOne(IdentityDocumentReview::class);
    }

    public function passportApplication()
    {
        return $this->hasOne(PassportApplication::class, 'citizen_service_request_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(CitizenAppointment::class);
    }

    public function examinations(): HasMany
    {
        return $this->hasMany(MedicalExamination::class);
    }

    public function drivingTestAttempts(): HasMany
    {
        return $this->hasMany(DrivingLicenseTestAttempt::class);
    }

    public function charge()
    {
        return $this->hasOne(RequestCharge::class);
    }

    public function reviewDecisions(): HasMany
    {
        return $this->hasMany(ReviewDecision::class);
    }

    public function integrationAttempts(): HasMany
    {
        return $this->hasMany(IntegrationAttempt::class);
    }

    public function deficiencies(): HasMany
    {
        return $this->hasMany(RequestDeficiency::class);
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function issuedDocument()
    {
        return $this->hasOne(CitizenDocument::class, 'citizen_service_request_id');
    }

    /**
     * Save only allowlisted administrative birth-record fields under the model's immutability guard.
     *
     * @param  array{birth_record_number?: ?string, hospital_name?: ?string, birth_record_date?: ?string}  $values
     */
    public function saveBirthCertificateAdministrativeData(array $values): void
    {
        if ($this->service_code !== 'birth-certificate-first-issue') {
            throw ValidationException::withMessages(['request' => 'هذا المسار مخصص لخدمة إصدار شهادة الميلاد فقط.']);
        }
        $data = is_array($this->request_data) ? $this->request_data : [];
        foreach (['birth_record_number', 'hospital_name', 'birth_record_date'] as $field) {
            if (! array_key_exists($field, $values)) {
                continue;
            }
            if ($values[$field] === null) {
                unset($data[$field]);
            } else {
                $data[$field] = $values[$field];
            }
        }
        $this->correcting = true;
        try {
            $this->request_data = $data;
            $this->review_version = ((int) $this->review_version) + 1;
            $this->save();
        } finally {
            $this->correcting = false;
        }
    }

    protected static function booted(): void
    {
        static::creating(function (self $request) {
            $service = GovernmentService::whereIn('code', [GovernmentService::ALIASES[$request->service_code] ?? $request->service_code])->first();
            if ($service) {
                $request->government_service_id = $service->id;
                $request->service_name = $service->name;
                $useCustomRenewalFee = $service->code === 'license-renewal'
                    && (bool) data_get($request->request_data, 'absher_renewal', false)
                    && $request->service_fee !== null;
                $request->service_fee = $useCustomRenewalFee ? $request->service_fee : $service->fee;
                $request->service_currency = $useCustomRenewalFee && filled($request->service_currency) ? $request->service_currency : $service->currency;
                $request->service_rules_version = $service->rules_version;
                $request->service_snapshot = $service->only(['code', 'name', 'document_type', 'operation', 'description', 'conditions', 'required_documents', 'required_fields', 'application_fields', 'verification_rules', 'workflow_rules', 'integration_rules', 'require_separate_approver', 'source_reference', 'fee', 'currency', 'estimated_duration', 'rules_version', 'minimum_age', 'renewal_statuses', 'renewal_window_days', 'requires_driving_clearance', 'terminal_request_statuses']);
                if ($service->code === 'identity-first-issue') {
                    $snapshot = $request->service_snapshot;
                    $snapshot['required_documents'] = [];
                    if (is_array($snapshot['verification_rules'])) {
                        unset($snapshot['verification_rules']['documents']);
                    }
                    $request->service_snapshot = $snapshot;
                }
                if ($service->code === LostCardWorkflow::SERVICE && LostCardWorkflow::enabled() && filled(data_get($request->request_data, 'loss_reference'))) {
                    $snapshot = $request->service_snapshot;
                    $fields = array_column($snapshot['application_fields'] ?? [], null, 'key');
                    if (filled(data_get($request->request_data, 'applicant_name'))) {
                        foreach (LostCardWorkflow::JOURNEY_DISPLAY_FIELDS as $key => $label) {
                            $fields[$key] ??= [
                                'key' => $key, 'label' => $label, 'required' => false, 'max_length' => 1000,
                                'type' => $key === 'lost_on' ? 'date' : 'text',
                            ];
                        }
                    } else {
                        foreach (LostCardWorkflow::EDITABLE_FIELDS as $key => $label) {
                            $fields[$key] ??= [
                                'key' => $key, 'label' => $label, 'required' => true, 'max_length' => 150,
                                'type' => $key === 'previous_issued_on' ? 'date' : 'text',
                            ];
                        }
                    }
                    $snapshot['application_fields'] = array_values($fields);
                    $request->service_snapshot = $snapshot;
                }
            }
        });
        static::updating(function (self $request) {
            if ($request->isDirty('status') && ! $request->transitioning) {
                throw ValidationException::withMessages(['status' => 'لا يمكن تعديل حالة الطلب مباشرة. استخدم آلية الانتقال المخوّلة.']);
            }
            if ($request->getOriginal('submission_token') && $request->isDirty(['user_id', 'government_service_id', 'service_code', 'request_type', 'reference', 'submission_token', 'service_snapshot', 'service_name', 'service_fee', 'service_currency', 'service_rules_version', 'notes', 'declared_at', 'submitted_at'])) {
                throw ValidationException::withMessages(['request' => 'هوية الطلب وبيانات الخدمة التاريخية ثابتة بعد التقديم.']);
            }
            if ($request->getOriginal('submission_token') && ! $request->correcting && $request->isDirty(['request_data', 'original_request_data'])) {
                throw ValidationException::withMessages(['request' => 'تصحيح بيانات الطلب متاح فقط في مسار الاستكمال المصرح به.']);
            }
            if ($request->getOriginal('submission_token') && ! $request->transitioning && $request->isDirty('active_request_key')) {
                throw ValidationException::withMessages(['request' => 'لا يمكن تغيير قفل الطلب القائم خارج آلية الانتقال المخوّلة.']);
            }
        });
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
