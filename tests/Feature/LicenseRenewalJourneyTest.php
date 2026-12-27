<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\Institution;
use App\Models\LicenseRenewalSetting;
use App\Models\MedicalExam;
use App\Models\ServiceReviewPermission;
use App\Models\TrafficViolation;
use App\Models\User;
use App\Services\Issuance\IssueDocuments;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\MockWalletAccountService;
use App\Services\Review\ReviewSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class LicenseRenewalJourneyTest extends TestCase
{
    use RefreshDatabase;

    private User $citizen;

    private User $employee;

    private User $admin;

    private GovernmentService $service;

    private CitizenDocument $oldLicense;

    private int $personId;

    protected function setUp(): void
    {
        parent::setUp();
        config(['citizen_mock.enabled' => true]);

        $this->personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'license-renewal-test-01',
            'family_role' => 'head',
            'national_id' => '010199001122',
            'name' => 'أحمد علي محمد التجريبي',
            'father_name' => 'علي محمد',
            'mother_name' => 'فاطمة حسن',
            'gender' => 'ذكر',
            'birth_date' => '1990-05-15',
            'birth_place' => 'صنعاء',
            'nationality' => 'اليمنية',
            'phone' => '771234567',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->citizen = User::factory()->create([
            'name' => 'أحمد علي محمد التجريبي',
            'role' => 'citizen',
            'is_active' => true,
            'phone' => '771234567',
            'national_id' => '010199001122',
            'mock_person_id' => $this->personId,
        ]);

        $this->employee = User::factory()->create([
            'role' => 'employee',
            'is_active' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->service = GovernmentService::where('code', 'license-renewal')->firstOrFail();
        $this->service->forceFill([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'GOV-REG-2026',
            'renewal_statuses' => ['active', 'expired'],
            'renewal_window_days' => 365,
        ])->save();

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $this->employee->id,
            'government_service_id' => $this->service->id,
            'granted_by' => $this->admin->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'can_deliver' => true,
            'can_manage_finance' => true,
        ])->save();

        $this->oldLicense = (new CitizenDocument)->forceFill([
            'user_id' => $this->citizen->id,
            'government_service_id' => $this->service->id,
            'document_type' => 'رخصة القيادة',
            'document_type_code' => 'driving_license',
            'document_number' => 'DL-2021-00012345',
            'status' => 'active',
            'issued_at' => today()->subYears(5),
            'expires_at' => today()->addDays(45),
            'issued_by' => $this->admin->id,
            'issued_recorded_at' => now()->subYears(5),
            'holder_snapshot' => [
                'name' => $this->citizen->name,
                'national_id' => '010199001122',
                'license_class' => 'خصوصي',
                'blood_group' => 'O+',
            ],
            'workflow_version' => 0,
        ]);
        $this->oldLicense->save();
    }

    private function createApprovedMedicalExam(): MedicalExam
    {
        $institution = Institution::create([
            'type' => 'medical',
            'code' => 'MED-CTR-01',
            'name' => 'مركز الفحص الطبي المروري - صنعاء (تجريبي)',
            'city' => 'صنعاء',
            'is_active' => true,
        ]);

        $doctor = User::factory()->create(['role' => 'doctor', 'is_active' => true, 'institution_id' => $institution->id]);

        return MedicalExam::create([
            'institution_id' => $institution->id,
            'person_id' => $this->personId,
            'national_id' => '010199001122',
            'examiner_id' => $doctor->id,
            'examiner_name' => $doctor->name,
            'upper_limbs' => 'normal',
            'lower_limbs' => 'normal',
            'disability' => 'none',
            'vision' => 'normal',
            'uses_glasses' => false,
            'hearing' => 'normal',
            'psychological' => 'normal',
            'physical' => 'normal',
            'outcome' => 'fit',
            'status' => 'approved',
            'examined_at' => today(),
            'approved_at' => now(),
            'approved_by' => $doctor->id,
        ]);
    }

    public function test_absher_renewal_page_shows_license_dates_and_blocks_when_violations_or_medical_missing(): void
    {
        $violation = TrafficViolation::create([
            'user_id' => $this->citizen->id,
            'violation_number' => 'VIO-2026-1001',
            'description' => 'تجاوز السرعة المقررة',
            'amount' => '3000.00',
            'currency' => 'ريال يمني',
            'violation_date' => today()->subDays(10),
            'location' => 'شارع الستين - صنعاء',
            'status' => 'unpaid',
        ]);

        $this->actingAs($this->citizen)
            ->get('/citizen/applications/new?service=license-renewal')
            ->assertRedirect(route('citizen.license-renewal.index'));

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.license-renewal.progress'), [
                'step' => 2,
                'selected_license_id' => $this->oldLicense->id,
                'selected_years' => 5,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->actingAs($this->citizen)
            ->get(route('citizen.license-renewal.index'))
            ->assertOk()
            ->assertSee('data-lr-wizard', false)
            ->assertSee('DL-2021-00012345')
            ->assertSee('VIO-2026-1001');

        // محاولة التجهيز قبل سداد المخالفات والفحص الطبي تفشل
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 5,
            ])
            ->assertSessionHasErrors('violations');

        // سداد المخالفة عبر محفظة جيب مع OTP وإصدار إيصال
        $wallet = app(MockWalletAccountService::class)->ensureForCitizen($this->citizen, 'jaib', '771234567');
        $wallet->update(['balance' => '25000.00']);

        $otpRes = $this->actingAs($this->citizen)
            ->postJson(route('citizen.license-renewal.violations.otp', $violation->id), [
                'wallet_type' => 'jaib',
            ])
            ->assertOk();

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.license-renewal.violations.confirm', $violation->id), [
                'otp_code' => $otpRes->json('otp_code'),
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertSame('paid', $violation->fresh()->status);
        $this->assertSame('22000.00', $wallet->fresh()->balance);
        $this->assertNotNull($violation->fresh()->receipt_reference);

        // إيصال المخالفة PDF يعمل
        $this->actingAs($this->citizen)
            ->get(route('citizen.license-renewal.violations.receipt', $violation->id))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        // منع خصم نفس المخالفة مرة ثانية
        $this->actingAs($this->citizen)
            ->postJson(route('citizen.license-renewal.violations.otp', $violation->id), [
                'wallet_type' => 'jaib',
            ])
            ->assertStatus(422);

        // بعد سداد المخالفة، يظل التجديد محجوبًا حتى اعتماد الفحص الطبي الإلكتروني
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 5,
            ])
            ->assertSessionHasErrors('medical');
    }

    public function test_other_citizen_cannot_pay_or_view_another_citizens_violation(): void
    {
        $other = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $violation = TrafficViolation::create([
            'user_id' => $this->citizen->id,
            'violation_number' => 'VIO-2026-2002',
            'description' => 'وقوف ممنوع',
            'amount' => '2000.00',
            'currency' => 'ريال يمني',
            'violation_date' => today(),
            'status' => 'unpaid',
        ]);

        $this->actingAs($other)
            ->postJson(route('citizen.license-renewal.violations.otp', $violation->id), ['wallet_type' => 'jaib'])
            ->assertForbidden();
    }

    public function test_admin_can_configure_renewal_durations_and_fees_and_tampering_is_rejected(): void
    {
        $this->createApprovedMedicalExam();

        $setting = LicenseRenewalSetting::where('years', 10)->firstOrFail();
        $this->actingAs($this->admin)
            ->patch(route('admin.license-renewal-settings.update', $setting->id), [
                'label' => '10 سنوات محدثة',
                'fee' => '18500.00',
                'currency' => 'ريال يمني',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('18500.00', $setting->fresh()->fee);

        // رفض التلاعب بالرسوم من المتصفح
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 10,
                'fee' => '1.00',
            ])
            ->assertSessionHasErrors('fee');

        // إنشاء الطلب بالمدة المختارة يحتسب الرسوم المحدثة من لوحة الإدارة تلقائيًا
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 10,
            ])
            ->assertRedirect(route('citizen.license-renewal.index', ['step' => 5]));

        $request = CitizenServiceRequest::where('user_id', $this->citizen->id)
            ->where('service_code', 'license-renewal')
            ->sole();

        $this->assertSame('18500.00', $request->service_fee);
        $this->assertSame(10, data_get($request->request_data, 'renewal_years'));
        // الرخصة القديمة تبقى سارية حتى صدور الجديدة
        $this->assertSame('active', $this->oldLicense->fresh()->status);
    }

    public function test_full_end_to_end_renewal_payment_pre_issuance_recheck_and_superseding_old_license(): void
    {
        $this->createApprovedMedicalExam();

        // 1. تجهيز طلب التجديد لمدة 2 سنوات (دون اشتراط اختبار نظري أو عملي)
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 2,
            ])
            ->assertRedirect(route('citizen.license-renewal.index', ['step' => 5]));

        $request = CitizenServiceRequest::where('user_id', $this->citizen->id)
            ->where('service_code', 'license-renewal')
            ->sole();

        // منع تكرار طلب التجديد
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.prepare'), [
                'previous_document_id' => $this->oldLicense->id,
                'renewal_years' => 2,
            ])
            ->assertRedirect(route('citizen.license-renewal.index', ['step' => 5]));
        $this->assertSame(1, CitizenServiceRequest::where('user_id', $this->citizen->id)->where('service_code', 'license-renewal')->count());

        // 2. الدفع عبر منظومة جيب المطورة (OTP + خصم ذري)
        $otp = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $request), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
            ])
            ->assertOk();

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $request), [
                'wallet_type' => 'jaib',
                'payment_code' => $otp->json('payment_code'),
                'phone' => '771234567',
            ])
            ->assertOk()
            ->assertJsonPath('status', MockPaymentGateway::STATUS_SUCCESS);

        // 3. تأكيد الطلب وإرساله للاعتماد
        $this->actingAs($this->citizen)
            ->post(route('citizen.license-renewal.confirm', $request))
            ->assertRedirect(route('citizen.license-renewal.index', ['step' => 7]));

        // 4. مراجعة واعتماد الموظف للطلب عبر آلية الانتقال المخوّلة (under_review -> accepted -> approved)
        $request = $request->fresh()->transitionTo(ServiceRequestStatus::UnderReview, $this->employee);
        $request = $request->fresh()->transitionTo(ServiceRequestStatus::Accepted, $this->employee);
        $request = $request->fresh()->transitionTo(ServiceRequestStatus::Approved, $this->employee, context: [
            'visit_starts_at' => now()->addDays(4)->setTimezone(config('operations.timezone'))->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز المرور التجريبي - صنعاء',
        ]);

        // 5. اختبار إعادة التحقق قبل الإصدار: لو أُضيفت مخالفة جديدة قبل الإصدار، يُمنع الإصدار!
        $lateViolation = TrafficViolation::create([
            'user_id' => $this->citizen->id,
            'violation_number' => 'VIO-LATE-999',
            'description' => 'مخالفة جديدة قبل الإصدار',
            'amount' => '1500.00',
            'currency' => 'ريال يمني',
            'violation_date' => today(),
            'status' => 'unpaid',
        ]);

        $issuePayload = fn () => [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $request->fresh()->review_version,
            'expected_rules_version' => $this->service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request->fresh()),
            'previous_document_id' => $this->oldLicense->id,
        ];

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        try {
            app(IssueDocuments::class)->issue($this->employee, $request->fresh(), $issuePayload());
        } finally {
            // نُسدّد المخالفة المتأخرة ثم نُصدر الرخصة المجددة بنجاح
            $lateViolation->update(['status' => 'paid', 'paid_at' => now(), 'receipt_reference' => 'TRV-LATE-OK']);
            $issued = app(IssueDocuments::class)->issue($this->employee, $request->fresh(), $issuePayload());

            // التحقق من الصلاحية الجديدة (سنتان) + QR + إبطال الرخصة القديمة وحفظ السجل التاريخي
            $this->assertSame('active', $issued->status);
            $this->assertSame(today()->addYearsNoOverflow(2)->toDateString(), $issued->expires_at->toDateString());
            $this->assertNotNull($issued->verification_token);
            $this->assertSame($this->oldLicense->id, $issued->previous_document_id);
            $this->assertSame('superseded', $this->oldLicense->fresh()->status);

            // منع وجود رخصتين ساريتين لنفس المواطن من نفس الفئة
            $activeCount = CitizenDocument::where('user_id', $this->citizen->id)
                ->where('document_type_code', 'driving_license')
                ->where('status', 'active')
                ->count();
            $this->assertSame(1, $activeCount);

            // التحقق العام عبر QR للرخصة المجددة
            $this->get(route('documents.verify', ['token' => $issued->verification_token]))
                ->assertOk()
                ->assertSee($issued->document_number);
        }
    }
}
