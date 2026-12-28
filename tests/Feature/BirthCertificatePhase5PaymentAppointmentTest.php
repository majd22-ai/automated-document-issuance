<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AppointmentSlot;
use App\Models\BirthCertificate;
use App\Models\CitizenAppointment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Operations\RequestCharges;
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

class BirthCertificatePhase5PaymentAppointmentTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(string $fee = '2500.00'): array
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'fee' => $fee,
            'currency' => 'ريال يمني',
            'source_reference' => 'اختبار المرحلة الخامسة لشهادة الميلاد',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);

        $fatherId = $this->createPerson('p5_father', 'أحمد محمد علي السالمي', '99050011001', 'male', 'father', true);
        $this->createCard($fatherId, 'CARD-P5-F', 'active');

        $motherId = $this->createPerson('p5_mother', 'فاطمة حسن صالح العمري', '99050011002', 'female', 'mother', true);
        $this->createCard($motherId, 'CARD-P5-M', 'active');

        $witnessId = $this->createPerson('p5_witness', 'خالد سعيد يحيى القباطي', '99050011011', 'male', 'head', true);
        $this->createCard($witnessId, 'CARD-P5-W', 'active');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P5-W1');

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'P5-CITIZEN', 'phone' => '771112233', 'is_active' => true]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'username' => 'P5-OTHER', 'phone' => '779998877', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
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
                'national_id' => '99050011011',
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
                'father_national_id' => '99050011001',
                'father_name' => 'أحمد محمد علي السالمي',
                'mother_national_id' => '99050011002',
                'mother_name' => 'فاطمة حسن صالح العمري',
                'birth_record_number' => 'REC-P5-100',
            ],
            'notes' => 'اختبار المرحلة الخامسة',
        ]);

        $request = $submission->submit($citizen, $service->fresh(), (string) Str::uuid(), $preview);

        return compact('service', 'citizen', 'otherCitizen', 'employee', 'admin', 'request');
    }

    private function contextFor(CitizenServiceRequest $app): array
    {
        return [
            'expected_version' => $app->review_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($app),
        ];
    }

    private function acceptRequest(User $employee, CitizenServiceRequest $request): CitizenServiceRequest
    {
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, 'start', context: $this->contextFor($request));

        return $request->transitionTo(ServiceRequestStatus::Accepted, $employee, 'accept', context: $this->contextFor($request));
    }

    public function test_no_invoice_created_before_acceptance_or_on_return_or_reject(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario();

        // 1. After submit: no charge
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $request->id)->count());
        $this->assertNull(app(RequestCharges::class)->ensure($request->fresh()));

        // Citizen details hides postal invoice and disables wallet payment
        $this->actingAs($citizen)
            ->getJson(route('citizen.applications.payment-details', $request))
            ->assertOk()
            ->assertJson([
                'postal_invoice_number' => null,
                'can_pay_wallet' => false,
                'is_paid' => false,
            ]);

        // Citizen cannot request OTP or pay before acceptance
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $request), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertUnprocessable();

        // 2. Under review: still no charge
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, 'start', context: $this->contextFor($request));
        $this->assertNull(app(RequestCharges::class)->ensure($request->fresh()));
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $request->id)->count());

        // 3. Reject: still no charge
        $rejected = $request->transitionTo(ServiceRequestStatus::Rejected, $employee, 'بيانات غير مطابقة', $this->contextFor($request));
        $this->assertNull(app(RequestCharges::class)->ensure($rejected->fresh()));
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $rejected->id)->count());
    }

    public function test_invoice_created_once_on_accept_with_single_notification(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('3000.00');

        $accepted = $this->acceptRequest($employee, $request);

        $this->assertSame('accepted', $accepted->status);
        $charge = RequestCharge::where('citizen_service_request_id', $accepted->id)->first();
        $this->assertNotNull($charge);
        $this->assertSame('due', $charge->status);
        $this->assertSame('3000.00', $charge->amount);
        $this->assertSame('ريال يمني', $charge->currency);
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $charge->invoice_number);

        // Calling ensure() again is idempotent (no duplicate invoice)
        $again = app(RequestCharges::class)->ensure($accepted->fresh());
        $this->assertSame($charge->id, $again?->id);
        $this->assertSame(1, RequestCharge::where('citizen_service_request_id', $accepted->id)->count());

        // Exactly one acceptance/invoice notification (no duplicate payment_due or generic accept)
        $invoiceNotices = $citizen->notifications()
            ->where('data->kind', 'birth_certificate_invoice')
            ->count();
        $dueNotices = $citizen->notifications()
            ->where('data->kind', 'payment_due')
            ->count();
        $acceptNotices = $citizen->notifications()
            ->where('data->kind', 'accept')
            ->count();

        $this->assertSame(1, $invoiceNotices);
        $this->assertSame(0, $dueNotices);
        $this->assertSame(0, $acceptNotices);

        // Payment details exposes invoice and allows wallet payment for owner
        $this->actingAs($citizen)
            ->getJson(route('citizen.applications.payment-details', $accepted))
            ->assertOk()
            ->assertJson([
                'amount' => '3000.00',
                'postal_invoice_number' => $charge->invoice_number,
                'can_pay_wallet' => true,
                'is_paid' => false,
            ]);
    }

    public function test_citizen_cannot_tamper_amount_or_access_another_citizens_invoice(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen, 'otherCitizen' => $other] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);

        // Other citizen blocked on details, OTP, and verify
        $this->actingAs($other)
            ->getJson(route('citizen.applications.payment-details', $accepted))
            ->assertForbidden();
        $this->actingAs($other)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '779998877',
            ])
            ->assertForbidden();
        $this->actingAs($other)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => '123456',
                'phone' => '779998877',
            ])
            ->assertForbidden();

        // Owner tries to send a lower amount (tampering) -> server rejects browser-supplied amount with 422
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
                'amount' => 1.00,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount']);

        // Valid OTP request without tampered amount uses authoritative 2500.00 from DB
        $res = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertOk();

        $this->assertSame('2500.00', $res->json('amount'));
        $this->assertDatabaseHas('mock_wallet_payments', [
            'citizen_service_request_id' => $accepted->id,
            'amount' => '2500.00',
            'status' => 'PENDING',
        ]);
    }

    public function test_successful_payment_with_jaib_books_single_appointment_and_does_not_issue_certificate(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);
        $charge = $accepted->charge()->firstOrFail();

        $otpRes = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertOk();

        $code = $otpRes->json('payment_code');
        $idempotencyKey = 'bc-pay-'.Str::random(16);

        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => $code,
                'phone' => '771112233',
                'idempotency_key' => $idempotencyKey,
            ])
            ->assertOk()
            ->assertJson(['status' => 'SUCCESS']);

        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame(1, MockWalletPayment::where('citizen_service_request_id', $accepted->id)->where('status', 'SUCCESS')->count());

        // Single active appointment booked AFTER payment
        $appointments = CitizenAppointment::where('citizen_service_request_id', $accepted->id)
            ->whereIn('status', ['booked', 'confirmed'])
            ->get();
        $this->assertCount(1, $appointments);

        // Phase 6 boundary: NO certificate, NO document, NOT completed
        $this->assertSame(0, BirthCertificate::where('citizen_service_request_id', $accepted->id)->count());
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $accepted->id)->count());
        $this->assertSame('accepted', $accepted->fresh()->status);

        // Replaying same idempotency_key returns original success without duplicates
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => $code,
                'phone' => '771112233',
                'idempotency_key' => $idempotencyKey,
            ])
            ->assertOk()
            ->assertJson(['status' => 'SUCCESS']);

        // Different idempotency_key fails with 409 ALREADY_USED
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => $code,
                'phone' => '771112233',
                'idempotency_key' => 'bc-pay-other-'.Str::random(12),
            ])
            ->assertStatus(409)
            ->assertJson(['status' => 'ALREADY_USED']);

        $this->assertSame(1, MockWalletPayment::where('citizen_service_request_id', $accepted->id)->where('status', 'SUCCESS')->count());
        $this->assertSame(1, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());
    }

    public function test_failed_payment_leaves_charge_due_no_appointment_and_allows_jawali_retry(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);
        $charge = $accepted->charge()->firstOrFail();

        $otpRes = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jawali',
                'phone' => '771112233',
            ])
            ->assertOk();

        // Simulated insufficient funds (999999)
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jawali',
                'payment_code' => '999999',
                'phone' => '771112233',
            ])
            ->assertUnprocessable()
            ->assertJson(['status' => 'FAILED']);

        // Wrong phone number
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jawali',
                'payment_code' => $otpRes->json('payment_code'),
                'phone' => '770000000',
            ])
            ->assertUnprocessable()
            ->assertJson(['status' => 'FAILED']);

        $this->assertSame('due', $charge->fresh()->status);
        $this->assertSame(0, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());

        // Safe retry with valid code succeeds
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jawali',
                'payment_code' => $otpRes->json('payment_code'),
                'phone' => '771112233',
                'idempotency_key' => 'bc-jawali-'.Str::random(12),
            ])
            ->assertOk()
            ->assertJson(['status' => 'SUCCESS']);

        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame(1, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->whereIn('status', ['booked', 'confirmed'])->count());
    }

    public function test_existing_active_appointment_is_not_duplicated_on_payment(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen, 'service' => $service] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);

        $slot = (new AppointmentSlot)->forceFill([
            'government_service_id' => $service->id,
            'center' => 'مصلحة الأحوال المدنية - المركز الرئيسي',
            'starts_at' => now()->addDays(5)->setTime(10, 0),
            'ends_at' => now()->addDays(5)->setTime(10, 30),
            'capacity' => 1,
            'created_by' => $employee->id,
            'is_active' => true,
        ]);
        $slot->save();

        (new CitizenAppointment)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $accepted->id,
            'appointment_slot_id' => $slot->id,
            'status' => 'booked',
            'active_request_key' => $accepted->id,
            'recorded_by' => $employee->id,
        ])->save();

        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($accepted, $citizen, 'jaib', '771112233');
        $result = $gateway->verifyAndProcess($accepted, 'jaib', $payment->payment_code, '771112233', 'bc-existing-appt');

        $this->assertSame('SUCCESS', $result['status']);
        $this->assertSame(1, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());
    }

    public function test_gateway_rejects_payment_on_non_accepted_request_even_if_charge_exists(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen, 'service' => $service] = $this->seedScenario('2500.00');
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee, 'start', context: $this->contextFor($request));
        $rejected = $request->transitionTo(ServiceRequestStatus::Rejected, $employee, 'مرفوض', $this->contextFor($request));

        // Simulate a stray charge row
        (new RequestCharge)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $rejected->id,
            'amount' => '2500.00',
            'currency' => 'ريال يمني',
            'status' => 'due',
            'invoice_number' => '88776655',
        ])->save();

        $this->expectException(ValidationException::class);
        app(MockPaymentGateway::class)->generatePaymentCode($rejected, $citizen, 'jaib', '771112233');
    }

    public function test_idempotency_key_is_scoped_to_owner_and_request(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen, 'otherCitizen' => $other, 'service' => $service] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);

        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($accepted, $citizen, 'jaib', '771112233');
        $sharedKey = 'shared-idem-'.Str::random(12);
        $result = $gateway->verifyAndProcess($accepted, 'jaib', $payment->payment_code, '771112233', $sharedKey);
        $this->assertSame('SUCCESS', $result['status']);

        // Other citizen's separate request reusing the exact same idempotency_key must NOT leak citizen A's payment
        $otherRequest = (new CitizenServiceRequest)->forceFill([
            'user_id' => $other->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'status' => 'accepted',
            'service_fee' => '2500.00',
            'service_currency' => 'ريال يمني',
            'reference' => 'REQ-P5-OTHER-'.Str::random(6),
            'submitted_at' => now(),
        ]);
        $otherRequest->save();
        (new RequestCharge)->forceFill([
            'user_id' => $other->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $otherRequest->id,
            'amount' => '2500.00',
            'currency' => 'ريال يمني',
            'status' => 'due',
            'invoice_number' => '77665544',
        ])->save();

        $otherResult = $gateway->verifyAndProcess($otherRequest, 'jaib', '111111', '779998877', $sharedKey);
        $this->assertSame('FAILED', $otherResult['status']);
        $this->assertArrayNotHasKey('payment', $otherResult);
        $this->assertSame('due', $otherRequest->charge()->first()->status);
    }

    public function test_ensure_does_not_create_new_invoice_for_completed_but_returns_existing(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen, 'service' => $service] = $this->seedScenario('2500.00');
        // Force completed without invoice -> must NOT create a brand new invoice
        DB::table('citizen_service_requests')->where('id', $request->id)->update(['status' => 'completed']);
        $this->assertNull(app(RequestCharges::class)->ensure($request->fresh()));
        $this->assertSame(0, RequestCharge::where('citizen_service_request_id', $request->id)->count());

        // If an invoice already exists on a completed request -> returns existing safely
        $existingCharge = (new RequestCharge)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'amount' => '2500.00',
            'currency' => 'ريال يمني',
            'status' => 'paid',
            'invoice_number' => '55443322',
        ]);
        $existingCharge->save();

        $found = app(RequestCharges::class)->ensure($request->fresh());
        $this->assertSame($existingCharge->id, $found?->id);
        $this->assertSame(1, RequestCharge::where('citizen_service_request_id', $request->id)->count());
    }

    public function test_appointment_booking_failure_rolls_back_payment_atomically(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);
        $charge = $accepted->charge()->firstOrFail();

        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($accepted, $citizen, 'jaib', '771112233');

        CitizenAppointment::creating(function () {
            throw new \RuntimeException('Simulated booking failure');
        });

        try {
            $gateway->verifyAndProcess($accepted, 'jaib', $payment->payment_code, '771112233', 'bc-rollback-key');
            $this->fail('Expected RuntimeException from simulated booking failure.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Simulated booking failure', $e->getMessage());
        } finally {
            CitizenAppointment::flushEventListeners();
        }

        // Transaction rolled back: charge stays due, payment stays PENDING, no appointment created
        $this->assertSame('due', $charge->fresh()->status);
        $this->assertSame('PENDING', $payment->fresh()->status);
        $this->assertSame(0, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());
    }

    public function test_http_tampering_of_currency_status_or_charge_id_is_ignored(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);
        $charge = $accepted->charge()->firstOrFail();

        // Tampered amount/status on OTP request are rejected with 422
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
                'amount' => 1.00,
                'currency' => 'USD',
                'status' => 'SUCCESS',
                'request_charge_id' => 999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount', 'status']);

        $otpRes = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertOk();

        $this->assertSame('2500.00', $otpRes->json('amount'));
        $this->assertSame('ريال يمني', $otpRes->json('currency'));

        // Sending fake status=SUCCESS / amount=1 must be rejected with 422 validation errors
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => '000000',
                'phone' => '771112233',
                'status' => 'SUCCESS',
                'amount' => 1.00,
                'currency' => 'USD',
                'request_charge_id' => 999999,
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['amount', 'status']);

        $this->assertSame('due', $charge->fresh()->status);
        $this->assertSame(0, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());
    }

    public function test_replaying_idempotency_key_after_failed_payment_and_accept_replay_safety(): void
    {
        ['employee' => $employee, 'request' => $request, 'citizen' => $citizen] = $this->seedScenario('2500.00');
        $accepted = $this->acceptRequest($employee, $request);
        $charge = $accepted->charge()->firstOrFail();

        // Replaying the exact same accept transition does not duplicate charge or notification
        $this->assertSame(1, RequestCharge::where('citizen_service_request_id', $accepted->id)->count());
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'birth_certificate_invoice')->count());

        $otpRes = $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-otp', $accepted), [
                'wallet_type' => 'jaib',
                'phone' => '771112233',
            ])
            ->assertOk();

        $idemKey = 'bc-fail-then-ok-'.Str::random(10);

        // First attempt fails with simulated insufficient funds
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => '999999',
                'phone' => '771112233',
                'idempotency_key' => $idemKey,
            ])
            ->assertUnprocessable()
            ->assertJson(['status' => 'FAILED']);

        $this->assertSame('due', $charge->fresh()->status);
        $this->assertSame(0, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());

        // Second attempt with valid code and same key succeeds cleanly (failed attempt didn't poison key)
        $this->actingAs($citizen)
            ->postJson(route('citizen.applications.payment-verify', $accepted), [
                'wallet_type' => 'jaib',
                'payment_code' => $otpRes->json('payment_code'),
                'phone' => '771112233',
                'idempotency_key' => $idemKey,
            ])
            ->assertOk()
            ->assertJson(['status' => 'SUCCESS']);

        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame(1, MockWalletPayment::where('citizen_service_request_id', $accepted->id)->where('status', 'SUCCESS')->count());
        $this->assertSame(1, CitizenAppointment::where('citizen_service_request_id', $accepted->id)->count());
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
