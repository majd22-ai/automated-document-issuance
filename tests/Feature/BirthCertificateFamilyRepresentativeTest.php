<?php

namespace Tests\Feature;

use App\Models\GovernmentService;
use App\Models\User;
use App\Services\ServiceEligibility;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BirthCertificateFamilyRepresentativeTest extends TestCase
{
    use RefreshDatabase;

    private function seedFamily(): array
    {
        config(['citizen_mock.enabled' => true]);

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'اختبار القريب المفوض لشهادة الميلاد',
        ]);

        $family100 = DB::table('mock_civil_families')->insertGetId(['reference' => 'FAM-100', 'created_at' => now(), 'updated_at' => now()]);
        $family200 = DB::table('mock_civil_families')->insertGetId(['reference' => 'FAM-200', 'created_at' => now(), 'updated_at' => now()]);
        $family300 = DB::table('mock_civil_families')->insertGetId(['reference' => 'FAM-300', 'created_at' => now(), 'updated_at' => now()]);

        // Family 100
        $mazenId = $this->createPerson('fam_mazen', 'مازن عبد الرحمن السالمي', '99100000001', 'male', 'child', $family100, '2014-02-08', true);
        // Mazen has NO ID card!

        $fatherId = $this->createPerson('fam_father', 'عبد الرحمن صالح السالمي', '99100000002', 'male', 'father', $family100, '1980-01-01', true);
        $this->createCard($fatherId, 'CARD-FAM-F', 'active');

        $motherId = $this->createPerson('fam_mother', 'منى أحمد القباطي', '99100000003', 'female', 'mother', $family100, '1983-08-20', true);
        $this->createCard($motherId, 'CARD-FAM-M', 'active');

        $brotherId = $this->createPerson('fam_brother', 'طارق عبد الرحمن السالمي', '99100000004', 'male', 'child', $family100, '2000-05-05', true);
        $this->createCard($brotherId, 'CARD-FAM-B', 'active');

        $sisterId = $this->createPerson('fam_sister', 'سارة عبد الرحمن السالمي', '99100000005', 'female', 'child', $family100, '2002-06-06', true);
        $this->createCard($sisterId, 'CARD-FAM-S', 'active');

        $minorBroId = $this->createPerson('fam_minor_bro', 'أحمد عبد الرحمن السالمي', '99100000006', 'male', 'child', $family100, now()->subYears(14)->toDateString(), true);
        $this->createCard($minorBroId, 'CARD-FAM-MB', 'active');

        $noCardBroId = $this->createPerson('fam_nocard_bro', 'خالد عبد الرحمن السالمي', '99100000007', 'male', 'child', $family100, '1999-01-01', true);
        // no active card

        // Outsider Family 200
        $outsiderId = $this->createPerson('fam_outsider', 'سعيد محمد خارج الأسرة', '99200000001', 'male', 'father', $family200, '1979-01-01', true);
        $this->createCard($outsiderId, 'CARD-OUT-1', 'active');

        // Lonely applicant without card and without any eligible family member
        $lonelyId = $this->createPerson('fam_lonely', 'عمر وحيد بلا أسرة', '99300000001', 'male', 'child', $family300, '2012-01-01', true);

        $mazen = User::factory()->create([
            'name' => 'مازن عبد الرحمن السالمي',
            'role' => 'citizen',
            'username' => 'MAZEN-INIT',
            'is_active' => true,
        ]);
        $mazen->forceFill([
            'national_id' => null,
            'registration_status' => 'initial_account',
            'mock_person_id' => $mazenId,
        ])->save();

        $lonely = User::factory()->create([
            'name' => 'عمر وحيد بلا أسرة',
            'role' => 'citizen',
            'username' => 'LONELY-INIT',
            'is_active' => true,
        ]);
        $lonely->forceFill([
            'national_id' => null,
            'registration_status' => 'initial_account',
            'mock_person_id' => $lonelyId,
        ])->save();

        return compact('service', 'mazen', 'lonely');
    }

    public function test_applicant_without_card_can_verify_father_mother_adult_brother_and_sister(): void
    {
        ['service' => $service, 'mazen' => $mazen] = $this->seedFamily();

        foreach ([
            ['father', '99100000002', 'عبد الرحمن صالح السالمي'],
            ['mother', '99100000003', 'منى أحمد القباطي'],
            ['brother', '99100000004', 'طارق عبد الرحمن السالمي'],
            ['sister', '99100000005', 'سارة عبد الرحمن السالمي'],
        ] as [$role, $nid, $name]) {
            $this->actingAs($mazen)
                ->postJson(route('citizen.birth-certificates.lookup-representative'), [
                    'role' => $role,
                    'national_id' => $nid,
                ])
                ->assertOk()
                ->assertJsonPath('representative.name', $name)
                ->assertJsonPath('representative.role', $role)
                ->assertJsonPath('representative.card_status', 'active');
        }

        // Eligibility allows citizen_data when an eligible family member with active card exists
        $report = app(ServiceEligibility::class)->evaluate($mazen, $service->fresh());
        $citizenCheck = collect($report->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('met', $citizenCheck['state']);
    }

    public function test_rejects_outsider_underage_nocard_self_and_gender_mismatch(): void
    {
        ['mazen' => $mazen] = $this->seedFamily();

        foreach ([
            ['father', '99200000001'], // outsider family
            ['brother', '99100000006'], // underage (<18)
            ['brother', '99100000007'], // no active card
            ['brother', '99100000001'], // self
            ['father', '99100000003'], // female as father
            ['sister', '99100000004'], // male as sister
        ] as [$role, $nid]) {
            $this->actingAs($mazen)
                ->postJson(route('citizen.birth-certificates.lookup-representative'), [
                    'role' => $role,
                    'national_id' => $nid,
                ])
                ->assertUnprocessable();
        }
    }

    public function test_applicant_without_card_and_without_eligible_family_member_is_blocked(): void
    {
        ['service' => $service, 'lonely' => $lonely] = $this->seedFamily();

        $report = app(ServiceEligibility::class)->evaluate($lonely, $service->fresh());
        $citizenCheck = collect($report->toArray()['checks'])->firstWhere('code', 'citizen_data');
        $this->assertSame('unmet', $citizenCheck['state']);

        // Form fields are STILL rendered directly with centered requirements modal!
        $this->actingAs($lonely)
            ->get(route('citizen.applications.create', ['service' => $service->code]))
            ->assertStatus(422)
            ->assertSee('data-requirements-modal', false)
            ->assertSee('بيانات المولود');
    }

    public function test_lookup_representative_is_restricted_to_citizens(): void
    {
        $this->postJson(route('citizen.birth-certificates.lookup-representative'), [
            'role' => 'father',
            'national_id' => '99100000002',
        ])->assertUnauthorized();

        foreach (['employee', 'admin'] as $role) {
            $user = User::factory()->create(['role' => $role, 'is_active' => true]);
            $this->actingAs($user)
                ->postJson(route('citizen.birth-certificates.lookup-representative'), [
                    'role' => 'father',
                    'national_id' => '99100000002',
                ])
                ->assertForbidden();
        }
    }

    private function createPerson(string $key, string $name, string $nationalId, string $gender, string $role, int $familyId, string $birthDate, bool $complete): int
    {
        return DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key,
            'name' => $name,
            'gender' => $gender,
            'family_role' => $role,
            'family_id' => $familyId,
            'national_id' => $nationalId,
            'birth_date' => $birthDate,
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'phone' => '771112233',
            'complete' => $complete,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCard(int $personId, string $number, string $status): void
    {
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => $number,
            'status' => $status,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
