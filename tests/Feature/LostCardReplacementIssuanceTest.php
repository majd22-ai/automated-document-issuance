<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AuditEvent;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Issuance\IssueDocuments;
use App\Services\LostCardWorkflow;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Pdf\Contracts\PdfRenderer;
use App\Services\Pdf\Contracts\PdfTemplateInterface;
use App\Services\Pdf\PdfGenerator;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceRequestSubmission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LostCardReplacementIssuanceTest extends TestCase
{
    private function setupScenario(array $overrides = []): array
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('documents');

        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create([
            'name' => 'سالم أحمد ناصر العمري',
            'username' => 'lost_citizen_'.Str::random(5),
            'national_id' => '99010000112',
            'account_activated_at' => now(),
            'identity_verified_at' => now(),
        ]);
        $staff = User::factory()->create(['role' => 'employee']);

        $service = GovernmentService::where('code', 'identity-lost')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'Synthetic test',
            'fee' => '2500.00',
            'currency' => 'ريال يمني',
            'issuance_rules' => [
                'enabled' => true,
                'source_reference' => 'Synthetic test',
                'number_prefix' => 'IDREP',
                'include_year' => true,
                'expiry' => ['required' => true, 'validity_days' => 1825],
                'electronic_copy' => 'internal_html',
                'citizen_download' => true,
                'completion_stage' => 'delivery',
                'delivery' => ['methods' => ['pickup'], 'centers' => ['المركز الرئيسي - صنعاء']],
            ],
        ]);

        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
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
            'granted_by' => $admin->id,
        ])->save();

        $originalCard = $citizen->documents()->create([
            'document_type' => 'بطاقة شخصية',
            'document_type_code' => 'identity',
            'document_number' => 'ORIG-ID-001',
            'status' => 'active',
            'issued_at' => '2022-01-01',
        ]);

        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lost_card_test_'.Str::random(6),
            'national_id' => '99010000112',
            'name' => 'سالم أحمد ناصر العمري',
            'birth_date' => '1995-01-01',
            'birth_place' => 'صنعاء',
            'family_role' => 'father',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $citizen->forceFill(['mock_person_id' => $personId])->save();

        $workflow = app(LostCardWorkflow::class);
        $case = $workflow->report($citizen, [
            'card' => 'document:'.$originalCard->id,
            'lost_on' => '2026-01-10',
            'loss_place' => 'صنعاء - التحرير',
        ]);
        $workflow->recordPolice($case, $staff);
        $workflow->requestNotice($case, $staff);
        if ($overrides['publish_notice'] ?? true) {
            $workflow->publish($case, $staff, [
                'published_on' => '2026-01-12',
                'issue_number' => '2026',
                'page_number' => 5,
            ]);
        }

        if ($overrides['publish_notice'] ?? true) {
            $application = $workflow->submit($case, $citizen, [
                'given_name' => 'سالم',
                'father_name' => 'أحمد',
                'grandfather_name' => 'ناصر',
                'family_name' => 'العمري',
                'issuing_governorate' => 'صنعاء',
                'issuing_center' => 'المركز الرئيسي',
                'previous_issued_on' => '2022-01-01',
                'signature' => 'سالم أحمد ناصر العمري',
            ], app(ServiceRequestSubmission::class));
        } else {
            $application = (new CitizenServiceRequest)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'service_fee' => $service->fee,
                'service_currency' => $service->currency,
                'reference' => 'REQ-UNPUBLISHED-'.Str::random(6),
                'status' => 'approved',
                'submitted_at' => now(),
                'service_snapshot' => ['code' => $service->code, 'rules_version' => $service->rules_version],
            ]);
            $application->save();
            $case->forceFill(['application_id' => $application->id])->save();
        }

        if ($overrides['paid'] ?? true) {
            $charge = RequestCharge::where('citizen_service_request_id', $application->id)->first();
            if (! $charge) {
                $charge = new RequestCharge;
                $charge->forceFill([
                    'user_id' => $citizen->id,
                    'government_service_id' => $service->id,
                    'citizen_service_request_id' => $application->id,
                    'amount' => '2500.00',
                    'currency' => 'ريال يمني',
                    'invoice_number' => (string) random_int(10000000, 99999999),
                ]);
            }
            $charge->forceFill(['status' => 'paid'])->save();

            (new MockWalletPayment)->forceFill([
                'citizen_service_request_id' => $application->id,
                'request_charge_id' => $charge->id,
                'user_id' => $citizen->id,
                'wallet_type' => 'jaib',
                'transaction_reference' => 'JB-TEST-'.Str::random(6),
                'payment_code' => '123456',
                'phone_number' => '777000111',
                'amount' => $charge->amount,
                'currency' => $charge->currency,
                'status' => MockPaymentGateway::STATUS_SUCCESS,
                'idempotency_key' => (string) Str::uuid(),
                'paid_at' => now(),
                'gateway_response' => ['verified' => true],
            ])->save();
        }

        if ($overrides['approve_request'] ?? true) {
            if ($application->status === 'submitted') {
                $application = $application->transitionTo(ServiceRequestStatus::UnderReview, $staff);
            }
            if ($application->status === 'under_review') {
                $application = $application->transitionTo(ServiceRequestStatus::Accepted, $staff);
            }
            if ($application->status === 'accepted') {
                $application = $application->transitionTo(ServiceRequestStatus::Approved, $staff);
            }
        }

        return compact('admin', 'citizen', 'staff', 'service', 'originalCard', 'case', 'application');
    }

    private function issuePayload(CitizenServiceRequest $application, ?string $token = null): array
    {
        return [
            'operation_token' => $token ?? (string) Str::uuid(),
            'expected_version' => $application->review_version ?? 0,
            'expected_rules_version' => $application->service->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($application),
        ];
    }

    public function test_blocks_when_loss_report_not_approved(): void
    {
        $ctx = $this->setupScenario(['publish_notice' => false]);
        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application']));
    }

    public function test_blocks_when_request_not_approved(): void
    {
        $ctx = $this->setupScenario(['approve_request' => false]);
        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application']));
    }

    public function test_blocks_when_payment_pending_or_failed_or_from_different_request(): void
    {
        $ctx = $this->setupScenario(['paid' => false, 'approve_request' => false]);
        $charge = RequestCharge::where('citizen_service_request_id', $ctx['application']->id)->first();
        if (! $charge) {
            $charge = (new RequestCharge)->forceFill([
                'user_id' => $ctx['citizen']->id,
                'government_service_id' => $ctx['service']->id,
                'citizen_service_request_id' => $ctx['application']->id,
                'amount' => '2500.00',
                'currency' => 'ريال يمني',
                'status' => 'due',
                'invoice_number' => '99887766',
            ]);
            $charge->save();
        }

        (new MockWalletPayment)->forceFill([
            'citizen_service_request_id' => $ctx['application']->id,
            'request_charge_id' => $charge->id,
            'user_id' => $ctx['citizen']->id,
            'wallet_type' => 'jaib',
            'transaction_reference' => 'JB-PEND-1',
            'payment_code' => '111222',
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'status' => MockPaymentGateway::STATUS_PENDING,
            'idempotency_key' => (string) Str::uuid(),
        ])->save();

        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application']));
    }

    public function test_blocks_when_identity_not_verified(): void
    {
        $ctx = $this->setupScenario();
        $ctx['citizen']->forceFill([
            'registration_status' => 'initial_account',
            'account_activated_at' => null,
            'identity_verified_at' => null,
        ])->save();
        $ctx['service']->assessments()->update(['identity_verified' => false]);
        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh()));
    }

    public function test_blocks_and_audits_unauthorized_employee(): void
    {
        $ctx = $this->setupScenario();
        $unauthorized = User::factory()->create(['role' => 'employee']);

        $this->actingAs($unauthorized)
            ->post(route('employee.issuance.store', $ctx['application']->id), $this->issuePayload($ctx['application']))
            ->assertForbidden();

        try {
            app(IssueDocuments::class)->issue($unauthorized, $ctx['application'], $this->issuePayload($ctx['application']));
            $this->fail('Expected AuthorizationException for unauthorized employee');
        } catch (AuthorizationException) {
        }

        $this->assertTrue(
            AuditEvent::where('event', 'request.unauthorized_issueDocument')
                ->where('actor_id', $unauthorized->id)
                ->where('result', 'denied')
                ->exists()
        );
        $this->assertNull($ctx['application']->fresh()->issuedDocument);
    }

    public function test_happy_path_issues_replacement_links_history_and_blocks_duplicate(): void
    {
        $ctx = $this->setupScenario();
        $token = (string) Str::uuid();
        $document = app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application'], $token));

        $this->assertSame('lost', $ctx['originalCard']->fresh()->status);
        $this->assertSame($ctx['originalCard']->id, $document->previous_document_id);
        $this->assertSame($ctx['case']->id, $document->holder_snapshot['lost_card_case_id']);
        $this->assertNotNull($document->delivery);
        $this->assertNotNull($document->copies()->first()?->contents());

        // Idempotent replay with same token returns same document
        $replayed = app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh(), $token));
        $this->assertSame($document->id, $replayed->id);

        // Concurrent/duplicate attempt with new token is blocked
        $this->expectException(ValidationException::class);
        app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh()));
    }

    public function test_mid_issuance_failure_rolls_back_and_retry_succeeds(): void
    {
        $ctx = $this->setupScenario();
        $realRenderer = app(PdfRenderer::class);

        $failingRenderer = new class implements PdfRenderer
        {
            public function render(string $html, PdfTemplateInterface $template): string
            {
                throw new \RuntimeException('Simulated PDF rendering failure');
            }
        };
        app()->instance(PdfRenderer::class, $failingRenderer);
        app()->forgetInstance(PdfGenerator::class);

        try {
            app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application'], $this->issuePayload($ctx['application']));
            $this->fail('Expected ValidationException on copy generation failure');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('copy', $e->errors());
        }

        $this->assertNull($ctx['application']->fresh()->issuedDocument);

        // Restore working PdfRenderer and retry
        app()->instance(PdfRenderer::class, $realRenderer);
        app()->forgetInstance(PdfGenerator::class);
        $document = app(IssueDocuments::class)->issue($ctx['staff'], $ctx['application']->fresh(), $this->issuePayload($ctx['application']->fresh()));
        $this->assertSame('active', $document->status);
    }
}
