<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AccountSearchSuggestionsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== ':memory:' && ! str_ends_with(DB::connection()->getDatabaseName(), '_testing')) {
            throw new \RuntimeException('Isolated testing database required');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    public function test_non_admins_cannot_access_account_suggestion_endpoints(): void
    {
        $citizen = User::factory()->create(['role' => 'citizen']);
        $employee = User::factory()->create(['role' => 'employee']);

        foreach ([$citizen, $employee] as $actor) {
            $this->actingAs($actor)->getJson(route('admin.employees.suggestions', ['search' => 'test']))->assertForbidden();
            $this->actingAs($actor)->getJson(route('admin.users.suggestions', ['search' => 'test']))->assertForbidden();
        }
    }

    public function test_employee_suggestions_match_employees_respect_filters_and_escape_wildcards(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $deptA = (new Department)->forceFill(['name' => 'قسم الهوية الاختباري', 'is_active' => true]);
        $deptA->save();
        $deptB = (new Department)->forceFill(['name' => 'قسم الجوازات الاختباري', 'is_active' => true]);
        $deptB->save();

        $target = User::factory()->create([
            'name' => 'أحمد هاشم العمري',
            'username' => 'emp_hashim_1',
            'employee_number' => 'EMP-9001',
            'department_id' => $deptA->id,
            'role' => 'employee',
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'هاشم علي الصالح',
            'department_id' => $deptB->id,
            'role' => 'employee',
            'is_active' => false,
        ]);
        User::factory()->create([
            'name' => 'مواطن هاشم التجريبي',
            'role' => 'citizen',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.employees.index'))
            ->assertOk()
            ->assertSee('data-account-suggestions="'.route('admin.employees.suggestions').'"', false)
            ->assertSee('account-search-suggestions.js', false);

        // Matches normalized Arabic spelling and excludes citizen accounts.
        $this->actingAs($admin)
            ->getJson(route('admin.employees.suggestions', ['search' => 'احمد هاشم']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $target->id)
            ->assertJsonPath('0.name', $target->name);

        // Respects department and active filters.
        $this->actingAs($admin)
            ->getJson(route('admin.employees.suggestions', ['search' => 'هاشم', 'department_id' => $deptA->id, 'is_active' => '1']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $target->id);

        // Escapes LIKE wildcards instead of returning everything.
        $this->actingAs($admin)
            ->getJson(route('admin.employees.suggestions', ['search' => '%']))
            ->assertOk()
            ->assertJsonCount(0);
    }

    public function test_user_suggestions_render_and_respect_role_and_state_filters(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $activeCitizen = User::factory()->create([
            'name' => 'فهد سالم الهاشمي',
            'role' => 'citizen',
            'is_active' => true,
        ]);
        User::factory()->create([
            'name' => 'فهد منصور الهاشمي',
            'role' => 'citizen',
            'is_active' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('data-account-suggestions="'.route('admin.users.suggestions').'"', false)
            ->assertSee('account-search-suggestions.js', false);

        $this->actingAs($admin)
            ->getJson(route('admin.users.suggestions', ['search' => 'الهاشمي', 'role' => 'citizen', 'state' => 'active']))
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $activeCitizen->id)
            ->assertJsonPath('0.name', $activeCitizen->name);
    }

    public function test_review_permissions_page_supports_employee_search_and_suggestions(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $match = User::factory()->create(['name' => 'أحمد خالد الموظف', 'role' => 'employee', 'is_active' => true]);
        $other = User::factory()->create(['name' => 'سعيد سالم الآخر', 'role' => 'employee', 'is_active' => true]);

        $this->actingAs($admin)
            ->get(route('admin.review-permissions.index'))
            ->assertOk()
            ->assertSee('data-account-suggestions="'.e(route('admin.employees.suggestions', ['role' => 'employee', 'is_active' => '1'])).'"', false)
            ->assertSee('account-search-suggestions.js', false);

        $this->actingAs($admin)
            ->get(route('admin.review-permissions.index', ['search' => 'احمد خالد']))
            ->assertOk()
            ->assertSee($match->name)
            ->assertDontSee($other->name);
    }
}
