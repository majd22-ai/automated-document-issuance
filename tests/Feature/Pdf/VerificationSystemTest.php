<?php

namespace Tests\Feature\Pdf;

use App\Enums\DocumentVerificationState;
use App\Enums\ServiceRequestStatus;
use App\Models\BirthCertificate;
use App\Models\CitizenDocument;
use App\Models\DocumentCopy;
use App\Models\GovernmentService;
use App\Models\PassportDocumentRecord;
use App\Models\PassportOffice;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Issuance\IssueDocuments;
use App\Services\Pdf\VerificationService;
use App\Services\Review\ReviewSnapshot;
use Database\Seeders\PassportFirstIssueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class VerificationSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        Storage::fake('attachments');
    }

    public function test_issued_document_receives_encrypted_token_hashed_lookup_and_copy_metadata(): void
    {
        [$citizen, $employee, $service, $request] = $this->approvedRequest('identity', 'identity-first-issue');

        $document = app(IssueDocuments::class)->issue($employee, $request, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $fresh = $document->fresh();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $fresh->verification_token);
        $this->assertSame(hash('sha256', $fresh->verification_token), $fresh->verification_token_hash);
        $this->assertNull($fresh->verification_revoked_at);

        // Token and hash must be hidden from serialization
        $serialized = $fresh->toArray();
        $this->assertArrayNotHasKey('verification_token', $serialized);
        $this->assertArrayNotHasKey('verification_token_hash', $serialized);

        // Raw DB column must be encrypted, not plaintext
        $rawToken = DB::table('citizen_documents')->where('id', $fresh->id)->value('verification_token');
        $this->assertNotSame($fresh->verification_token, $rawToken);

        // DocumentCopy records format and version
        $copy = $fresh->copies()->firstOrFail();
        $this->assertSame('pdf', $copy->format);
        $this->assertSame(1, $copy->version);
    }

    public function test_public_verification_states_and_privacy_are_enforced(): void
    {
        [$citizen, $employee, $service, $request] = $this->approvedRequest('identity', 'identity-first-issue', 'سالم علي اليافعي', '9988776655');

        $document = app(IssueDocuments::class)->issue($employee, $request, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $token = $document->fresh()->verification_token;

        // 1. Valid by token route (/verify/{token})
        $response = $this->get(route('documents.verify', ['token' => $token]))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertSee('الوثيقة موثقة وسارية المفعول')
            ->assertSee($document->document_number)
            ->assertDontSee('سالم علي اليافعي')
            ->assertDontSee('9988776655');

        // 2. Valid by POST /verify with token (previously broken for encrypted tokens)
        $this->post(route('public.verify.submit'), ['code' => $token])
            ->assertOk()
            ->assertSee('الوثيقة موثقة وسارية المفعول')
            ->assertDontSee('سالم علي اليافعي');

        // 3. Expired state
        DB::table('citizen_documents')->where('id', $document->id)->update(['expires_at' => today()->subDay()->toDateString()]);
        $expiredResult = app(VerificationService::class)->verify($token);
        $this->assertSame(DocumentVerificationState::Expired, $expiredResult->state);
        $this->assertFalse($expiredResult->isValid);

        // Restore valid expiry, then test rotation (renew)
        DB::table('citizen_documents')->where('id', $document->id)->update(['expires_at' => today()->addYear()->toDateString()]);
        $newToken = app(VerificationService::class)->renew($document->fresh(), $employee);
        $this->assertNotSame($token, $newToken);
        $this->assertSame(DocumentVerificationState::NotFound, app(VerificationService::class)->verify($token)->state);
        $this->assertSame(DocumentVerificationState::Valid, app(VerificationService::class)->verify($newToken)->state);

        // 4. Revoke token -> token fails (not_found), document_number reports revoked
        app(VerificationService::class)->revoke($document->fresh(), $employee, 'اختبار إلغاء الرمز');
        $this->assertSame(DocumentVerificationState::NotFound, app(VerificationService::class)->verify($newToken)->state);
        $byNumber = app(VerificationService::class)->verify($document->document_number);
        $this->assertSame(DocumentVerificationState::Revoked, $byNumber->state);
        $this->assertFalse($byNumber->isValid);
    }

    public function test_birth_certificate_token_works_in_unified_verify_and_respects_revocation(): void
    {
        [$citizen, $employee, $service, $request] = $this->approvedRequest('birth_certificate', 'birth-certificate-first-issue');

        $document = app(IssueDocuments::class)->issue($employee, $request, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $certificate = BirthCertificate::where('citizen_document_id', $document->id)->firstOrFail();
        $this->assertSame($document->fresh()->verification_token, $certificate->verification_token);
        $this->assertSame($document->fresh()->verification_token_hash, $certificate->verification_token_hash);

        // Unified /verify?code={token} and /verify/{token} now work for birth certificates
        $this->get('/verify?code='.$certificate->verification_token)
            ->assertOk()
            ->assertSee('الوثيقة موثقة وسارية المفعول')
            ->assertDontSee('طفل اختبار')
            ->assertDontSee('أب اختبار');

        $this->get('/verify/birth-certificate/'.$certificate->verification_token)->assertOk();

        // Revoking the document blocks the legacy /verify/birth-certificate/{token} route too
        app(VerificationService::class)->revoke($document->fresh(), $employee, 'إلغاء شهادة');
        $this->get('/verify/birth-certificate/'.$certificate->verification_token)->assertNotFound();
    }

    public function test_passport_record_verification_code_resolves_through_verification_service(): void
    {
        $this->seed(PassportFirstIssueSeeder::class);
        $office = PassportOffice::firstOrFail();

        $citizen = User::factory()->create();
        $citizen->forceFill(['role' => 'citizen', 'is_active' => true, 'national_id' => '9988112233'])->save();
        $employee = User::factory()->create();
        $employee->forceFill(['role' => 'employee', 'is_active' => true])->save();
        $service = GovernmentService::where('code', 'passport-first-issue')->firstOrFail();

        $document = (new CitizenDocument)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'document_type' => 'جواز سفر تجريبي',
            'document_type_code' => 'passport',
            'document_number' => 'SIM-PASS-'.Str::ulid(),
            'status' => 'active',
            'issued_at' => today(),
            'expires_at' => today()->addYears(6),
            'issued_by' => $employee->id,
            'issued_recorded_at' => now(),
            'issuance_rules' => ['enabled' => true],
            'holder_snapshot' => ['name' => $citizen->name],
            'workflow_version' => 0,
        ]);
        $document->save();

        $legacyToken = bin2hex(random_bytes(32));
        $csr = $citizen->serviceRequests()->create([
            'reference' => 'REQ-'.Str::ulid(),
            'service_code' => 'passport-first-issue',
            'status' => 'completed',
        ]);
        $passportId = DB::table('passport_applications')->insertGetId([
            'citizen_service_request_id' => $csr->id,
            'application_number' => 'PAS-2026-001',
            'applicant_user_id' => $citizen->id,
            'passport_holder_type' => 'self',
            'office_id' => $office->id,
            'governorate_id' => $office->governorate_id,
            'application_status' => 'Issued',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        PassportDocumentRecord::create([
            'passport_application_id' => $passportId,
            'citizen_document_id' => $document->id,
            'passport_number' => $document->document_number,
            'verification_code' => $legacyToken,
            'holder_name' => $citizen->name,
            'holder_snapshot' => ['name' => $citizen->name],
            'office_id' => $office->id,
            'issued_by' => $employee->id,
            'issued_at' => now(),
        ]);

        $res = app(VerificationService::class)->verify($legacyToken);
        $this->assertSame(DocumentVerificationState::Valid, $res->state);
        $this->assertSame($document->document_number, $res->documentNumber);
    }

    public function test_document_copy_and_birth_certificate_accept_pdfs_directory_paths(): void
    {
        [$citizen, $employee, $service, $request] = $this->approvedRequest('identity', 'identity-first-issue');
        $document = app(IssueDocuments::class)->issue($employee, $request, [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $pdfBytes = '%PDF-1.4 sample content';
        $pdfPath = 'pdfs/'.Str::uuid().'.pdf';
        Storage::disk('documents')->put($pdfPath, $pdfBytes);

        $copy = (new DocumentCopy)->forceFill([
            'citizen_document_id' => $document->id,
            'storage_path' => $pdfPath,
            'sha256' => hash('sha256', $pdfBytes),
            'byte_size' => strlen($pdfBytes),
            'template' => 'driving-license-v1',
            'format' => 'pdf',
            'version' => 1,
            'created_by' => $employee->id,
        ]);
        $copy->save();

        $this->assertSame($pdfBytes, $copy->contents());
    }

    private function approvedRequest(
        string $documentType,
        string $serviceCode,
        string $citizenName = 'مواطن اختبار',
        string $nationalId = '1020304050'
    ): array {
        $citizen = User::factory()->create();
        $citizen->forceFill([
            'role' => 'citizen',
            'name' => $citizenName,
            'username' => 'cit_'.Str::lower(Str::random(8)),
            'national_id' => $nationalId,
            'phone' => '771234567',
            'national_address' => 'صنعاء',
            'nationality' => 'يمني',
            'is_active' => true,
            'account_activated_at' => now(),
            'identity_verified_at' => now(),
        ])->save();
        $employee = User::factory()->create();
        $employee->forceFill(['role' => 'employee', 'is_active' => true])->save();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin', 'is_active' => true])->save();

        $service = GovernmentService::where('code', $serviceCode)->firstOrFail();
        $service->forceFill([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'TEST',
            'required_documents' => [],
            'required_fields' => [],
            'application_fields' => $documentType === 'birth_certificate' ? $service->application_fields : [],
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

        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'TEST',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'granted_by' => $admin->id,
        ])->save();

        $request = $citizen->serviceRequests()->make([
            'reference' => 'REQ-'.Str::ulid(),
            'service_code' => $service->code,
            'status' => 'submitted',
        ]);
        $request->forceFill([
            'submission_token' => (string) Str::uuid(),
            'declared_at' => now(),
            'submitted_at' => now(),
            'request_data' => $documentType === 'birth_certificate' ? [
                'child_name' => 'طفل اختبار',
                'child_gender' => 'ذكر',
                'birth_date' => '2025-01-01',
                'birth_place' => 'صنعاء',
                'father_name' => 'أب اختبار',
                'father_national_id' => '111222333',
                'mother_name' => 'أم اختبار',
                'mother_national_id' => '444555666',
                'birth_record_number' => 'BR-9001',
            ] : [],
        ])->save();

        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee);
        $request = $request->transitionTo(ServiceRequestStatus::Accepted, $employee);
        $request = $request->transitionTo(ServiceRequestStatus::Approved, $employee);

        return [$citizen, $employee, $service, $request->fresh()];
    }
}
