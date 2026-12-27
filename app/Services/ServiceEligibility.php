<?php

namespace App\Services;

use App\Enums\RequirementState as State;
use App\Enums\ServiceRequestStatus;
use App\Http\Requests\PreviewServiceRequest;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\User;
use App\Services\BirthCertificate\FamilyRepresentativeLookup;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\Identity\InitialIdentityReview;
use App\Services\Integrations\IntegrationManager;
use App\Services\Integrations\IntegrationRequirements;
use App\Services\Integrations\IntegrationRules;
use App\Services\Operations\RequestPrerequisites;
use App\Services\Registration\MockCivilSystems;
use App\Services\Requirements\EligibilityResult;
use App\Services\Requirements\EvidenceRequirements;
use App\Services\Requirements\PriorDocumentRequirements;
use App\Services\Requirements\RequirementResult;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ServiceEligibility
{
    public function __construct(private EvidenceRequirements $evidence, private PriorDocumentRequirements $priorDocuments, private RequestPrerequisites $prerequisites) {}

    /** Compatibility for existing callers; structured evaluate() is the single source of truth. */
    public function reasons(User $citizen, GovernmentService $service): array
    {
        return $this->evaluate($citizen, $service)->reasons();
    }

    public function evaluate(User $citizen, GovernmentService $service, ?CitizenServiceRequest $request = null, ?ServiceRequestStatus $target = null, bool $firstIssueIntake = false, bool $identityRenewalIntake = false, bool $identityLostIntake = false): EligibilityResult
    {
        $renewal = DocumentRenewal::applies($service);
        $linkedIdentityRenewal = $service->code === 'identity-renewal'
            && ($identityRenewalIntake || $request?->identityCardForm?->isRenewal())
            && app()->environment(['local', 'testing'])
            && MockCivilSystems::enabled()
            && DocumentRenewal::matchesRegistry($citizen);
        $hasSimulatedLostEvidence = $service->code === LostCardWorkflow::SERVICE
            && $request !== null
            && LostCardCase::where('application_id', $request->id)
                ->whereNotNull('simulated_police_report_id')
                ->whereNotNull('simulated_publication_request_id')
                ->first()?->hasValidSimulationEvidence() === true;
        $linkedLostReplacement = $service->code === LostCardWorkflow::SERVICE
            && ($hasSimulatedLostEvidence || (
                ($identityLostIntake || $request?->identityCardForm?->isLostReplacement())
                && app()->environment(['local', 'testing'])
                && MockCivilSystems::enabled()
                && app(LostCardWorkflow::class)->civilPersonFor($citizen) !== null
            ));
        $deferManualAssessment = $firstIssueIntake || $linkedLostReplacement || ($identityRenewalIntake && $service->code === 'identity-renewal'
            && $request === null && $target === null && $citizen->mock_person_id
            && app()->environment(['local', 'testing']) && MockCivilSystems::enabled()
            && DocumentRenewal::matchesRegistry($citizen)) || ($target === ServiceRequestStatus::Accepted
            && $request?->service_code === 'identity-first-issue'
            && IdentityJourney::applies($request)) || ($service->code === 'birth-certificate-first-issue'
            && $citizen->registration_status === 'initial_account'
            && $this->hasVerifiedInitialCivilLink($citizen));
        $report = new EligibilityResult;
        if ($request && ($request->user_id !== $citizen->id || $request->government_service_id !== $service->id)) {
            $report->add(new RequirementResult('context', 'سياق الطلب', State::Unmet, 'الطلب لا يرتبط بالمواطن والخدمة المحددين.'));

            return $report;
        }
        $active = $citizen->role === 'citizen' && $citizen->is_active;
        $report->add(new RequirementResult('account', 'حساب المواطن', $active ? State::Met : State::Unmet, $active ? 'الحساب مفعّل بدور مواطن.' : 'بدء الخدمة متاح لحساب مواطن مفعّل فقط.'));
        if (! $active) {
            return $report;
        }
        if (! $citizen->allowsCitizenService($service)) {
            $message = match (true) {
                $citizen->isBirthCertificatePath() => 'يجب عليك إصدار بطاقة شخصية أولاً لتكون بقية الخدمات متاحة لك. يمكنك حاليًا تقديم طلب إصدار بطاقة شخصية أو إصدار شهادة ميلاد فقط.',
                $citizen->registration_status === 'initial_account' => 'الحساب الأولي يتيح طلب إصدار بطاقة شخصية أو شهادة ميلاد لأول مرة فقط إلى حين التحقق من الهوية لدى السجل المدني.',
                default => 'يلزم الحضور لتفعيل الحساب واستكمال توثيق الهوية لدى الموظف المخوّل قبل بدء الخدمات المقيدة.',
            };
            $report->add(new RequirementResult('initial_account_scope', 'صلاحيات الحساب والتفعيل', State::Unmet, $message, 'citizen'));

            return $report;
        }
        $report->add(new RequirementResult('service_active', 'توفر الخدمة', $service->is_active ? State::Met : State::Unmet, $service->is_active ? 'الخدمة مفعّلة.' : 'الخدمة غير مفعّلة حاليًا.'));
        $approved = $service->rules_approved && filled($service->source_reference);
        $report->add(new RequirementResult('service_rules', 'اعتماد قواعد الخدمة', $approved ? State::Met : State::NeedsReview, $approved ? 'بيانات الخدمة معتمدة في المنصة.' : 'شروط الخدمة لم تعتمد بعد من الجهة المختصة.'));
        $missing = $citizen->missingCitizenFields();
        $birthCertInitialVerified = $citizen->registration_status === 'initial_account'
            && $service->code === 'birth-certificate-first-issue'
            && $this->hasVerifiedInitialCivilLink($citizen);
        if ($citizen->registration_status === 'initial_account' && ($service->code === 'identity-first-issue' || $birthCertInitialVerified)) {
            $missing = array_values(array_diff($missing, ['الرقم الوطني']));
        }
        foreach ($service->required_fields ?? [] as $field) {
            $value = $field === 'username' ? $citizen->nationalIdentity() : $citizen->{$field};
            // The first-issue workflow must not invent a national ID for an initial account.
            if ($field === 'username' && $citizen->registration_status === 'initial_account' && ($service->code === 'identity-first-issue' || $birthCertInitialVerified)) {
                continue;
            }
            if (! in_array($field, ['name', 'username', 'email', 'phone'], true) || ! filled($value)) {
                $missing[] = ['phone' => 'رقم الهاتف', 'name' => 'الاسم', 'username' => 'الرقم الوطني', 'email' => 'البريد الإلكتروني'][$field] ?? 'حقل معتمد للخدمة';
            }
        }
        $report->add(new RequirementResult('citizen_data', 'بيانات المواطن المطلوبة', $missing ? State::Unmet : State::Met, $missing ? 'البيانات المطلوبة غير مكتملة: '.implode('، ', array_unique($missing)) : 'الحقول الأساسية المطلوبة مكتملة.', 'citizen'));
        if ($request) {
            $schema = new GovernmentService;
            $schema->code = $request->service_snapshot['code'] ?? $service->code;
            $schema->application_fields = $request->service_snapshot['application_fields'] ?? [];
            $payloadData = $request->request_data ?? [];
            if ($service->code === 'birth-certificate-first-issue') {
                $payloadData = Arr::except($payloadData, ['parent_snapshots', 'witness_snapshots']);
            }
            if ($schema->code === 'license-renewal' && (bool) data_get($payloadData, 'absher_renewal', false)) {
                $allowedKeys = array_column($schema->application_fields ?? [], 'key');
                if (DocumentRenewal::applies($schema)) {
                    $allowedKeys[] = 'previous_document_id';
                }
                $payloadData = Arr::only($payloadData, $allowedKeys);
            }
            $valid = Validator::make(['data' => $payloadData, 'notes' => $request->notes], PreviewServiceRequest::payloadRules($schema))->passes();
            $report->add(new RequirementResult('request_data', 'بيانات نموذج الطلب', $valid ? State::Met : State::Unmet, $valid ? 'حقول الطلب المسجلة تستوفي النموذج.' : 'بيانات نموذج الطلب الإلزامية ناقصة أو غير صالحة.', 'citizen'));
        }
        $assessment = $service->assessments()->where('user_id', $citizen->id)->first();
        $current = $assessment && $assessment->rules_version === $service->rules_version
            && filled($assessment->verification_reference) && $assessment->reviewed_by && $assessment->reviewed_at && $assessment->reviewed_at->lte(now());
        foreach (['identity' => ['identity_verified', 'توثيق ارتباط الهوية بالحساب'], 'conditions' => ['conditions_met', 'استيفاء الشروط المسجلة']] as $code => [$field, $label]) {
            $met = $linkedIdentityRenewal || $linkedLostReplacement || ($renewal ? DocumentRenewal::matchesRegistry($citizen) : $current && $assessment->{$field});
            $message = ($linkedIdentityRenewal || $linkedLostReplacement) ? $label.' مستوفى وفق القيد المرتبط وقواعد الطلب.'
                : ($met ? $label.' موثق وفق التقييم المسجل.' : 'يلزم تقييم موثّق أو تحديث تقييم '.$label.' لدى الجهة المختصة.');
            $report->add(new RequirementResult($code, $label, $met ? State::Met : State::NeedsReview, $message, mandatory: ! $deferManualAssessment));
        }
        if ($service->minimum_age !== null) {
            $met = $current && $assessment->age_requirement_met;
            $report->add(new RequirementResult('age', 'شرط العمر', $met ? State::Met : State::NeedsReview, $met ? 'شرط العمر المسجل تم التحقق منه يدويًا وفق المرجع.' : 'لم يتم اعتماد استيفاء شرط العمر المسجل للخدمة.', mandatory: ! $deferManualAssessment));
        }
        if ($service->requires_driving_clearance) {
            $met = $current && $assessment->driving_requirements_met;
            $report->add(new RequirementResult('driving_clearance', 'متطلبات القيادة المسجلة', $met ? State::Met : State::NeedsReview, $met ? 'متطلبات القيادة العامة موثقة؛ لا تغني عن فحص طبي مستقل عند اشتراطه.' : 'متطلبات رخصة القيادة لم تعتمد بعد من الجهة المختصة.'));
        }
        $rules = $service->verification_rules ?? [];
        if (! is_array($rules) || array_diff(array_keys($rules), ['documents', 'medical', 'renewal_validity', 'document_authenticity_required', 'restriction_source'])) {
            $report->add(new RequirementResult('verification_configuration', 'قواعد التحقق', State::Unverifiable, 'بنية قواعد التحقق غير صالحة وتحتاج مراجعة الإدارة.'));

            return $report;
        }
        if ($assessment?->is_blocked) {
            $report->add(new RequirementResult('restrictions', 'التحقق من الموانع', State::Unmet, 'يوجد مانع معتمد: '.($assessment->public_block_reason ?: 'راجع الجهة المختصة.')));
        } elseif (($rules['restriction_source'] ?? 'manual') === 'external') {
            $report->add($this->evidence->restrictions($citizen, $service, $request));
        } elseif (($rules['restriction_source'] ?? 'manual') === 'manual') {
            $report->add(new RequirementResult('restrictions', 'التحقق من الموانع', $current ? State::Met : State::Unverifiable, $current ? 'التقييم اليدوي الموثق لا يسجل مانعًا لهذه الخدمة.' : 'لا يوجد تقييم مستقل للموانع.', mandatory: ! $deferManualAssessment && ! $renewal && ! $linkedIdentityRenewal && ! $linkedLostReplacement));
        } else {
            $report->add(new RequirementResult('restrictions', 'التحقق من الموانع', State::Unverifiable, 'نوع مصدر الموانع غير معرّف بصورة صحيحة.'));
        }
        if ($service->operation === 'renewal') {
            $selected = null;
            $identityRenewal = $request?->identityCardForm?->isRenewal();
            if ($identityRenewal) {
                $renewals = app(IdentityRenewals::class);
                foreach ($renewals->registryChecks($request->identityCardForm) as $registryCheck) {
                    $report->add($registryCheck);
                }
                $selected = $renewals->previous($request->identityCardForm);
            }
            if ($renewal && $request) {
                try {
                    $selected = app(DocumentRenewal::class)->selected($citizen, $service, data_get($request->request_data, 'previous_document_id'));
                } catch (ValidationException $error) {
                    $report->add(new RequirementResult('selected_document', 'الوثيقة المحددة', State::Unmet, $error->getMessage()));
                }
            }
            try {
                $externalRules = $request ? app(IntegrationRules::class)->effective($request) : ($service->integration_rules ?? []);
                if ($request && ($externalRules['document']['required'] ?? false)) {
                    $external = app(IntegrationManager::class)->status($request, 'document');
                    if ($external['status'] === 'verified' && $external['target_document_id']) {
                        $selected = $citizen->documents()->find($external['target_document_id']);
                    }
                }
            } catch (ValidationException) {
                $externalRules = [];
            }
            [$check, $document] = $this->priorDocuments->evaluate($citizen, $service, $selected);
            if ($identityRenewal) {
                $successor = $selected?->successor()->first();
                if ($successor && $successor->citizen_service_request_id === $request->id) {
                    $check = new RequirementResult('previous_document', 'أهلية التجديد', State::Met, 'جُددت البطاقة المختارة ضمن هذا الطلب.');
                } elseif (! $selected || $successor) {
                    $check = new RequirementResult('previous_document', 'أهلية التجديد', State::Unmet, 'يلزم اختيار بطاقة سابقة تخص المواطن ولم تُجدد من قبل.');
                }
            }
            $report->add($check);
            if ($rules['document_authenticity_required'] ?? false) {
                $deferred = ($externalRules['document']['required'] ?? false) && ! IntegrationRequirements::due($request, $target);
                $report->add($deferred
                    ? new RequirementResult('document_authenticity', 'أصالة الوثيقة السابقة', State::NeedsReview, 'يلزم التحقق الخارجي من الوثيقة السابقة بعد التقديم وقبل الاعتماد والإصدار.', 'staff', false)
                    : $this->evidence->authenticity($citizen, $service, $document, $request));
            }
        }
        $skipWizardFirstIssueDocs = $service->code === 'identity-first-issue' && ($firstIssueIntake || $request?->identityCardForm !== null);
        $documentRules = $skipWizardFirstIssueDocs ? [] : ($rules['documents'] ?? []);
        if (! is_array($documentRules) || count(array_column($documentRules, 'code')) !== count(array_unique(array_column($documentRules, 'code')))) {
            $report->add(new RequirementResult('document_configuration', 'قواعد المستندات', State::Unverifiable, 'بنية قواعد المستندات أو رموزها غير صالحة.'));
            $documentRules = [];
        }
        $configured = array_column($documentRules, null, 'name');
        foreach ($skipWizardFirstIssueDocs ? [] : ($service->required_documents ?? []) as $name) {
            $rule = $configured[$name] ?? null;
            $valid = is_array($rule) && filled($rule['code'] ?? null) && in_array($rule['kind'] ?? null, ['photo', 'document'], true)
                && is_array($rule['allowed_mime_types'] ?? null) && $rule['allowed_mime_types'] !== [] && is_bool($rule['requires_review'] ?? null);
            $valid = $valid && ! array_diff($rule['allowed_mime_types'], ['image/jpeg', 'image/png', 'application/pdf'])
                && ($rule['kind'] !== 'photo' || ! in_array('application/pdf', $rule['allowed_mime_types'], true));
            if (! $valid) {
                $report->add(new RequirementResult('attachment.'.substr(hash('sha256', $name), 0, 16), $name, State::Unverifiable, 'لم تعتمد قاعدة النوع والمراجعة للمستند المطلوب: '.$name.'.'));
            } else {
                if ($renewal && ! $request) {
                    $rule['requires_review'] = false;
                }
                $report->add($this->evidence->attachment($citizen, $service, $rule, $request));
            }
        }
        if (array_key_exists('medical', $rules) && (! is_array($rules['medical']) || ! array_key_exists('required', $rules['medical']) || ! is_bool($rules['medical']['required']))) {
            $report->add(new RequirementResult('medical', 'الفحص الطبي للقيادة', State::Unverifiable, 'قاعدة الفحص الطبي غير مكتملة أو غير صالحة.'));
        } elseif ($rules['medical']['required'] ?? false) {
            $report->add($service->document_type === 'driving_license' && ! $this->prerequisites->medicalDue($service, $request, $target)
                ? new RequirementResult('medical', 'الفحص الطبي للقيادة', State::NeedsReview, 'يلزم تسجيل نتيجة فحص موثقة قبل المرحلة المحددة في قواعد الخدمة.', mandatory: false)
                : ($service->document_type === 'driving_license'
                ? $this->evidence->medical($citizen, $service, $rules['medical'], $request)
                : new RequirementResult('medical', 'الفحص الطبي للقيادة', State::Unverifiable, 'قاعدة الفحص الطبي غير متوافقة مع نوع الخدمة.')));
        }
        $requests = $citizen->serviceRequests()->where(function ($query) use ($service) {
            $query->where('government_service_id', $service->id)->orWhereIn('service_code', $service->codes());
        });
        if ($request) {
            $requests->whereKeyNot($request->id);
        }
        $terminal = $service->terminalStatuses();
        $requests->where(fn ($query) => $query->whereNull('status')->orWhereNotIn('status', $terminal));
        $duplicate = $requests->exists();
        $report->add(new RequirementResult('duplicate_request', 'عدم تكرار الطلب', $duplicate ? State::Unmet : State::Met, $duplicate ? 'يوجد طلب قائم للخدمة نفسها؛ راجع طلباتك قبل البدء مجددًا.' : 'لا يوجد طلب قائم آخر يمنع المتابعة.', 'citizen'));

        foreach ($this->prerequisites->checks($service, $request, $target) as $check) {
            $report->add($check);
        }

        foreach (app(IntegrationRequirements::class)->checks($service, $request, $target) as $check) {
            $report->add($check);
        }
        if ($request) {
            if ($service->code === LostCardWorkflow::SERVICE && LostCardWorkflow::enabled()) {
                $loss = LostCardCase::where('application_id', $request->id)->first();
                if ($loss) {
                    $data = $request->request_data ?? [];
                    if ($loss->simulated_police_report_id && $loss->simulated_publication_request_id) {
                        $matches = $loss->hasValidSimulationEvidence()
                            && ($data['police_reference'] ?? null) === $loss->simulatedPoliceReport?->report_number
                            && ($data['notice_reference'] ?? null) === $loss->simulatedPublicationRequest?->publication_register_number
                            && LostCardWorkflow::normalizeName($data['applicant_name'] ?? '') === LostCardWorkflow::normalizeName($loss->holder_name);
                        $report->add(new RequirementResult('lost_card_evidence', 'بلاغ الفقد وإعلان النشر (المحاكاة)',
                            $matches ? State::Met : State::Unmet,
                            $matches ? 'بلاغ الشرطة وإعلان النشر في نظام المحاكاة ورمز التحقق متطابقة مع الطلب.' : 'أدلة الفقد أو بيانات المحاكاة لا تطابق الطلب.'));
                    } elseif ($request->identityCardForm?->isLostReplacement()) {
                        $matches = $loss->confirmedForReplacement()
                            && $loss->otp_verified_at !== null
                            && ($data['loss_reference'] ?? null) === $loss->reference
                            && LostCardWorkflow::normalizeName($data['applicant_name'] ?? '') === LostCardWorkflow::normalizeName($citizen->name);
                        $report->add(new RequirementResult('lost_card_evidence', 'بلاغ الفقد وتأكيد النشر',
                            $matches ? State::Met : State::Unmet,
                            $matches ? 'بلاغ الفقدان مؤكد ومصادق عليه عبر الجوال ومرتبط بهذا الطلب.' : 'بيانات بلاغ الفقد أو التحقق غير مكتملة أو لا تطابق الطلب.'));
                    } else {
                        $matches = $loss->ready()
                            && LostCardWorkflow::holderName($data) === Str::squish($loss->holder_name)
                            && ($data['national_id'] ?? null) === $loss->national_id
                            && ($data['lost_card_number'] ?? null) === $loss->card_number
                            && ($data['police_reference'] ?? null) === $loss->police->reference
                            && ($data['notice_reference'] ?? null) === $loss->notice->reference
                            && (! $loss->previous_issued_on || ($data['previous_issued_on'] ?? null) === $loss->previous_issued_on)
                            && ! empty($data['previous_issued_on']) && $data['previous_issued_on'] <= $loss->lost_on;
                        $report->add(new RequirementResult('lost_card_evidence', 'بلاغ الفقد وإعلان النشر',
                            $matches ? State::Met : State::Unmet,
                            $matches ? 'بلاغ الشرطة وإعلان النشر ساريان ومتطابقان مع بيانات الطلب.' : 'أدلة الفقد أو بيانات البطاقة لا تطابق الطلب.'));
                    }
                }
            }
            foreach (app(InitialIdentityReview::class)->requirements($request, $target) as $check) {
                $report->add($check);
            }
            foreach (app(IdentityAttestations::class)->requirements($request, $target) as $check) {
                $report->add($check);
            }
            foreach (app(FingerprintService::class)->requirements($request, $target) as $check) {
                $report->add($check);
            }
            if ($service->code === 'license-first-issue') {
                $wfRules = $request->service_snapshot['workflow_rules'] ?? ($service->workflow_rules ?? []);
                $stageDue = $target === null || in_array($target, [ServiceRequestStatus::Approved, ServiceRequestStatus::Processing], true);
                if (is_array($wfRules) && ($wfRules['tests']['required'] ?? false)) {
                    $theoryPassed = $request->drivingTestAttempts()->where('test_type', 'theory')->where('result', 'passed')->exists();
                    $practicalPassed = $request->drivingTestAttempts()->where('test_type', 'practical')->where('result', 'passed')->exists();
                    $report->add(new RequirementResult('driving_theory_test', 'الاختبار النظري للقيادة', $theoryPassed ? State::Met : State::Unmet,
                        $theoryPassed ? 'اجتاز المواطن الاختبار النظري بنجاح.' : 'يلزم اجتياز الاختبار النظري للقيادة قبل الاعتماد والإصدار.', 'staff', $stageDue));
                    $report->add(new RequirementResult('driving_practical_test', 'الاختبار العملي للقيادة', $practicalPassed ? State::Met : State::Unmet,
                        $practicalPassed ? 'اجتاز المواطن الاختبار العملي بنجاح.' : 'يلزم اجتياز الاختبار العملي للقيادة قبل الاعتماد والإصدار.', 'staff', $stageDue));
                }
                if (is_array($wfRules) && ($wfRules['training']['required'] ?? false)) {
                    $trainingDone = (bool) data_get($request->request_data, 'training_completed', false);
                    $report->add(new RequirementResult('driving_training', 'التدريب المروري الإلزامي', $trainingDone ? State::Met : State::Unmet,
                        $trainingDone ? 'تم استكمال متطلب التدريب المروري.' : 'يلزم إكمال التدريب المروري قبل الاعتماد والإصدار.', 'staff', $stageDue));
                }
            }
        }

        return $report;
    }

    /**
     * Scoped verification for initial_account citizens applying for birth-certificate-first-issue ONLY.
     * Requires a trusted DB-stored mock_person_id matching a complete record with an active identity card.
     */
    private function hasVerifiedInitialCivilLink(User $citizen): bool
    {
        if (! MockCivilSystems::enabled() || ! $citizen->mock_person_id) {
            return false;
        }
        if (! Schema::hasTable('mock_civil_persons') || ! Schema::hasTable('mock_identity_cards')) {
            return false;
        }
        $person = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
        if (! $person || ! (bool) $person->complete || ! $citizen->matchesSimulationRecord($person)) {
            return false;
        }
        $card = DB::table('mock_identity_cards')
            ->where('person_id', $person->id)
            ->orderByDesc('id')
            ->first();

        if ($card !== null && $card->status === 'active') {
            return true;
        }

        // An applicant without an active ID card may proceed ONLY if an eligible family member
        // (father/mother/adult brother/adult sister) in the same family holds an active ID card.
        return app(FamilyRepresentativeLookup::class)->hasEligibleFamilyMember((int) $person->id);
    }

    public function audit(EligibilityResult $report, User $citizen, GovernmentService $service, ?CitizenServiceRequest $request = null): void
    {
        Log::info('service_requirements_checked', [
            'citizen_id' => $citizen->id, 'service_id' => $service->id, 'request_id' => $request?->id,
            'rules_version' => $service->rules_version, 'eligible' => $report->eligible(),
            'checks' => array_values(array_map(fn ($check) => ['code' => $check->code, 'state' => $check->state->value, 'mandatory' => $check->mandatory], $report->checks)),
        ]);
    }
}
