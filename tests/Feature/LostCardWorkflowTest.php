<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LostCardWorkflowTest extends TestCase
{
    #[TestWith(['wallet'])]
    #[TestWith(['postal'])]
    public function test_citizen_and_staff_complete_loss_publication_and_replacement_review(string $channel): void
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();
        config(['citizen_mock.enabled' => true, 'postal_network.enabled' => true]);
        Storage::fake('documents');
        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create(['name' => 'سالم أحمد ناصر العمري', 'username' => 'lost_citizen', 'national_id' => '99010000111']);
        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lost-flow-test', 'name' => $citizen->name, 'national_id' => $citizen->national_id,
            'birth_date' => '1995-01-01', 'birth_place' => 'صنعاء', 'family_role' => 'father',
        ]);
        $citizen->forceFill(['mock_person_id' => $personId, 'phone' => '771234567'])->save();
        $staff = User::factory()->create(['role' => 'employee']);
        $other = User::factory()->create(['role' => 'employee']);
        $service = GovernmentService::where('code', 'identity-lost')->firstOrFail();
        $service->update(['is_active' => true, 'rules_approved' => true, 'source_reference' => 'Synthetic test']);
        $service->assessments()->create([
            'user_id' => $citizen->id, 'rules_version' => $service->rules_version, 'identity_verified' => true,
            'conditions_met' => true, 'verification_reference' => 'Synthetic test',
            'reviewed_by' => $admin->id, 'reviewed_at' => now(),
        ]);
        (new ServiceReviewPermission)->forceFill([
            'user_id' => $staff->id, 'government_service_id' => $service->id,
            'can_review' => true, 'can_approve' => true, 'can_issue' => true, 'can_deliver' => true, 'granted_by' => $admin->id,
        ])->save();
        $entry = route('citizen.lost-cards.index');
        $this->get($entry)->assertRedirect(route('login'));
        $this->actingAs($admin)->get($entry)->assertRedirect(route('admin.lost-cards.index'));
        $this->actingAs($staff)->get($entry)->assertRedirect(route('employee.lost-cards.index'));
        $this->actingAs($other)->get($entry)->assertOk()->assertViewIs('lost-cards.access');
        $this->actingAs($citizen)->get($entry)->assertOk()->assertViewIs('lost-cards.citizen');

        $card = $channel === 'wallet' ? $citizen->documents()->create([
            'document_type' => 'بطاقة شخصية', 'document_type_code' => 'identity',
            'document_number' => 'TEST-CARD-1', 'status' => 'active', 'issued_at' => '2020-01-02',
        ]) : null;
        DB::table('mock_identity_cards')->insert(['person_id' => $personId, 'number' => 'TEST-CARD-1']);

        $this->actingAs($citizen)->get(route('citizen.lost-cards.index'))->assertOk()->assertSee('فقدت بطاقتي');
        $report = ['card' => $card ? 'document:'.$card->id : 'mock', 'lost_on' => '2026-01-01', 'loss_place' => 'موقع تجريبي'];
        $this->post(route('citizen.lost-cards.report'), $report)->assertRedirect();
        $case = LostCardCase::sole();
        $this->post(route('citizen.lost-cards.report'), $report)->assertRedirect(route('citizen.lost-cards.show', $case));
        $this->assertDatabaseCount('lost_card_cases', 1);
        $this->get(route('citizen.lost-cards.form', $case))->assertConflict();

        $this->actingAs($other)->post(route('employee.lost-cards.police', $case))->assertForbidden();
        $notice = $staff->notifications()->where('data->kind', 'lost_card_report')->sole();
        $this->actingAs($staff)->post(route('employee.notifications.open', $notice->id))->assertRedirect(route('employee.lost-cards.show', $case));
        $this->get(route('employee.lost-cards.show', $case))->assertOk()->assertSee('تقديم بلاغ الشرطة');
        $this->post(route('employee.lost-cards.notice', $case))->assertConflict();
        $this->post(route('employee.lost-cards.police', $case))->assertRedirect();
        $this->post(route('employee.lost-cards.police', $case))->assertRedirect();
        $this->post(route('employee.lost-cards.notice', $case))->assertRedirect();
        $this->assertDatabaseCount('mock_police_loss_reports', 1);
        $this->assertDatabaseCount('mock_newspaper_loss_notices', 1);

        $this->actingAs($citizen)->get(route('citizen.lost-cards.form', $case))->assertConflict();
        $publication = ['published_on' => '2026-01-02', 'issue_number' => 'TEST-12', 'page_number' => 3];
        $this->actingAs($staff)->post(route('employee.lost-cards.publish', $case), $publication)->assertRedirect();
        $this->post(route('employee.lost-cards.publish', $case), $publication)->assertRedirect();
        $this->assertSame(1, $citizen->notifications()->where('data->kind', 'lost_card_ready')->count());
        $this->get(route('employee.lost-cards.verify', [$case, 'newspaper']))->assertOk()->assertJsonPath('record.status', 'published');

        $this->actingAs($citizen)->get(route('citizen.lost-cards.form', $case))->assertOk()->assertSee('TEST-12');
        $replacement = [
            'given_name' => 'سالم', 'father_name' => 'أحمد', 'grandfather_name' => 'ناصر', 'family_name' => 'العمري',
            'issuing_governorate' => 'تعز', 'issuing_center' => 'مركز تجريبي', 'previous_issued_on' => '2020-01-02',
            'signature' => $citizen->name, 'declaration' => '1',
        ];
        $this->post(route('citizen.lost-cards.submit', $case), $replacement)->assertSessionHasNoErrors()->assertRedirect();
        $application = $case->fresh()->application;
        $this->assertSame($case->police->reference, $application->request_data['police_reference']);
        $this->assertSame($case->notice->reference, $application->request_data['notice_reference']);
        $this->post(route('citizen.lost-cards.submit', $case), $replacement)->assertRedirect();
        $this->assertDatabaseCount('citizen_service_requests', 1);
        $this->actingAs($staff)->get(route('employee.applications.review', $application->id))->assertOk()->assertSee('أدلة الفقد والنشر التجريبية');
        $application = $application->transitionTo(ServiceRequestStatus::UnderReview, $staff);
        $application = $application->transitionTo(ServiceRequestStatus::Accepted, $staff);
        $issueData = fn () => [
            'operation_token' => (string) Str::uuid(), 'expected_version' => $application->fresh()->review_version,
            'expected_rules_version' => $service->fresh()->rules_version,
            'expected_fingerprint' => app(\App\Services\Review\ReviewSnapshot::class)->fingerprint($application->fresh()),
        ];
        $issueUrl = route('employee.issuance.store', $application);
        $this->assertDatabaseHas('mock_identity_cards', ['person_id' => $personId, 'status' => 'active']);
        $this->post($issueUrl, $issueData())->assertSessionHasErrors('review');
        $application = $application->transitionTo(ServiceRequestStatus::Approved, $staff);
        $this->assertSame('approved', $application->status);
        $card ??= $citizen->documents()->where('document_number', 'TEST-CARD-1')->sole();
        $this->assertSame('lost', $card->fresh()->status);
        $this->assertDatabaseHas('mock_identity_cards', ['person_id' => $personId, 'status' => 'lost']);
        $this->assertDatabaseHas('audit_events', ['event' => 'lost_card.invalidated', 'actor_id' => $staff->id]);
        $this->post($issueUrl, $issueData())->assertSessionHasErrors();
        $this->actingAs($other)->post($issueUrl, $issueData())->assertForbidden();
        $this->actingAs($citizen)->get(route('citizen.applications.show', $application))->assertOk()->assertSee('مكتب البريد التجريبي');
        $wallet = ['wallet_type' => 'jaib', 'phone' => '771234567'];
        $code = $this->postJson(route('citizen.applications.payment-otp', $application), $wallet)->assertOk()->json('payment_code');
        $invoice = ['invoice' => $application->charge()->sole()->invoice_number, 'operation_token' => (string) Str::uuid()];
        if ($channel === 'wallet') {
            $this->postJson(route('citizen.applications.payment-verify', $application), $wallet + ['payment_code' => $code])->assertOk();
            $this->postJson(route('citizen.demo-postal.pay'), $invoice)->assertUnprocessable();
        } else {
            $this->postJson(route('citizen.demo-postal.pay'), $invoice)->assertOk()->assertJsonPath('status', 'paid');
            $this->postJson(route('citizen.demo-postal.pay'), $invoice)->assertOk();
            $this->postJson(route('citizen.applications.payment-verify', $application), $wallet + ['payment_code' => $code])->assertConflict();
        }
        $this->actingAs($staff)->get(route('employee.issuance.review', $application))->assertOk();
        $this->post($issueUrl, $issueData())->assertSessionHasNoErrors()->assertRedirect();
        $document = $application->issuedDocument()->sole();
        $this->assertSame($card->id, $document->previous_document_id);
        $this->assertNotSame($card->document_number, $document->document_number);
        $this->assertSame('ready', $document->delivery->status);
        $this->post($issueUrl, $issueData())->assertSessionHasErrors('document');
        $delivery = fn ($name) => ['operation_token' => (string) Str::uuid(), 'expected_version' => $document->fresh()->workflow_version,
            'status' => 'delivered', 'recipient_name' => $name, 'proof_reference' => 'PICKUP-TEST-1'];
        $deliveryUrl = route('employee.documents.delivery.status', $document);
        $this->post($deliveryUrl, $delivery('مستلم آخر'))->assertSessionHasErrors('recipient_name');
        $this->post($deliveryUrl, $delivery($citizen->name))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('completed', $application->fresh()->status);
        $this->assertDatabaseHas('document_deliveries', ['citizen_document_id' => $document->id, 'status' => 'delivered', 'recipient_name' => $citizen->name]);
        $this->assertTrue($citizen->notifications()->where('data->title', 'تم تسليم بطاقة بدل الفاقد')->exists());
        $this->actingAs($citizen)->get(route('citizen.documents.identity-card.pdf', $document))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->actingAs($other)->get(route('citizen.documents.identity-card.pdf', $document))->assertForbidden();
        $this->assertDatabaseHas('audit_events', ['event' => 'lost_card.replacement_submitted', 'actor_id' => $citizen->id]);
    }
}
