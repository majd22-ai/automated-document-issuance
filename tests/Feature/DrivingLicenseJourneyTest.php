<?php

namespace Tests\Feature;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\MedicalExamination;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\ReviewDecision;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Issuance\IssueDocuments;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Review\ReviewSnapshot;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DrivingLicenseJourneyTest extends TestCase
{
    private function setupDrivingScenario(): array
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('documents');

        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create([
            'name' => 'أحمد علي محمد',
            'username' => 'dl_citizen_'.Str::random(5),
            'national_id' => '99010000555',
            'phone' => '777123456',
            'account_activated_at' => now(),
            'identity_verified_at' => now(),
        ]);
        $staff = User::factory()->create(['role' => 'employee']);

        $service = GovernmentService::where('code', 'license-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'Synthetic test',
            'fee' => '5000.00',
            'currency' => 'ريال يمني',
            'minimum_age' => 18,
            'requires_driving_clearance' => true,
            'verification_rules' => [
                'medical' => ['required' => true, 'requires_expiry' => true],
            ],
            'workflow_rules' => [
                'license_classes' => ['خصوصي', 'عمومي', 'دراجة نارية'],
                'tests' => ['required' => true],
                'training' => ['required' => true],
                'payment' => ['required' => true, 'stage' => 'processing'],
            ],
            'issuance_rules' => [
                'enabled' => true,
                'source_reference' => 'Synthetic test',
                'number_prefix' => 'DL',
                'include_year' => true,
                'expiry' => ['required' => true, 'validity_days' => 1825],
                'electronic_copy' => 'internal_html',
                'citizen_download' => true,
                'completion_stage' => 'delivery',
                'delivery' => ['methods' => ['pickup'], 'centers' => ['إدارة مرور الأمانة']],
            ],
        ]);

        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'age_requirement_met' => true,
            'driving_requirements_met' => true,
            'verification_reference' => 'Synthetic test',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $staff->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'can_deliver' => true,
            'can_manage_medical' => true,
            'can_manage_tests' => true,
            'can_manage_finance' => true,
            'granted_by' => $admin->id,
        ])->save();

        $application = (new CitizenServiceRequest)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'service_name' => $service->name,
            'service_fee' => $service->fee,
            'service_currency' => $service->currency,
            'reference' => 'DL-REQ-'.Str::random(6),
            'status' => 'approved',
            'submitted_at' => now(),
            'request_data' => ['license_class' => 'خصوصي', 'training_completed' => true],
            'service_snapshot' => [
                'code' => $service->code,
                'rules_version' => $service->rules_version,
                'workflow_rules' => $service->workflow_rules,
                'issuance_rules' => $service->issuance_rules,
            ],
        ]);
        $application->save();

        (new ReviewDecision)->forceFill([
            'citizen_service_request_id' => $application->id,
            'actor_id' => $staff->id,
            'action' => 'approve',
            'from_status' => 'accepted',
            'to_status' => 'approved',
            'decision_token' => (string) Str::uuid(),
            'command_hash' => hash('sha256', 'approve'),
            'review_version' => $application->review_version ?? 0,
            'decided_at' => now(),
        ])->save();

        return compact('admin', 'citizen', 'staff', 'service', 'application');
    }

    private function issuePayload(CitizenServiceRequest $application): array
    {
        return [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $application->review_version ?? 0,
            'expected_rules_version' => $application->service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($application),
        ];
    }

    public function test_blocks_issuance_until_medical_tests_training_and_payment_are_complete(): void
    {
        $ctx = $this->setupDrivingScenario();

        // Missing medical, tests, payment -> blocked
        try {
            app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application']));
            $this->fail('Expected ValidationException when medical/tests/payment are missing');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('requirements', $e->errors());
        }

        // Record passed medical exam
        (new MedicalExamination)->forceFill([
            'citizen_service_request_id' => $ctx['application']->id,
            'user_id' => $ctx['citizen']->id,
            'government_service_id' => $ctx['service']->id,
            'rules_version' => $ctx['service']->rules_version,
            'result' => 'passed',
            'examined_at' => today()->toDateString(),
            'expires_at' => today()->addYear()->toDateString(),
            'source_reference' => 'MED-001',
            'recorded_by' => $ctx['staff']->id,
            'recorded_at' => now(),
        ])->save();

        // Record failed theory attempt, then passed retake; and passed practical
        $this->actingAs($ctx['staff'])
            ->post(route('employee.applications.driving-tests.store', $ctx['application']->id), [
                'test_type' => 'theory',
                'result' => 'failed',
                'tested_at' => today()->toDateString(),
                'scores' => ['traffic_rules' => 'راسب', 'traffic_signs' => 'جيد', 'vehicle_mechanics' => 'جيد', 'first_aid' => 'جيد'],
            ])->assertSessionHasNoErrors();

        $this->actingAs($ctx['staff'])
            ->post(route('employee.applications.driving-tests.store', $ctx['application']->id), [
                'test_type' => 'theory',
                'result' => 'passed',
                'tested_at' => today()->toDateString(),
                'scores' => ['traffic_rules' => 'ممتاز', 'traffic_signs' => 'ممتاز', 'vehicle_mechanics' => 'جيد جدًا', 'first_aid' => 'ممتاز'],
            ])->assertSessionHasNoErrors();

        $this->actingAs($ctx['staff'])
            ->post(route('employee.applications.driving-tests.store', $ctx['application']->id), [
                'test_type' => 'practical',
                'result' => 'passed',
                'tested_at' => today()->toDateString(),
                'scores' => ['driving_skills' => 'ممتاز', 'signals' => 'ممتاز', 'road_safety' => 'جيد جدًا', 'vehicle_control' => 'ممتاز'],
                'vehicle_details' => ['vehicle_type' => 'صالون', 'make' => 'Toyota', 'model' => '2022', 'plate_reference' => '1-9988'],
            ])->assertSessionHasNoErrors();

        // Still unpaid -> blocked
        try {
            app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh()));
            $this->fail('Expected ValidationException when payment is unpaid');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('requirements', $e->errors());
        }

        // Complete verified wallet payment
        $charge = (new RequestCharge)->forceFill([
            'user_id' => $ctx['citizen']->id,
            'government_service_id' => $ctx['service']->id,
            'citizen_service_request_id' => $ctx['application']->id,
            'amount' => '5000.00',
            'currency' => 'ريال يمني',
            'status' => 'paid',
            'invoice_number' => '77665544',
        ]);
        $charge->save();

        (new MockWalletPayment)->forceFill([
            'citizen_service_request_id' => $ctx['application']->id,
            'request_charge_id' => $charge->id,
            'user_id' => $ctx['citizen']->id,
            'wallet_type' => 'jaib',
            'transaction_reference' => 'JB-DL-'.Str::random(6),
            'payment_code' => '654321',
            'phone_number' => '777123456',
            'amount' => '5000.00',
            'currency' => 'ريال يمني',
            'status' => MockPaymentGateway::STATUS_SUCCESS,
            'idempotency_key' => (string) Str::uuid(),
            'paid_at' => now(),
            'gateway_response' => ['verified' => true],
        ])->save();

        // Now all requirements are met -> issuance succeeds!
        $document = app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh()));
        $this->assertSame('active', $document->status);
        $this->assertSame('driving_license', $document->document_type_code);
        $this->assertSame('خصوصي', $document->holder_snapshot['license_class']);

        // PDF download works
        $pdfResponse = $this->actingAs($ctx['citizen'])
            ->get(route('citizen.applications.driving-license.pdf', $ctx['application']->id));
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $pdfResponse->getContent());

        // Delivery & completion closes request
        $this->actingAs($ctx['citizen'])
            ->post('/citizen/documents/'.$document->id.'/delivery', [
                'operation_token' => (string) Str::uuid(),
                'expected_version' => $document->fresh()->workflow_version,
                'method' => 'pickup',
                'center' => 'إدارة مرور الأمانة',
            ])->assertSessionHasNoErrors();

        $this->actingAs($ctx['staff'])
            ->post('/employee/documents/'.$document->id.'/delivery-status', [
                'operation_token' => (string) Str::uuid(),
                'expected_version' => $document->fresh()->workflow_version,
                'status' => 'delivered',
                'proof_reference' => $ctx['application']->reference,
            ])->assertSessionHasNoErrors();

        $this->assertSame('completed', $ctx['application']->fresh()->status);
    }
}
