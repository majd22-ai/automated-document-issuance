<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AuditEvent;
use App\Models\BirthCertificate;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenAppointment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class BirthCertificatePhase6AdminCompletionTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(): array
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'fee' => '2500.00',
            'currency' => 'ريال يمني',
            'source_reference' => 'اختبار المرحلة السادسة لشهادة الميلاد',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);

        $fatherId = $this->createPerson('p6_father', 'أحمد محمد علي السالمي', '99060011001', 'male', 'father', true);
        $this->createCard($fatherId, 'CARD-P6-F', 'active');

        $motherId = $this->createPerson('p6_mother', 'فاطمة حسن صالح العمري', '99060011002', 'female', 'mother', true);
        $this->createCard($motherId, 'CARD-P6-M', 'active');

        $witnessId = $this->createPerson('p6_witness', 'خالد سعيد يحيى القباطي', '99060011011', 'male', 'head', true);
        $this->createCard($witnessId, 'CARD-P6-W', 'active');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P6-W1');

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'P6-CITIZEN', 'phone' => '771112233', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $unauthorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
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
                'national_id' => '99060011011',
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
                'father_national_id' => '99060011001',
                'father_name' => 'أحمد محمد علي السالمي',
                'mother_national_id' => '99060011002',
                'mother_name' => 'فاطمة حسن صالح العمري',
                'birth_record_number' => 'REC-P6-100',
            ],
            'notes' => 'اختبار المرحلة السادسة',
        ]);

        $request = $submission->submit($citizen, $service->fresh(), (string) Str::uuid(), $preview);

        return compact('service', 'citizen', 'employee', 'unauthorizedEmployee', 'admin', 'request');
    }

    private function acceptAndPay(User $employee, User $citizen, CitizenServiceRequest $request): CitizenServiceRequest
    {
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);
        $accepted = $request->transitionTo(ServiceRequestStatus::Accepted, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($accepted, $citizen, 'jaib', '771112233');
        $res = $gateway->verifyAndProcess($accepted, 'jaib', $payment->payment_code, '771112233', 'p6-pay-'.Str::random(10));
        $this->assertSame('SUCCESS', $res['status']);

        return $accepted->fresh();
    }

    public function test_completion_blocked_before_accept_or_payment_or_appointment(): void
    {
        ['employee' => $employee, 'citizen' => $citizen, 'request' => $request] = $this->seedScenario();

        // Submitted (before accept) -> blocked
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $request), [
                'expected_version' => $request->review_version,
                'birth_record_number' => 'REC-NEW-1',
            ])
            ->assertUnprocessable();

        // Accepted, NOT paid yet -> blocked
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);
        $accepted = $request->transitionTo(ServiceRequestStatus::Accepted, $employee, context: [
            'expected_version' => $request->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request),
        ]);

        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $accepted), [
                'expected_version' => $accepted->review_version,
                'birth_record_number' => 'REC-NEW-2',
            ])
            ->assertUnprocessable();
        $this->assertSame('REC-P6-100', $accepted->fresh()->request_data['birth_record_number']);

        // Paid but NO active appointment -> blocked
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($accepted, $citizen, 'jaib', '771112233');
        $gateway->verifyAndProcess($accepted, 'jaib', $payment->payment_code, '771112233', 'p6-pay-noappt');
        CitizenAppointment::where('citizen_service_request_id', $accepted->id)->update(['status' => 'cancelled', 'active_request_key' => null]);

        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $accepted->fresh()), [
                'expected_version' => $accepted->fresh()->review_version,
                'birth_record_number' => 'REC-NEW-3',
            ])
            ->assertUnprocessable();
    }

    public function test_authorized_employee_saves_administrative_fields_with_audit_and_preserves_snapshots(): void
    {
        ['employee' => $employee, 'citizen' => $citizen, 'request' => $request] = $this->seedScenario();
        $ready = $this->acceptAndPay($employee, $citizen, $request);

        $beforeParents = $ready->request_data['parent_snapshots'];
        $beforeWitnesses = BirthCertificateWitness::where('citizen_service_request_id', $ready->id)->firstOrFail();
        $oldVersion = $ready->review_version;

        $this->actingAs($employee)
            ->get(route('employee.applications.review', $ready->id))
            ->assertOk()
            ->assertSee('استكمال البيانات الإدارية لواقعة الميلاد')
            ->assertSee('birth_record_number');

        $res = $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $ready), [
                'expected_version' => $oldVersion,
                'birth_record_number' => 'REC-P6-FINAL-777',
                'hospital_name' => 'مستشفى الثورة النموذجي',
                'birth_record_date' => '2025-06-02',
            ])
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'administrative_data' => [
                    'birth_record_number' => 'REC-P6-FINAL-777',
                    'hospital_name' => 'مستشفى الثورة النموذجي',
                    'birth_record_date' => '2025-06-02',
                ],
            ]);

        $updated = $ready->fresh();
        $this->assertSame($oldVersion + 1, $updated->review_version);
        $this->assertSame('REC-P6-FINAL-777', $updated->request_data['birth_record_number']);
        $this->assertSame('مستشفى الثورة النموذجي', $updated->request_data['hospital_name']);
        $this->assertSame('2025-06-02', $updated->request_data['birth_record_date']);

        // Parent & witness snapshots untouched
        $this->assertSame($beforeParents, $updated->request_data['parent_snapshots']);
        $this->assertSame($beforeWitnesses->name, BirthCertificateWitness::where('citizen_service_request_id', $ready->id)->firstOrFail()->name);

        // No issuance or PDF or completion happened in Phase 6
        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $ready->id)->count());
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $ready->id)->count());
        $this->assertSame('accepted', $updated->status);

        // Privacy-safe audit event recorded
        $audit = AuditEvent::where('event', 'birth_certificate.administrative_completed')
            ->where('subject_id', (string) $ready->id)
            ->latest('id')
            ->first();
        $this->assertNotNull($audit);
        $this->assertSame($employee->id, $audit->actor_id);
        $this->assertSame(['birth_record_number', 'hospital_name', 'birth_record_date'], $audit->changes['changed_fields']);
        $this->assertSame('REC-P6-100', $audit->changes['from']['birth_record_number']);
        $this->assertSame('REC-P6-FINAL-777', $audit->changes['to']['birth_record_number']);
    }

    public function test_role_isolation_blocks_citizen_admin_and_unauthorized_employee(): void
    {
        ['employee' => $employee, 'unauthorizedEmployee' => $otherEmp, 'admin' => $admin, 'citizen' => $citizen, 'request' => $request] = $this->seedScenario();
        $ready = $this->acceptAndPay($employee, $citizen, $request);

        foreach ([$citizen, $otherEmp, $admin] as $blocked) {
            $this->actingAs($blocked)
                ->postJson(route('employee.birth-certificates.administrative.update', $ready), [
                    'expected_version' => $ready->review_version,
                    'birth_record_number' => 'REC-HACK',
                ])
                ->assertForbidden();
        }

        $this->assertSame('REC-P6-100', $ready->fresh()->request_data['birth_record_number']);
    }

    public function test_rejects_extra_fields_and_parent_witness_tampering_and_future_date(): void
    {
        ['employee' => $employee, 'citizen' => $citizen, 'request' => $request] = $this->seedScenario();
        $ready = $this->acceptAndPay($employee, $citizen, $request);

        // Attempt to tamper father_name / parent_snapshots / status
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $ready), [
                'expected_version' => $ready->review_version,
                'birth_record_number' => 'REC-OK',
                'father_name' => 'أب مزور',
                'parent_snapshots' => [],
                'status' => 'completed',
            ])
            ->assertUnprocessable();

        // Future birth_record_date rejected
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $ready), [
                'expected_version' => $ready->review_version,
                'birth_record_number' => 'REC-OK',
                'birth_record_date' => now()->addDays(5)->toDateString(),
            ])
            ->assertUnprocessable();

        $this->assertSame('REC-P6-100', $ready->fresh()->request_data['birth_record_number']);
    }

    public function test_stale_version_conflict_and_lock_after_issuance(): void
    {
        ['employee' => $employee, 'citizen' => $citizen, 'request' => $request, 'service' => $service] = $this->seedScenario();
        $ready = $this->acceptAndPay($employee, $citizen, $request);

        // Stale expected_version returns 409 Conflict
        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $ready), [
                'expected_version' => max(0, $ready->review_version - 1),
                'birth_record_number' => 'REC-STALE',
            ])
            ->assertStatus(409);

        // Once a document exists for the request, edits are locked (409)
        (new CitizenDocument)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $ready->id,
            'document_type' => 'شهادة ميلاد',
            'document_type_code' => 'birth_certificate',
            'document_number' => 'BC-LOCK-001',
            'status' => 'active',
            'issued_at' => now()->toDateString(),
            'holder_snapshot' => ['name' => 'ياسر أحمد محمد السالمي'],
        ])->save();

        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $ready->fresh()), [
                'expected_version' => $ready->fresh()->review_version,
                'birth_record_number' => 'REC-AFTER-ISSUE',
            ])
            ->assertStatus(409);

        $this->assertSame('REC-P6-100', $ready->fresh()->request_data['birth_record_number']);
    }

    public function test_non_birth_certificate_service_returns_404(): void
    {
        ['employee' => $employee, 'citizen' => $citizen] = $this->seedScenario();
        $otherService = GovernmentService::where('code', 'identity-lost')->firstOrFail();
        $otherService->update(['is_active' => true, 'rules_approved' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $otherService->id,
            'can_review' => true,
            'granted_by' => $employee->id,
        ])->save();

        $lostReq = (new CitizenServiceRequest)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $otherService->id,
            'service_code' => $otherService->code,
            'status' => 'accepted',
            'reference' => 'REQ-LOST-P6-'.Str::random(5),
            'submitted_at' => now(),
        ]);
        $lostReq->save();

        $this->actingAs($employee)
            ->postJson(route('employee.birth-certificates.administrative.update', $lostReq), [
                'expected_version' => 0,
                'birth_record_number' => 'REC-WRONG-SERVICE',
            ])
            ->assertNotFound();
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
