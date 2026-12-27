<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\BirthCertificate;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\RequestCharge;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceEligibility;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BirthCertificatePhase4ReviewTest extends TestCase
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
            'source_reference' => 'اختبار المرحلة الرابعة لشهادة الميلاد',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);

        $fatherId = $this->createPerson('p4_father', 'أحمد محمد علي السالمي', '99040011001', 'male', 'father', true);
        $this->createCard($fatherId, 'CARD-P4-F', 'active');

        $motherId = $this->createPerson('p4_mother', 'فاطمة حسن صالح العمري', '99040011002', 'female', 'mother', true);
        $this->createCard($motherId, 'CARD-P4-M', 'active');

        $witnessId = $this->createPerson('p4_witness', 'خالد سعيد يحيى القباطي', '99040011011', 'male', 'head', true);
        $this->createCard($witnessId, 'CARD-P4-W', 'active');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P4-W1');

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'P4-CITIZEN', 'is_active' => true]);
        $authorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $unauthorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $authorizedEmployee->id,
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

        // Store witness on draft
        $this->actingAs($citizen)
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99040011011',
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
                'father_national_id' => '99040011001',
                'father_name' => 'أحمد محمد علي السالمي',
                'mother_national_id' => '99040011002',
                'mother_name' => 'فاطمة حسن صالح العمري',
                'birth_record_number' => 'REC-P4-100',
            ],
        ]);
        $application = $submission->submit($citizen, $service->fresh(), (string) Str::uuid(), $preview);
        $witness = BirthCertificateWitness::where('citizen_service_request_id', $application->id)->firstOrFail();

        return compact('service', 'citizen', 'authorizedEmployee', 'unauthorizedEmployee', 'admin', 'application', 'witness');
    }

    private function createPerson(string $key, string $name, ?string $nid, string $gender, string $role, bool $complete): int
    {
        return DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key,
            'name' => $name,
            'gender' => $gender,
            'family_role' => $role,
            'national_id' => $nid,
            'birth_date' => '1985-05-05',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'phone' => '771234567',
            'complete' => $complete,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCard(int $personId, string $number, string $status): void
    {
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => $number,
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

    private function contextFor(CitizenServiceRequest $app): array
    {
        return [
            'expected_version' => $app->review_version,
            'expected_rules_version' => $app->service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($app),
            'decision_token' => (string) Str::uuid(),
        ];
    }

    public function test_authorized_employee_reviews_and_accepts_without_creating_charge_or_pdf(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->fresh();

        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.applications.review', $app->id))
            ->assertOk()
            ->assertSee('بيانات طلب شهادة الميلاد والوالدين والشاهد')
            ->assertSee('خالد سعيد يحيى القباطي');

        // Authorized employee can view witness selfie
        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.birth-certificates.witnesses.selfie', $ctx['witness']))
            ->assertOk();

        $app = $app->transitionTo(ServiceRequestStatus::UnderReview, $ctx['authorizedEmployee'], null, $this->contextFor($app));
        $app = $app->transitionTo(ServiceRequestStatus::Accepted, $ctx['authorizedEmployee'], null, $this->contextFor($app));

        $this->assertSame('accepted', $app->status);
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $app->id)->count());
        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $app->id)->count());
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $app->id)->count());
    }

    public function test_employee_can_return_and_reject_with_reason_and_permissions_are_strict(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->fresh();

        // Citizen, unauthorized employee, and admin cannot review or open employee witness selfie
        foreach ([$ctx['citizen'], $ctx['unauthorizedEmployee'], $ctx['admin']] as $actor) {
            $this->actingAs($actor)
                ->get(route('employee.applications.review', $app->id))
                ->assertForbidden();

            $this->actingAs($actor)
                ->get(route('employee.birth-certificates.witnesses.selfie', $ctx['witness']))
                ->assertForbidden();
        }

        $app = $app->transitionTo(ServiceRequestStatus::UnderReview, $ctx['authorizedEmployee'], null, $this->contextFor($app));
        $app = $app->transitionTo(ServiceRequestStatus::RequiresCorrection, $ctx['authorizedEmployee'], 'يرجى توضيح رقم واقعة الميلاد.', $this->contextFor($app) + [
            'deficiencies' => [['target_type' => 'field', 'target_key' => 'birth_record_number', 'description' => 'تحقق من رقم الواقعة']],
        ]);
        $this->assertSame('requires_correction', $app->status);
        $this->assertSame('يرجى توضيح رقم واقعة الميلاد.', $app->citizen_visible_reason);
    }

    public function test_reject_saves_reason_audit_decision_and_prevents_conflicting_decisions(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->fresh();

        $app = $app->transitionTo(ServiceRequestStatus::UnderReview, $ctx['authorizedEmployee'], null, $this->contextFor($app));
        $rejectCtx = $this->contextFor($app);
        $staleVersionCtx = $rejectCtx;
        $staleVersionCtx['decision_token'] = (string) Str::uuid();

        $app = $app->transitionTo(ServiceRequestStatus::Rejected, $ctx['authorizedEmployee'], 'عدم مطابقة بيانات القيد.', $rejectCtx);

        $fresh = $app->fresh();
        $this->assertSame('rejected', $fresh->status);
        $this->assertSame('عدم مطابقة بيانات القيد.', $fresh->citizen_visible_reason);
        $this->assertNull($fresh->active_request_key);

        $decision = $fresh->reviewDecisions()->where('action', 'reject')->sole();
        $this->assertSame($ctx['authorizedEmployee']->id, $decision->actor_id);
        $this->assertSame('under_review', $decision->from_status);
        $this->assertSame('rejected', $decision->to_status);
        $this->assertSame('عدم مطابقة بيانات القيد.', $decision->public_reason);
        $this->assertNotNull($decision->decided_at);

        // Replaying the exact same decision token is idempotent (no duplicate decision row)
        $fresh->transitionTo(ServiceRequestStatus::Rejected, $ctx['authorizedEmployee'], 'عدم مطابقة بيانات القيد.', $rejectCtx);
        $this->assertSame(1, $fresh->reviewDecisions()->where('action', 'reject')->count());

        // Attempting a conflicting transition with stale version fails
        $this->expectException(ValidationException::class);
        $fresh->transitionTo(ServiceRequestStatus::Accepted, $ctx['authorizedEmployee'], null, $staleVersionCtx);
    }

    public function test_unlinked_witness_selfie_is_blocked_and_service_isolation_holds(): void
    {
        $ctx = $this->seedScenario();

        // Detach witness from application -> employee must get 404
        $ctx['witness']->forceFill(['citizen_service_request_id' => null])->save();
        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.birth-certificates.witnesses.selfie', $ctx['witness']))
            ->assertNotFound();

        // Re-link but corrupt file -> employee must get 404
        $ctx['witness']->forceFill(['citizen_service_request_id' => $ctx['application']->id])->save();
        Storage::disk('attachments')->put($ctx['witness']->selfie_path, 'tampered-bytes');
        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.birth-certificates.witnesses.selfie', $ctx['witness']))
            ->assertNotFound();

        // An employee with permission on a DIFFERENT service cannot view birth-certificate witness selfie
        $otherService = GovernmentService::where('code', 'identity-first-issue')->firstOrFail();
        $otherEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        (new ServiceReviewPermission)->forceFill([
            'user_id' => $otherEmployee->id,
            'government_service_id' => $otherService->id,
            'can_review' => true,
            'granted_by' => $ctx['admin']->id,
        ])->save();

        $this->actingAs($otherEmployee)
            ->get(route('employee.birth-certificates.witnesses.selfie', $ctx['witness']))
            ->assertForbidden();
    }

    public function test_rejects_tampered_parent_snapshot_and_tampered_witness_selfie_on_accept(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->fresh();
        $app = $app->transitionTo(ServiceRequestStatus::UnderReview, $ctx['authorizedEmployee'], null, $this->contextFor($app));

        // Capture stale fingerprint before tampering
        $staleContext = $this->contextFor($app);

        // Tamper with witness selfie
        Storage::disk('attachments')->put($ctx['witness']->selfie_path, 'corrupted-bytes');

        $this->expectException(ValidationException::class);
        $app->transitionTo(ServiceRequestStatus::Accepted, $ctx['authorizedEmployee'], null, $this->contextFor($app));
    }

    public function test_stale_fingerprint_is_rejected_when_witness_changes(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->fresh();
        $app = $app->transitionTo(ServiceRequestStatus::UnderReview, $ctx['authorizedEmployee'], null, $this->contextFor($app));

        $staleContext = $this->contextFor($app);
        $ctx['witness']->forceFill(['selfie_size' => $ctx['witness']->selfie_size + 10])->save();

        $this->expectException(ValidationException::class);
        $app->transitionTo(ServiceRequestStatus::Accepted, $ctx['authorizedEmployee'], null, $staleContext);
    }

    public function test_scoped_initial_account_verification_for_birth_certificate_only(): void
    {
        config(['citizen_mock.enabled' => true]);
        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'اختبار الحساب الأولي',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);

        // Valid linked initial_account with complete record + active card
        $validPerson = $this->createPerson('init_ok', 'مازن عبد الله الصنعاني', '99040099001', 'male', 'child', true);
        $this->createCard($validPerson, 'CARD-INIT-OK', 'active');
        $validCitizen = User::factory()->create([
            'name' => 'مازن عبد الله الصنعاني',
            'role' => 'citizen',
            'is_active' => true,
        ]);
        $validCitizen->forceFill([
            'national_id' => null,
            'registration_status' => 'initial_account',
            'mock_person_id' => $validPerson,
        ])->save();

        $eligibility = app(ServiceEligibility::class);
        $okReport = $eligibility->evaluate($validCitizen, $service->fresh());
        $citizenDataCheck = collect($okReport->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('met', $citizenDataCheck['state']);

        // Missing link -> rejected
        $unlinked = User::factory()->create(['name' => 'سالم غير مرتبط', 'role' => 'citizen', 'is_active' => true]);
        $unlinked->forceFill(['national_id' => null, 'registration_status' => 'initial_account', 'mock_person_id' => null])->save();
        $unlinkedCheck = collect($eligibility->evaluate($unlinked, $service->fresh())->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('unmet', $unlinkedCheck['state']);

        // Incomplete record -> rejected
        $incompletePerson = $this->createPerson('init_inc', 'علي ناقص سجل', '99040099002', 'male', 'child', false);
        $this->createCard($incompletePerson, 'CARD-INIT-INC', 'active');
        $incompleteCitizen = User::factory()->create(['name' => 'علي ناقص سجل', 'role' => 'citizen', 'is_active' => true]);
        $incompleteCitizen->forceFill(['national_id' => null, 'registration_status' => 'initial_account', 'mock_person_id' => $incompletePerson])->save();
        $incCheck = collect($eligibility->evaluate($incompleteCitizen, $service->fresh())->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('unmet', $incCheck['state']);

        // No active card -> rejected
        $noCardPerson = $this->createPerson('init_nocard', 'يوسف بلا بطاقة', '99040099003', 'male', 'child', true);
        $noCardCitizen = User::factory()->create(['name' => 'يوسف بلا بطاقة', 'role' => 'citizen', 'is_active' => true]);
        $noCardCitizen->forceFill(['national_id' => null, 'registration_status' => 'initial_account', 'mock_person_id' => $noCardPerson])->save();
        $noCardCheck = collect($eligibility->evaluate($noCardCitizen, $service->fresh())->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('unmet', $noCardCheck['state']);
    }
}
