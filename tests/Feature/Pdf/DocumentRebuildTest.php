<?php

namespace Tests\Feature\Pdf;

use App\Enums\DocumentVerificationState;
use App\Enums\ServiceRequestStatus;
use App\Models\AppointmentSlot;
use App\Models\BirthCertificate;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DocumentCopy;
use App\Models\DrivingLicenseTestAttempt;
use App\Models\GovernmentService;
use App\Models\IdentityAdministrativeDecision;
use App\Models\IdentityCardAttestation;
use App\Models\IdentityCardForm;
use App\Models\IdentityDocumentReview;
use App\Models\IdentityFingerprintOperation;
use App\Models\IdentityVisitEvidence;
use App\Models\MedicalExamination;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\FingerprintService;
use App\Services\Issuance\IssueDocuments;
use App\Services\Issuance\ManageDocuments;
use App\Services\Pdf\QrCodeService;
use App\Services\Pdf\VerificationService;
use App\Services\Review\ReviewSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DocumentRebuildTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        Storage::fake('attachments');
        $this->app['env'] = 'local';
        config([
            'postal_network.enabled' => true,
            'identity_card.fingerprint.simulation_enabled' => true,
            'identity_card.simulation_enabled' => true,
        ]);
    }

    public function test_identity_card_first_issue_generates_two_page_cr80_pdf_with_citizen_data_and_photo(): void
    {
        $citizen = $this->citizen('مُحَمَّد عَبْدُ الرَّحْمَنِ المُطَرِيّ الطَّوِيل الِاسْم');
        $employee = $this->employee();
        $service = $this->configureService('identity-first-issue', 'identity', 'issue', $employee);

        $photoPath = 'citizen-files/'.Str::uuid().'.png';
        $photoBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAoAAAAKCAIAAAACUFjqAAAADklEQVR42mNk+M9QzwAEjDAGNY4AAdYAAAAASUVORK5CYII=');
        Storage::disk('attachments')->put($photoPath, $photoBytes);
        $photo = (new CitizenAttachment)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'document_code' => 'card_photo',
            'document_name' => 'صورة الوجه',
            'kind' => 'photo',
            'rules_version' => $service->rules_version,
            'slot_key' => hash('sha256', $citizen->id.':'.$service->id.':photo'),
            'version_token' => (string) Str::uuid(),
            'storage_path' => $photoPath,
            'display_name' => 'photo.png',
            'mime_type' => 'image/png',
            'size' => strlen($photoBytes),
            'sha256' => hash('sha256', $photoBytes),
            'review_status' => 'approved',
            'reviewed_by' => $employee->id,
            'reviewed_at' => now(),
        ]);
        $photo->save();

        $request = $this->approvedRequest($citizen, $employee, $service);

        $form = (new IdentityCardForm)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'citizen_attachment_id' => $photo->id,
            'reference' => 'IDF-'.Str::ulid(),
            'status' => 'demo_completed',
            'journey_version' => 1,
            'current_step' => 7,
            'version' => 1,
            'revision' => 1,
            'data' => [
                'first_name' => 'مُحَمَّد',
                'father_name' => 'عَبْدُ الرَّحْمَنِ',
                'grandfather_name' => 'عَلِيّ',
                'surname' => 'المُطَرِيّ',
                'birth_gregorian' => '1994-03-18',
                'birth_governorate' => 'صنعاء',
                'birth_district' => 'بني مطر',
                'birth_place' => 'جبل النبي شعيب',
                'blood_group' => 'A+',
                'sex' => 'male',
                'nationality' => 'يمنية',
            ],
            'submitted_at' => now(),
            'arrived_at' => now(),
            'received_by' => $employee->id,
        ]);
        $form->save();

        app(\App\Services\Operations\RequestCharges::class)->ensure($request);

        (new IdentityCardAttestation)->forceFill([
            'identity_card_form_id' => $form->id,
            'authority_type' => 'workplace',
            'recipient_name' => 'جهة اختبار',
            'created_by' => $citizen->id,
            'status' => 'approved',
            'decided_by' => $employee->id,
            'decided_at' => now(),
            'form_revision' => 1,
            'security_required' => false,
            'reference' => 'ATTEST-'.Str::ulid(),
        ])->save();

        $slot = (new AppointmentSlot)->forceFill([
            'government_service_id' => $service->id,
            'center' => 'مركز 1 الأمانة',
            'starts_at' => now()->subMinute(),
            'ends_at' => now()->addHour(),
            'capacity' => 5,
            'is_active' => true,
            'created_by' => $employee->id,
        ]);
        $slot->save();
        $request->appointments()->forceCreate([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'appointment_slot_id' => $slot->id,
            'status' => 'completed',
            'active_request_key' => $request->id,
            'recorded_by' => $citizen->id,
        ]);

        $photo->forceFill(['citizen_service_request_id' => $request->id])->save();

        $bloodFile = (new CitizenAttachment)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'document_code' => 'blood_result',
            'document_name' => 'نتيجة فحص الدم',
            'kind' => 'blood_result',
            'rules_version' => $service->rules_version,
            'slot_key' => hash('sha256', $citizen->id.':'.$service->id.':blood'),
            'version_token' => (string) Str::uuid(),
            'storage_path' => $photoPath,
            'display_name' => 'blood.png',
            'mime_type' => 'image/png',
            'size' => strlen($photoBytes),
            'sha256' => hash('sha256', $photoBytes),
            'review_status' => 'approved',
            'reviewed_by' => $employee->id,
            'reviewed_at' => now(),
        ]);
        $bloodFile->save();

        (new IdentityVisitEvidence)->forceFill([
            'identity_card_form_id' => $form->id,
            'form_revision' => 1,
            'kind' => 'card_photo',
            'citizen_attachment_id' => $photo->id,
            'status' => 'approved',
            'recorded_by' => $employee->id,
            'reviewed_by' => $employee->id,
            'reviewed_at' => now(),
        ])->save();

        (new IdentityVisitEvidence)->forceFill([
            'identity_card_form_id' => $form->id,
            'form_revision' => 1,
            'kind' => 'blood_result',
            'citizen_attachment_id' => $bloodFile->id,
            'status' => 'approved',
            'reason' => 'فصيلة الدم A+',
            'recorded_by' => $employee->id,
            'reviewed_by' => $employee->id,
            'reviewed_at' => now(),
        ])->save();

        $fp = (new IdentityFingerprintOperation)->forceFill([
            'identity_card_form_id' => $form->id,
            'form_revision' => 1,
            'reference' => 'FP-'.Str::ulid(),
            'operation_token' => (string) Str::uuid(),
            'source' => 'local_simulation',
            'result' => 'success',
            'input_fingerprint' => app(FingerprintService::class)->inputFingerprint($form->fresh()),
            'success_key' => hash('sha256', $form->id.':1'),
            'recorded_by' => $employee->id,
            'executed_at' => now(),
            'evidence_reference' => 'SIM-FP-1',
        ]);
        $fp->save();

        (new IdentityAdministrativeDecision)->forceFill([
            'identity_card_form_id' => $form->id,
            'form_revision' => 1,
            'identity_fingerprint_operation_id' => $fp->id,
            'action' => 'approved',
            'expected_version' => $form->version,
            'decision_token' => (string) Str::uuid(),
            'decided_by' => $employee->id,
            'decided_at' => now(),
        ])->save();

        // If preview review is started, uncompleted review must block issuance
        $previewReview = IdentityDocumentReview::create([
            'citizen_service_request_id' => $request->id,
            'identity_card_form_id' => $form->id,
            'status' => IdentityDocumentReview::STATUS_PENDING_REVIEW,
        ]);

        try {
            app(IssueDocuments::class)->issue($employee, $request->fresh(), [
                'operation_token' => (string) Str::uuid(),
                'expected_version' => $request->review_version,
                'expected_rules_version' => $service->rules_version,
                'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
            ]);
            $this->fail('Issuance should be blocked while IdentityDocumentReview is incomplete.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('review', $e->errors());
        }

        // Complete the document preview review, then issue
        $previewReview->forceFill([
            'status' => IdentityDocumentReview::STATUS_REVIEW_COMPLETED,
            'completed_at' => now(),
        ])->save();

        $document = app(IssueDocuments::class)->issue($employee, $request->fresh(), [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $copy = $document->copies()->where('format', 'pdf')->firstOrFail();
        $pdfBytes = $copy->contents();
        $this->assertNotNull($pdfBytes);
        $this->assertStringStartsWith('%PDF-', $pdfBytes);
        $this->assertSame(1, $copy->version);
        $this->assertSame(hash('sha256', $pdfBytes), $copy->sha256);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdfBytes));
        $this->assertStringContainsString('/FontFile2', $pdfBytes);

        // Preview & download authorization and headers
        $this->get(route('citizen.documents.preview', $document->id))->assertRedirect(route('login'));
        $otherCitizen = $this->citizen('مواطن آخر');
        $this->actingAs($otherCitizen)->get(route('citizen.documents.preview', $document->id))->assertNotFound();
        $this->actingAs($otherCitizen)->get(route('citizen.documents.download', $document->id))->assertNotFound();

        $this->actingAs($citizen)->get(route('citizen.documents.preview', $document->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($citizen)->get(route('citizen.documents.download', $document->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($employee)->get(route('employee.documents.preview', $document->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // Tampering detection
        Storage::disk('documents')->put($copy->storage_path, 'corrupted');
        $this->actingAs($citizen)->get(route('citizen.documents.preview', $document->id))->assertStatus(409);
        $this->actingAs($citizen)->get(route('citizen.documents.download', $document->id))->assertStatus(409);
    }

    public function test_missing_mandatory_data_blocks_issuance_without_leaving_orphaned_records_or_files(): void
    {
        $citizen = $this->citizen('أحمد قصير');
        $employee = $this->employee();
        $service = $this->configureService('identity-first-issue', 'identity', 'issue', $employee);
        $request = $this->approvedRequest($citizen, $employee, $service);

        $form = (new IdentityCardForm)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'reference' => 'IDF-'.Str::ulid(),
            'status' => 'demo_completed',
            'journey_version' => 1,
            'current_step' => 7,
            'version' => 1,
            'revision' => 1,
            'data' => ['first_name' => 'أحمد'], // missing birth_date, birth_place, photo
            'submitted_at' => now(),
            'arrived_at' => now(),
        ]);
        $form->save();

        try {
            app(IssueDocuments::class)->issue($employee, $request->fresh(), [
                'operation_token' => (string) Str::uuid(),
                'expected_version' => $request->review_version,
                'expected_rules_version' => $service->rules_version,
                'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
            ]);
            $this->fail('Expected ValidationException when photo/birth data is missing.');
        } catch (ValidationException $e) {
            $this->assertSame(0, CitizenDocument::count());
            $this->assertSame(0, DocumentCopy::count());
            $this->assertSame([], Storage::disk('documents')->allFiles());
        }
    }

    public function test_driving_license_and_birth_certificate_issue_unified_mpdf_and_rotate_tokens(): void
    {
        // 1. Driving license (2 pages CR80)
        $citizen = $this->citizen('عمر خالد');
        $employee = $this->employee();
        $dlService = $this->configureService('license-first-issue', 'driving_license', 'issue', $employee);
        $dlRequest = $this->approvedRequest($citizen, $employee, $dlService, ['license_class' => 'خصوصي', 'blood_type' => 'O+']);

        $dlDoc = app(IssueDocuments::class)->issue($employee, $dlRequest, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $dlRequest->review_version,
            'expected_rules_version' => $dlService->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($dlRequest),
        ]);

        $dlCopy = $dlDoc->copies()->where('format', 'pdf')->firstOrFail();
        $dlBytes = $dlCopy->contents();
        $this->assertStringStartsWith('%PDF-', $dlBytes);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $dlBytes));
        $dlPrepared = app(\App\Services\Pdf\DocumentDataPreparer::class)->prepare($dlDoc->fresh());
        $this->assertSame('يمني', $dlPrepared['nationality']);
        $this->assertSame('O+', $dlPrepared['blood_group']);
        $this->assertNotEmpty($dlPrepared['barcode_code']);
        $this->assertStringStartsWith('MED-', (string) $dlPrepared['technical_ref']);

        // Token rotation increments version and invalidates old token
        $oldToken = $dlDoc->fresh()->verification_token;
        app(ManageDocuments::class)->regenerate($employee, $dlDoc->fresh(), [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $dlDoc->fresh()->workflow_version,
            'reason' => 'إعادة إصدار مع تدوير الرمز',
            'rotate_token' => true,
        ]);
        $newToken = $dlDoc->fresh()->verification_token;
        $this->assertNotSame($oldToken, $newToken);
        $this->assertSame(2, $dlDoc->copies()->where('format', 'pdf')->count());
        $this->assertSame(2, $dlDoc->copies()->where('format', 'pdf')->max('version'));
        $this->assertSame(DocumentVerificationState::NotFound, app(VerificationService::class)->verify($oldToken)->state);
        $this->assertSame(DocumentVerificationState::Valid, app(VerificationService::class)->verify($newToken)->state);

        // 2. Birth certificate (2 pages A4: Cover+Instructions + Newborn Data)
        $bcService = $this->configureService('birth-certificate-first-issue', 'birth_certificate', 'issue', $employee, keepAppFields: true);
        $bcRequest = $this->approvedRequest($citizen, $employee, $bcService, [
            'child_name' => 'سارة أحمد محمد',
            'child_gender' => 'أنثى',
            'birth_date' => '2025-05-10',
            'birth_place' => 'عدن - كريتر',
            'father_name' => 'أحمد محمد علي',
            'father_national_id' => '100200300',
            'mother_name' => 'منى علي صالح',
            'mother_national_id' => '400500600',
            'birth_record_number' => 'BR-2025-77',
            'hospital_name' => 'مستشفى الصداقة',
            'birth_record_date' => '2025-05-11',
        ]);

        $bcDoc = app(IssueDocuments::class)->issue($employee, $bcRequest, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $bcRequest->review_version,
            'expected_rules_version' => $bcService->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($bcRequest),
        ]);

        $cert = BirthCertificate::where('citizen_document_id', $bcDoc->id)->firstOrFail();
        $bcCopy = $bcDoc->copies()->where('format', 'pdf')->firstOrFail();
        $this->assertSame($cert->pdf_path, $bcCopy->storage_path);
        $this->assertSame($cert->pdf_sha256, $bcCopy->sha256);
        $this->assertStringStartsWith('%PDF-', $cert->pdfContents());
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $cert->pdfContents()));
        $this->assertNotSame($newToken, $bcDoc->fresh()->verification_token);
    }

    public function test_passport_generates_two_page_icao_id3_pdf_with_barcode_and_visas_page(): void
    {
        $citizen = $this->citizen('خالد منصور الحضرمي');
        $employee = $this->employee();
        $ppService = $this->configureService('passport-first-issue', 'passport', 'issue', $employee);
        $ppRequest = $this->approvedRequest($citizen, $employee, $ppService);

        $ppDoc = app(IssueDocuments::class)->issue($employee, $ppRequest, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $ppRequest->review_version,
            'expected_rules_version' => $ppService->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($ppRequest),
        ]);

        $copy = $ppDoc->copies()->where('format', 'pdf')->firstOrFail();
        $bytes = $copy->contents();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $bytes));
        $this->assertStringContainsString('/MediaBox [0 0 354.331 249.449]', $bytes);

        $prepared = app(\App\Services\Pdf\DocumentDataPreparer::class)->prepare($ppDoc->fresh());
        $this->assertNotEmpty($prepared['barcode_code']);
        $this->assertSame($ppRequest->reference, $prepared['application_number']);
        $this->assertStringContainsString('/FontFile2', $bytes);
    }

    private function citizen(string $name): User
    {
        $user = User::factory()->create();
        $user->forceFill([
            'role' => 'citizen',
            'name' => $name,
            'username' => 'cit_'.Str::lower(Str::random(8)),
            'national_id' => (string) random_int(1000000000, 1999999999),
            'phone' => '77'.random_int(1000000, 9999999),
            'national_address' => 'صنعاء',
            'nationality' => 'يمني',
            'is_active' => true,
            'account_activated_at' => now(),
            'identity_verified_at' => now(),
        ])->save();

        return $user;
    }

    private function employee(): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => 'employee', 'is_active' => true])->save();

        return $user;
    }

    private function configureService(string $code, string $docType, string $operation, User $employee, bool $keepAppFields = false): GovernmentService
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();

        $service = GovernmentService::where('code', $code)->firstOrFail();
        $service->forceFill([
            'document_type' => $docType,
            'operation' => $operation,
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'TEST',
            'required_documents' => [],
            'required_fields' => [],
            'application_fields' => $keepAppFields ? $service->application_fields : [],
            'verification_rules' => ['restriction_source' => 'manual'],
            'fee' => 0,
            'currency' => 'YER',
            'issuance_rules' => [
                'enabled' => true,
                'source_reference' => 'TEST',
                'expiry' => ['required' => true, 'validity_days' => 365],
                'number_prefix' => 'TST',
                'include_year' => true,
                'electronic_copy' => 'internal_html',
                'citizen_download' => true,
                'delivery' => ['methods' => ['pickup'], 'centers' => ['المركز الرئيسي']],
                'completion_stage' => 'delivery',
            ],
        ])->save();

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'can_deliver' => true,
            'granted_by' => $admin->id,
        ])->save();

        return $service->fresh();
    }

    private function approvedRequest(User $citizen, User $employee, GovernmentService $service, array $data = []): CitizenServiceRequest
    {
        $admin = User::where('role', 'admin')->firstOrFail();
        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'TEST',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $request = $citizen->serviceRequests()->make([
            'reference' => 'REQ-'.Str::ulid(),
            'service_code' => $service->code,
            'status' => 'submitted',
        ]);
        $request->forceFill([
            'submission_token' => (string) Str::uuid(),
            'declared_at' => now(),
            'submitted_at' => now(),
            'request_data' => $data,
        ])->save();

        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee);
        $request = $request->transitionTo(ServiceRequestStatus::Accepted, $employee);

        if ($service->code === 'license-first-issue') {
            (new MedicalExamination)->forceFill([
                'citizen_service_request_id' => $request->id,
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'rules_version' => $service->rules_version,
                'result' => 'passed',
                'examined_at' => today()->toDateString(),
                'expires_at' => today()->addYear()->toDateString(),
                'source_reference' => 'MED-TEST-01',
                'recorded_by' => $employee->id,
                'recorded_at' => now(),
            ])->save();

            foreach (['theory', 'practical'] as $testType) {
                (new DrivingLicenseTestAttempt)->forceFill([
                    'citizen_service_request_id' => $request->id,
                    'user_id' => $citizen->id,
                    'government_service_id' => $service->id,
                    'test_type' => $testType,
                    'attempt_number' => 1,
                    'result' => 'passed',
                    'tested_at' => today(),
                    'scores' => [],
                    'recorded_by' => $employee->id,
                ])->save();
            }
        }

        $request = $request->transitionTo(ServiceRequestStatus::Approved, $employee);

        return $request->fresh();
    }
}
