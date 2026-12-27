<?php

namespace Tests\Feature;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\ReviewDecision;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Notifications\CitizenUpdates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LostCardCitizenUiSeparationTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(): array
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
                'source_reference' => 'اختبار المرحلة الثالثة',
                'fee' => '3500.00',
                'currency' => 'ريال يمني',
                'rules_version' => 1,
            ]
        );

        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $authorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $unauthorizedEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $authorizedEmployee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'granted_by' => $admin->id,
        ])->save();

        $application = new CitizenServiceRequest;
        $application->forceFill([
            'reference' => 'REQ-'.strtoupper(Str::ulid()->toBase32()),
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'service_name' => $service->name,
            'request_type' => 'replacement',
            'status' => 'submitted',
            'submitted_at' => now(),
            'declared_at' => now(),
            'service_fee' => '3500.00',
            'service_currency' => 'ريال يمني',
            'service_rules_version' => 1,
            'service_snapshot' => ['code' => $service->code, 'name' => $service->name],
        ])->save();

        // Add an internal decision note that must NEVER leak to the citizen
        (new ReviewDecision)->forceFill([
            'citizen_service_request_id' => $application->id,
            'actor_id' => $authorizedEmployee->id,
            'action' => 'start',
            'from_status' => 'submitted',
            'to_status' => 'under_review',
            'decision_token' => (string) Str::uuid(),
            'command_hash' => hash('sha256', (string) Str::uuid()),
            'review_version' => 1,
            'internal_notes' => 'ملاحظة داخلية سرية خاصة بالموظف فقط',
            'decided_at' => now(),
        ])->save();

        return compact('service', 'citizen', 'otherCitizen', 'authorizedEmployee', 'unauthorizedEmployee', 'admin', 'application');
    }

    public function test_citizen_sees_dedicated_confirmation_view_without_payment_or_staff_ui(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->refresh();

        $response = $this->actingAs($ctx['citizen'])
            ->get(route('citizen.applications.show', $app->id))
            ->assertOk()
            ->assertViewIs('citizen.lost-cards.confirmation')
            ->assertSee($app->reference)
            ->assertSee('إصدار بطاقة شخصية بدل فاقد')
            ->assertSee('تم استلام طلبك، وهو الآن قيد المراجعة.')
            ->assertSee($app->statusLabel())
            ->assertDontSee('data-open-payment-modal', false)
            ->assertDontSee('تفاصيل الدفع والمحفظة')
            ->assertDontSee('سداد رسوم الخدمة')
            ->assertDontSee('ملاحظة داخلية سرية خاصة بالموظف فقط')
            ->assertDontSee('إسناد الطلب')
            ->assertDontSee('رفض الطلب نهائيًا')
            ->assertDontSee('المواعيد والفحوصات والرسوم');

        // Visiting the page does NOT mutate status or review_version
        $fresh = $app->fresh();
        $this->assertSame('submitted', $fresh->status);
        $this->assertSame($app->review_version, $fresh->review_version);
        $response->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_other_citizen_and_unauthorized_employee_are_blocked(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->refresh();

        $this->actingAs($ctx['otherCitizen'])
            ->get(route('citizen.applications.show', $app->id))
            ->assertNotFound();

        $this->actingAs($ctx['unauthorizedEmployee'])
            ->get(route('employee.applications.review', $app->id))
            ->assertForbidden();

        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.applications.review', $app->id))
            ->assertOk()
            ->assertSee($app->reference);
    }

    public function test_submitted_notification_links_to_dedicated_citizen_page_not_payment_modal(): void
    {
        $ctx = $this->seedScenario();
        $app = $ctx['application']->refresh();

        app(CitizenUpdates::class)->submitted($app);
        $notification = $ctx['citizen']->notifications()->latest('created_at')->firstOrFail();

        $this->actingAs($ctx['citizen'])
            ->get(route('citizen.notifications.index'))
            ->assertOk()
            ->assertDontSee('data-open-payment-modal="'.$app->id.'"', false);

        $this->actingAs($ctx['citizen'])
            ->post(route('citizen.notifications.open', $notification->id))
            ->assertRedirect(route('citizen.applications.show', $app->id));

        $this->actingAs($ctx['citizen'])
            ->get(route('citizen.applications.show', $app->id))
            ->assertOk()
            ->assertViewIs('citizen.lost-cards.confirmation');
    }
}
