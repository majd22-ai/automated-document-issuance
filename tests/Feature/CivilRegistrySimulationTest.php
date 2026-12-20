<?php

namespace Tests\Feature;

use App\Enums\VerificationStatus;
use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Integrations\LocalCivilRegistryProvider;
use App\Services\Integrations\VerificationContext;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CivilRegistrySimulationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $db = DB::connection();
        if ($db->getDatabaseName() !== ':memory:' && ! str_ends_with($db->getDatabaseName(), '_testing')) {
            throw new \RuntimeException('Isolated test DB required');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $db->beginTransaction();
        $this->beforeApplicationDestroyed(function () use ($db) {
            $db->rollBack();
            $db->disconnect();
        });
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class);
        config(['civil_registry_demo.enabled' => true]);
    }

    private function staff(string $role = 'admin'): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role, 'is_active' => true])->save();
        if ($role === 'employee') {
            (new ServiceReviewPermission)->forceFill(['user_id' => $user->id, 'government_service_id' => GovernmentService::where('code', 'identity-first-issue')->value('id'), 'can_verify' => true, 'granted_by' => $user->id])->save();
        }

        return $user;
    }

    public function test_synthetic_scenarios_and_no_real_network_or_database_changes(): void
    {
        $provider = app(LocalCivilRegistryProvider::class);
        $record = config('civil_registry_demo.records.99000000001');
        $this->assertSame('match', $provider->simulate('99000000001', $record['name']));
        $this->assertSame('mismatch', $provider->simulate('99000000001', 'Different Name'));
        $this->assertSame('not_found', $provider->simulate('99000000009', 'Different Name'));
        $this->assertSame('unavailable', $provider->simulate('99000000002', 'Different Name'));
        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('integration_attempts', 0);
    }

    public function test_simulation_cannot_be_official_verification(): void
    {
        $result = app(LocalCivilRegistryProvider::class)->verify(new VerificationContext('demo', 'identity', ['national_id' => '99000000001'], 'demo'), []);
        $this->assertSame(VerificationStatus::Unknown, $result->status);
        $this->assertFalse($result->bound);
    }

    public function test_staff_can_preview_and_result_is_private(): void
    {
        $url = '/integrations/civil-registry-demo';
        $this->actingAs($this->staff('employee'))->get($url)
            ->assertRedirect(route('employee.dashboard', ['tools' => 'civil-check']))->assertHeader('Cache-Control', 'no-store, private');
        $this->get(route('employee.dashboard', ['tools' => 'civil-check']))->assertOk()
            ->assertSee('data-ops-view="civil-check"', false)->assertDontSee('id="sim-civil-modal"', false);
        $this->postJson($url, ['national_id' => '99000000001', 'name' => config('civil_registry_demo.records.99000000001.name')])
            ->assertOk()->assertExactJson(['outcome' => 'match'])->assertHeader('Cache-Control', 'no-store, private');
        $this->assertDatabaseCount('integration_attempts', 0);
    }

    public function test_citizen_and_guest_cannot_access_preview(): void
    {
        $this->get('/integrations/civil-registry-demo')->assertRedirect('/login');
        $this->actingAs($this->staff('citizen'))->get('/integrations/civil-registry-demo')->assertForbidden();
        $this->post('/integrations/civil-registry-demo', ['national_id' => '99000000001', 'name' => 'test'])->assertForbidden();
    }

    public function test_single_field_returns_civil_records_by_number_or_name_and_suggests_names(): void
    {
        config(['citizen_mock.enabled' => true]);
        $family = DB::table('mock_civil_families')->insertGetId(['reference' => 'EXPORT-FAMILY']);
        DB::table('mock_civil_persons')->insert([
            ['fixture_key' => 'export-father', 'name' => 'Export Father', 'national_id' => '99010000101',
                'birth_date' => '1970-01-01', 'birth_place' => 'Test', 'family_role' => 'father', 'family_id' => $family],
            ['fixture_key' => 'export-mother', 'name' => 'Export Mother', 'national_id' => '99010000102',
                'birth_date' => '1970-01-01', 'birth_place' => 'Test', 'family_role' => 'mother', 'family_id' => null],
        ]);
        DB::table('mock_civil_families')->where('id', $family)->update([
            'mother_person_id' => DB::table('mock_civil_persons')->where('fixture_key', 'export-mother')->value('id'),
        ]);
        $person = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lookup-fixture', 'name' => 'أحمد علي سالم العمري', 'national_id' => '99010000901',
            'birth_date' => '2000-01-02', 'birth_place' => 'منطقة اختبار', 'family_role' => 'son',
            'reference_photo' => 'private-not-for-lookup.jpg', 'family_id' => $family,
        ]);
        DB::table('mock_birth_records')->insert(['person_id' => $person, 'number' => 'MOCK-BIRTH-TEST']);
        Storage::fake('attachments');
        $photo = UploadedFile::fake()->image('lookup.jpg', 600, 600);
        Storage::disk('attachments')->put('mock-registry/portraits/lookup-fixture.jpg', file_get_contents($photo->getPathname()));
        $portraitUrl = route('integrations.civil-registry-demo.portrait', $person, false);
        $exportUrl = route('integrations.civil-registry-demo.export', $person, false);
        $employee = $this->staff('employee');
        $account = User::factory()->create([
            'mock_person_id' => $person, 'username' => 'export-citizen', 'name' => 'أحمد علي سالم العمري',
            'email' => 'export@example.test', 'phone' => '+967770012345',
        ]);
        $url = '/integrations/civil-registry-demo';
        $this->actingAs($employee)->get('/employee/dashboard')->assertOk()
            ->assertSee('name="query"', false)->assertSee('data-civil-suggestions', false);
        $this->postJson($url, ['query' => 'احمد', 'suggest' => true])
            ->assertOk()->assertExactJson(['suggestions' => ['أحمد علي سالم العمري']]);
        foreach (['احمد علي سالم العمري', '٩٩٠١٠٠٠٠٩٠١'] as $query) {
            $this->postJson($url, ['query' => $query])->assertOk()
                ->assertJsonPath('outcome', 'match')
                ->assertJsonPath('civil_records.0.birth.number', 'MOCK-BIRTH-TEST')
                ->assertJsonPath('civil_records.0.person.national_id', '99010000901')
                ->assertJsonPath('civil_records.0.portrait_url', $portraitUrl)
                ->assertJsonPath('civil_records.0.export_url', $exportUrl)
                ->assertJsonMissingPath('civil_records.0.person.linked')
                ->assertJsonMissingPath('civil_records.0.requests')
                ->assertDontSee('private-not-for-lookup.jpg');
        }
        $this->get($portraitUrl)->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $downloadUrl = $portraitUrl.'?download=1';
        $download = $this->get($downloadUrl)->assertOk()
            ->assertDownload("citizen-{$person}.jpg")
            ->assertHeader('Content-Type', 'image/jpeg')
            ->assertHeader('Cache-Control', 'no-store, private');
        $this->assertSame(file_get_contents($photo->getPathname()), file_get_contents($download->baseResponse->getFile()->getPathname()));
        $staffFile = $this->get($exportUrl)->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document')
            ->assertHeader('Cache-Control', 'no-store, private');
        [$staffXml, $staffPhoto] = $this->readWordExport($staffFile->getContent());
        $this->assertStringContainsString('MOCK-BIRTH-TEST', $staffXml);
        $this->assertStringNotContainsString($account->username, $staffXml);
        $this->assertStringNotContainsString($account->email, $staffXml);
        $this->assertStringNotContainsString($account->phone, $staffXml);
        $this->assertSame(file_get_contents($photo->getPathname()), $staffPhoto);
        $this->assertDatabaseHas('audit_events', [
            'event' => 'mock_civil_registry.export_docx', 'subject_id' => (string) $person, 'actor_id' => $employee->id,
        ]);
        [$adminXml, $adminPhoto] = $this->readWordExport($this->actingAs($this->staff())->get($exportUrl)->assertOk()->getContent());
        $this->assertStringContainsString($account->username, $adminXml);
        $this->assertStringContainsString($account->email, $adminXml);
        $this->assertStringContainsString($account->phone, $adminXml);
        $this->assertStringContainsString('99010000101', $adminXml);
        $this->assertStringContainsString('99010000102', $adminXml);
        $this->assertSame($staffPhoto, $adminPhoto);
        $account->forceFill(['name' => 'Different Record'])->save();
        [$conflictXml] = $this->readWordExport($this->get($exportUrl)->assertOk()->getContent());
        $this->assertStringNotContainsString($account->email, $conflictXml);
        $this->assertStringContainsString(User::simulationEmail($person), $conflictXml);
        Storage::disk('attachments')->delete('mock-registry/portraits/lookup-fixture.jpg');
        $this->get($portraitUrl)->assertNotFound();
        $this->get($downloadUrl)->assertNotFound();
        [$missingXml, $missingPhoto] = $this->readWordExport($this->get($exportUrl)->assertOk()->getContent());
        $this->assertStringContainsString('الصورة الشخصية — لا يوجد', $missingXml);
        $this->assertFalse($missingPhoto);
        $this->actingAs($account)->get($exportUrl)->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'employee']))
            ->postJson($url, ['query' => '99010000901'])->assertForbidden();
        $this->get($portraitUrl)->assertForbidden();
        $this->get($downloadUrl)->assertForbidden();
        $this->get($exportUrl)->assertForbidden();
    }

    private function readWordExport(string $content): array
    {
        $path = tempnam(sys_get_temp_dir(), 'word-test-');
        file_put_contents($path, $content);
        try {
            $zip = new \ZipArchive;
            $this->assertTrue($zip->open($path));
            try {
                $document = $zip->getFromName('word/document.xml');
                $this->assertInstanceOf(\SimpleXMLElement::class, simplexml_load_string($document));

                return [$document, $zip->getFromName('word/media/portrait.jpg')];
            } finally {
                $zip->close();
            }
        } finally {
            unlink($path);
        }
    }

    public function test_production_refuses_even_when_flag_enabled(): void
    {
        $this->app['env'] = 'production';
        $this->actingAs($this->staff())->get('/integrations/civil-registry-demo')->assertNotFound();
        $this->post('/integrations/civil-registry-demo', ['national_id' => '99000000001', 'name' => 'test'])->assertNotFound();
        $this->assertFalse(LocalCivilRegistryProvider::enabled());
    }

    public function test_disabled_local_mode_and_invalid_inputs_are_rejected(): void
    {
        $this->actingAs($this->staff());
        $this->post('/integrations/civil-registry-demo', ['national_id' => '<script>', 'name' => 'test'])->assertSessionHasErrors('national_id');
        config(['civil_registry_demo.enabled' => false]);
        $this->get('/integrations/civil-registry-demo')->assertNotFound();
    }
}
