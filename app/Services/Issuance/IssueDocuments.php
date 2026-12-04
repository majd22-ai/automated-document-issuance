<?php

namespace App\Services\Issuance;

use App\Enums\RequirementState;
use App\Enums\ServiceRequestStatus;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DocumentDelivery;
use App\Models\DocumentEvent;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\Integrations\IntegrationManager;
use App\Services\Integrations\IntegrationRules;
use App\Services\Operations\LockedRequest;
use App\Services\Requirements\EvidenceRequirements;
use App\Services\Requirements\PriorDocumentRequirements;
use App\Services\Review\ApprovalReadiness;
use App\Services\Review\ReviewActions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class IssueDocuments
{
    public function __construct(private LockedRequest $locks, private ElectronicCopies $copies, private DocumentAudit $audit) {}

    public function issue(User $actor, CitizenServiceRequest $request, array $data): CitizenDocument
    {
        $newPath = null;
        $birthPdfPath = null;
        $clearancePdfPath = null;
        $firearmPdfPath = null;
        $airgunPdfPath = null;
        $statementPdfPath = null;
        try {
            return $this->locks->run($actor, $request, 'issueDocument', function ($actor, $owner, $service, $request) use ($data, &$newPath, &$birthPdfPath, &$clearancePdfPath, &$firearmPdfPath, &$airgunPdfPath, &$statementPdfPath) {
                $existing = $request->issuedDocument()->first();
                if ($existing && $this->audit->replay($existing, $actor, 'issued', $data)) {
                    return $existing;
                }
                if ($existing || DocumentEvent::where('operation_token', $data['operation_token'])->exists()) {
                    throw ValidationException::withMessages(['document' => 'صدرت وثيقة لهذا الطلب أو استُخدم رمز العملية مسبقًا. لا يسمح بإصدار مكرر.']);
                }
                app(ReviewActions::class)->assertCurrent($request, $data);
                app(ApprovalReadiness::class)->check($request);
                $replacement = \App\Services\LostCardWorkflow::applies($request);
                $renewal = \App\Services\DocumentRenewal::applies($request);
                $rules = app(IssuanceRules::class)->get($replacement ? \App\Services\LostCardWorkflow::ISSUANCE_RULES : $service->issuance_rules);
                $holder = ['name' => $owner->name];
                if ($service->code === 'license-first-issue') {
                    $holder['license_class'] = data_get($request->request_data, 'license_class');
                    $holder['medical_exam_id'] = $request->examinations()->where('result', 'passed')->latest('id')->value('id');
                    $holder['theory_attempt_id'] = $request->drivingTestAttempts()->where('test_type', 'theory')->where('result', 'passed')->latest('id')->value('id');
                    $holder['practical_attempt_id'] = $request->drivingTestAttempts()->where('test_type', 'practical')->where('result', 'passed')->latest('id')->value('id');
                }
                if (\App\Services\Identity\IdentityJourney::applies($request)) {
                    $rules['completion_stage'] = 'delivery';
                    $rules['electronic_copy'] = 'internal_html';
                    $photo = app(\App\Services\Identity\IdentityJourney::class)->evidence($request->identityCardForm, 'card_photo')->attachment;
                    $holder['identity_card_photo'] = ['attachment_id' => $photo->id, 'sha256' => $photo->sha256];
                }
                $previous = null;
                if ($replacement) {
                    $charge = $request->charge()->lockForUpdate()->first();
                    $payment = collect(app(\App\Services\Operations\RequestPrerequisites::class)->checks($service, $request, ServiceRequestStatus::Processing))
                        ->firstWhere('code', 'payment');
                    if (! $charge || $charge->status !== 'paid' || $payment?->state !== RequirementState::Met) {
                        throw ValidationException::withMessages(['charge' => 'يلزم سداد فاتورة بدل الفاقد قبل الإصدار.']);
                    }
                    $loss = \App\Models\LostCardCase::where('application_id', $request->id)->lockForUpdate()->first();
                    if (! $loss || ! $loss->ready()) {
                        throw ValidationException::withMessages(['lost_card' => 'بلاغ الفقدان غير موجود أو غير معتمد بعد؛ يلزم اعتماد بلاغ الشرطة ونشر إعلان الفقدان قبل الإصدار.']);
                    }
                    $previous = app(\App\Services\LostCardWorkflow::class)->previousCard($request, $owner);
                    $holder['replacement'] = true;
                    $holder['lost_card_case_id'] = $loss->id;
                    $holder['lost_card_reference'] = $loss->reference;
                    $holder['previous_card_number'] = $loss->card_number;
                    $holder['charge_id'] = $charge->id;
                    $holder['approved_by'] = $request->reviewDecisions()->where('action', 'approve')->latest('id')->value('actor_id');
                } elseif ($service->operation === 'renewal') {
                    if ($renewal) {
                        $selected = (int) data_get($request->request_data, 'previous_document_id');
                        if (! $selected || $selected !== (int) ($data['previous_document_id'] ?? 0)) {
                            throw ValidationException::withMessages(['previous_document_id' => 'أصدر التجديد للوثيقة المحددة في الطلب.']);
                        }
                    }
                    if ($request->identityCardForm?->isRenewal() && (int) ($data['previous_document_id'] ?? 0) !== (int) data_get($request->identityCardForm->data, 'previous_document_id')) {
                        throw ValidationException::withMessages(['previous_document_id' => 'يجب إصدار التجديد للبطاقة السابقة المحددة في الطلب نفسه.']);
                    }
                    $previous = $owner->documents()->whereKey($data['previous_document_id'] ?? 0)->lockForUpdate()->first();
                    if (! $previous || $previous->document_type_code !== $service->document_type || $previous->successor()->exists()) {
                        throw ValidationException::withMessages(['previous_document_id' => 'اختر وثيقة سابقة من النوع نفسه تخص المواطن ولم يسبق تجديدها.']);
                    }
                    [$check,$candidate] = app(PriorDocumentRequirements::class)->evaluate($owner, $service, $previous);
                    if (! $candidate) {
                        throw ValidationException::withMessages(['previous_document_id' => $check->message]);
                    }
                    if ($renewal && $service->code === 'license-renewal') {
                        $holder['license_class'] = \App\Services\DocumentRenewal::licenseClass($previous);
                    }
                    if ($renewal && $service->code === 'passport-renewal') {
                        $photo = $request->attachments()->where('document_code', 'renewal_photo')->where('review_status', 'approved')->latest('id')->firstOrFail();
                        $holder['identity_card_photo'] = ['attachment_id' => $photo->id, 'sha256' => $photo->sha256];
                    }
                    if ($service->verification_rules['document_authenticity_required'] ?? false) {
                        $authenticity = app(EvidenceRequirements::class)->authenticity($owner, $service, $previous, $request);
                        if ($authenticity->state !== RequirementState::Met) {
                            throw ValidationException::withMessages(['previous_document_id' => $authenticity->message]);
                        }
                    }
                    $externalRule = app(IntegrationRules::class)->effective($request)['document'] ?? null;
                    if ($externalRule['required'] ?? false) {
                        $external = app(IntegrationManager::class)->status($request, 'document');
                        if ($external['status'] !== 'verified' || $external['target_document_id'] !== $previous->id) {
                            throw ValidationException::withMessages(['previous_document_id' => 'يلزم تحقق خارجي حديث للوثيقة السابقة المختارة نفسها.']);
                        }
                    }
                } elseif ($service->operation === 'replacement') {
                    $loss = \App\Models\LostCardCase::where('application_id', $request->id)->lockForUpdate()->first();
                    if (! $loss || ! $loss->ready()) {
                        throw ValidationException::withMessages(['lost_card' => 'بلاغ الفقدان غير موجود أو غير معتمد بعد؛ يلزم اعتماد بلاغ الشرطة ونشر إعلان الفقدان قبل الإصدار.']);
                    }
                    $assessment = $service->assessments()->where('user_id', $owner->id)->first();
                    $assessmentVerified = $assessment && $assessment->rules_version === $service->rules_version
                        && $assessment->identity_verified && $assessment->reviewed_by && $assessment->reviewed_at;
                    if (! $owner->hasActivatedIdentity() && ! $assessmentVerified) {
                        throw ValidationException::withMessages(['identity' => 'لم يكتمل التحقق من هوية المواطن وفق قواعد المحاكاة.']);
                    }
                    $charge = \App\Models\RequestCharge::where('citizen_service_request_id', $request->id)->lockForUpdate()->first();
                    $manualPaid = $charge && $charge->payment()->exists();
                    $wallet = $charge?->mockWalletPayments()
                        ->where('status', \App\Services\Payment\MockPaymentGateway::STATUS_SUCCESS)
                        ->latest('id')
                        ->first();
                    $walletPaid = $wallet
                        && $wallet->citizen_service_request_id === $request->id
                        && $wallet->user_id === $owner->id
                        && $wallet->amount === $charge->amount
                        && $wallet->currency === $charge->currency
                        && ($wallet->gateway_response['verified'] ?? false) === true;
                    if (! $charge || $charge->user_id !== $owner->id || $charge->status !== 'paid' || (! $manualPaid && ! $walletPaid)) {
                        throw ValidationException::withMessages(['payment' => 'الدفع غير مكتمل أو معلق أو فاشل أو غير مرتبط بنفس طلب بدل الفاقد.']);
                    }
                    $previous = $owner->documents()
                        ->where('document_type_code', 'identity')
                        ->where('document_number', $loss->card_number)
                        ->lockForUpdate()
                        ->first();
                    if ($previous) {
                        if ($previous->status === 'active') {
                            throw ValidationException::withMessages(['previous_document_id' => 'البطاقة الأصلية لا تزال مسجلة كسارية ولم تُسجل كمفقودة غير صالحة للاستخدام.']);
                        }
                        if ($previous->successor()->exists()) {
                            throw ValidationException::withMessages(['document' => 'سبق إصدار بطاقة بديلة لهذه البطاقة المفقودة.']);
                        }
                    }
                    $priorReplacement = CitizenDocument::where('government_service_id', $service->id)
                        ->where(fn ($q) => $q->where('citizen_service_request_id', $request->id)->orWhere('holder_snapshot->lost_card_case_id', $loss->id))
                        ->exists();
                    if ($priorReplacement) {
                        throw ValidationException::withMessages(['document' => 'سبق إصدار بطاقة بديلة لهذا الطلب أو لبلاغ الفقدان نفسه.']);
                    }
                    $holder['lost_card_case_id'] = $loss->id;
                    $holder['lost_card_reference'] = $loss->reference;
                    $holder['previous_card_number'] = $loss->card_number;
                    $holder['police_reference'] = $loss->police?->reference;
                    $holder['police_recorded_by'] = $loss->police?->recorded_by;
                    $holder['notice_reference'] = $loss->notice?->reference;
                    $holder['notice_published_by'] = $loss->notice?->published_by;
                    $holder['charge_id'] = $charge->id;
                    $holder['approved_by'] = $request->reviewDecisions()->where('action', 'approve')->latest('id')->value('actor_id');
                } elseif ($service->operation !== 'issue' || isset($data['previous_document_id'])) {
                    throw ValidationException::withMessages(['issuance' => 'هذه العملية تدعم الإصدار الأول والتجديد والاستبدال المعتمد فقط.']);
                }
                $document = (new CitizenDocument)->forceFill([
                    'user_id' => $owner->id, 'citizen_service_request_id' => $request->id, 'government_service_id' => $service->id, 'previous_document_id' => $previous?->id,
                    'document_type' => GovernmentService::DOCUMENT_TYPES[$service->document_type], 'document_type_code' => $service->document_type,
                    'document_number' => app(DocumentNumbers::class)->next($rules), 'status' => 'active', 'issued_at' => today(),
                    'expires_at' => $renewal ? today()->addYearsNoOverflow($service->code === 'passport-renewal' ? 6 : 5)
                        : ($rules['expiry']['required'] ? today()->addDays($rules['expiry']['validity_days']) : null),
                    'issued_by' => $actor->id, 'issued_recorded_at' => now(), 'issuance_rules' => $rules, 'holder_snapshot' => $holder, 'workflow_version' => 0,
                ]);
                $document->save();
                $center = $replacement ? \App\Services\LostCardWorkflow::CENTER : null;
                if ($renewal) {
                    $center = $request->appointments()->where('status', 'confirmed')->with('slot')->first()?->slot?->center;
                    if (! $center) {
                        throw ValidationException::withMessages(['delivery' => 'يلزم موعد استلام مؤكد لإصدار الوثيقة.']);
                    }
                }
                (new DocumentDelivery)->forceFill(['citizen_document_id' => $document->id, 'status' => $center ? 'ready' : 'awaiting_choice']
                    + ($center ? ['method' => 'pickup', 'center' => $center] : []))->save();
                if ($rules['electronic_copy'] !== 'none') {
                    try {
                        $copy = $this->copies->generate($document, $actor);
                        $newPath = $copy->storage_path;
                    } catch (\Throwable) {
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء النسخة الإلكترونية. لم يُصدر السجل ولم تتغير الوثيقة السابقة. أعد المحاولة بعد معالجة التخزين.']);
                    }
                }
                if ($service->code === 'birth-certificate-first-issue') {
                    try {
                        $birthPdfPath = app(BirthCertificateIssuance::class)->issue($document, $request, $actor)->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('birth_certificate_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف نموذج شهادة الميلاد ورمز التحقق. لم يكتمل الإصدار؛ أعد المحاولة بعد معالجة التخزين أو إعداد PDF.']);
                    }
                }
                if ($service->code === 'criminal-clearance-first-issue') {
                    try {
                        $clearancePdfPath = app(CriminalClearanceIssuance::class)->issue($document, $request, $actor)->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('criminal_clearance_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف شهادة خلو السوابق ورمز التحقق. لم يكتمل الإصدار؛ أعد المحاولة بعد معالجة التخزين أو إعداد PDF.']);
                    }
                }
                if ($service->code === 'firearm-license-first-issue') {
                    try {
                        $firearmPdfPath = app(FirearmLicenseIssuance::class)->issue($document, $request, $actor)->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('firearm_license_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف رخصة السلاح ورمز التحقق. لم يكتمل الإصدار؛ أعد المحاولة بعد معالجة التخزين أو إعداد PDF.']);
                    }
                }
                if ($service->code === 'airgun-license-loss-damage') {
                    try {
                        $airgunPdfPath = app(AirgunLossReportIssuance::class)->issue($document, $request, $actor)->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('airgun_loss_report_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف محضر بلاغ فقدان/تلف رخصة السلاح الهوائي. لم يكتمل الإصدار؛ أعد المحاولة.']);
                    }
                }
                if ($service->code === 'security-statement-request') {
                    try {
                        $statementPdfPath = app(SecurityStatementIssuance::class)->issue($document, $request, $actor)->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('security_statement_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف الإفادة الأمنية ورمز التحقق. لم يكتمل الإصدار؛ أعد المحاولة.']);
                    }
                }
                $this->audit->record($document, $actor, 'issued', $data, from: null, to: 'active', details: ['request_id' => $request->id, 'rules_version' => $service->rules_version, 'previous_document_id' => $previous?->id]);
                $request = $request->transitionTo(ServiceRequestStatus::Processing, $actor);
                if ($previous) {
                    if ($service->operation === 'replacement') {
                        $this->audit->record($previous, $actor, 'replaced', from: $previous->status, to: $previous->status, details: ['successor_id' => $document->id, 'lost_card_case_id' => $holder['lost_card_case_id'] ?? null]);
                    } else {
                        $from = $previous->status;
                        $previous->forceFill(['status' => 'superseded', 'workflow_version' => $previous->workflow_version + 1])->save();
                        $this->audit->record($previous, $actor, 'renewed', from: $from, to: 'superseded', details: ['successor_id' => $document->id]);
                    }
                }
                app(IssuanceLifecycle::class)->completeIfReady($request, $actor);

                return $document;
            });
        } catch (\Throwable $error) {
            $this->copies->discard($newPath);
            if ($error instanceof ValidationException && isset($error->errors()['copy']) && \App\Services\Identity\IdentityJourney::applies($request)
                && $actor->fresh()?->can('issueDocument', $request)) {
                app(\App\Services\Identity\IdentityJourney::class)->issuanceFailed($request, $actor, $data['operation_token'], implode(' ', $error->errors()['copy']));
            }
            if ($birthPdfPath && preg_match('~^birth-certificates/[a-f0-9-]{36}\.pdf$~D', $birthPdfPath)) {
                Storage::disk('documents')->delete($birthPdfPath);
            }
            if ($clearancePdfPath && preg_match('~^criminal-clearances/[a-f0-9-]{36}\.pdf$~D', $clearancePdfPath)) {
                Storage::disk('documents')->delete($clearancePdfPath);
            }
            if ($firearmPdfPath && preg_match('~^firearm-licenses/[a-f0-9-]{36}\.pdf$~D', $firearmPdfPath)) {
                Storage::disk('documents')->delete($firearmPdfPath);
            }
            if ($airgunPdfPath && preg_match('~^airgun-loss-reports/[a-f0-9-]{36}\.pdf$~D', $airgunPdfPath)) {
                Storage::disk('documents')->delete($airgunPdfPath);
            }
            if ($statementPdfPath && preg_match('~^security-statements/[a-f0-9-]{36}\.pdf$~D', $statementPdfPath)) {
                Storage::disk('documents')->delete($statementPdfPath);
            }
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['document' => 'تعارض إصدار متزامن أو رقم داخلي مستخدم. حدّث الصفحة للتحقق ثم أعد المحاولة.']);
            }
            throw $error;
        }
    }
}
