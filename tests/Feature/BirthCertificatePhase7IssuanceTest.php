<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\BirthCertificate;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenAppointment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Issuance\BirthCertificateIssuance;
use App\Services\Issuance\IssueDocuments;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BirthCertificatePhase7IssuanceTest extends TestCase
{
    use RefreshDatabase;

    private int $seedSeq = 0;

    private function seedApprovedScenario(bool $pay = true, bool $keepAppointment = true, ?string $recordNumber = 'REC-P7-100'): array
    {
        $seq = ++$this->seedSeq;
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        Storage::fake('documents');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'fee' => '2500.00',
            'currency' => 'ريال يمني',
            'source_reference' => 'اختبار المرحلة السابعة لشهادة الميلاد',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
            'issuance_rules' => [
                'enabled' => true,
                'source_reference' => 'TEST ONLY',
                'expiry' => ['required' => false],
                'number_prefix' => 'TEST',
                'include_year' => true,
                'electronic_copy' => 'internal_html',
                'citizen_download' => true,
                'delivery' => ['methods' => ['pickup'], 'centers' => ['TEST only']],
                'completion_stage' => 'issuance',
            ],
        ]);

        $fatherId = $this->createPerson('p7_father_'.$seq, 'أحمد محمد علي السالمي', '9907'.$seq.'011001', 'male', 'father', true);
        $this->createCard($fatherId, 'CARD-P7-F-'.$seq, 'active');

        $motherId = $this->createPerson('p7_mother_'.$seq, 'فاطمة حسن صالح العمري', '9907'.$seq.'011002', 'female', 'mother', true);
        $this->createCard($motherId, 'CARD-P7-M-'.$seq, 'active');

        $witnessId = $this->createPerson('p7_witness_'.$seq, 'خالد سعيد يحيى القباطي', '9907'.$seq.'011011', 'male', 'head', true);
        $this->createCard($witnessId, 'CARD-P7-W-'.$seq, 'active');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P7-W1-'.$seq);

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'P7-CITIZEN-'.$seq, 'phone' => '771112233', 'is_active' => true]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'username' => 'P7-OTHER-'.$seq, 'phone' => '779998877', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'granted_by' => $admin->id,
        ])->save();

        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->fresh()->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'TEST ONLY',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        $this->actingAs($citizen)
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '9907'.$seq.'011011',
                'selfie' => UploadedFile::fake()->image('witness.jpg', 600, 600),
            ])
            ->assertCreated();

        $submission = app(ServiceRequestSubmission::class);
        $preview = $submission->preview($citizen, $service->fresh(), [
            'data' => [
                'child_name' => 'ياسر أحمد محمد السالمي',
                'child_gender' => 'ذكر',
                'birth_date' => '2025-06-01',
                'birth_place' => 'صنعاء',
                'father_national_id' => '9907'.$seq.'011001',
                'father_name' => 'أحمد محمد علي السالمي',
                'mother_national_id' => '9907'.$seq.'011002',
                'mother_name' => 'فاطمة حسن صالح العمري',
                'birth_record_number' => $recordNumber ?? 'REC-TEMP',
            ],
            'notes' => 'اختبار المرحلة السابعة',
        ]);

        $request = $submission->submit($citizen, $service->fresh(), (string) Str::uuid(), $preview);

        if ($recordNumber === null) {
            $request->saveBirthCertificateAdministrativeData(['birth_record_number' => null]);
        }

        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);
        $request = $request->transitionTo(ServiceRequestStatus::Accepted, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        if ($pay) {
            $gateway = app(MockPaymentGateway::class);
            $payment = $gateway->generatePaymentCode($request, $citizen, 'jaib', '771112233');
            $res = $gateway->verifyAndProcess($request, 'jaib', $payment->payment_code, '771112233', 'p7-pay-'.Str::random(10));
            $this->assertSame('SUCCESS', $res['status']);
            if (! $keepAppointment) {
                CitizenAppointment::where('citizen_service_request_id', $request->id)->update(['status' => 'cancelled', 'active_request_key' => null]);
            }
        }

        $request = $request->fresh()->transitionTo(ServiceRequestStatus::Approved, $employee, context: [
            'expected_version' => $request->fresh()->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request->fresh()),
        ]);

        return compact('service', 'citizen', 'otherCitizen', 'employee', 'admin', 'request');
    }

    private function issueCommand(CitizenServiceRequest $request, GovernmentService $service, ?string $token = null): array
    {
        return [
            'operation_token' => $token ?? (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ];
    }

    public function test_full_issuance_creates_single_pdf_hashed_token_verify_page_and_single_notification(): void
    {
        ['service' => $service, 'citizen' => $citizen, 'otherCitizen' => $other, 'employee' => $employee, 'request' => $request] = $this->seedApprovedScenario();

        $token = (string) Str::uuid();
        $cmd = $this->issueCommand($request, $service, $token);
        $document = app(IssueDocuments::class)->issue($employee, $request, $cmd);

        $certificate = BirthCertificate::where('citizen_service_request_id', $request->id)->firstOrFail();
        $this->assertSame($document->id, $certificate->citizen_document_id);
        $this->assertMatchesRegularExpression('/^BC-\d{4}-/', $certificate->certificate_number);

        // PDF integrity & disk storage
        $pdf = $certificate->pdfContents();
        $this->assertNotNull($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(strlen($pdf), (int) $certificate->pdf_byte_size);
        $this->assertSame(hash('sha256', $pdf), $certificate->pdf_sha256);

        // Raw verification token is NOT stored plaintext in DB
        $rawRow = DB::table('birth_certificates')->where('id', $certificate->id)->first();
        $this->assertNotSame($certificate->verification_token, $rawRow->verification_token);
        $this->assertSame(hash('sha256', $certificate->verification_token), $rawRow->verification_token_hash);

        // Public verification page hides all sensitive data
        $this->get('/verify/birth-certificate/'.$certificate->verification_token)
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertDontSee('ياسر أحمد')
            ->assertDontSee('99070011001')
            ->assertDontSee('99070011002')
            ->assertDontSee('خالد سعيد');

        // Random token returns 404
        $this->get('/verify/birth-certificate/'.str_repeat('b', 64))->assertNotFound();

        // Owner downloads PDF; other citizen & unauthorized employee blocked
        $this->actingAs($citizen)->get(route('citizen.documents.download', $document->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($other)->get(route('citizen.documents.download', $document->id))->assertNotFound();
        $this->actingAs(User::factory()->create(['role' => 'employee', 'is_active' => true]))
            ->get('/employee/documents/'.$document->id.'/download')
            ->assertForbidden();

        // Single issuance notification with certificate number & links
        $notices = $citizen->notifications()->where('data->kind', 'birth_certificate_issued')->get();
        $this->assertCount(1, $notices);
        $this->assertStringContainsString($certificate->certificate_number, $notices->first()->data['body']);
        $this->assertStringContainsString('/verify/birth-certificate/', $notices->first()->data['body']);

        // Replay with same operation_token returns existing safely without duplicate
        $replayDoc = app(IssueDocuments::class)->issue($employee, $request->fresh(), $cmd);
        $this->assertSame($document->id, $replayDoc->id);
        $this->assertSame(1, BirthCertificate::where('citizen_service_request_id', $request->id)->count());
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'birth_certificate_issued')->count());

        // Second issuance with a NEW operation_token is rejected
        try {
            app(IssueDocuments::class)->issue($employee, $request->fresh(), $this->issueCommand($request->fresh(), $service));
            $this->fail('Expected ValidationException on duplicate issuance.');
        } catch (ValidationException) {
            $this->assertSame(1, BirthCertificate::where('citizen_service_request_id', $request->id)->count());
        }

        // Administrative edits are locked after issuance (status is completed -> 422)
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $request->fresh()), [
                'expected_version' => $request->fresh()->review_version,
                'birth_record_number' => 'REC-AFTER-ISSUE',
            ])
            ->assertUnprocessable();

        // Tampered PDF on disk returns 409 on download
        Storage::disk('documents')->put($certificate->pdf_path, 'corrupted-bytes');
        $this->actingAs($citizen)->get(route('citizen.documents.download', $document->id))->assertStatus(409);
    }

    public function test_issuance_blocked_before_payment_without_appointment_or_missing_record_number(): void
    {
        // 1. Unpaid (defense-in-depth inside IssueDocuments even if status was approved)
        ['service' => $s1, 'employee' => $e1, 'request' => $r1] = $this->seedApprovedScenario(pay: true);
        DB::table('request_charges')->where('citizen_service_request_id', $r1->id)->update(['status' => 'due']);
        try {
            app(IssueDocuments::class)->issue($e1, $r1->fresh(), $this->issueCommand($r1->fresh(), $s1));
            $this->fail('Expected unpaid block.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $r1->id)->count());

        // 2. Paid but no active appointment
        ['service' => $s2, 'employee' => $e2, 'request' => $r2] = $this->seedApprovedScenario(pay: true, keepAppointment: false);
        try {
            app(IssueDocuments::class)->issue($e2, $r2, $this->issueCommand($r2, $s2));
            $this->fail('Expected missing appointment block.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('appointment', $e->errors());
        }

        // 3. Missing birth_record_number (defense-in-depth inside IssueDocuments even after approval)
        ['service' => $s3, 'employee' => $e3, 'request' => $r3] = $this->seedApprovedScenario(pay: true, keepAppointment: true, recordNumber: 'REC-TO-CLEAR');
        $r3->saveBirthCertificateAdministrativeData(['birth_record_number' => null]);
        try {
            app(IssueDocuments::class)->issue($e3, $r3->fresh(), $this->issueCommand($r3->fresh(), $s3));
            $this->fail('Expected missing birth_record_number block.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $r3->id)->count());
    }

    public function test_issuance_blocked_when_witness_selfie_tampered(): void
    {
        ['service' => $service, 'employee' => $employee, 'request' => $request] = $this->seedApprovedScenario();
        $witness = BirthCertificateWitness::where('citizen_service_request_id', $request->id)->firstOrFail();
        Storage::disk('attachments')->put($witness->selfie_path, 'tampered-selfie');

        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($employee, $request, $this->issueCommand($request, $service));
    }

    public function test_pdf_failure_rolls_back_cleanly_with_no_certificate_no_notice_and_no_orphan_file(): void
    {
        ['service' => $service, 'citizen' => $citizen, 'employee' => $employee, 'request' => $request] = $this->seedApprovedScenario();

        $mockIssuance = \Mockery::mock(BirthCertificateIssuance::class);
        $mockIssuance->shouldReceive('issue')->once()->andThrow(new \RuntimeException('Simulated PDF engine crash'));
        $this->app->instance(BirthCertificateIssuance::class, $mockIssuance);

        try {
            app(IssueDocuments::class)->issue($employee, $request, $this->issueCommand($request, $service));
            $this->fail('Expected ValidationException on PDF failure.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('copy', $e->errors());
        }

        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $request->id)->count());
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $request->id)->count());
        $this->assertSame(0, $citizen->notifications()->where('data->kind', 'birth_certificate_issued')->count());
        $this->assertEmpty(Storage::disk('documents')->allFiles());
    }

    private function createPerson(string $key, string $name, string $nationalId, string $gender, string $role, bool $complete): int
    {
        return DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key,
            'name' => $name,
            'gender' => $gender,
            'family_role' => $role,
            'national_id' => $nationalId,
            'birth_date' => '1985-05-05',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'phone' => '771112233',
            'complete' => $complete,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCard(int $personId, string $cardNumber, string $status): void
    {
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => $cardNumber,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDocument(int $personId, string $type, string $number): void
    {
        DB::table('mock_civil_documents')->insert([
            'person_id' => $personId,
            'document_type' => $type,
            'document_number' => $number,
            'status' => 'active',
            'issued_place' => 'صنعاء',
            'issued_at' => now()->subYear()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
