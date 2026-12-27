<?php

namespace Tests\Feature;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\ManualPayment;
use App\Models\MockWalletAccount;
use App\Models\MockWalletPayment;
use App\Models\MockWalletTransaction;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\MockWalletAccountService;
use Database\Seeders\MockWalletDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MockWalletPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $citizen;

    private User $admin;

    private CitizenServiceRequest $application;

    private RequestCharge $charge;

    protected function setUp(): void
    {
        parent::setUp();

        $this->citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true, 'phone' => '771234567']);
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $service = GovernmentService::firstOrCreate(
            ['code' => 'identity-first-issue'],
            [
                'name' => 'إصدار بطاقة شخصية',
                'document_type' => 'identity_card',
                'operation' => 'first_issue',
                'is_active' => true,
                'rules_approved' => true,
            ]
        );
        $service->update(['is_active' => true, 'rules_approved' => true]);

        $this->application = (new CitizenServiceRequest)->forceFill([
            'user_id' => $this->citizen->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'status' => 'accepted',
            'service_fee' => '3500.00',
            'service_currency' => 'ريال يمني',
            'reference' => 'REQ-TEST-2026-001',
            'submitted_at' => now(),
        ]);
        $this->application->save();

        $this->charge = (new RequestCharge)->forceFill([
            'user_id' => $this->citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $this->application->id,
            'amount' => '3500.00',
            'currency' => 'ريال يمني',
            'status' => 'due',
            'invoice_number' => 'INV-2026001',
        ]);
        $this->charge->save();
    }

    public function test_citizen_can_view_payment_details(): void
    {
        $response = $this->actingAs($this->citizen)
            ->getJson(route('citizen.applications.payment-details', $this->application));

        $response->assertOk()
            ->assertJson([
                'reference' => 'REQ-TEST-2026-001',
                'amount' => '3500.00',
                'is_paid' => false,
                'status_label' => 'بانتظار السداد',
            ]);
    }

    public function test_citizen_can_request_otp_for_jaib_and_jawali(): void
    {
        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $this->application), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
            ]);

        $response->assertOk()
            ->assertJsonStructure(['ok', 'payment_code', 'message']);

        $this->assertDatabaseHas('mock_wallet_payments', [
            'citizen_service_request_id' => $this->application->id,
            'wallet_type' => 'jaib',
            'status' => 'PENDING',
        ]);
    }

    public function test_successful_payment_with_jaib(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'SUCCESS',
            ]);

        $this->assertDatabaseHas('request_charges', [
            'id' => $this->charge->id,
            'status' => 'paid',
        ]);

        $this->assertDatabaseHas('mock_wallet_payments', [
            'id' => $payment->id,
            'status' => 'SUCCESS',
        ]);
    }

    public function test_citizen_can_download_a_mock_receipt_only_after_verified_payment(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');
        $this->actingAs($this->citizen)->postJson(route('citizen.applications.payment-verify', $this->application), [
            'wallet_type' => 'jaib', 'payment_code' => $payment->payment_code, 'phone' => '771234567',
        ])->assertOk();

        $this->get(route('citizen.applications.payment-receipt.pdf', $this->application))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_successful_payment_with_jawali(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jawali', '771234567');

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jawali',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ]);

        $response->assertOk()
            ->assertJson([
                'status' => 'SUCCESS',
            ]);

        $this->assertSame('paid', $this->charge->fresh()->status);
    }

    public function test_payment_fails_when_phone_does_not_match_applicant(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '770000000', // رقم مختلف عن رقم صاحب الطلب
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'FAILED',
            ]);
        $this->assertStringContainsString('غير مطابق لرقم هاتف صاحب الطلب', $response->json('message'));
    }

    public function test_amount_tampering_in_request_is_rejected_and_fee_is_always_from_database(): void
    {
        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $this->application), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
                'amount' => '10.00',
            ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors('amount');

        $ok = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $this->application), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
            ]);

        $ok->assertOk()->assertJsonPath('amount', '3500.00');
    }

    public function test_appointment_and_visit_instructions_are_generated_upon_successful_payment(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ])
            ->assertOk();

        // فحص وجود حجز موعد الحضور للمواطن
        $this->assertDatabaseHas('citizen_appointments', [
            'citizen_service_request_id' => $this->application->id,
            'status' => 'booked',
        ]);

        // فحص استجابة تفاصيل الطلب والموعد
        $details = $this->actingAs($this->citizen)
            ->getJson(route('citizen.applications.payment-details', $this->application))
            ->assertOk();

        $this->assertTrue($details->json('is_paid'));
        $this->assertNotNull($details->json('appointment'));
        $this->assertNotEmpty($details->json('appointment.instructions'));
    }

    public function test_payment_failure_with_incorrect_code(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => '000000', // كود خاطئ
                'phone' => '771234567',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'FAILED',
            ]);

        $this->assertSame('due', $this->charge->fresh()->status);
    }

    public function test_payment_simulation_failed_code_999999(): void
    {
        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => '999999',
                'phone' => '771234567',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'FAILED',
            ]);
    }

    public function test_payment_simulation_expired_code_888888(): void
    {
        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jawali',
                'payment_code' => '888888',
                'phone' => '771234567',
            ]);

        $response->assertStatus(410)
            ->assertJson([
                'status' => 'EXPIRED',
            ]);
    }

    public function test_cannot_pay_already_paid_charge(): void
    {
        $this->charge->forceFill(['status' => 'paid'])->save();

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => '123456',
                'phone' => '771234567',
            ]);

        $response->assertStatus(409)
            ->assertJson([
                'status' => 'ALREADY_USED',
            ]);
    }

    public function test_admin_can_view_mock_payments_dashboard(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.mock-payments.index'));

        $response->assertOk()
            ->assertSee('إدارة المدفوعات الإلكترونية والتقارير المالية');
    }

    public function test_wallet_balance_is_verified_and_deducted_atomically(): void
    {
        $accounts = app(MockWalletAccountService::class);
        $wallet = $accounts->ensureForCitizen($this->citizen, 'jaib', '771234567');
        $wallet->update(['balance' => '10000.00']);

        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567', $wallet->id);

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
                'idempotency_key' => 'IDEM-BAL-001',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'SUCCESS')
            ->assertJsonPath('balance_after', '6500.00');

        $this->assertSame('6500.00', $wallet->fresh()->balance);
        $this->assertDatabaseHas('mock_wallet_transactions', [
            'mock_wallet_account_id' => $wallet->id,
            'mock_wallet_payment_id' => $payment->id,
            'type' => MockWalletTransaction::TYPE_DEBIT,
            'amount' => '3500.00',
            'balance_before' => '10000.00',
            'balance_after' => '6500.00',
        ]);

        // إعادة نفس مفتاح Idempotency لا يخصم مرة أخرى
        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
                'idempotency_key' => 'IDEM-BAL-001',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'SUCCESS');

        $this->assertSame('6500.00', $wallet->fresh()->balance);
    }

    public function test_payment_fails_when_wallet_balance_is_insufficient(): void
    {
        $wallet = app(MockWalletAccountService::class)->ensureForCitizen($this->citizen, 'jawali', '771234567');
        $wallet->update(['balance' => '1000.00']);

        $payment = app(MockPaymentGateway::class)->generatePaymentCode($this->application, $this->citizen, 'jawali', '771234567', $wallet->id);

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jawali',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ])
            ->assertStatus(422)
            ->assertJsonPath('status', 'FAILED');

        $this->assertSame('1000.00', $wallet->fresh()->balance);
        $this->assertSame('due', $this->charge->fresh()->status);
    }

    public function test_citizen_cannot_access_or_topup_another_citizens_wallet(): void
    {
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'is_active' => true, 'phone' => '779999999']);
        $otherWallet = app(MockWalletAccountService::class)->ensureForCitizen($otherCitizen, 'jaib', '779999999');

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $this->application), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
                'wallet_account_id' => $otherWallet->id,
            ])
            ->assertForbidden();

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.mock-wallets.topup', $otherWallet->id), [
                'amount' => 5000,
            ])
            ->assertForbidden();
    }

    public function test_citizen_can_cancel_pending_payment(): void
    {
        $payment = app(MockPaymentGateway::class)->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-cancel', $this->application), [
                'payment_id' => $payment->id,
            ])
            ->assertOk()
            ->assertJsonPath('status', 'CANCELLED');

        $this->assertDatabaseHas('mock_wallet_payments', [
            'id' => $payment->id,
            'status' => 'CANCELLED',
        ]);
        $this->assertSame('due', $this->charge->fresh()->status);
    }

    public function test_qr_receipt_verification_and_admin_refund_flow(): void
    {
        $wallet = app(MockWalletAccountService::class)->ensureForCitizen($this->citizen, 'jaib', '771234567');
        $wallet->update(['balance' => '20000.00']);

        $payment = app(MockPaymentGateway::class)->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567', $wallet->id);

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ])
            ->assertOk();

        $payment->refresh();
        $this->assertNotNull($payment->verification_token);
        $this->assertSame('16500.00', $wallet->fresh()->balance);

        // التحقق العام عبر رابط QR
        $this->get(route('payments.verify.token', ['token' => $payment->verification_token]))
            ->assertOk()
            ->assertSee('إيصال دفع إلكتروني تجريبي صالح ومؤكد في المنصة')
            ->assertSee($payment->transaction_reference);

        // استرداد المبلغ من لوحة الإدارة
        $this->actingAs($this->admin)
            ->post(route('admin.mock-payments.refund', $payment->id), [
                'reason' => 'طلب المواطن إلغاء المعاملة قبل الإصدار',
            ])
            ->assertRedirect();

        $this->assertSame('REFUNDED', $payment->fresh()->status);
        $this->assertSame('refunded', $this->charge->fresh()->status);
        $this->assertSame('20000.00', $wallet->fresh()->balance);

        // التحقق عبر QR بعد الاسترداد يظهر أنه مسترد
        $this->get(route('payments.verify.token', ['token' => $payment->verification_token]))
            ->assertOk()
            ->assertSee('إيصال دفع مسترد');
    }

    public function test_refund_is_blocked_after_document_is_issued(): void
    {
        $payment = app(MockPaymentGateway::class)->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567');
        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ])
            ->assertOk();

        (new CitizenDocument)->forceFill([
            'user_id' => $this->citizen->id,
            'government_service_id' => $this->application->government_service_id,
            'citizen_service_request_id' => $this->application->id,
            'document_type' => 'بطاقة شخصية',
            'document_type_code' => 'identity',
            'document_number' => 'ID-TEST-999',
            'status' => 'active',
            'issued_at' => today(),
            'issued_by' => $this->admin->id,
            'issued_recorded_at' => now(),
        ])->save();

        $this->actingAs($this->admin)
            ->post(route('admin.mock-payments.refund', $payment->id), [
                'reason' => 'محاولة استرداد بعد الإصدار',
            ])
            ->assertSessionHasErrors('payment');

        $this->assertSame('SUCCESS', $payment->fresh()->status);
    }

    public function test_cannot_pay_via_wallet_if_already_paid_manually(): void
    {
        (new ManualPayment)->forceFill([
            'request_charge_id' => $this->charge->id,
            'amount' => '3500.00',
            'currency' => 'ريال يمني',
            'receipt_reference' => 'MAN-REC-001',
            'method' => 'cash',
            'paid_at' => today(),
            'recorded_by' => $this->admin->id,
            'recorded_at' => now(),
        ])->save();
        $this->charge->forceFill(['status' => 'paid'])->save();

        $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-otp', $this->application), [
                'wallet_type' => 'jaib',
                'phone' => '771234567',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('charge');
    }

    public function test_citizen_payments_page_and_admin_csv_export_and_demo_seeder(): void
    {
        $this->seed(MockWalletDemoSeeder::class);
        $this->assertGreaterThanOrEqual(6, MockWalletAccount::where('is_demo_preset', true)->count());

        $this->actingAs($this->citizen)
            ->get(route('citizen.payments.index'))
            ->assertOk()
            ->assertSee('محافظي الإلكترونية التجريبية');

        $this->actingAs($this->admin)
            ->get(route('admin.mock-payments.export'))
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_electronic_wallet_payment_works_for_all_eight_core_services_and_gates_issuance(): void
    {
        $eightServices = [
            ['identity-first-issue', 'إصدار البطاقة الشخصية', 'identity', 'issue', '3500.00', 'accepted'],
            ['identity-renewal', 'تجديد البطاقة الشخصية', 'identity', 'renewal', '3000.00', 'accepted'],
            ['identity-lost', 'بدل فاقد البطاقة الشخصية', 'identity', 'replacement', '4000.00', 'approved'],
            ['birth-certificate-first-issue', 'إصدار شهادة الميلاد', 'birth_certificate', 'issue', '1500.00', 'accepted'],
            ['passport-first-issue', 'إصدار جواز السفر', 'passport', 'issue', '12000.00', 'accepted'],
            ['passport-renewal', 'تجديد جواز السفر', 'passport', 'renewal', '9500.00', 'approved'],
            ['license-first-issue', 'إصدار رخصة القيادة', 'driving_license', 'issue', '6000.00', 'accepted'],
            ['license-renewal', 'تجديد رخصة القيادة', 'driving_license', 'renewal', '4500.00', 'approved'],
        ];

        $wallet = app(MockWalletAccountService::class)->ensureForCitizen($this->citizen, 'jaib', '771234567');
        $wallet->update(['balance' => '200000.00']);

        $prerequisites = app(\App\Services\Operations\RequestPrerequisites::class);

        foreach ($eightServices as $idx => [$code, $name, $docType, $operation, $fee, $status]) {
            $service = GovernmentService::firstOrCreate(
                ['code' => $code],
                [
                    'name' => $name,
                    'document_type' => $docType,
                    'operation' => $operation,
                    'fee' => $fee,
                    'currency' => 'ريال يمني',
                    'is_active' => true,
                    'rules_approved' => true,
                ]
            );
            $service->forceFill(['fee' => $fee, 'currency' => 'ريال يمني', 'is_active' => true, 'rules_approved' => true])->save();

            $req = (new CitizenServiceRequest)->forceFill([
                'user_id' => $this->citizen->id,
                'government_service_id' => $service->id,
                'service_code' => $code,
                'service_name' => $name,
                'status' => $status,
                'service_fee' => $fee,
                'service_currency' => 'ريال يمني',
                'reference' => 'REQ-EIGHT-2026-'.($idx + 1),
                'submitted_at' => now(),
            ]);
            $req->save();

            $charge = (new RequestCharge)->forceFill([
                'user_id' => $this->citizen->id,
                'government_service_id' => $service->id,
                'citizen_service_request_id' => $req->id,
                'amount' => $fee,
                'currency' => 'ريال يمني',
                'status' => 'due',
                'invoice_number' => (string) (80000001 + $idx),
            ]);
            $charge->save();

            // إذا كانت الخدمة تتطلب موعد استلام قبل السداد (مثل التجديد) ننشئ موعدًا مقبولًا
            if (in_array($code, ['passport-renewal', 'license-renewal'], true)) {
                $slot = (new \App\Models\AppointmentSlot)->forceFill([
                    'government_service_id' => $service->id,
                    'center' => 'مركز صنعاء التجريبي',
                    'starts_at' => now()->addDays(3),
                    'ends_at' => now()->addDays(3)->addMinutes(30),
                    'capacity' => 5,
                    'is_active' => true,
                    'created_by' => $this->admin->id,
                ]);
                $slot->save();
                (new \App\Models\CitizenAppointment)->forceFill([
                    'user_id' => $this->citizen->id,
                    'government_service_id' => $service->id,
                    'citizen_service_request_id' => $req->id,
                    'appointment_slot_id' => $slot->id,
                    'status' => 'booked',
                    'active_request_key' => $req->id,
                    'recorded_by' => $this->admin->id,
                ])->save();
            }

            // قبل السداد: شرط الدفع غير مستوفٍ (لا يُسمح بالإصدار)
            $beforeChecks = collect($prerequisites->checks($service, $req->fresh(), \App\Enums\ServiceRequestStatus::Processing));
            $paymentBefore = $beforeChecks->firstWhere('code', 'payment');
            $this->assertNotNull($paymentBefore, "Payment check missing for {$code}");
            $this->assertSame(\App\Enums\RequirementState::Unmet, $paymentBefore->state, "Payment should be unmet before paying for {$code}");

            // توليد OTP وتأكيد السداد عبر محفظة جيب
            $otpRes = $this->actingAs($this->citizen)
                ->postJson(route('citizen.applications.payment-otp', $req), [
                    'wallet_type' => 'jaib',
                    'phone' => '771234567',
                    'wallet_account_id' => $wallet->id,
                ])
                ->assertOk();

            $this->actingAs($this->citizen)
                ->postJson(route('citizen.applications.payment-verify', $req), [
                    'wallet_type' => 'jaib',
                    'payment_code' => $otpRes->json('payment_code'),
                    'phone' => '771234567',
                ])
                ->assertOk()
                ->assertJsonPath('status', 'SUCCESS');

            // بعد السداد: شرط الدفع مستوفٍ بالكامل
            $afterChecks = collect($prerequisites->checks($service, $req->fresh(), \App\Enums\ServiceRequestStatus::Processing));
            $paymentAfter = $afterChecks->firstWhere('code', 'payment');
            $this->assertSame(\App\Enums\RequirementState::Met, $paymentAfter->state, "Payment should be met after paying for {$code}");
        }
    }
}
