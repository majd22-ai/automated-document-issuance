<?php

namespace Tests\Feature;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\RequestCharge;
use App\Models\ReviewDecision;
use App\Models\ServiceReviewPermission;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Models\User;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Notifications\OperationalNotifications;
use App\Services\Operations\RequestCharges;
use App\Services\Payment\MockPaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LostCardLifecyclePaymentIssuanceTest extends TestCase
{
    use RefreshDatabase;

    private function seedPathAScenario(string $status = 'accepted', bool $withCharge = true): array
    {
        $service = GovernmentService::firstOrCreate(
            ['code' => 'identity-lost'],
            [
                'name' => 'بدل فاقد أو تالف البطاقة الشخصية',
                'category' => 'identity',
                'operation' => 'replacement',
                'document_type' => 'identity',
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => 'اختبار المرحلة الرابعة',
                'fee' => '3500.00',
                'currency' => 'ريال يمني',
                'rules_version' => 1,
            ]
        );

        $citizen = User::factory()->create([
            'name' => 'أحمد علي محمد السالمي',
            'national_id' => '0102003344',
            'phone' => '771234567',
            'role' => 'citizen',
            'is_active' => true,
        ]);
        $otherCitizen = User::factory()->create([
            'name' => 'سالم حسن علي العمري',
            'national_id' => '0102003355',
            'phone' => '779876543',
            'role' => 'citizen',
            'is_active' => true,
        ]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'granted_by' => $admin->id,
        ])->save();

        $report = SimulatedPoliceReport::create([
            'report_number' => 'SIM-POL-2026-'.random_int(100000, 999999),
            'citizen_id' => $citizen->id,
            'citizen_name' => $citizen->name,
            'national_number' => $citizen->national_id,
            'residence' => 'صنعاء',
            'loss_date' => now()->subDay()->toDateString(),
            'loss_location' => 'شارع الزبيري',
            'police_station_name' => 'قسم شرطة تجريبي',
            'report_date' => now(),
            'report_status' => 'registered',
        ]);

        $publication = SimulatedPublicationRequest::create([
            'request_number' => 'SIM-REQ-2026-'.random_int(100000, 999999),
            'police_report_id' => $report->id,
            'citizen_id' => $citizen->id,
            'citizen_name' => $citizen->name,
            'card_number' => $citizen->national_id,
            'card_issue_governorate' => 'صنعاء',
            'loss_date' => now()->subDay()->toDateString(),
            'loss_location' => 'شارع الزبيري',
            'police_report_number' => $report->report_number,
            'police_station_name' => 'قسم شرطة تجريبي',
            'phone_number' => $citizen->phone,
            'publication_register_number' => 'SIM-TH-2026-'.random_int(100000, 999999),
            'submission_date' => now(),
            'simulated_publication_date' => now()->toDateString(),
            'request_status' => 'published',
        ]);

        $application = new CitizenServiceRequest;
        $application->forceFill([
            'reference' => 'REQ-'.strtoupper(Str::ulid()->toBase32()),
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'service_name' => $service->name,
            'request_type' => 'replacement',
            'submission_token' => (string) Str::uuid(),
            'active_request_key' => CitizenServiceRequest::activeKey($citizen->id, $service->id, 'replacement'),
            'status' => $status,
            'submitted_at' => now(),
            'declared_at' => now(),
            'service_fee' => '3500.00',
            'service_currency' => 'ريال يمني',
            'service_rules_version' => 1,
            'service_snapshot' => ['code' => $service->code, 'name' => $service->name],
            'request_data' => [
                'applicant_name' => $citizen->name,
                'national_id' => $citizen->national_id,
                'phone' => $citizen->phone,
                'police_reference' => $report->report_number,
                'notice_reference' => $publication->publication_register_number,
            ],
        ])->save();

        (new LostCardCase)->forceFill([
            'reference' => 'LC-'.strtoupper(Str::random(10)),
            'user_id' => $citizen->id,
            'active_key' => hash('sha256', 'sim:'.$citizen->id.':'.$report->id.':'.$publication->id),
            'submission_token' => (string) Str::uuid(),
            'simulated_police_report_id' => $report->id,
            'simulated_publication_request_id' => $publication->id,
            'application_id' => $application->id,
            'holder_name' => $citizen->name,
            'national_id' => $citizen->national_id,
            'card_number' => $citizen->national_id,
            'loss_place' => 'شارع الزبيري',
            'lost_on' => now()->subDay()->toDateString(),
            'otp_verified_at' => now(),
            'citizen_confirmed_at' => now(),
        ])->save();

        $charge = null;
        if ($withCharge) {
            $charge = new RequestCharge;
            $charge->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'citizen_service_request_id' => $application->id,
                'amount' => '3500.00',
                'currency' => 'ريال يمني',
                'status' => 'due',
                'invoice_number' => (string) random_int(10000000, 99999999),
            ]);
            $charge->save();
        }

        return compact('service', 'citizen', 'otherCitizen', 'employee', 'admin', 'application', 'charge');
    }

    public function test_cannot_pay_when_status_is_submitted(): void
    {
        $ctx = $this->seedPathAScenario(status: 'submitted', withCharge: false);

        $this->expectException(ValidationException::class);
        app(MockPaymentGateway::class)->generatePaymentCode($ctx['application'], $ctx['citizen'], 'jaib', $ctx['citizen']->phone);
    }

    public function test_accepted_payment_issues_single_document_and_prevents_duplicates(): void
    {
        $ctx = $this->seedPathAScenario(status: 'accepted', withCharge: true);
        $gateway = app(MockPaymentGateway::class);

        // No document before payment
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $ctx['application']->id)->count());

        // Other citizen cannot pay
        $this->actingAs($ctx['otherCitizen'])
            ->postJson(route('citizen.applications.payment-verify', $ctx['application']->id), [
                'wallet_type' => 'jaib',
                'payment_code' => '123456',
                'phone' => $ctx['otherCitizen']->phone,
            ])
            ->assertForbidden();

        // Failed payment (999999) does NOT mark paid or issue document
        $failed = $gateway->verifyAndProcess($ctx['application'], 'jaib', '999999', $ctx['citizen']->phone);
        $this->assertSame(MockPaymentGateway::STATUS_FAILED, $failed['status']);
        $this->assertSame('due', $ctx['charge']->fresh()->status);
        $this->assertSame(0, CitizenDocument::where('citizen_service_request_id', $ctx['application']->id)->count());

        // Valid payment after accepted succeeds & issues single document
        $payment = $gateway->generatePaymentCode($ctx['application'], $ctx['citizen'], 'jaib', $ctx['citizen']->phone);
        $idempotencyKey = (string) Str::uuid();
        $result = $gateway->verifyAndProcess($ctx['application'], 'jaib', $payment->payment_code, $ctx['citizen']->phone, $idempotencyKey);

        $this->assertSame(MockPaymentGateway::STATUS_SUCCESS, $result['status']);
        $this->assertSame('paid', $ctx['charge']->fresh()->status);

        $appFresh = $ctx['application']->fresh();
        $this->assertSame('completed', $appFresh->status);
        $this->assertNull($appFresh->active_request_key);
        $this->assertSame(1, CitizenDocument::where('citizen_service_request_id', $appFresh->id)->count());
        $this->assertSame(1, $ctx['citizen']->notifications()->where('data->kind', 'lost_card_issued')->count());

        // Replaying callback with same idempotency_key does not duplicate document or notification
        $replay = $gateway->verifyAndProcess($appFresh, 'jaib', $payment->payment_code, $ctx['citizen']->phone, $idempotencyKey);
        $this->assertSame(MockPaymentGateway::STATUS_SUCCESS, $replay['status']);
        $this->assertSame(1, CitizenDocument::where('citizen_service_request_id', $appFresh->id)->count());
        $this->assertSame(1, $ctx['citizen']->notifications()->where('data->kind', 'lost_card_issued')->count());

        // Second payment attempt without idempotency key is rejected as ALREADY_USED
        $second = $gateway->verifyAndProcess($appFresh, 'jaib', $payment->payment_code, $ctx['citizen']->phone);
        $this->assertSame(MockPaymentGateway::STATUS_ALREADY_USED, $second['status']);
    }

    public function test_accept_and_submit_notifications_are_not_duplicated(): void
    {
        $ctx = $this->seedPathAScenario(status: 'accepted', withCharge: true);

        // Employee gets exactly ONE submitted notification even if called twice
        $ops = app(OperationalNotifications::class);
        $ops->requestSubmitted($ctx['application']);
        $ops->requestSubmitted($ctx['application']);
        $this->assertSame(1, $ctx['employee']->notifications()->where('data->kind', 'request_activity')->count());

        // CitizenUpdates::review() must NOT emit a duplicate 'accept' notification for Path A identity-lost
        $decision = new ReviewDecision;
        $decision->forceFill([
            'citizen_service_request_id' => $ctx['application']->id,
            'actor_id' => $ctx['employee']->id,
            'action' => 'accept',
            'from_status' => 'under_review',
            'to_status' => 'accepted',
            'decision_token' => (string) Str::uuid(),
            'command_hash' => hash('sha256', (string) Str::uuid()),
            'review_version' => 1,
            'decided_at' => now(),
        ])->save();

        app(CitizenUpdates::class)->review($decision);
        $this->assertSame(0, $ctx['citizen']->notifications()->where('data->kind', 'accept')->count());
    }

    public function test_ensure_charge_creates_invoice_for_accepted_path_a_without_duplicate_payment_due_notice(): void
    {
        $ctx = $this->seedPathAScenario(status: 'accepted', withCharge: false);

        $charge = app(RequestCharges::class)->ensure($ctx['application']);

        $this->assertNotNull($charge);
        $this->assertSame('due', $charge->status);
        $this->assertSame('3500.00', $charge->amount);
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $charge->invoice_number);
        $this->assertSame(0, $ctx['citizen']->notifications()->where('data->kind', 'payment_due')->count());
        $this->assertSame(1, RequestCharge::where('citizen_service_request_id', $ctx['application']->id)->count());

        // Calling ensure again returns the exact same invoice without creating duplicates
        $again = app(RequestCharges::class)->ensure($ctx['application']);
        $this->assertSame($charge->id, $again->id);
        $this->assertSame(1, RequestCharge::where('citizen_service_request_id', $ctx['application']->id)->count());

        // Full payment + single issuance works using the automatically created charge
        $gateway = app(MockPaymentGateway::class);
        $payment = $gateway->generatePaymentCode($ctx['application'], $ctx['citizen'], 'jaib', $ctx['citizen']->phone);
        $result = $gateway->verifyAndProcess($ctx['application'], 'jaib', $payment->payment_code, $ctx['citizen']->phone, (string) Str::uuid());

        $this->assertSame(MockPaymentGateway::STATUS_SUCCESS, $result['status']);
        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame('completed', $ctx['application']->fresh()->status);
        $this->assertSame(1, CitizenDocument::where('citizen_service_request_id', $ctx['application']->id)->count());
        $this->assertSame(1, $ctx['citizen']->notifications()->where('data->kind', 'lost_card_issued')->count());
    }
}
