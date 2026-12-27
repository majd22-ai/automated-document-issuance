<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\IdentityDocumentReview;
use App\Models\IdentityDocumentReviewLog;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\Contracts\PdfTemplateInterface;
use App\Services\Pdf\DocumentDataPreparer;
use App\Services\Pdf\Templates\BirthCertificatePdf;
use App\Services\Pdf\Templates\IdentityCardPdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class IdentityDocumentPreviewController extends Controller
{
    /**
     * Display the document preview and review page.
     */
    public function show(Request $request, string $application)
    {
        $app = CitizenServiceRequest::with([
            'citizen',
            'assignee',
            'identityCardForm.photo',
            'appointments.slot',
            'identityDocumentReview.logs.user',
        ])->findOrFail($application);

        $this->authorizeAccess($request, $app);

        $review = $this->getOrCreateReview($app);
        $cardData = $this->extractCardData($app);
        $validation = $this->validateDocumentData($cardData, $app);

        // Update deficiencies snapshot in review if changed
        if ($review->deficiencies !== $validation['deficiencies']) {
            $review->update(['deficiencies' => $validation['deficiencies']]);
        }

        $appointment = $app->appointments()
            ->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->with('slot')
            ->latest('id')
            ->first();

        return response()
            ->view('employee.identity-document-preview.show', compact('app', 'review', 'cardData', 'validation', 'appointment'))
            ->header('Cache-Control', 'no-store, private');
    }

    /**
     * Update the review status with notes and audit logging.
     */
    public function updateStatus(Request $request, string $application)
    {
        $app = CitizenServiceRequest::with(['identityCardForm', 'appointments', 'identityDocumentReview'])->findOrFail($application);
        $this->authorizeAccess($request, $app);

        $data = $request->validate([
            'status' => ['required', 'string', 'in:pending_review,data_reviewed,needs_correction,returned_for_correction,review_completed'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'correction_details' => ['nullable', 'string', 'max:2000'],
        ]);

        $review = $this->getOrCreateReview($app);
        $previousStatus = $review->status;
        $newStatus = $data['status'];

        $cardData = $this->extractCardData($app);
        $validation = $this->validateDocumentData($cardData, $app);

        // Check completion criteria
        if ($newStatus === IdentityDocumentReview::STATUS_REVIEW_COMPLETED && ! $validation['is_complete']) {
            throw ValidationException::withMessages([
                'status' => 'لا يمكن إنهاء واعتماد مراجعة الوثيقة لوجود بيانات ناقصة: '.implode('، ', array_column($validation['deficiencies'], 'label')),
            ]);
        }

        $reviewNotes = $data['notes'] ?? null;
        if ($newStatus === IdentityDocumentReview::STATUS_NEEDS_CORRECTION && filled($data['correction_details'] ?? null)) {
            $reviewNotes = ($reviewNotes ? $reviewNotes."\n\n" : '').'تفاصيل التصحيح المطلوب: '.$data['correction_details'];
        }

        $review->status = $newStatus;
        $review->reviewer_id = $request->user()->id;
        $review->reviewed_at = now();
        $review->notes = $reviewNotes;
        $review->deficiencies = $validation['deficiencies'];

        if ($newStatus === IdentityDocumentReview::STATUS_REVIEW_COMPLETED) {
            $review->completed_at = now();
        }

        $review->save();

        // Audit log
        IdentityDocumentReviewLog::create([
            'identity_document_review_id' => $review->id,
            'citizen_service_request_id' => $app->id,
            'user_id' => $request->user()->id,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'notes' => $reviewNotes,
            'created_at' => now(),
        ]);

        $message = match ($newStatus) {
            IdentityDocumentReview::STATUS_DATA_REVIEWED => 'تم تسجيل مراجعة بيانات الوثيقة بنجاح.',
            IdentityDocumentReview::STATUS_NEEDS_CORRECTION => 'تم تسجيل وجود بيانات تحتاج إلى تصحيح.',
            IdentityDocumentReview::STATUS_RETURNED_FOR_CORRECTION => 'تم تسجيل إعادة الطلب للتصحيح.',
            IdentityDocumentReview::STATUS_REVIEW_COMPLETED => 'تم اعتماد اكتمال مراجعة وثيقة البطاقة بنجاح.',
            default => 'تم تحديث حالة مراجعة الوثيقة.',
        };

        return redirect()->route('employee.applications.document-preview', ['application' => $app->id, 'citizen_id' => $app->user_id])
            ->with('status', $message);
    }

    /**
     * Download the administrative preview report as PDF with permanent watermark.
     */
    public function downloadPdf(Request $request, string $application)
    {
        $app = CitizenServiceRequest::with([
            'citizen',
            'assignee',
            'identityCardForm.photo',
            'appointments',
            'identityDocumentReview.logs.user',
        ])->findOrFail($application);

        $this->authorizeAccess($request, $app);

        if ($request->boolean('card')) {
            $preparer = app(DocumentDataPreparer::class);
            if ($app->service_code === 'birth-certificate-first-issue') {
                $template = app(BirthCertificatePdf::class);
                $data = $preparer->prepareBirthCertificatePreviewFromRequest($app);
                $filename = 'birth-certificate-preview-'.$app->reference.'.pdf';
            } else {
                $template = app(IdentityCardPdf::class);
                $data = $preparer->prepareIdentityPreviewFromRequest($app);
                $data['qr_code'] = null;
                $filename = 'identity-card-preview-'.$app->reference.'.pdf';
            }
            $html = view($template->view(), $data)->render();
            $bytes = app(PdfRenderer::class)->render($html, $template);

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'Cache-Control' => 'no-store, private',
                'X-Content-Type-Options' => 'nosniff',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        $review = $this->getOrCreateReview($app);
        $cardData = $this->extractCardData($app);
        $validation = $this->validateDocumentData($cardData, $app);
        $appointment = $app->appointments()
            ->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->with('slot')
            ->latest('id')
            ->first();

        $html = view('employee.identity-document-preview.pdf', [
            'app' => $app,
            'review' => $review,
            'cardData' => $cardData,
            'validation' => $validation,
            'appointment' => $appointment,
            'generatedAt' => now()->setTimezone(config('operations.timezone', 'Asia/Aden')),
            'reviewer' => $request->user(),
        ])->render();

        $bytes = app(PdfRenderer::class)->render(
            $html,
            new class implements PdfTemplateInterface
            {
                public function code(): string
                {
                    return 'identity_preview_report';
                }

                public function view(): string
                {
                    return 'employee.identity-document-preview.pdf';
                }

                public function paperSize(): array|string
                {
                    return 'A4';
                }

                public function orientation(): string
                {
                    return 'P';
                }

                public function marginsMm(): array
                {
                    return ['top' => 12.0, 'right' => 12.0, 'bottom' => 12.0, 'left' => 12.0];
                }

                public function requiredFields(): array
                {
                    return [];
                }

                public function watermark(): string
                {
                    return 'معاينة غير رسمية — للتدقيق الإداري فقط';
                }
            }
        );

        $filename = 'document-preview-'.$app->reference.'.pdf';

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Authorize access to document preview.
     */
    protected function authorizeAccess(Request $request, CitizenServiceRequest $app): void
    {
        Gate::authorize('viewReview', $app);

        // Security check: Citizen ID parameter must match application citizen
        if ($request->has('citizen_id') && (int) $request->query('citizen_id') !== (int) $app->user_id) {
            abort(403, 'غير مصرح بفتح وثيقة مرتبطة بطلب آخر أو بمواطن آخر.');
        }

        // Must be an identity service with an identity card form, or birth certificate issuance
        abort_unless(
            (in_array($app->service_code, ['identity-first-issue', 'identity-renewal', 'identity-lost'], true) && $app->identityCardForm)
            || $app->service_code === 'birth-certificate-first-issue',
            404,
            'استمارة الوثيقة غير متوفرة لهذا الطلب.'
        );

        // Must be accepted or approved and have an appointment
        $hasAppointment = $app->appointments()
            ->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->exists();

        abort_unless(
            in_array($app->status, ['accepted', 'approved'], true) && $hasAppointment,
            403,
            'لا تتاح مراجعة الوثيقة إلا بعد اعتماد الطلب وحجز موعد الحضور للمواطن.'
        );
    }

    /**
     * Get or create the review record.
     */
    protected function getOrCreateReview(CitizenServiceRequest $app): IdentityDocumentReview
    {
        return IdentityDocumentReview::firstOrCreate(
            ['citizen_service_request_id' => $app->id],
            [
                'identity_card_form_id' => $app->identityCardForm?->id,
                'status' => IdentityDocumentReview::STATUS_PENDING_REVIEW,
            ]
        );
    }

    /**
     * Extract identity card data from citizen application and form.
     */
    protected function extractCardData(CitizenServiceRequest $app): array
    {
        if ($app->service_code === 'birth-certificate-first-issue') {
            $unified = app(DocumentDataPreparer::class)->prepareBirthCertificatePreviewFromRequest($app);

            return [
                'has_photo' => false,
                'photo_url' => null,
                'photo_data_uri' => null,
                'national_id' => $app->citizen?->national_id,
                'is_first_issue' => true,
                'is_temporary_id' => false,
                'national_id_note' => null,
                'first_name' => $unified['child_name'] ?? '',
                'father_name' => $unified['father_name'] ?? '',
                'grandfather_name' => '',
                'surname' => '',
                'full_name_ar' => $unified['child_name'] ?? '',
                'birth_date_gregorian' => $unified['birth_date'] ?? null,
                'birth_date_hijri' => null,
                'birth_place' => $unified['birth_place'] ?? null,
                'birth_country' => 'الجمهورية اليمنية',
                'nationality' => 'يمنية',
                'blood_group' => null,
                'blood_verification' => ['has_lab_test' => false, 'state' => 'not_required', 'label' => ''],
                'gender' => $unified['child_gender'] ?? null,
                'marital_status' => null,
                'mother_name' => $unified['mother_name'] ?? null,
                'occupation' => null,
                'education' => null,
                'address' => null,
                'issue_date' => $unified['issue_date'] ?? now()->format('Y-m-d'),
                'expiry_date' => null,
                'raw_form_data' => is_array($app->request_data) ? $app->request_data : [],
            ];
        }

        $form = $app->identityCardForm;
        $formData = $form->data ?? [];
        $citizen = $app->citizen;

        $unified = app(DocumentDataPreparer::class)->prepareIdentityPreviewFromRequest($app);
        $hasPhoto = filled($unified['photo_data_uri'] ?? null);
        $photoUrl = $hasPhoto ? route('citizen.identity-card.photo', $form) : null;
        $photoDataUri = $unified['photo_data_uri'] ?? null;

        // National ID (For first issue without prior national ID, user requested using application reference)
        $nationalId = $citizen?->national_id
            ?? $formData['national_id']
            ?? $app->request_data['national_id']
            ?? null;

        $isFirstIssue = $app->service_code === 'identity-first-issue';
        $isTemporaryId = false;
        if (empty($nationalId) && $isFirstIssue) {
            $nationalId = $app->reference;
            $isTemporaryId = true;
        }

        // Names
        $firstName = $formData['first_name'] ?? null;
        $fatherName = $formData['father_name'] ?? null;
        $grandfatherName = $formData['grandfather_name'] ?? null;
        $surname = $formData['surname'] ?? null;

        $fullNameAr = trim(implode(' ', array_filter([$firstName, $fatherName, $grandfatherName, $surname])));
        if (empty($fullNameAr) && $citizen) {
            $fullNameAr = $citizen->name;
        }

        // Birth Info
        $birthDateGregorian = $formData['birth_gregorian'] ?? null;
        $birthDateHijri = $formData['birth_hijri'] ?? null;
        $birthPlace = $formData['birth_place'] ?? null;
        $birthGovernorate = $formData['birth_governorate'] ?? null;
        $birthDistrict = $formData['birth_district'] ?? null;
        $birthVillage = $formData['birth_village'] ?? null;
        $birthCountry = $formData['birth_country'] ?? 'الجمهورية اليمنية';
        $nationality = $formData['nationality'] ?? 'يمنية';

        $fullBirthPlace = trim(implode(' - ', array_filter([$birthPlace, $birthDistrict, $birthGovernorate])));

        // Blood Group & Lab Verification
        $bloodGroup = $formData['blood_group'] ?? null;
        $labEvidence = $form->visitEvidence()->where('kind', 'blood_result')->latest('id')->first();
        $detectedLabBlood = null;
        if ($labEvidence && filled($labEvidence->reason)) {
            if (preg_match('/(A\+|A\-|B\+|B\-|AB\+|AB\-|O\+|O\-)/', $labEvidence->reason, $matches)) {
                $detectedLabBlood = $matches[1];
            }
        }

        $bloodVerification = [
            'has_lab_test' => $labEvidence !== null,
            'lab_status' => $labEvidence?->status,
            'form_blood_group' => $bloodGroup,
            'lab_blood_group' => $detectedLabBlood,
            'state' => match (true) {
                ! $labEvidence => 'pending_attendance',
                $detectedLabBlood && $detectedLabBlood === $bloodGroup => 'matched',
                $detectedLabBlood && $detectedLabBlood !== $bloodGroup => 'mismatched',
                default => 'verified',
            },
            'label' => match (true) {
                ! $labEvidence => 'بانتظار إجراء فحص الدم المخبري في المركز عند الحضور',
                $detectedLabBlood && $detectedLabBlood === $bloodGroup => 'فصيلة الدم متطابقة مع فحص المركز المخبري ('.$bloodGroup.')',
                $detectedLabBlood && $detectedLabBlood !== $bloodGroup => 'تنبيه تعارض: فصيلة الاستمارة ('.$bloodGroup.') تختلف عن نتيجة فحص المركز ('.$detectedLabBlood.')',
                default => 'تم تسجيل فحص الدم الإداري',
            },
        ];

        // Gender & Marital Status
        $sexRaw = $formData['sex'] ?? null;
        $gender = match ($sexRaw) {
            'male' => 'ذكر',
            'female' => 'أنثى',
            default => $sexRaw,
        };
        $maritalStatus = $formData['marital_status'] ?? null;

        // Mother's name if available
        $motherName = null;
        if (! empty($formData['mother_first_name'])) {
            $motherName = trim(implode(' ', array_filter([
                $formData['mother_first_name'] ?? null,
                $formData['mother_father_name'] ?? null,
                $formData['mother_family_name'] ?? null,
            ])));
        }

        // Occupation & Education
        $occupation = $formData['occupation'] ?? null;
        $education = $formData['education'] ?? null;

        // Residence
        $residenceGovernorate = $formData['residence_governorate'] ?? null;
        $residenceDistrict = $formData['residence_district'] ?? null;
        $neighborhood = $formData['neighborhood'] ?? null;
        $street = $formData['street'] ?? null;
        $fullAddress = trim(implode(' - ', array_filter([$residenceGovernorate, $residenceDistrict, $neighborhood, $street])));

        // Card dates
        $appointment = $app->appointments()
            ->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->with('slot')
            ->latest('id')
            ->first();

        $issueDateCarbon = $appointment?->slot?->starts_at ? Carbon::parse($appointment->slot->starts_at) : now();
        $issueDate = $issueDateCarbon->format('Y-m-d');
        $expiryDate = $issueDateCarbon->copy()->addYears(10)->format('Y-m-d');

        return [
            'has_photo' => $hasPhoto,
            'photo_url' => $photoUrl,
            'photo_data_uri' => $photoDataUri,
            'national_id' => $nationalId,
            'is_first_issue' => $isFirstIssue,
            'is_temporary_id' => $isTemporaryId,
            'national_id_note' => $isTemporaryId ? '(رقم الطلب - مؤقت حتى الطباعة النهائية)' : null,
            'first_name' => $firstName,
            'father_name' => $fatherName,
            'grandfather_name' => $grandfatherName,
            'surname' => $surname,
            'full_name_ar' => $fullNameAr,
            'birth_date_gregorian' => $birthDateGregorian,
            'birth_date_hijri' => $birthDateHijri,
            'birth_place' => $fullBirthPlace ?: $birthPlace,
            'birth_country' => $birthCountry,
            'nationality' => $nationality,
            'blood_group' => $bloodGroup,
            'blood_verification' => $bloodVerification,
            'gender' => $gender,
            'marital_status' => $maritalStatus,
            'mother_name' => $motherName,
            'occupation' => $occupation,
            'education' => $education,
            'address' => $fullAddress,
            'issue_date' => $issueDate,
            'expiry_date' => $expiryDate,
            'raw_form_data' => $formData,
        ];
    }

    /**
     * Validate completeness and accuracy of document data.
     */
    protected function validateDocumentData(array $cardData, CitizenServiceRequest $app): array
    {
        $deficiencies = [];

        // 1. Photo
        if (! $cardData['has_photo']) {
            $deficiencies[] = [
                'field' => 'photo',
                'label' => 'الصورة الشخصية',
                'reason' => 'الصورة الشخصية للمواطن غير متوفرة أو لم يتم تحميلها بشكل صحيح.',
                'severity' => 'critical',
            ];
        }

        // 2. Full Name
        if (empty($cardData['first_name']) || empty($cardData['father_name']) || empty($cardData['grandfather_name']) || empty($cardData['surname'])) {
            $deficiencies[] = [
                'field' => 'full_name',
                'label' => 'الاسم الكامل (الرباعي)',
                'reason' => 'حقول الاسم الرباعي غير مكتملة في الاستمارة (الاسم الأول، الأب، الجد، اللقب).',
                'severity' => 'critical',
            ];
        }

        // 3. Birth Date
        if (empty($cardData['birth_date_gregorian'])) {
            $deficiencies[] = [
                'field' => 'birth_date',
                'label' => 'تاريخ الميلاد',
                'reason' => 'تاريخ الميلاد الميلادي غير مسجل في الطلب.',
                'severity' => 'critical',
            ];
        }

        // 4. Birth Place
        if (empty($cardData['birth_place'])) {
            $deficiencies[] = [
                'field' => 'birth_place',
                'label' => 'مكان الميلاد',
                'reason' => 'مكان الميلاد (المحافظة أو المديرية) غير مسجل في بيانات الطلب.',
                'severity' => 'critical',
            ];
        }

        // 5. Blood Group (not required for lost-card replacement; already recorded on first issue)
        if ($app->service_code !== 'identity-lost' && empty($cardData['blood_group'])) {
            $deficiencies[] = [
                'field' => 'blood_group',
                'label' => 'فصيلة الدم',
                'reason' => 'فصيلة الدم غير محددة في بيانات الاستمارة.',
                'severity' => 'warning',
            ];
        }

        // 6. National ID (Strict on renewal, explanatory on first-issue)
        if (! $cardData['is_first_issue'] && empty($cardData['national_id'])) {
            $deficiencies[] = [
                'field' => 'national_id',
                'label' => 'الرقم الوطني',
                'reason' => 'الرقم الوطني غير مسجل في طلب تجديد البطاقة الشخصية.',
                'severity' => 'critical',
            ];
        }

        // 7. Blood Group Lab Match Check (not required for lost-card replacement)
        if ($app->service_code !== 'identity-lost' && ($cardData['blood_verification']['state'] ?? null) === 'mismatched') {
            $deficiencies[] = [
                'field' => 'blood_group_mismatch',
                'label' => 'مطابقة فصيلة الدم مع فحص المركز',
                'reason' => $cardData['blood_verification']['label'],
                'severity' => 'warning',
            ];
        }

        $criticalCount = count(array_filter($deficiencies, fn ($d) => $d['severity'] === 'critical'));
        $isComplete = $criticalCount === 0;

        $completenessState = match (true) {
            $isComplete && empty($deficiencies) => 'complete', // مكتملة
            $criticalCount > 0 => 'missing_data', // بيانات ناقصة
            default => 'needs_correction', // تحتاج تصحيح/مراجعة
        };

        return [
            'is_complete' => $isComplete,
            'completeness_state' => $completenessState,
            'completeness_label' => match ($completenessState) {
                'complete' => 'البيانات مكتملة',
                'missing_data' => 'توجد بيانات ناقصة',
                'needs_correction' => 'تحتاج البيانات إلى تصحيح',
            },
            'deficiencies' => $deficiencies,
        ];
    }
}
