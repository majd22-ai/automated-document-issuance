<?php

namespace App\Services\Pdf;

use App\Models\BirthCertificate;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\PassportApplication;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Registration\MockCivilSystems;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class DocumentDataPreparer
{
    public function prepare(CitizenDocument $document, ?BirthCertificate $certificate = null): array
    {
        $document->loadMissing([
            'citizen',
            'service',
            'delivery',
            'birthCertificate',
            'application.identityCardForm.photo',
            'application.passportApplication.office',
            'application.passportApplication.currentAttachments.attachment',
            'application.appointments.slot',
        ]);

        $typeCode = (string) $document->document_type_code;
        $holder = is_array($document->holder_snapshot) ? $document->holder_snapshot : [];
        $citizen = $document->citizen;
        $app = $document->application;

        $base = [
            'document_type' => $document->document_type ?: (GovernmentService::DOCUMENT_TYPES[$typeCode] ?? 'وثيقة منصة'),
            'document_type_code' => $typeCode,
            'document_number' => $document->document_number,
            'issued_at' => $document->issued_at?->format('Y/m/d') ?? now()->format('Y/m/d'),
            'expires_at' => $document->expires_at?->format('Y/m/d'),
            'status_label' => $document->validityLabel(),
            'verification_url' => $document->verification_token
                ? route('documents.verify', ['token' => $document->verification_token])
                : null,
            'notice' => 'نموذج تجريبي صادر عن منصة محاكاة تعليمية — غير صالح للاستخدام الرسمي',
            'copy_code' => 'SIM-V'.max(1, (int) $document->copies()->where('format', 'pdf')->count() + 1),
            'is_replacement' => (bool) ($holder['replacement'] ?? false),
            'is_renewal' => $app?->service_code === 'identity-renewal' || DocumentRenewal::applies($app ?? new CitizenServiceRequest),
            'photo_data_uri' => null,
            'qr_code' => null,
        ];

        $specific = match ($typeCode) {
            'identity' => $this->prepareIdentity($document, $holder),
            'birth_certificate' => $this->prepareBirthCertificate($document, $certificate ?? $document->birthCertificate, $holder),
            'passport' => $this->preparePassport($document, $holder),
            'driving_license' => $this->prepareDrivingLicense($document, $holder),
            default => [
                'holder_name' => $holder['name'] ?? $citizen?->name ?? '',
                'national_id' => $holder['national_id'] ?? $citizen?->nationalIdentity(),
                'rows' => [
                    ['label' => 'الاسم الكامل', 'value' => $holder['name'] ?? $citizen?->name ?? '—', 'ltr' => false],
                    ['label' => 'رقم الوثيقة', 'value' => $document->document_number, 'ltr' => true],
                ],
            ],
        };

        return array_merge($base, $specific);
    }

    /**
     * Prepare live pre-issuance preview data for employee identity review without creating a document record.
     */
    public function prepareIdentityPreviewFromRequest(CitizenServiceRequest $app): array
    {
        $app->loadMissing(['citizen', 'identityCardForm.photo', 'appointments.slot']);
        $form = $app->identityCardForm;
        $formData = is_array($form?->data) ? $form->data : [];
        $citizen = $app->citizen;
        $civil = $this->verifiedCivilPerson($citizen);

        $firstName = $formData['first_name'] ?? null;
        $fatherName = $formData['father_name'] ?? null;
        $grandfatherName = $formData['grandfather_name'] ?? null;
        $surname = $formData['surname'] ?? null;
        $fullName = trim(implode(' ', array_filter([$firstName, $fatherName, $grandfatherName, $surname])));
        if ($fullName === '') {
            $fullName = $formData['applicant_name'] ?? $civil?->name ?? $citizen?->name ?? '';
        }

        $nationalId = $citizen?->nationalIdentity()
            ?? $formData['national_id']
            ?? $app->request_data['national_id']
            ?? $civil?->national_id
            ?? null;

        $isFirstIssue = $app->service_code === 'identity-first-issue';
        $isTemporaryId = false;
        if (empty($nationalId) && $isFirstIssue) {
            $nationalId = $app->reference;
            $isTemporaryId = true;
        }

        $birthDateGregorian = $formData['birth_gregorian'] ?? $formData['birth_date'] ?? $civil?->birth_date ?? null;
        $birthDate = $this->formatDateDisplay($birthDateGregorian);
        $birthPlace = $this->formatBirthPlace($formData) ?: ($formData['birth_place'] ?? $civil?->birth_place ?? null);
        $previous = data_get($formData, 'previous_document_id') && $citizen
            ? $citizen->documents()->find(data_get($formData, 'previous_document_id'))
            : null;
        $bloodGroup = $this->resolveIdentityBloodGroup($form, $formData, $previous?->holder_snapshot ?? []);

        $appointment = $app->appointments
            ->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->sortByDesc('id')
            ->first();
        $issueCarbon = $appointment?->slot?->starts_at ? Carbon::parse($appointment->slot->starts_at) : now();

        $photoAttachment = $form?->photo?->intact()
            ? $form->photo
            : $form?->visitEvidence()->where('kind', 'card_photo')->with('attachment')->latest('id')->first()?->attachment;
        $photoDataUri = $photoAttachment && $photoAttachment->intact()
            ? $this->attachmentToDataUri($photoAttachment)
            : null;

        $displayIdentifier = $nationalId ?: $app->reference;

        return array_merge([
            'holder_name' => $fullName,
            'national_id' => $nationalId,
            'national_id_label' => filled($nationalId) && ! $isTemporaryId ? 'الرقم الوطني' : 'المرجع الداخلي',
            'display_identifier' => $displayIdentifier,
            'is_temporary_id' => $isTemporaryId,
            'birth_date' => $birthDate,
            'birth_place' => $birthPlace,
            'birth_place_and_date' => trim(implode(' - ', array_filter([$birthPlace, $birthDate]))),
            'blood_group' => $bloodGroup,
            'issuing_center' => $appointment?->slot?->center ?? 'مركز الإصدار الآلي الموحد (تجريبي)',
            'issued_at' => $issueCarbon->format('Y/m/d'),
            'expires_at' => $issueCarbon->copy()->addYears(10)->format('Y/m/d'),
            'document_number' => $app->reference,
            'copy_code' => 'SIM-PREVIEW',
            'notice' => 'نموذج تجريبي صادر عن منصة محاكاة تعليمية — غير صالح للاستخدام الرسمي',
            'qr_code' => null,
            'photo_data_uri' => $photoDataUri,
        ], $this->identityCardVisualAssets((string) $displayIdentifier, $app->reference));
    }

    private function prepareIdentity(CitizenDocument $document, array $holder): array
    {
        $app = $document->application;
        $form = $app?->identityCardForm;
        $formData = is_array($form?->data) ? $form->data : [];
        $citizen = $document->citizen;
        $civil = $this->verifiedCivilPerson($citizen);

        $fullName = $holder['name']
            ?? trim(implode(' ', array_filter([
                $formData['first_name'] ?? null,
                $formData['father_name'] ?? null,
                $formData['grandfather_name'] ?? null,
                $formData['surname'] ?? null,
            ])))
            ?: ($formData['applicant_name'] ?? $civil?->name ?? $citizen?->name ?? '');

        $nationalId = $holder['national_id']
            ?? $citizen?->nationalIdentity()
            ?? $formData['national_id']
            ?? $civil?->national_id
            ?? null;

        $birthDateRaw = $holder['birth_date']
            ?? $formData['birth_gregorian']
            ?? $formData['birth_date']
            ?? $civil?->birth_date
            ?? null;
        $birthDate = $this->formatDateDisplay($birthDateRaw);

        $birthPlace = $holder['birth_place']
            ?? ($this->formatBirthPlace($formData) ?: $civil?->birth_place)
            ?? null;

        $bloodGroup = $this->resolveIdentityBloodGroup($form, $formData, $holder);
        $photoDataUri = $this->resolvePhotoDataUri($document, $holder, $form?->photo);

        $appointmentCenter = $app?->appointments
            ?->whereIn('status', ['booked', 'confirmed', 'completed'])
            ->sortByDesc('id')
            ->first()?->slot?->center;

        $issuingCenter = $holder['issuing_center']
            ?? $document->delivery?->center
            ?? $appointmentCenter
            ?? 'مركز الإصدار الآلي الموحد (تجريبي)';

        if ($app && IdentityJourney::applies($app)) {
            $missing = [];
            if (! filled($fullName)) {
                $missing['full_name'] = 'الاسم الكامل مفقود؛ لا يمكن توليد بطاقة الهوية.';
            }
            if (! filled($birthDate)) {
                $missing['birth_date'] = 'تاريخ الميلاد مفقود؛ لا يمكن توليد بطاقة الهوية.';
            }
            if (! filled($birthPlace)) {
                $missing['birth_place'] = 'مكان الميلاد مفقود؛ لا يمكن توليد بطاقة الهوية.';
            }
            if (! filled($photoDataUri)) {
                $missing['photo'] = 'الصورة الشخصية المعتمدة غير متاحة؛ لا يمكن توليد بطاقة الهوية.';
            }
            if ($app->service_code === 'identity-renewal' && ! filled($nationalId)) {
                $missing['national_id'] = 'الرقم الوطني مفقود في طلب التجديد.';
            }
            if ($missing !== []) {
                throw ValidationException::withMessages($missing);
            }
        }

        $displayIdentifier = $nationalId ?: $document->document_number;

        return array_merge([
            'holder_name' => $fullName,
            'national_id' => $nationalId,
            'national_id_label' => filled($nationalId) ? 'الرقم الوطني' : 'المرجع الداخلي',
            'display_identifier' => $displayIdentifier,
            'birth_date' => $birthDate,
            'birth_place' => $birthPlace,
            'birth_place_and_date' => trim(implode(' - ', array_filter([$birthPlace, $birthDate]))),
            'blood_group' => $bloodGroup,
            'issuing_center' => $issuingCenter,
            'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع الأحوال المدنية (تجريبي)',
            'photo_data_uri' => $photoDataUri,
        ], $this->identityCardVisualAssets((string) $displayIdentifier, (string) $document->document_number));
    }

    private function prepareBirthCertificate(CitizenDocument $document, ?BirthCertificate $certificate, array $holder): array
    {
        $raw = is_array($certificate?->certificate_data)
            ? $certificate->certificate_data
            : (is_array($document->application?->request_data) ? $document->application->request_data : $holder);

        $childName = $raw['child_name'] ?? $holder['name'] ?? '';
        $birthDate = $this->formatDateDisplay($raw['birth_date'] ?? null);
        $birthRecordDate = $this->formatDateDisplay($raw['birth_record_date'] ?? null);

        return [
            'holder_name' => $childName,
            'certificate_number' => $certificate?->certificate_number ?? $document->document_number,
            'child_name' => $childName,
            'child_gender' => $raw['child_gender'] ?? null,
            'birth_date' => $birthDate,
            'birth_place' => $raw['birth_place'] ?? null,
            'father_name' => $raw['father_name'] ?? null,
            'father_national_id' => $raw['father_national_id'] ?? null,
            'mother_name' => $raw['mother_name'] ?? null,
            'mother_national_id' => $raw['mother_national_id'] ?? null,
            'birth_record_number' => $raw['birth_record_number'] ?? null,
            'hospital_name' => $raw['hospital_name'] ?? null,
            'birth_record_date' => $birthRecordDate,
            'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع الأحوال المدنية (تجريبي)',
        ];
    }

    /**
     * Prepare birth-certificate preview data directly from a service request (before issuance).
     */
    public function prepareBirthCertificatePreviewFromRequest(CitizenServiceRequest $app): array
    {
        $raw = is_array($app->request_data) ? $app->request_data : [];
        $childName = $raw['child_name'] ?? $app->citizen?->name ?? '';
        $birthDate = $this->formatDateDisplay($raw['birth_date'] ?? null);
        $birthRecordDate = $this->formatDateDisplay($raw['birth_record_date'] ?? null);

        return [
            'document_title' => 'شهادة ميلاد (معاينة)',
            'document_number' => $app->reference,
            'issue_date' => now()->format('Y-m-d'),
            'expiry_date' => null,
            'status_label' => 'معاينة غير رسمية',
            'qr_code' => null,
            'verification_url' => null,
            'is_preview' => true,
            'holder_name' => $childName,
            'certificate_number' => $app->reference,
            'child_name' => $childName,
            'child_gender' => $raw['child_gender'] ?? null,
            'birth_date' => $birthDate,
            'birth_place' => $raw['birth_place'] ?? null,
            'father_name' => $raw['father_name'] ?? null,
            'father_national_id' => $raw['father_national_id'] ?? null,
            'mother_name' => $raw['mother_name'] ?? null,
            'mother_national_id' => $raw['mother_national_id'] ?? null,
            'birth_record_number' => $raw['birth_record_number'] ?? null,
            'hospital_name' => $raw['hospital_name'] ?? null,
            'birth_record_date' => $birthRecordDate,
            'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع الأحوال المدنية (تجريبي)',
        ];
    }

    private function preparePassport(CitizenDocument $document, array $holder): array
    {
        $app = $document->application;
        $passportApp = $app?->passportApplication;
        $snapshot = is_array($passportApp?->holder_civil_snapshot) ? $passportApp->holder_civil_snapshot : $holder;
        $citizen = $document->citizen;

        $holderName = $snapshot['name'] ?? $passportApp?->holderName() ?? $holder['name'] ?? $citizen?->name ?? '';
        $nationalId = $snapshot['national_id'] ?? $holder['national_id'] ?? $citizen?->nationalIdentity();
        $birthDate = $this->formatDateDisplay($snapshot['birth_date'] ?? $holder['birth_date'] ?? null);
        $birthPlace = $snapshot['birth_place'] ?? $holder['birth_place'] ?? null;
        $gender = $snapshot['gender'] ?? $holder['gender'] ?? null;
        $nationality = $snapshot['nationality'] ?? $holder['nationality'] ?? $citizen?->nationality ?? 'يمني';
        $officeName = $passportApp?->office?->name ?? $document->delivery?->center ?? 'مكتب الجوازات (بيئة محاكاة)';

        $passportPhotoAttachment = $passportApp?->currentAttachments
            ?->firstWhere('document_kind', 'personal_photo')?->attachment;
        $photoDataUri = $this->resolvePhotoDataUri($document, $holder, $passportPhotoAttachment);

        if ($passportApp instanceof PassportApplication) {
            $missing = [];
            if (! filled($holderName)) {
                $missing['holder_name'] = 'اسم صاحب الجواز مفقود.';
            }
            if (! filled($birthDate)) {
                $missing['birth_date'] = 'تاريخ الميلاد مفقود في سجل الجواز.';
            }
            if (! filled($birthPlace)) {
                $missing['birth_place'] = 'مكان الميلاد مفقود في سجل الجواز.';
            }
            if ($missing !== []) {
                throw ValidationException::withMessages($missing);
            }
        }

        $barcodeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $document->document_number);
        $barcodeCode = $barcodeCode !== '' ? $barcodeCode : ('PASS-'.$document->id);

        return [
            'holder_name' => $holderName,
            'national_id' => $nationalId,
            'birth_date' => $birthDate,
            'birth_place' => $birthPlace,
            'gender' => $gender,
            'nationality' => $nationality,
            'office_name' => $officeName,
            'application_number' => $passportApp?->application_number ?? $app?->reference,
            'barcode_code' => $barcodeCode,
            'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع الجوازات (تجريبي)',
            'photo_data_uri' => $photoDataUri,
        ];
    }

    private function prepareDrivingLicense(CitizenDocument $document, array $holder): array
    {
        $app = $document->application;
        $reqData = is_array($app?->request_data) ? $app->request_data : [];
        $citizen = $document->citizen;
        $civil = $this->verifiedCivilPerson($citizen);
        if (! $civil && $citizen?->mock_person_id) {
            $civil = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
        }
        $licenseApp = isset($holder['license_application_id'])
            ? \App\Models\LicenseApplication::find($holder['license_application_id'])
            : null;
        $extra = is_array($licenseApp?->extra_data) ? $licenseApp->extra_data : [];

        $holderName = $holder['name'] ?? $civil?->name ?? $citizen?->name ?? '';
        $holderNameEn = $holder['name_en'] ?? $extra['name_en'] ?? $reqData['name_en'] ?? null;
        $nationalId = $holder['national_id'] ?? $citizen?->nationalIdentity() ?? $civil?->national_id;
        $licenseClass = $holder['license_class'] ?? $licenseApp?->license_class ?? $reqData['license_class'] ?? null;
        $birthDate = $this->formatDateDisplay($holder['birth_date'] ?? $reqData['birth_date'] ?? $civil?->birth_date ?? null);
        $nationality = $holder['nationality'] ?? $reqData['nationality'] ?? $citizen?->nationality ?? $civil?->nationality ?? 'يمني';
        $nationalityEn = match (trim((string) $nationality)) {
            'يمني', 'يمنية' => 'Yemeni',
            'سعودي', 'سعودية' => 'Saudi',
            'مصري', 'مصرية' => 'Egyptian',
            default => '',
        };
        $bloodGroup = $holder['blood_group'] ?? $extra['blood_type'] ?? $reqData['blood_group'] ?? $reqData['blood_type'] ?? null;

        $fallbackPhoto = $app?->attachments()
            ->where('review_status', 'approved')
            ->whereIn('mime_type', ['image/png', 'image/jpeg'])
            ->where(function ($query) {
                $query->where('kind', 'photo')
                    ->orWhereIn('document_code', ['photo', 'personal_photo', 'card_photo', 'renewal_photo']);
            })
            ->latest('id')
            ->first();
        $photoDataUri = $this->resolvePhotoDataUri($document, $holder, $fallbackPhoto)
            ?? $this->resolveCivilRegistryPhotoDataUri($civil);

        if ($app?->service_code === 'license-first-issue' && $reqData !== [] && ! filled($licenseClass)) {
            throw ValidationException::withMessages([
                'license_class' => 'فئة رخصة القيادة غير محددة؛ لا يمكن توليد وثيقة الرخصة.',
            ]);
        }

        $barcodeCode = preg_replace('/[^A-Za-z0-9\-]/', '', (string) $document->document_number);
        $barcodeCode = $barcodeCode !== '' ? $barcodeCode : ('DL-'.$document->id);
        $technicalRef = filled($holder['medical_exam_id'] ?? null)
            ? 'MED-'.$holder['medical_exam_id']
            : ('SIM-'.$document->id);

        $firstIssuedRaw = CitizenDocument::where('user_id', $document->user_id)
            ->where('document_type_code', 'driving_license')
            ->whereNotNull('issued_at')
            ->min('issued_at');
        $firstIssuedAt = $firstIssuedRaw
            ? $this->formatDateDisplay((string) $firstIssuedRaw)
            : ($document->issued_at?->format('Y/m/d') ?? now()->format('Y/m/d'));

        $classDescriptions = [
            'خصوصي' => 'قيادة السيارات الخصوصية التي لا يزيد عدد ركابها عن عشرة ركاب.',
            'دراجة نارية' => 'قيادة الدراجات النارية بجميع أنواعها المصرّح بها.',
            'أجرة' => 'قيادة سيارات الأجرة العمومية لنقل الركاب ضمن المسارات المصرح بها.',
            'نقل خفيف' => 'قيادة مركبات النقل الخفيف التي لا تتجاوز حمولتها الحد المقرر.',
            'نقل ثقيل' => 'قيادة الشاحنات ومركبات النقل الثقيل وفق الأوزان المصرح بها.',
            'حافلة' => 'قيادة الحافلات ومركبات النقل الجماعي للركاب.',
        ];
        $classDescription = $classDescriptions[(string) $licenseClass]
            ?? 'قيادة المركبات المصرّح بها ضمن الفئة المحددة في هذه الرخصة التجريبية.';

        return [
            'holder_name' => $holderName,
            'holder_name_en' => $holderNameEn ? strtoupper(trim((string) $holderNameEn)) : null,
            'national_id' => $nationalId,
            'license_class' => $licenseClass,
            'license_class_description' => $classDescription,
            'birth_date' => $birthDate,
            'nationality' => $nationality,
            'nationality_en' => $nationalityEn,
            'blood_group' => $bloodGroup,
            'first_issued_at' => $firstIssuedAt,
            'barcode_code' => $barcodeCode,
            'technical_ref' => $technicalRef,
            'issuing_authority' => 'منصة الإصدار الآلي الموحد — قطاع المرور (تجريبي)',
            'issuing_center' => $holder['issuing_center'] ?? $document->delivery?->center ?? 'مركز الإصدار الآلي التجريبي',
            'photo_data_uri' => $photoDataUri,
            'notice' => 'نموذج أكاديمي تجريبي – غير صالح للاستخدام الرسمي',
        ];
    }

    private function resolveCivilRegistryPhotoDataUri(?object $civil): ?string
    {
        if (! $civil) {
            return null;
        }
        $disk = Storage::disk('attachments');
        $candidates = [];
        $key = $civil->fixture_key ?? '';
        if (is_string($key) && preg_match('/\A[a-z0-9-]+\z/', $key)) {
            $candidates[] = 'mock-registry/portraits/'.$key.'.jpg';
            $candidates[] = 'mock-registry/portraits/'.$key.'.png';
        }
        if (is_string($civil->reference_photo ?? null) && trim($civil->reference_photo) !== '') {
            $candidates[] = trim($civil->reference_photo);
        }

        foreach (array_unique($candidates) as $path) {
            if (! str_starts_with($path, 'mock-registry/') || str_contains($path, '..') || ! $disk->exists($path)) {
                continue;
            }
            $bytes = $disk->get($path);
            if (! is_string($bytes) || $bytes === '') {
                continue;
            }
            $info = @getimagesizefromstring($bytes);
            $mime = $info['mime'] ?? null;
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/gif'], true)) {
                continue;
            }

            return 'data:'.$mime.';base64,'.base64_encode($bytes);
        }

        return null;
    }

    private function resolveIdentityBloodGroup($form, array $formData, array $holder): ?string
    {
        if (filled($holder['blood_group'] ?? null)) {
            return (string) $holder['blood_group'];
        }

        if ($form) {
            $lab = $form->visitEvidence()->where('kind', 'blood_result')->latest('id')->first();
            if ($lab && filled($lab->reason) && preg_match('/(AB\+|AB\-|A\+|A\-|B\+|B\-|O\+|O\-)/', $lab->reason, $matches)) {
                return $matches[1];
            }
        }

        return filled($formData['blood_group'] ?? null) ? (string) $formData['blood_group'] : null;
    }

    private function resolvePhotoDataUri(CitizenDocument $document, array $holder, ?CitizenAttachment $fallback = null): ?string
    {
        $snapshot = $holder['identity_card_photo'] ?? null;
        if (is_array($snapshot) && isset($snapshot['attachment_id'], $snapshot['sha256'])) {
            $photo = CitizenAttachment::find($snapshot['attachment_id']);
            if ($photo && $photo->user_id === $document->user_id
                && in_array($photo->mime_type, ['image/png', 'image/jpeg'], true)
                && hash_equals((string) $snapshot['sha256'], (string) $photo->sha256)
                && $photo->intact()) {
                return $this->attachmentToDataUri($photo);
            }
        }

        if ($fallback && $fallback->user_id === $document->user_id
            && in_array($fallback->mime_type, ['image/png', 'image/jpeg'], true)
            && $fallback->intact()) {
            return $this->attachmentToDataUri($fallback);
        }

        return null;
    }

    private function attachmentToDataUri(CitizenAttachment $photo): ?string
    {
        $bytes = Storage::disk('attachments')->get($photo->storage_path);
        if (! is_string($bytes) || $bytes === '') {
            return null;
        }

        return 'data:'.$photo->mime_type.';base64,'.base64_encode($bytes);
    }

    private function verifiedCivilPerson($citizen): ?object
    {
        if (! $citizen || ! $citizen->mock_person_id || ! MockCivilSystems::enabled()) {
            return null;
        }
        $person = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();

        return $person && $citizen->matchesSimulationRecord($person) ? $person : null;
    }

    private function formatBirthPlace(array $formData): string
    {
        $parts = array_unique(array_filter([
            $formData['birth_governorate'] ?? null,
            $formData['birth_district'] ?? null,
            $formData['birth_place'] ?? null,
        ], fn ($value) => is_string($value) && trim($value) !== ''));

        return implode(' - ', $parts);
    }

    private function formatDateDisplay(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }
        try {
            return Carbon::parse($value)->format('Y/m/d');
        } catch (\Throwable) {
            return trim($value);
        }
    }

    private function identityCardVisualAssets(string $displayIdentifier, string $documentNumber): array
    {
        $frontBarcode = preg_replace('/[^A-Za-z0-9\-]/', '', $displayIdentifier);
        if ($frontBarcode === '') {
            $frontBarcode = 'SIM-ID';
        }
        $backCode = strtoupper(substr(hash('sha256', $displayIdentifier ?: $documentNumber), 0, 6));

        return [
            'front_barcode' => $frontBarcode,
            'back_code' => $backCode,
            'card_series' => '7/A',
            'emblem_uri' => $this->identityCardEmblemDataUri(false),
            'emblem_faded_uri' => $this->identityCardEmblemDataUri(true),
            'back_barcode_uri' => $this->pdf417StyleBarcodeDataUri($displayIdentifier.'|'.$documentNumber),
        ];
    }

    private function identityCardEmblemDataUri(bool $faded): ?string
    {
        static $cache = [];
        $key = $faded ? 'eagle_faded' : 'eagle_normal';
        if (array_key_exists($key, $cache)) {
            return $cache[$key];
        }
        $path = public_path('assets/images/banner/yemen-eagle.png');
        if (! is_file($path) || ! function_exists('imagecreatefrompng')) {
            return $cache[$key] = null;
        }
        $src = @imagecreatefrompng($path);
        if (! $src) {
            return $cache[$key] = null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $dstW = 220;
        $dstH = max(1, (int) round($dstW * ($h / max(1, $w))));
        $dst = imagecreatetruecolor($dstW, $dstH);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $dstW, $dstH, $w, $h);
        imagedestroy($src);

        if ($faded) {
            for ($y = 0; $y < $dstH; $y++) {
                for ($x = 0; $x < $dstW; $x++) {
                    $rgba = imagecolorat($dst, $x, $y);
                    $alpha = ($rgba >> 24) & 0x7F;
                    if ($alpha >= 120) {
                        continue;
                    }
                    $r = ($rgba >> 16) & 0xFF;
                    $g = ($rgba >> 8) & 0xFF;
                    $b = $rgba & 0xFF;
                    $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;
                    // Preserve outlines and feather detail in a warm bronze-copper tint on the light-blue back band.
                    $tintR = (int) round(130 + $lum * 85);
                    $tintG = (int) round(82 + $lum * 95);
                    $tintB = (int) round(64 + $lum * 95);
                    $newAlpha = $lum > 0.92
                        ? min(127, (int) round(108 + ($alpha * 0.15)))
                        : min(127, (int) round(22 + $lum * 38 + ($alpha * 0.45)));
                    $col = imagecolorallocatealpha($dst, $tintR, $tintG, $tintB, $newAlpha);
                    imagesetpixel($dst, $x, $y, $col);
                }
            }
        }

        ob_start();
        imagepng($dst);
        $bytes = ob_get_clean();
        imagedestroy($dst);

        return $cache[$key] = ($bytes ? 'data:image/png;base64,'.base64_encode($bytes) : null);
    }

    private function pdf417StyleBarcodeDataUri(string $payload): string
    {
        if (! function_exists('imagecreatetruecolor')) {
            return '';
        }
        $rows = 22;
        $dataCols = 64;
        $guardWidth = 10;
        $cellW = 3;
        $cellH = 4;
        $totalW = ($guardWidth * 2 + $dataCols) * $cellW;
        $totalH = $rows * $cellH;

        $img = imagecreatetruecolor($totalW, $totalH);
        $white = imagecolorallocate($img, 255, 255, 255);
        $black = imagecolorallocate($img, 12, 22, 36);
        imagefill($img, 0, 0, $white);

        // Classic PDF417 start & stop vertical guard bars: [8,1,1,1,1,1,1,3] mirrored
        $startPattern = [1, 1, 1, 1, 0, 1, 0, 1, 0, 1];
        $stopPattern = [1, 0, 1, 0, 1, 0, 1, 1, 1, 1];

        for ($r = 0; $r < $rows; $r++) {
            $y1 = $r * $cellH;
            $y2 = $y1 + $cellH - 1;
            foreach ($startPattern as $c => $on) {
                if ($on) {
                    imagefilledrectangle($img, $c * $cellW, $y1, ($c + 1) * $cellW - 1, $y2, $black);
                }
            }
            $rowHash = hash('sha256', $payload.':'.$r, true).hash('sha256', $r.':'.$payload, true);
            $colOffset = $guardWidth;
            for ($c = 0; $c < $dataCols; $c++) {
                $byte = ord($rowHash[(int) floor($c / 8) % strlen($rowHash)]);
                $bit = ($byte >> ($c % 8)) & 1;
                if ($bit) {
                    $x1 = ($colOffset + $c) * $cellW;
                    imagefilledrectangle($img, $x1, $y1, $x1 + $cellW - 1, $y2, $black);
                }
            }
            $stopOffset = $guardWidth + $dataCols;
            foreach ($stopPattern as $c => $on) {
                if ($on) {
                    $x1 = ($stopOffset + $c) * $cellW;
                    imagefilledrectangle($img, $x1, $y1, $x1 + $cellW - 1, $y2, $black);
                }
            }
        }

        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();
        imagedestroy($img);

        return $bytes ? 'data:image/png;base64,'.base64_encode($bytes) : '';
    }
}
