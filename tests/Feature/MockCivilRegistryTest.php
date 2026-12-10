<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\MockCivilRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class MockCivilRegistryTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (! app()->environment('testing') || DB::connection()->getDriverName() !== 'sqlite' || DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated SQLite test database required.');
        }

        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        config(['citizen_mock.enabled' => true]);
    }

    public function test_admin_can_reassign_an_unused_linked_account(): void
    {
        $source = $this->person('Original Simulation Record');
        $target = $this->person('New Simulation Record');
        $account = User::factory()->create(['role' => 'citizen', 'mock_person_id' => $source]);
        $url = route('admin.mock-civil-registry.account', $target);
        $payload = ['account_id' => $account->id];

        $this->actingAs($account)->patch($url, $payload)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
            ->get(route('admin.mock-civil-registry.show', $target))->assertOk()->assertSee('إعادة ربط الحساب');
        $this->patch($url, $payload)->assertRedirect(route('admin.mock-civil-registry.show', $target));
        $this->assertSame($target, $account->fresh()->mock_person_id);
        $this->assertSame('New Simulation Record', $account->fresh()->name);
        $this->assertSame('initial_account', $account->fresh()->registration_status);
        $this->assertSame($account->auth_version + 1, $account->fresh()->auth_version);

        $other = $this->person('Other Simulation Record');
        $anotherAccount = User::factory()->create(['role' => 'citizen', 'mock_person_id' => $other]);
        $this->patchJson($url, ['account_id' => $anotherAccount->id])->assertUnprocessable();
        $this->assertSame($other, $anotherAccount->fresh()->mock_person_id);
    }

    public function test_only_admin_can_set_password_for_linked_simulation_account(): void
    {
        $person = $this->person('Password Fixture');
        $citizen = User::factory()->create(['role' => 'citizen', 'mock_person_id' => $person]);
        $url = route('admin.mock-civil-registry.password', $person);
        $password = 'Fixture-Test-Password-57';
        $payload = ['password' => $password, 'password_confirmation' => $password];
        $originalHash = $citizen->password;
        $version = $citizen->auth_version;

        $this->actingAs($citizen)->patch($url, $payload)->assertForbidden();
        $this->assertSame($originalHash, $citizen->fresh()->password);

        $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => true]))
            ->patchJson($url, ['password' => $password])->assertUnprocessable();
        $this->patch($url, $payload)->assertRedirect(route('admin.mock-civil-registry.show', $person));
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check($password, $citizen->fresh()->password));
        $this->assertSame($version + 1, $citizen->fresh()->auth_version);
    }

    public function test_list_includes_unlinked_people_and_preserves_validated_filters_across_pages(): void
    {
        $family = DB::table('mock_civil_families')->insertGetId(['reference' => 'FAMILY-01']);
        $linked = $this->person('Linked Record', ['family_id' => $family, 'national_id' => '123456']);
        User::factory()->create(['mock_person_id' => $linked]);
        $this->person('Independent Record', ['complete' => false]);
        for ($index = 1; $index <= 21; $index++) {
            $this->person('Paged Person '.$index);
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $url = route('admin.mock-civil-registry.index');
        $this->get($url)->assertOk()->assertSee('Linked Record')->assertSee('Independent Record');
        $this->get($url.'?q=123456&account=linked')->assertOk()->assertSee('Linked Record')->assertDontSee('Independent Record');
        $this->get($url.'?q=FAMILY-01')->assertOk()->assertSee('Linked Record')->assertDontSee('Independent Record');
        $this->get($url.'?account=unlinked&record=incomplete')->assertOk()->assertSee('Independent Record')->assertDontSee('Linked Record');
        $this->get($url.'?q=Paged&account=unlinked')->assertOk()->assertSee('q=Paged&amp;account=unlinked&amp;page=2', false);
        $this->get($url.'?q=Paged&account=unlinked&page=2')->assertOk()->assertSee('Paged Person 21')->assertDontSee('Paged Person 20');
        $this->get($url.'?q=%25')->assertOk()->assertDontSee('Linked Record');
        $this->getJson($url.'?q[]=invalid&account=unknown&page=0')->assertUnprocessable()
            ->assertJsonValidationErrors(['q', 'account', 'page']);
    }

    public function test_directory_filters_work_alone_and_in_all_combinations_in_the_panel(): void
    {
        $names = ['Probe A', 'Probe B', 'Probe C', 'Probe D'];
        foreach ($names as $index => $name) {
            $person = $this->person($name, ['complete' => $index % 2 === 0]);
            if ($index < 2) {
                User::factory()->create(['mock_person_id' => $person]);
            }
        }

        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach ([
            [['account' => 'linked'], [0, 1]],
            [['account' => 'unlinked'], [2, 3]],
            [['record' => 'complete'], [0, 2]],
            [['record' => 'incomplete'], [1, 3]],
            [['account' => 'linked', 'record' => 'complete'], [0]],
            [['account' => 'linked', 'record' => 'incomplete'], [1]],
            [['account' => 'unlinked', 'record' => 'complete'], [2]],
            [['account' => 'unlinked', 'record' => 'incomplete'], [3]],
        ] as [$filters, $expected]) {
            $url = route('admin.mock-civil-registry.index', $filters + ['q' => 'Probe']);
            $response = $this->get($url, ['X-Operations-Tools' => 'registry'])
                ->assertOk()->assertSee('<strong>'.count($expected).'</strong>', false);
            foreach ($names as $index => $name) {
                if (in_array($index, $expected, true)) {
                    $response->assertSee($name);
                } else {
                    $response->assertDontSee($name);
                }
            }
            $this->getJson($url, ['X-Operations-Tools' => 'registry-suggestions'])
                ->assertOk()->assertJsonCount(count($expected));
        }
    }

    public function test_profiles_read_civil_records_without_assuming_an_account_and_audit_access(): void
    {
        $family = DB::table('mock_civil_families')->insertGetId(['reference' => 'FAMILY-02']);
        $person = $this->person('Unlinked Profile', ['family_id' => $family, 'reference_photo' => 'private-reference.png']);
        $this->person('Family Member', ['family_id' => $family]);
        $this->person('Other Family');
        DB::table('mock_identity_cards')->insert(['person_id' => $person, 'number' => 'TEST-CARD']);
        DB::table('mock_birth_records')->insert(['person_id' => $person, 'number' => 'TEST-BIRTH']);
        DB::table('mock_civil_documents')->insert(['person_id' => $person, 'document_type' => 'family_record', 'document_number' => 'TEST-CIVIL', 'issued_at' => '2025-01-01', 'issued_place' => 'مكان تجريبي']);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.mock-civil-registry.show', $person))
            ->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee('Family Member')->assertSee('TEST-CARD')->assertSee('TEST-BIRTH')->assertSee('TEST-CIVIL')
            ->assertSee('لا يوجد حساب مرتبط')->assertDontSee('<h2>طلبات الخدمات</h2>', false)
            ->assertDontSee('<h2>الوثائق الرسمية الصادرة عبر التطبيق</h2>', false)
            ->assertDontSee('Other Family')->assertDontSee('private-reference.png');
        $this->assertDatabaseHas('audit_events', ['event' => 'mock_civil_registry.view', 'actor_id' => $admin->id, 'subject_id' => (string) $person]);
        $this->get(route('admin.mock-civil-registry.show', 99999))->assertNotFound();
    }

    public function test_account_sections_honor_existing_policies_and_select_only_display_fields(): void
    {
        $person = $this->person('Linked Profile');
        $citizen = User::factory()->create(['mock_person_id' => $person]);
        $other = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        $service = DB::table('government_services')->where('code', 'identity-first-issue')->value('id');
        DB::table('service_review_permissions')->insert([
            'user_id' => $employee->id, 'government_service_id' => $service, 'granted_by' => $admin->id,
            'can_review' => true, 'can_issue' => true, 'can_activate' => true,
        ]);
        foreach ([$citizen, $other] as $owner) {
            DB::table('citizen_service_requests')->insert([
                'user_id' => $owner->id, 'government_service_id' => $service, 'service_code' => 'identity-first-issue',
                'reference' => 'REQ-'.$owner->id, 'status' => 'submitted', 'request_data' => '{"private":"secret-request"}',
            ]);
            DB::table('citizen_documents')->insert([
                'user_id' => $owner->id, 'government_service_id' => $service, 'document_type' => 'identity',
                'document_number' => 'DOC-'.$owner->id, 'holder_snapshot' => 'secret-holder',
            ]);
        }
        DB::table('mock_face_attempts')->insert([
            'user_id' => $citizen->id, 'operation_token' => (string) Str::uuid(),
            'image_path' => 'secret-image', 'result' => 'MATCH', 'confidence' => 98.5, 'liveness_pass' => true,
        ]);

        $this->actingAs($admin)->get(route('admin.mock-civil-registry.show', $person))
            ->assertOk()->assertSee('طلبات الخدمات')->assertSee('الوثائق الرسمية الصادرة')
            ->assertDontSee('REQ-'.$citizen->id)->assertDontSee('DOC-'.$citizen->id)
            ->assertDontSee('تمت المطابقة تجريبيًا')->assertDontSee('secret-');

        $data = app(MockCivilRegistry::class)->profile($person, $employee);
        $this->assertSame(['REQ-'.$citizen->id], $data['requests']->pluck('reference')->all());
        $this->assertSame(['DOC-'.$citizen->id], $data['officialDocuments']->pluck('document_number')->all());
        $this->assertSame('تمت المطابقة تجريبيًا', $data['faceStatus']);
        $this->assertArrayNotHasKey('request_data', $data['requests']->first()->getAttributes());
        $this->assertArrayNotHasKey('holder_snapshot', $data['officialDocuments']->first()->getAttributes());
        $this->assertStringNotContainsString('secret-', view('admin.mock-civil-registry.show', $data)->render());
    }

    public function test_routes_keep_the_simulation_and_active_admin_boundaries(): void
    {
        $person = $this->person('Restricted Profile');
        foreach ([route('admin.mock-civil-registry.index'), route('admin.mock-civil-registry.show', $person)] as $url) {
            auth()->forgetGuards();
            $this->get($url)->assertRedirect('/login');
            foreach (['citizen', 'employee'] as $role) {
                $this->actingAs(User::factory()->create(['role' => $role]))->get($url)->assertForbidden();
            }
            $this->actingAs(User::factory()->create(['role' => 'admin', 'is_active' => false]))->get($url)->assertRedirect('/login');
            $admin = User::factory()->create(['role' => 'admin']);
            config(['citizen_mock.enabled' => false]);
            $this->actingAs($admin)->get($url)->assertForbidden();
            config(['citizen_mock.enabled' => true]);
            $this->app['env'] = 'production';
            $this->get($url)->assertForbidden();
            $this->app['env'] = 'testing';
        }
    }

    public function test_workspace_fragments_preserve_registry_permissions_and_omit_the_page_shell(): void
    {
        $person = $this->person('Workspace Record');
        $headers = ['X-Operations-Tools' => 'registry'];
        $urls = [
            'directory' => route('admin.mock-civil-registry.index'),
            'profile' => route('admin.mock-civil-registry.show', $person),
        ];
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = User::factory()->create(['role' => 'employee']);
        foreach ($urls as $type => $url) {
            $this->actingAs($admin)->get($url, $headers)
                ->assertOk()->assertHeader('Vary', 'X-Operations-Tools')
                ->assertSee('data-ops-fragment="'.$type.'"', false)
                ->assertSee('Workspace Record')->assertDontSee('id="operations-tools"', false);
            $this->actingAs($employee)->get($url, $headers)->assertForbidden();
        }
    }

    public function test_panel_suggests_all_normalized_name_matches_using_existing_permissions_and_filters(): void
    {
        $person = $this->person('أحمد علي');
        $this->person('أحمد خالد', ['complete' => false]);
        $second = $this->person('محمد أَحْمَد');
        for ($index = 1; $index <= 8; $index++) {
            $this->person('أحمد اختبار '.$index);
        }
        $url = route('admin.mock-civil-registry.index', ['q' => 'احمد', 'record' => 'complete']);
        $headers = ['X-Operations-Tools' => 'registry-suggestions'];
        $this->actingAs(User::factory()->create(['role' => 'admin']))->getJson($url, $headers)
            ->assertOk()->assertJsonCount(10)
            ->assertJsonFragment(['id' => $person, 'name' => 'أحمد علي'])
            ->assertJsonFragment(['id' => $second, 'name' => 'محمد أَحْمَد'])
            ->assertJsonMissing(['name' => 'أحمد خالد']);
        $this->get($url)->assertOk()->assertSee('أحمد علي')->assertSee('محمد أَحْمَد')->assertDontSee('أحمد خالد');
        $this->actingAs(User::factory()->create(['role' => 'employee']))->getJson($url, $headers)
            ->assertForbidden();
    }

    public function test_panel_displays_only_available_synthetic_portraits_for_admin(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::fake('attachments');
        $image = \Illuminate\Http\UploadedFile::fake()->image('portrait.png', 600, 600);
        $disk->put('mock-registry/portrait.png', file_get_contents($image->getPathname()));
        $person = $this->person('Portrait Record', ['reference_photo' => 'mock-registry/portrait.png']);
        $missing = $this->person('Missing Portrait', ['reference_photo' => 'mock-registry/missing.png']);
        $headers = ['X-Operations-Tools' => 'registry'];

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.mock-civil-registry.show', $person), $headers)
            ->assertOk()->assertSee('عرض الصورة')
            ->assertSee('data-ops-civil-summary=', false)
            ->assertSee(route('admin.mock-systems.portrait', $person, false))
            ->assertDontSee('mock-registry/portrait.png');
        $this->get(route('admin.mock-civil-registry.show', $missing), $headers)->assertOk()->assertDontSee('عرض الصورة');
        $this->actingAs(User::factory()->create(['role' => 'employee']))
            ->get(route('admin.mock-systems.portrait', $person))->assertForbidden();
    }

    public function test_admin_can_filter_both_simulations_by_service_and_existing_filters(): void
    {
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
        $eligible = $this->person('Candidate Match');
        $other = $this->person('Candidate Other', ['complete' => false, 'birth_date' => '2020-01-01']);
        $expired = $this->person('Expired Documents');
        $lost = $this->person('Lost Identity');
        User::factory()->create(['mock_person_id' => $eligible]);
        DB::table('mock_birth_records')->insert(['person_id' => $eligible, 'number' => 'CANDIDATE-BIRTH']);
        DB::table('mock_identity_cards')->insert([
            ['person_id' => $expired, 'number' => 'CANDIDATE-EXPIRED', 'status' => 'expired'],
            ['person_id' => $lost, 'number' => 'CANDIDATE-LOST', 'status' => 'lost'],
        ]);
        foreach (['جواز سفر', 'رخصة قيادة'] as $type) {
            DB::table('mock_civil_documents')->insert([
                'person_id' => $expired, 'document_type' => $type, 'document_number' => 'CANDIDATE-EXPIRED',
                'status' => 'expired', 'issued_place' => 'مركز تجريبي', 'issued_at' => '2020-01-01',
            ]);
        }
        $this->app['env'] = 'local';
        config(['civil_registry_demo.enabled' => true]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('الخدمة المطلوبة للتجربة');
        foreach ([
            'identity-first-issue' => 'Candidate Match',
            'identity-renewal' => 'Expired Documents',
            'identity-lost' => 'Lost Identity',
            'birth-certificate-first-issue' => 'Candidate Match',
            'license-first-issue' => 'Candidate Match',
            'license-renewal' => 'Expired Documents',
            'passport-first-issue' => 'Candidate Match',
            'passport-renewal' => 'Expired Documents',
        ] as $service => $expected) {
            $this->get(route('admin.mock-civil-registry.index', ['service' => $service, 'record' => 'complete']), ['X-Operations-Tools' => 'registry'])
                ->assertOk()->assertSee($expected)->assertDontSee('Candidate Other');
            $this->postJson(route('integrations.civil-registry-demo.run'), ['service' => $service, 'record' => 'complete'])
                ->assertOk()->assertJsonPath('outcome', 'filtered')->assertJsonFragment(['name' => $expected])
                ->assertJsonMissing(['name' => 'Candidate Other']);
        }
        $filters = ['service' => 'identity-first-issue', 'account' => 'linked', 'record' => 'complete'];
        $this->get(route('admin.mock-civil-registry.index', ['service' => 'identity-first-issue', 'record' => 'complete']))
            ->assertOk()->assertSee('تعرض النتائج 1 من 2');
        $this->postJson(route('integrations.civil-registry-demo.run'), $filters)
            ->assertOk()->assertJsonCount(1, 'civil_records')->assertJsonPath('civil_records.0.person.id', $eligible);
        $this->postJson(route('integrations.civil-registry-demo.run'), $filters + ['query' => 'Candidate', 'suggest' => true])
            ->assertOk()->assertExactJson(['suggestions' => ['Candidate Match']]);
        $this->getJson(route('admin.mock-civil-registry.index', $filters + ['q' => 'Candidate']), ['X-Operations-Tools' => 'registry-suggestions'])
            ->assertOk()->assertExactJson([['id' => $eligible, 'name' => 'Candidate Match']]);
    }

    private function person(string $name, array $attributes = []): int
    {
        return DB::table('mock_civil_persons')->insertGetId($attributes + [
            'fixture_key' => (string) Str::uuid(), 'name' => $name, 'birth_date' => '2000-01-01',
            'birth_place' => 'مكان تجريبي', 'family_role' => 'child',
        ]);
    }
}
