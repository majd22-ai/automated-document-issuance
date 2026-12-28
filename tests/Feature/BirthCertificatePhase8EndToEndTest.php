<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AuditEvent;
use App\Models\BirthCertificate;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenAppointment;
use App\Models\CitizenDocument;
use App\Models\GovernmentService;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Issuance\IssueDocuments;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BirthCertificatePhase8EndToEndTest extends TestCase
{
    use RefreshDatabase;

    public function test_full_end_to_end_lifecycle_with_initial_account(): void
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        Storage::fake('documents');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'fee' => '2500.00',
            'currency' => 'ريال يمني',
            'source_reference' => 'اختبار التكامل الشامل للمرحلة الثامنة',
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
                'delivery' => ['methods' => ['pickup'], 'centers' => ['مركز الأحوال المدنية التجريبي']],
                'completion_stage' => 'issuance',
            ],
        ]);

        // 1. Seed civil registry: applicant (initial_account), father, mother, witness
        $applicantPersonId = $this->createPerson('p8_applicant', 'مازن عبد الله الصنعاني', '99080011000', 'male', 'child', true);
        $this->createCard($applicantPersonId, 'CARD-P8-APP', 'active');

        $fatherId = $this->createPerson('p8_father', 'أحمد محمد علي السالمي', '99080011001', 'male', 'father', true);
        $this->createCard($fatherId, 'CARD-P8-F', 'active');

        $motherId = $this->createPerson('p8_mother', 'فاطمة حسن صالح العمري', '99080011002', 'female', 'mother', true);
        $this->createCard($motherId, 'CARD-P8-M', 'active');

        $witnessId = $this->createPerson('p8_witness', 'خالد سعيد يحيى القباطي', '99080011011', 'male', 'head', true);
        $this->createCard($witnessId, 'CARD-P8-W', 'active');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P8-W1');

        $citizen = User::factory()->create([
            'name' => 'مازن عبد الله الصنعاني',
            'role' => 'citizen',
            'username' => 'P8-INITIAL',
            'phone' => '771112233',
            'is_active' => true,
        ]);
        $citizen->forceFill([
            'national_id' => null,
            'registration_status' => 'initial_account',
            'mock_person_id' => $applicantPersonId,
        ])->save();

        $otherCitizen = User::factory()->create(['role' => 'citizen', 'username' => 'P8-OTHER', 'phone' => '779998877', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $unauthorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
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

        // 2-3. Parent lookup via HTTP returns authoritative read-only data
        $this->actingAs($citizen)
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99080011001',
            ])
            ->assertOk()
            ->assertJsonPath('parent.name', 'أحمد محمد علي السالمي');

        $this->actingAs($citizen)
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'mother',
                'national_id' => '99080011002',
            ])
            ->assertOk()
            ->assertJsonPath('parent.name', 'فاطمة حسن صالح العمري');

        // 4. Witness lookup & selfie upload
        $this->actingAs($citizen)
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99080011011',
                'selfie' => UploadedFile::fake()->image('witness-p8.jpg', 600, 600),
            ])
            ->assertCreated();

        // 5-6. Preview & submit (even with tampered browser names -> server overwrites!)
        $submission = app(ServiceRequestSubmission::class);
        $preview = $submission->preview($citizen, $service->fresh(), [
            'data' => [
                'child_name' => 'سالم مازن عبد الله الصنعاني',
                'child_gender' => 'ذكر',
                'birth_date' => '2025-07-10',
                'birth_place' => 'صنعاء',
                'father_national_id' => '99080011001',
                'father_name' => 'اسم مزور للأب',
                'mother_national_id' => '99080011002',
                'mother_name' => 'اسم مزور للأم',
                'birth_record_number' => 'REC-P8-INIT',
            ],
            'notes' => 'اختبار شامل من الحساب الأولي حتى الإصدار',
        ]);

        $request = $submission->submit($citizen, $service->fresh(), (string) Str::uuid(), $preview);
        $this->assertSame('submitted', $request->status);
        $this->assertSame('أحمد محمد علي السالمي', $request->request_data['father_name']);
        $this->assertSame('فاطمة حسن صالح العمري', $request->request_data['mother_name']);
        $this->assertSame(1, BirthCertificateWitness::where('citizen_service_request_id', $request->id)->whereNull('birth_certificate_draft_id')->count());

        // No invoice & payment blocked before acceptance
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $request->id)->count());
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $request), ['wallet_type' => 'jaib', 'phone' => '771112233'])
            ->assertUnprocessable();

        // 7-9. Authorized employee reviews and accepts -> single invoice + single notification
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);
        $request = $request->transitionTo(ServiceRequestStatus::Accepted, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $charge = RequestCharge::where('citizen_service_request_id', $request->id)->firstOrFail();
        $this->assertSame('due', $charge->status);
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $charge->invoice_number);
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'birth_certificate_invoice')->count());

        // 10-12. Tampered amount/currency rejected; payment succeeds via Jaib; 1 appointment created
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $request), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
                'amount' => 1.00,
                'currency' => 'USD',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        $otpRes = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $request), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertOk();
        $this->assertSame('2500.00', $otpRes->json('amount'));
        $this->assertSame('ريال يمني', $otpRes->json('currency'));

        $idemKey = 'p8-e2e-pay-'.Str::random(10);
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $request), [
                'wallet_type' => 'jaib',
                'payment_code' => $otpRes->json('payment_code'),
                'phone' => '771112233',
                'idempotency_key' => $idemKey,
            ])
            ->assertOk()
            ->assertJson(['status' => 'SUCCESS']);

        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame(1, MockWalletPayment::where('citizen_service_request_id', $request->id)->where('status', 'SUCCESS')->count());
        $this->assertSame(1, CitizenAppointment::where('citizen_service_request_id', $request->id)->whereIn('status', ['booked', 'confirmed'])->count());

        // 13-14. Role isolation on admin completion + authorized employee saves the 3 fields
        foreach ([$citizen, $admin, $unauthorizedEmployee] as $blocked) {
            $this->actingAs($blocked)
                ->postJson(route('employee.birth-certificates.administrative.update', $request->fresh()), [
                    'expected_version' => $request->fresh()->review_version,
                    'birth_record_number' => 'REC-DENIED',
                ])
                ->assertForbidden();
        }

        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $request->fresh()), [
                'expected_version' => $request->fresh()->review_version,
                'birth_record_number' => 'REC-P8-FINAL-2026',
                'hospital_name' => 'مستشفى السبعين النموذجي',
                'birth_record_date' => '2025-07-11',
            ])
            ->assertOk()
            ->assertJsonPath('administrative_data.birth_record_number', 'REC-P8-FINAL-2026');

        $this->assertNotNull(AuditEvent::where('event', 'birth_certificate.administrative_completed')->where('subject_id', (string) $request->id)->first());

        // 15. Approve & issue single BirthCertificate + PDF + hashed verification token
        $request = $request->fresh()->transitionTo(ServiceRequestStatus::Approved, $employee, context: [
            'expected_version' => $request->fresh()->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request->fresh()),
        ]);

        $issueCmd = [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ];
        $document = app(IssueDocuments::class)->issue($employee, $request, $issueCmd);
        $certificate = BirthCertificate::where('citizen_service_request_id', $request->id)->firstOrFail();

        $this->assertMatchesRegularExpression('/^BC-\d{4}-/', $certificate->certificate_number);
        $this->assertSame(1, CitizenDocument::where('citizen_service_request_id', $request->id)->count());
        // Birth certificate transitions to processing upon issuance and completes upon recorded delivery.
        $this->assertSame('processing', $request->fresh()->status);

        $pdf = $certificate->pdfContents();
        $this->assertNotNull($pdf);
        $this->assertStringStartsWith('%PDF-', $pdf);
        $this->assertSame(strlen($pdf), (int) $certificate->pdf_byte_size);
        $this->assertSame(hash('sha256', $pdf), $certificate->pdf_sha256);

        // 16-17. Owner downloads; other citizen denied
        $this->actingAs($citizen)->get(route('citizen.documents.download', $document->id))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($otherCitizen)->get(route('citizen.documents.download', $document->id))->assertNotFound();

        // 18-19. Public verification page hides sensitive data; invalid token returns 404
        $this->get('/verify/birth-certificate/'.$certificate->verification_token)
            ->assertOk()
            ->assertSee($certificate->certificate_number)
            ->assertDontSee('سالم مازن')
            ->assertDontSee('أحمد محمد علي السالمي')
            ->assertDontSee('فاطمة حسن صالح العمري')
            ->assertDontSee('99080011001')
            ->assertDontSee('99080011002')
            ->assertDontSee('خالد سعيد يحيى القباطي');
        $this->get('/verify/birth-certificate/'.str_repeat('c', 64))->assertNotFound();

        // 20. Single issuance notification; replay does not duplicate
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'birth_certificate_issued')->count());
        $replay = app(IssueDocuments::class)->issue($employee, $request->fresh(), $issueCmd);
        $this->assertSame($document->id, $replay->id);
        $this->assertSame(1, BirthCertificate::where('citizen_service_request_id', $request->id)->count());
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'birth_certificate_issued')->count());

        // Cannot modify admin fields after completion
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $request->fresh()), [
                'expected_version' => $request->fresh()->review_version,
                'birth_record_number' => 'REC-AFTER-DONE',
            ])
            ->assertUnprocessable();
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
