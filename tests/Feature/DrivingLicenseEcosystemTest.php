<?php

namespace Tests\Feature;

use App\Models\DrivingLicense;
use App\Models\Institution;
use App\Models\LicenseApplication;
use App\Models\MedicalExam;
use App\Models\PracticalExam;
use App\Models\TheoryExam;
use App\Models\User;
use App\Models\VerificationCode;
use Database\Seeders\LicenseEcosystemSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DrivingLicenseEcosystemTest extends TestCase
{
    use RefreshDatabase;

    private User $citizen1;
    private User $citizen2;
    private User $doctor;
    private User $doctor2;
    private User $medManager;
    private User $theoryExaminer;
    private User $practicalExaminer;
    private User $trafficOfficer;
    private User $licenseHead;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('documents');
        $this->seed(LicenseEcosystemSeeder::class);

        $p1 = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lic_test_1', 'name' => 'أحمد عبد الله ناصر العمري', 'gender' => 'ذكر',
            'national_id' => '99010000901', 'birth_date' => '1985-04-10', 'birth_place' => 'صنعاء',
            'nationality' => 'يمني', 'family_role' => 'head', 'father_name' => 'عبد الله ناصر العمري',
            'mother_name' => 'هدى محمد الحارثي', 'phone' => '777000001', 'complete' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('mock_identity_cards')->insert([
            'person_id' => $p1, 'number' => '99010000901', 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $p2 = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lic_test_2', 'name' => 'خالد سالم الزبيدي', 'gender' => 'ذكر',
            'national_id' => '99010000902', 'birth_date' => '1992-07-15', 'birth_place' => 'عدن',
            'nationality' => 'يمني', 'family_role' => 'head', 'father_name' => 'سالم الزبيدي',
            'mother_name' => 'سعاد علي', 'phone' => '777000002', 'complete' => 1,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->citizen1 = User::factory()->create([
            'name' => 'أحمد عبد الله ناصر العمري', 'role' => 'citizen', 'national_id' => '99010000901',
            'mock_person_id' => $p1, 'phone' => '777000001', 'is_active' => true,
        ]);
        $this->citizen2 = User::factory()->create([
            'name' => 'خالد سالم الزبيدي', 'role' => 'citizen', 'national_id' => '99010000902',
            'mock_person_id' => $p2, 'phone' => '777000002', 'is_active' => true,
        ]);

        $this->doctor = User::where('email', 'doctor.central@partners.local')->firstOrFail();
        $this->doctor2 = User::where('email', 'doctor.city@partners.local')->firstOrFail();
        $this->medManager = User::where('email', 'medical.manager@partners.local')->firstOrFail();
        $this->theoryExaminer = User::where('email', 'theory.examiner@partners.local')->firstOrFail();
        $this->practicalExaminer = User::where('email', 'practical.examiner@partners.local')->firstOrFail();
        $this->trafficOfficer = User::where('email', 'traffic.officer@partners.local')->firstOrFail();
        $this->licenseHead = User::where('email', 'license.head@partners.local')->firstOrFail();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function recordAndApproveMedical(string $nationalId = '99010000901', string $outcome = 'fit'): array
    {
        $this->actingAs($this->doctor)->post(route('partners.exams.store', 'medical'), [
            'national_id' => $nationalId,
            'upper_limbs' => 'سليمة', 'lower_limbs' => 'سليمة', 'disability' => 'لا توجد',
            'vision' => 'سليم', 'uses_glasses' => 0, 'hearing' => 'سليم',
            'psychological' => 'مستقرة', 'physical' => $outcome === 'fit' ? 'لائقة' : 'غير لائقة',
            'outcome' => $outcome, 'examined_at' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $exam = MedicalExam::latest('id')->firstOrFail();
        $this->actingAs($this->doctor)->post(route('partners.exams.approve', ['medical', $exam->id]))->assertRedirect();
        $exam->refresh();

        return [$exam, $exam->code()];
    }

    private function recordAndApproveTheory(string $nationalId = '99010000901', int $eachScore = 22): array
    {
        $this->actingAs($this->theoryExaminer)->post(route('partners.exams.store', 'theory'), [
            'national_id' => $nationalId,
            'traffic_rules_score' => $eachScore, 'signs_score' => $eachScore,
            'mechanics_score' => $eachScore, 'first_aid_score' => $eachScore,
            'tested_at' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $exam = TheoryExam::latest('id')->firstOrFail();
        $this->actingAs($this->theoryExaminer)->post(route('partners.exams.approve', ['theory', $exam->id]))->assertRedirect();
        $exam->refresh();

        return [$exam, $exam->code()];
    }

    private function recordAndApprovePractical(string $nationalId = '99010000901', string $class = 'خصوصي', int $eachScore = 8): array
    {
        $this->actingAs($this->practicalExaminer)->post(route('partners.exams.store', 'practical'), [
            'national_id' => $nationalId, 'license_class' => $class,
            'vehicle_control_score' => $eachScore, 'start_stop_score' => $eachScore, 'signals_score' => $eachScore,
            'turning_score' => $eachScore, 'reversing_score' => $eachScore, 'parking_score' => $eachScore,
            'safe_driving_score' => $eachScore, 'tested_at' => now()->format('Y-m-d'),
        ])->assertRedirect();

        $exam = PracticalExam::latest('id')->firstOrFail();
        $this->actingAs($this->practicalExaminer)->post(route('partners.exams.approve', ['practical', $exam->id]))->assertRedirect();
        $exam->refresh();

        return [$exam, $exam->code()];
    }

    public function test_citizen_retrieves_own_civil_data_and_rejects_missing_or_foreign_national_id(): void
    {
        // 1. Valid citizen retrieves own civil registry data
        $res = $this->actingAs($this->citizen1)->post(route('citizen.license.start'), ['national_id' => '99010000901']);
        $app = LicenseApplication::where('user_id', $this->citizen1->id)->firstOrFail();
        $res->assertRedirect(route('citizen.license.show', $app));
        $this->assertSame('أحمد عبد الله ناصر العمري', $app->personal_data['name_ar']);
        $this->assertSame('99010000901', $app->personal_data['id_card_number']);

        // 2. Non-existent national ID is rejected
        $this->actingAs($this->citizen1)->post(route('citizen.license.start'), ['national_id' => '11111111111'])
            ->assertSessionHasErrors('national_id');

        // 3. Unauthorized access: citizen1 cannot start with citizen2's national ID
        $this->actingAs($this->citizen1)->post(route('citizen.license.start'), ['national_id' => '99010000902'])
            ->assertSessionHasErrors('national_id');

        // Citizen2 cannot view citizen1's application
        $this->actingAs($this->citizen2)->get(route('citizen.license.show', $app))->assertForbidden();
    }

    public function test_partner_exams_issue_codes_only_for_passing_results_and_notify_citizen(): void
    {
        // Failing exams must NOT issue codes
        [$unfitMed, $unfitCode] = $this->recordAndApproveMedical('99010000901', 'unfit');
        $this->assertSame('approved', $unfitMed->status);
        $this->assertNull($unfitCode);

        [$failTheory, $failTheoryCode] = $this->recordAndApproveTheory('99010000901', 10);
        $this->assertFalse((bool) $failTheory->passed);
        $this->assertNull($failTheoryCode);

        [$failPractical, $failPracticalCode] = $this->recordAndApprovePractical('99010000901', 'خصوصي', 4);
        $this->assertFalse((bool) $failPractical->passed);
        $this->assertNull($failPracticalCode);

        // Passing exams DO issue prefixed codes, in-app notifications, and simulated SMS
        [, $medCode] = $this->recordAndApproveMedical('99010000901', 'fit');
        [, $thyCode] = $this->recordAndApproveTheory('99010000901', 22);
        [, $prcCode] = $this->recordAndApprovePractical('99010000901', 'خصوصي', 8);

        $this->assertStringStartsWith('MED-', $medCode->plain());
        $this->assertStringStartsWith('THY-', $thyCode->plain());
        $this->assertStringStartsWith('PRC-', $prcCode->plain());
        $this->assertGreaterThanOrEqual(3, $this->citizen1->notifications()->count());
        $this->assertSame(3, DB::table('simulated_sms_messages')->where('national_id', '99010000901')->count());
    }

    public function test_code_security_wrong_foreign_expired_and_reuse_rejected(): void
    {
        [, $med1] = $this->recordAndApproveMedical('99010000901', 'fit');
        [, $med2] = $this->recordAndApproveMedical('99010000902', 'fit');
        [, $thy1] = $this->recordAndApproveTheory('99010000901', 22);
        $thy1->forceFill(['expires_at' => now()->subDay()])->save();

        $this->actingAs($this->citizen1)->post(route('citizen.license.start'), ['national_id' => '99010000901']);
        $app1 = LicenseApplication::where('user_id', $this->citizen1->id)->firstOrFail();

        // Wrong code rejected
        $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $app1), ['code' => 'MED-ZZZZZZ'])
            ->assertSessionHasErrors('code');

        // Foreign citizen's code rejected
        $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $app1), ['code' => $med2->plain()])
            ->assertSessionHasErrors('code');

        // Expired code rejected
        $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $app1), ['code' => $thy1->plain()])
            ->assertSessionHasErrors('code');

        // Valid code succeeds
        $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $app1), ['code' => $med1->plain()])
            ->assertSessionHasNoErrors();

        // Reuse in another application of the same citizen is rejected
        $otherApp = LicenseApplication::create([
            'reference' => 'DL-TEST-OTHER', 'user_id' => $this->citizen1->id,
            'person_id' => $this->citizen1->mock_person_id, 'national_id' => '99010000901', 'status' => 'draft',
        ]);
        $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $otherApp), ['code' => $med1->plain()])
            ->assertSessionHasErrors('code');
    }

    public function test_role_isolation_and_manager_code_revocation(): void
    {
        // Doctor cannot access theory exam routes or traffic dashboard
        $this->actingAs($this->doctor)->get(route('partners.exams.create', 'theory'))->assertForbidden();
        $this->actingAs($this->doctor)->get(route('traffic_officer.dashboard'))->assertForbidden();

        // Doctor from institution 2 cannot view institution 1's medical exam
        [$medExam, $medCode] = $this->recordAndApproveMedical('99010000901', 'fit');
        $this->actingAs($this->doctor2)->get(route('partners.exams.show', ['medical', $medExam->id]))->assertForbidden();

        // Medical manager of same institution CAN view and revoke active code
        $this->actingAs($this->medManager)->get(route('partners.exams.show', ['medical', $medExam->id]))->assertOk();
        $this->actingAs($this->medManager)->post(route('partners.codes.revoke', $medCode->id))->assertRedirect();
        $this->assertSame('revoked', $medCode->fresh()->status);

        // Admin overview accessible to admin, forbidden to citizen
        $this->actingAs($this->admin)->get(route('admin.partners'))->assertOk();
        $this->actingAs($this->citizen1)->get(route('admin.partners'))->assertForbidden();
    }

    public function test_full_end_to_end_lifecycle_from_partner_exams_to_license_issuance_and_pdf(): void
    {
        // 1-3: Partner systems record & approve all 3 exams
        [, $med] = $this->recordAndApproveMedical('99010000901', 'fit');
        [, $thy] = $this->recordAndApproveTheory('99010000901', 23);
        [, $prc] = $this->recordAndApprovePractical('99010000901', 'خصوصي', 9);

        // 4-5: Citizen enters national ID and retrieves civil data
        $this->actingAs($this->citizen1)->post(route('citizen.license.start'), ['national_id' => '99010000901']);
        $app = LicenseApplication::where('user_id', $this->citizen1->id)->firstOrFail();

        // Cannot submit before entering all 3 codes and extra fields
        $this->actingAs($this->citizen1)->post(route('citizen.license.submit', $app), ['declaration' => 1])
            ->assertSessionHasErrors('application');

        // 6-7: Citizen enters all 3 codes sequentially in the unified code field
        foreach ([$med->plain(), $thy->plain(), $prc->plain()] as $plain) {
            $this->actingAs($this->citizen1)->post(route('citizen.license.redeem', $app), ['code' => $plain])
                ->assertSessionHasNoErrors();
        }

        // Fill extra fields with mismatched class first -> submission must fail
        $this->actingAs($this->citizen1)->post(route('citizen.license.extra', $app), [
            'license_class' => 'نقل ثقيل', 'name_en' => 'Ahmed Abdullah Al-Amri',
            'religion' => 'مسلم', 'marital_status' => 'متزوج', 'profession' => 'مهندس',
            'education_level' => 'جامعي', 'blood_type' => 'O+', 'city' => 'صنعاء',
        ])->assertSessionHasNoErrors();
        $this->actingAs($this->citizen1)->post(route('citizen.license.submit', $app), ['declaration' => 1])
            ->assertSessionHasErrors('application');

        // Correct license class to match practical exam ('خصوصي') and submit
        $this->actingAs($this->citizen1)->post(route('citizen.license.extra', $app), ['license_class' => 'خصوصي'])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->citizen1)->post(route('citizen.license.submit', $app), ['declaration' => 1])
            ->assertSessionHasNoErrors();

        $app->refresh();
        $this->assertSame('submitted', $app->status);
        $this->assertSame('used', $med->fresh()->status);

        // License head cannot approve before traffic officer refers
        $this->actingAs($this->licenseHead)->post(route('traffic.applications.head', $app), ['action' => 'approve'])
            ->assertForbidden();

        // 9: Traffic officer reviews and refers to license head
        $this->actingAs($this->trafficOfficer)->get(route('traffic_officer.dashboard'))->assertOk()->assertSee($app->reference);
        $this->actingAs($this->trafficOfficer)->get(route('traffic.applications.show', $app))->assertOk();
        $this->actingAs($this->trafficOfficer)->post(route('traffic.applications.officer', $app), [
            'action' => 'refer', 'reason' => 'جميع الوثائق والأكواد مستوفاة.',
        ])->assertSessionHasNoErrors();
        $this->assertSame('referred', $app->fresh()->status);

        // 10-11: License head approves and issues the driving license
        $this->actingAs($this->licenseHead)->get(route('license_head.dashboard'))->assertOk()->assertSee($app->reference);
        $this->actingAs($this->licenseHead)->post(route('traffic.applications.head', $app), [
            'action' => 'approve', 'reason' => 'معتمد للإصدار.',
        ])->assertSessionHasNoErrors();

        $app->refresh();
        $this->assertSame('issued', $app->status);
        $license = DrivingLicense::where('license_application_id', $app->id)->firstOrFail();
        $this->assertNotNull($license->citizen_document_id);

        // Form PDF and License Card PDF both render properly
        $this->actingAs($this->licenseHead)->get(route('traffic.applications.form', $app))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->licenseHead)->get(route('traffic.licenses.card', $license))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_partner_hub_and_existing_public_pages_continue_working(): void
    {
        $this->get(route('partners.hub'))->assertOk()->assertSee('الأنظمة والجهات المرتبطة');
        $this->get(route('home'))->assertOk();
        $this->get(route('services.driving-licenses'))->assertOk();
    }
}
