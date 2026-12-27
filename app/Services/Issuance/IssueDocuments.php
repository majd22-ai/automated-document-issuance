<?php

namespace App\Services\Issuance;

use App\Enums\RequirementState;
use App\Enums\ServiceRequestStatus;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DocumentDelivery;
use App\Models\DocumentEvent;
use App\Models\GovernmentService;
use App\Models\IdentityDocumentReview;
use App\Models\LostCardCase;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\BirthCertificate\BirthCertificateWitnessService;
use App\Services\BirthCertificate\ParentCivilLookup;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Integrations\IntegrationManager;
use App\Services\Integrations\IntegrationRules;
use App\Services\LostCardWorkflow;
use App\Services\Operations\LockedRequest;
use App\Services\Operations\RequestPrerequisites;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Pdf\DocumentStorageService;
use App\Services\Pdf\DocumentTemplateManager;
use App\Services\Pdf\PdfGenerator;
use App\Services\Pdf\VerificationService;
use App\Services\Registration\MockCivilSystems;
use App\Services\Requirements\EvidenceRequirements;
use App\Services\Requirements\PriorDocumentRequirements;
use App\Services\Review\ApprovalReadiness;
use App\Services\Review\ReviewActions;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class IssueDocuments
{
    public function __construct(private LockedRequest $locks, private ElectronicCopies $copies, private DocumentAudit $audit) {}

    public function issue(User $actor, CitizenServiceRequest $request, array $data): CitizenDocument
    {
        $newPath = null;
        $newPdfPath = null;
        $birthPdfPath = null;
        try {
            return $this->locks->run($actor, $request, 'issueDocument', function ($actor, $owner, $service, $request) use ($data, &$newPath, &$newPdfPath, &$birthPdfPath) {
                $existing = $request->issuedDocument()->first();
                if ($existing && $this->audit->replay($existing, $actor, 'issued', $data)) {
                    return $existing;
                }
                if ($existing || DocumentEvent::where('operation_token', $data['operation_token'])->exists()) {
                    throw ValidationException::withMessages(['document' => 'صدرت وثيقة لهذا الطلب أو استُخدم رمز العملية مسبقًا. لا يسمح بإصدار مكرر.']);
                }
                app(ReviewActions::class)->assertCurrent($request, $data);
                $docPreviewReview = $request->identityDocumentReview()->first();
                if ($docPreviewReview && $docPreviewReview->status !== IdentityDocumentReview::STATUS_REVIEW_COMPLETED) {
                    throw ValidationException::withMessages(['review' => 'بدأت معاينة وثيقة البطاقة ولم تُعتمد بعد؛ أكمل مراجعة الوثيقة قبل الإصدار.']);
                }
                app(ApprovalReadiness::class)->check($request);
                if ($service->code === 'birth-certificate-first-issue') {
                    $reqData = is_array($request->request_data) ? $request->request_data : [];
                    if (! filled($reqData['birth_record_number'] ?? null)) {
                        throw ValidationException::withMessages(['birth_record_number' => 'رقم واقعة الميلاد مطلوب قبل إصدار شهادة الميلاد.']);
                    }
                    $bcCharge = RequestCharge::where('citizen_service_request_id', $request->id)->lockForUpdate()->first();
                    $bcFeeDue = ($request->service_fee !== null && (float) $request->service_fee > 0)
                        || ($bcCharge && (float) $bcCharge->amount > 0);
                    if ($bcFeeDue && (! $bcCharge || $bcCharge->status !== 'paid')) {
                        throw ValidationException::withMessages(['charge' => 'لا يمكن إصدار شهادة الميلاد قبل سداد رسوم الخدمة.']);
                    }
                    $parentLookup = app(ParentCivilLookup::class);
                    if ($parentLookup->shouldEnforce()) {
                        if (! $request->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->exists()) {
                            throw ValidationException::withMessages(['appointment' => 'لا يمكن إصدار شهادة الميلاد قبل وجود موعد نشط محجوز للطلب.']);
                        }
                        $verifiedParents = $parentLookup->enforceAuthoritativeParents($reqData);
                        $storedParents = is_array($reqData['parent_snapshots'] ?? null) ? $reqData['parent_snapshots'] : [];
                        foreach (['father', 'mother'] as $pRole) {
                            $authParent = $verifiedParents['parent_snapshots'][$pRole] ?? null;
                            $snap = $storedParents[$pRole] ?? null;
                            if (! $authParent || ! is_array($snap)
                                || (string) ($snap['national_id'] ?? '') !== (string) $authParent['national_id']
                                || (string) ($snap['name'] ?? '') !== (string) $authParent['name']) {
                                throw ValidationException::withMessages([
                                    $pRole.'_national_id' => 'بيانات '.($pRole === 'father' ? 'الأب' : 'الأم').' المحفوظة لا تطابق السجل المدني الرسمي.',
                                ]);
                            }
                        }
                        $witnesses = BirthCertificateWitness::where('citizen_service_request_id', $request->id)
                            ->where('user_id', $owner->id)
                            ->orderBy('position')
                            ->lockForUpdate()
                            ->get();
                        if ($witnesses->isEmpty()) {
                            throw ValidationException::withMessages(['witness' => 'يلزم وجود شاهد متحقق منه قبل إصدار شهادة الميلاد.']);
                        }
                        $witnessService = app(BirthCertificateWitnessService::class);
                        $seenPersons = [];
                        foreach ($witnesses as $witness) {
                            if (! $witness->selfieIntact()) {
                                throw ValidationException::withMessages(['witness' => 'صورة الشاهد غير سليمة أو مفقودة؛ لا يمكن الإصدار.']);
                            }
                            $wRecord = $witnessService->lookupByNationalId($owner, $witness->national_id, $seenPersons);
                            $seenPersons[] = $wRecord['person_id'];
                            if ((string) $witness->name !== (string) $wRecord['name']
                                || (string) $witness->document_number !== (string) $wRecord['document_number']) {
                                throw ValidationException::withMessages(['witness' => 'بيانات الشاهد لا تطابق الوثيقة الرسمية في السجل المدني.']);
                            }
                        }
                    }
                }
                $replacement = LostCardWorkflow::applies($request);
                $renewal = DocumentRenewal::applies($request);
                $rules = app(IssuanceRules::class)->get($replacement ? LostCardWorkflow::ISSUANCE_RULES : $service->issuance_rules);
                $holder = ['name' => $owner->name];
                if ($service->code === 'license-first-issue') {
                    $holder['license_class'] = data_get($request->request_data, 'license_class');
                    $holder['medical_exam_id'] = $request->examinations()->where('result', 'passed')->latest('id')->value('id');
                    $holder['theory_attempt_id'] = $request->drivingTestAttempts()->where('test_type', 'theory')->where('result', 'passed')->latest('id')->value('id');
                    $holder['practical_attempt_id'] = $request->drivingTestAttempts()->where('test_type', 'practical')->where('result', 'passed')->latest('id')->value('id');
                    $holder = array_replace($holder, array_filter([
                        'national_id' => $owner->nationalIdentity(),
                        'nationality' => $owner->nationality,
                        'blood_group' => data_get($request->request_data, 'blood_group') ?? data_get($request->request_data, 'blood_type'),
                    ], fn ($v) => $v !== null && $v !== ''));
                    $licensePhoto = $request->attachments()
                        ->where('review_status', 'approved')
                        ->whereIn('mime_type', ['image/png', 'image/jpeg'])
                        ->where(fn ($q) => $q->where('kind', 'photo')->orWhereIn('document_code', ['photo', 'personal_photo', 'card_photo']))
                        ->latest('id')
                        ->first();
                    if ($licensePhoto && $licensePhoto->intact()) {
                        $holder['identity_card_photo'] = ['attachment_id' => $licensePhoto->id, 'sha256' => $licensePhoto->sha256];
                    }
                }
                $isIdentityRenewal = $request->service_code === 'identity-renewal' && $request->identityCardForm?->isRenewal();
                $isLostJourney = $request->service_code === 'identity-lost' && $request->identityCardForm?->isLostReplacement();
                $isPickupIdentityJourney = $isIdentityRenewal || $isLostJourney;
                if (IdentityJourney::applies($request)) {
                    $rules['completion_stage'] = $isPickupIdentityJourney ? 'issuance' : 'delivery';
                    $rules['electronic_copy'] = 'internal_html';
                    $photo = ($request->identityCardForm->isRenewal() || $request->identityCardForm->isLostReplacement())
                        ? $request->identityCardForm->photo
                        : app(IdentityJourney::class)->evidence($request->identityCardForm, 'card_photo')?->attachment;
                    if (! $photo || ! $photo->intact()) {
                        throw ValidationException::withMessages(['photo' => 'يلزم توفر الصورة الشخصية المعتمدة قبل الإصدار.']);
                    }
                    $holder['identity_card_photo'] = ['attachment_id' => $photo->id, 'sha256' => $photo->sha256];
                    $form = $request->identityCardForm;
                    $formData = is_array($form->data) ? $form->data : [];
                    $registry = $owner->mock_person_id && MockCivilSystems::enabled()
                        ? DB::table('mock_civil_persons')->where('id', $owner->mock_person_id)->first()
                        : null;
                    $fullNameFromParts = trim(implode(' ', array_filter([
                        $formData['first_name'] ?? null,
                        $formData['father_name'] ?? null,
                        $formData['grandfather_name'] ?? null,
                        $formData['surname'] ?? null,
                    ])));
                    $birthPlaceFromParts = implode(' - ', array_unique(array_filter([
                        $formData['birth_governorate'] ?? null,
                        $formData['birth_district'] ?? null,
                        $formData['birth_place'] ?? null,
                    ], fn ($value) => is_string($value) && trim($value) !== '')));
                    $labBlood = null;
                    $labEvidence = $form->visitEvidence()->where('kind', 'blood_result')->latest('id')->first();
                    if ($labEvidence && filled($labEvidence->reason) && preg_match('/(AB\+|AB\-|A\+|A\-|B\+|B\-|O\+|O\-)/', $labEvidence->reason, $matches)) {
                        $labBlood = $matches[1];
                    }
                    $slotCenter = $request->appointments()->whereIn('status', ['booked', 'confirmed', 'completed'])->with('slot')->latest('id')->first()?->slot?->center;
                    $holder = array_replace($holder, array_filter([
                        'name' => $isPickupIdentityJourney
                            ? ($registry?->name ?? ($formData['applicant_name'] ?? $owner->name))
                            : ($fullNameFromParts ?: ($formData['applicant_name'] ?? $owner->name)),
                        'national_id' => $registry?->national_id ?? ($formData['national_id'] ?? $owner->nationalIdentity()),
                        'birth_date' => $registry?->birth_date ?? ($formData['birth_gregorian'] ?? $formData['birth_date'] ?? null),
                        'birth_place' => $registry?->birth_place ?? ($birthPlaceFromParts ?: ($formData['birth_place'] ?? null)),
                        'blood_group' => $labBlood ?? ($formData['blood_group'] ?? null),
                        'gender' => $registry?->gender ?? (isset($formData['sex']) ? ($formData['sex'] === 'male' ? 'ذكر' : ($formData['sex'] === 'female' ? 'أنثى' : $formData['sex'])) : null),
                        'nationality' => $registry?->nationality ?? ($formData['nationality'] ?? $owner->nationality),
                        'father_name' => $registry?->father_name ?? ($formData['father_name'] ?? null),
                        'mother_name' => $registry?->mother_name ?? null,
                        'issuing_center' => $slotCenter,
                    ], fn ($value) => $value !== null && $value !== ''));
                }
                $previous = null;
                if ($replacement) {
                    $charge = $request->charge()->lockForUpdate()->first();
                    $paid = $isLostJourney
                        ? app(IdentityJourney::class)->paid($request)
                        : ($charge && $charge->status === 'paid' && collect(app(RequestPrerequisites::class)->checks($service, $request, ServiceRequestStatus::Processing))
                            ->firstWhere('code', 'payment')?->state === RequirementState::Met);
                    if (! $paid) {
                        throw ValidationException::withMessages(['charge' => 'يلزم سداد فاتورة بدل الفاقد قبل الإصدار.']);
                    }
                    $loss = LostCardCase::where('application_id', $request->id)->lockForUpdate()->first();
                    $lossValid = $loss && ($isLostJourney ? $loss->confirmedForReplacement() : ($loss->ready() || $loss->hasValidSimulationEvidence()));
                    if (! $lossValid) {
                        throw ValidationException::withMessages(['lost_card' => 'بلاغ الفقدان غير موجود أو غير معتمد بعد؛ يلزم اعتماد البلاغ قبل الإصدار.']);
                    }
                    $previous = app(LostCardWorkflow::class)->previousCard($request, $owner);
                    $holder['replacement'] = true;
                    $holder['lost_card_case_id'] = $loss->id;
                    $holder['lost_card_reference'] = $loss->reference;
                    $holder['previous_card_number'] = $loss->card_number;
                    $holder['police_reference'] = $loss->police?->reference ?? $loss->simulatedPoliceReport?->report_number;
                    $holder['notice_reference'] = $loss->notice?->reference ?? $loss->simulatedPublicationRequest?->publication_register_number;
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
                        app(\App\Services\Licensing\LicenseRenewalService::class)->assertReadyForIssuance($request);
                        $holder['license_class'] = DocumentRenewal::licenseClass($previous);
                        $holder['renewal_years'] = (int) data_get($request->request_data, 'renewal_years', 5);
                        $holder['medical_exam_id'] = data_get($request->request_data, 'medical_exam_id');
                        $holder = array_replace($holder, array_filter([
                            'national_id' => $owner->nationalIdentity() ?? data_get($previous->holder_snapshot, 'national_id'),
                            'nationality' => $owner->nationality ?? data_get($previous->holder_snapshot, 'nationality'),
                            'blood_group' => data_get($previous->holder_snapshot, 'blood_group'),
                        ], fn ($v) => $v !== null && $v !== ''));
                    }
                    if ($renewal && $service->code === 'passport-renewal') {
                        $photo = $request->attachments()->where('document_code', 'renewal_photo')->where('review_status', 'approved')->latest('id')->first()
                            ?? $request->attachments()
                                ->where('review_status', 'approved')
                                ->whereIn('mime_type', ['image/jpeg', 'image/png'])
                                ->where(fn ($q) => $q->whereIn('document_code', ['renewal_photo', 'doc_2', 'photo', 'personal_photo'])->orWhere('kind', 'photo'))
                                ->latest('id')
                                ->first();
                        if (! $photo || ! $photo->intact()) {
                            throw ValidationException::withMessages(['attachments' => 'يلزم إرفاق واعتماد صورة شخصية سليمة لإصدار تجديد جواز السفر.']);
                        }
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
                    $loss = LostCardCase::where('application_id', $request->id)->lockForUpdate()->first();
                    if (! $loss || (! $loss->ready() && ! $loss->hasValidSimulationEvidence())) {
                        throw ValidationException::withMessages(['lost_card' => 'بلاغ الفقدان غير موجود أو غير معتمد بعد؛ يلزم اعتماد بلاغ الشرطة ونشر إعلان الفقدان قبل الإصدار.']);
                    }
                    $assessment = $service->assessments()->where('user_id', $owner->id)->first();
                    $assessmentVerified = $assessment && $assessment->rules_version === $service->rules_version
                        && $assessment->identity_verified && $assessment->reviewed_by && $assessment->reviewed_at;
                    if (! $owner->hasActivatedIdentity() && ! $assessmentVerified) {
                        throw ValidationException::withMessages(['identity' => 'لم يكتمل التحقق من هوية المواطن وفق قواعد المحاكاة.']);
                    }
                    $charge = RequestCharge::where('citizen_service_request_id', $request->id)->lockForUpdate()->first();
                    $manualPaid = $charge && $charge->payment()->exists();
                    $wallet = $charge?->mockWalletPayments()
                        ->where('status', MockPaymentGateway::STATUS_SUCCESS)
                        ->latest('id')
                        ->first();
                    $walletPaid = $wallet
                        && $wallet->citizen_service_request_id === $request->id
                        && $wallet->user_id === $owner->id
                        && $wallet->amount === $charge->amount
                        && $wallet->currency === $charge->currency
                        && ($wallet->gateway_response['verified'] ?? false) === true;
                    $postal = $charge?->postalCollection;
                    $postalPaid = $postal && $postal->amount === $charge->amount && $postal->currency === $charge->currency;
                    if (! $charge || $charge->user_id !== $owner->id || $charge->status !== 'paid' || (! $manualPaid && ! $walletPaid && ! $postalPaid)) {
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
                    $holder['police_reference'] = $loss->police?->reference ?? $loss->simulatedPoliceReport?->report_number;
                    $holder['police_recorded_by'] = $loss->police?->recorded_by;
                    $holder['notice_reference'] = $loss->notice?->reference ?? $loss->simulatedPublicationRequest?->publication_register_number;
                    $holder['notice_published_by'] = $loss->notice?->published_by;
                    $holder['charge_id'] = $charge->id;
                    $holder['approved_by'] = $request->reviewDecisions()->where('action', 'approve')->latest('id')->value('actor_id');
                } elseif ($service->operation !== 'issue' || isset($data['previous_document_id'])) {
                    throw ValidationException::withMessages(['issuance' => 'هذه العملية تدعم الإصدار الأول والتجديد والاستبدال المعتمد فقط.']);
                }
                $issuedToken = app(VerificationService::class)->issueToken();
                $renewalYears = $service->code === 'passport-renewal'
                    ? 6
                    : max(1, (int) data_get($request->request_data, 'renewal_years', 5));
                $document = (new CitizenDocument)->forceFill([
                    'user_id' => $owner->id, 'citizen_service_request_id' => $request->id, 'government_service_id' => $service->id, 'previous_document_id' => $previous?->id,
                    'document_type' => GovernmentService::DOCUMENT_TYPES[$service->document_type], 'document_type_code' => $service->document_type,
                    'document_number' => app(DocumentNumbers::class)->next($rules), 'status' => 'active', 'issued_at' => today(),
                    'expires_at' => $renewal ? today()->addYearsNoOverflow($renewalYears)
                        : ($rules['expiry']['required'] ? today()->addDays($rules['expiry']['validity_days']) : null),
                    'issued_by' => $actor->id, 'issued_recorded_at' => now(), 'issuance_rules' => $rules, 'holder_snapshot' => $holder,
                    'verification_token' => $issuedToken['token'], 'verification_token_hash' => $issuedToken['hash'], 'workflow_version' => 0,
                ]);
                $document->save();
                if (! $isPickupIdentityJourney) {
                    $center = $replacement ? LostCardWorkflow::CENTER : null;
                    if ($renewal) {
                        $center = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->first()?->slot?->center;
                        if (! $center && data_get($request->request_data, 'absher_renewal')) {
                            $center = $rules['delivery']['centers'][0] ?? 'الإدارة العامة للمرور — مركز الاستلام التجريبي';
                        }
                        if (! $center) {
                            throw ValidationException::withMessages(['delivery' => 'يلزم موعد استلام مؤكد لإصدار الوثيقة.']);
                        }
                    }
                    (new DocumentDelivery)->forceFill(['citizen_document_id' => $document->id, 'status' => $center ? 'ready' : 'awaiting_choice']
                        + ($center ? ['method' => 'pickup', 'center' => $center] : []))->save();
                }
                $birthCertificate = null;
                if ($service->code === 'birth-certificate-first-issue') {
                    try {
                        $birthCertificate = app(BirthCertificateIssuance::class)->issue($document, $request, $actor, $issuedToken['token']);
                        $birthPdfPath = $birthCertificate->pdf_path;
                    } catch (\Throwable $exception) {
                        Log::error('birth_certificate_generation_failed', ['exception_type' => get_class($exception)]);
                        throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف نموذج شهادة الميلاد ورمز التحقق. لم يكتمل الإصدار؛ أعد المحاولة بعد معالجة التخزين أو إعداد PDF.']);
                    }
                } elseif ($rules['electronic_copy'] !== 'none') {
                    $templates = app(DocumentTemplateManager::class);
                    if ($templates->supports((string) $document->document_type_code)) {
                        try {
                            $pdfCopy = app(PdfGenerator::class)->generate($document, (string) $document->document_type_code, $actor);
                            $newPdfPath = $pdfCopy->storage_path;
                        } catch (ValidationException $validationError) {
                            throw $validationError;
                        } catch (\Throwable $exception) {
                            Log::error('unified_pdf_generation_failed', ['exception_type' => get_class($exception), 'type' => $document->document_type_code]);
                            throw ValidationException::withMessages(['copy' => 'تعذر إنشاء ملف PDF للوثيقة. لم يُصدر السجل ولم تتغير الوثيقة السابقة. أعد المحاولة بعد معالجة التخزين أو إعداد PDF.']);
                        }
                    } else {
                        try {
                            $copy = $this->copies->generate($document, $actor);
                            $newPath = $copy->storage_path;
                        } catch (\Throwable) {
                            throw ValidationException::withMessages(['copy' => 'تعذر إنشاء النسخة الإلكترونية. لم يُصدر السجل ولم تتغير الوثيقة السابقة. أعد المحاولة بعد معالجة التخزين.']);
                        }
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
                if ($service->code === 'license-renewal') {
                    $licenseClass = (string) ($holder['license_class'] ?? 'خصوصي');
                    // منع وجود رخصتين ساريتين لنفس المواطن من نفس الفئة في citizen_documents
                    $otherActive = $owner->documents()
                        ->where('document_type_code', 'driving_license')
                        ->where('status', 'active')
                        ->where('id', '!=', $document->id)
                        ->lockForUpdate()
                        ->get();
                    foreach ($otherActive as $otherDoc) {
                        if (DocumentRenewal::licenseClass($otherDoc) === $licenseClass) {
                            $otherFrom = $otherDoc->status;
                            $otherDoc->forceFill(['status' => 'superseded', 'workflow_version' => $otherDoc->workflow_version + 1])->save();
                            $this->audit->record($otherDoc, $actor, 'renewed', from: $otherFrom, to: 'superseded', details: ['successor_id' => $document->id]);
                        }
                    }
                    // مزامنة جدول driving_licenses بإبطال أي رخصة سارية سابقة من نفس الفئة مع حفظ سجلها التاريخي
                    if (\Illuminate\Support\Facades\Schema::hasTable('driving_licenses')) {
                        \App\Models\DrivingLicense::where('user_id', $owner->id)
                            ->where('license_class', $licenseClass)
                            ->where('status', 'active')
                            ->update(['status' => 'superseded', 'updated_at' => now()]);
                    }
                }
                app(IssuanceLifecycle::class)->completeIfReady($request, $actor);
                if ($birthCertificate) {
                    app(IdentityJourney::class)->notify(
                        $owner,
                        $request,
                        'birth-cert-issued:'.$document->id,
                        'تم إصدار شهادة الميلاد بنجاح',
                        'تم إصدار شهادة الميلاد رقم '.$birthCertificate->certificate_number
                            .'. يمكنك تنزيل النسخة PDF من: '.route('citizen.documents.download', $document->id)
                            .' والتحقق عبر الرابط العام: '.route('birth-certificates.verify', $birthCertificate->verification_token),
                        'birth_certificate_issued'
                    );
                }
                if ($isLostJourney) {
                    app(IdentityJourney::class)->notify(
                        $owner,
                        $request,
                        'lost-card-issued:'.$document->id,
                        'تم إصدار البطاقة – جاهزة للاستلام',
                        'تم إصدار بطاقتك الشخصية البديلة رقم '.$document->document_number.' وإتاحة نسختها الإلكترونية PDF في حسابك. يمكنك التوجه إلى مركز الإصدار لاستلام البطاقة مباشرة.',
                        'document_issued'
                    );
                }

                return $document;
            });
        } catch (\Throwable $error) {
            $this->copies->discard($newPath);
            app(DocumentStorageService::class)->discard($newPdfPath);
            if ($error instanceof ValidationException && isset($error->errors()['copy']) && IdentityJourney::applies($request)
                && $actor->fresh()?->can('issueDocument', $request)) {
                app(IdentityJourney::class)->issuanceFailed($request, $actor, $data['operation_token'], implode(' ', $error->errors()['copy']));
            }
            app(DocumentStorageService::class)->discard($birthPdfPath);
            if ($error instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['document' => 'تعارض إصدار متزامن أو رقم داخلي مستخدم. حدّث الصفحة للتحقق ثم أعد المحاولة.']);
            }
            throw $error;
        }
    }
}
