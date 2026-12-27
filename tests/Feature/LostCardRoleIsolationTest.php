<?php

namespace Tests\Feature;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class LostCardRoleIsolationTest extends TestCase
{
    use RefreshDatabase;

    private function seedActorsAndApplication(): array
    {
        $service = GovernmentService::firstOrCreate(
            ['code' => 'identity-lost'],
            [
                'name' => 'بدل فاقد أو تالف البطاقة الشخصية',
                'category' => 'identity',
                'operation' => 'replacement',
                'document_type' => 'identity',
                'is_active' => true,
                'fee' => '3500.00',
                'currency' => 'ريال يمني',
                'rules_version' => 1,
            ]
        );

        $citizenA = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $citizenB = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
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
            'user_id' => $citizenA->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'service_name' => $service->name,
            'status' => 'submitted',
            'submitted_at' => now(),
            'service_fee' => '3500.00',
            'service_currency' => 'ريال يمني',
            'service_rules_version' => 1,
            'service_snapshot' => ['code' => $service->code, 'name' => $service->name],
        ])->save();

        return compact('service', 'citizenA', 'citizenB', 'authorizedEmployee', 'unauthorizedEmployee', 'admin', 'application');
    }

    public function test_citizen_isolation_for_lost_card_routes(): void
    {
        $ctx = $this->seedActorsAndApplication();

        $this->actingAs($ctx['citizenA'])
            ->get(route('citizen.lost-cards.index'))
            ->assertOk();

        $this->actingAs($ctx['citizenA'])
            ->get(route('simulation.lost-card.index'))
            ->assertOk();

        $this->actingAs($ctx['citizenA'])
            ->get(route('employee.applications.review', $ctx['application']->id))
            ->assertForbidden();

        $this->actingAs($ctx['citizenB'])
            ->get(route('citizen.applications.show', $ctx['application']->id))
            ->assertNotFound();

        $this->actingAs($ctx['citizenB'])
            ->getJson(route('citizen.applications.payment-details', $ctx['application']->id))
            ->assertForbidden();
    }

    public function test_employee_isolation_for_lost_card_routes(): void
    {
        $ctx = $this->seedActorsAndApplication();

        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('citizen.lost-cards.index'))
            ->assertForbidden();

        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('simulation.lost-card.index'))
            ->assertForbidden();

        $this->actingAs($ctx['authorizedEmployee'])
            ->get(route('employee.applications.review', $ctx['application']->id))
            ->assertOk();

        $this->actingAs($ctx['unauthorizedEmployee'])
            ->get(route('employee.applications.review', $ctx['application']->id))
            ->assertForbidden();

        $this->actingAs($ctx['unauthorizedEmployee'])
            ->getJson(route('employee.applications.payment-details', $ctx['application']->id))
            ->assertForbidden();

        $this->actingAs($ctx['authorizedEmployee'])
            ->getJson(route('employee.applications.payment-details', $ctx['application']->id))
            ->assertOk();
    }

    public function test_admin_isolation_for_lost_card_routes(): void
    {
        $ctx = $this->seedActorsAndApplication();

        $this->actingAs($ctx['admin'])
            ->get(route('admin.dashboard'))
            ->assertOk();

        $this->actingAs($ctx['admin'])
            ->get(route('admin.simulations.lost-card.index'))
            ->assertOk();

        $this->actingAs($ctx['admin'])
            ->get(route('citizen.lost-cards.index'))
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->get(route('simulation.lost-card.index'))
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->get(route('employee.applications.review', $ctx['application']->id))
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->getJson(route('employee.applications.payment-details', $ctx['application']->id))
            ->assertForbidden();
    }
}
