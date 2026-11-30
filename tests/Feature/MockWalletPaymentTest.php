<?php

namespace Tests\Feature;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\Payment\MockPaymentGateway;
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

    public function test_payment_fails_when_amount_in_code_is_less_than_required_fee(): void
    {
        $gateway = app(MockPaymentGateway::class);
        // توليد كود بمبلغ 2000 بينما الرسوم المطلوبة 3500
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567', '2000.00');

        $response = $this->actingAs($this->citizen)
            ->postJson(route('citizen.applications.payment-verify', $this->application), [
                'wallet_type' => 'jaib',
                'payment_code' => $payment->payment_code,
                'phone' => '771234567',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'status' => 'FAILED',
            ]);
        $this->assertStringContainsString('أقل من إجمالي الرسوم المستحقة', $response->json('message'));
        $this->assertSame('due', $this->charge->fresh()->status);
    }

    public function test_appointment_and_visit_instructions_are_generated_upon_successful_payment(): void
    {
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($this->application, $this->citizen, 'jaib', '771234567', '3500.00');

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
            ->assertSee('إدارة عمليات الدفع الإلكتروني التجريبية');
    }
}
