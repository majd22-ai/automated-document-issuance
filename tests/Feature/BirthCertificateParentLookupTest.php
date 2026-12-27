<?php

namespace Tests\Feature;

use App\Models\BirthCertificateDraft;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class BirthCertificateParentLookupTest extends TestCase
{
    use RefreshDatabase;

    private function seedParents(): array
    {
        config(['citizen_mock.enabled' => true]);
        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'اختبار المرحلة الأولى لشهادة الميلاد',
        ]);

        $fatherId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'test_father_bc',
            'name' => 'أحمد محمد علي السالمي',
            'gender' => 'male',
            'family_role' => 'father',
            'national_id' => '99010011001',
            'birth_date' => '1980-05-10',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('mock_identity_cards')->insert([
            'person_id' => $fatherId,
            'number' => 'CARD-F-001',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $motherId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'test_mother_bc',
            'name' => 'فاطمة حسن صالح العمري',
            'gender' => 'female',
            'family_role' => 'mother',
            'national_id' => '99010011002',
            'birth_date' => '1985-08-15',
            'birth_place' => 'تعز',
            'nationality' => 'يمني',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('mock_identity_cards')->insert([
            'person_id' => $motherId,
            'number' => 'CARD-M-001',
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $incompleteId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'test_incomplete_bc',
            'name' => 'سالم ناقص سجل اختبار',
            'gender' => 'male',
            'family_role' => 'father',
            'national_id' => '99010011003',
            'birth_date' => '1990-01-01',
            'birth_place' => 'عدن',
            'nationality' => 'يمني',
            'complete' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $noCardId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'test_no_card_bc',
            'name' => 'يوسف خالد سجل بدون بطاقة',
            'gender' => 'male',
            'family_role' => 'father',
            'national_id' => '99010011004',
            'birth_date' => '1988-03-03',
            'birth_place' => 'إب',
            'nationality' => 'يمني',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'BC-TEST-CITIZEN', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        return compact('service', 'fatherId', 'motherId', 'incompleteId', 'noCardId', 'citizen', 'employee', 'admin');
    }

    public function test_valid_father_and_mother_lookup_return_authoritative_data(): void
    {
        $ctx = $this->seedParents();

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011001',
            ])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('parent.name', 'أحمد محمد علي السالمي')
            ->assertJsonPath('parent.national_id', '99010011001')
            ->assertJsonPath('parent.birth_place', 'صنعاء');

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'mother',
                'national_id' => '99010011002',
            ])
            ->assertOk()
            ->assertJsonPath('parent.name', 'فاطمة حسن صالح العمري')
            ->assertJsonPath('parent.national_id', '99010011002')
            ->assertJsonPath('parent.birth_place', 'تعز');
    }

    public function test_rejects_missing_incomplete_and_gender_mismatched_records(): void
    {
        $ctx = $this->seedParents();

        // Missing national ID
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99999999999',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('father_national_id');

        // Incomplete civil record
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011003',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('father_national_id');

        // Female entered as father
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011002',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('father_national_id');

        // Person with NO identity card record must be rejected
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011004',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('father_national_id');

        // Male entered as mother
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'mother',
                'national_id' => '99010011001',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('mother_national_id');
    }

    public function test_lookup_endpoint_is_protected_for_citizens_only(): void
    {
        $ctx = $this->seedParents();

        $this->postJson(route('citizen.birth-certificates.lookup-parent'), [
            'role' => 'father',
            'national_id' => '99010011001',
        ])->assertUnauthorized();

        $this->actingAs($ctx['employee'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011001',
            ])
            ->assertForbidden();

        $this->actingAs($ctx['admin'])
            ->postJson(route('citizen.birth-certificates.lookup-parent'), [
                'role' => 'father',
                'national_id' => '99010011001',
            ])
            ->assertForbidden();
    }

    public function test_save_draft_overwrites_tampered_parent_names_and_saves_snapshot_without_mutating_registry(): void
    {
        $ctx = $this->seedParents();

        $this->actingAs($ctx['citizen'])
            ->post(route('citizen.birth-certificates.drafts.store'), [
                'data' => [
                    'child_name' => 'سارة أحمد محمد السالمي',
                    'child_gender' => 'أنثى',
                    'birth_date' => '2025-05-01',
                    'birth_place' => 'صنعاء',
                    'father_national_id' => '99010011001',
                    'father_name' => 'اسم مزوّر من المتصفح',
                    'mother_national_id' => '99010011002',
                    'mother_name' => 'اسم أم مزوّر من المتصفح',
                    'birth_record_number' => 'REC-2025-01',
                ],
            ])
            ->assertRedirect();

        $draft = BirthCertificateDraft::where('user_id', $ctx['citizen']->id)->firstOrFail();
        $this->assertSame('أحمد محمد علي السالمي', $draft->payload['data']['father_name']);
        $this->assertSame('فاطمة حسن صالح العمري', $draft->payload['data']['mother_name']);
        $this->assertSame('أحمد محمد علي السالمي', $draft->payload['parent_snapshots']['father']['name']);
        $this->assertSame('فاطمة حسن صالح العمري', $draft->payload['parent_snapshots']['mother']['name']);

        // Original civil registry records remain untouched
        $this->assertSame('أحمد محمد علي السالمي', DB::table('mock_civil_persons')->where('id', $ctx['fatherId'])->value('name'));
        $this->assertSame('فاطمة حسن صالح العمري', DB::table('mock_civil_persons')->where('id', $ctx['motherId'])->value('name'));
    }

    public function test_preview_and_submit_reverify_and_overwrite_tampered_parent_names(): void
    {
        $ctx = $this->seedParents();
        $service = $ctx['service'];
        $service->update([
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);
        $service->assessments()->create([
            'user_id' => $ctx['citizen']->id,
            'rules_version' => $service->fresh()->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'TEST ONLY',
            'reviewed_by' => $ctx['admin']->id,
            'reviewed_at' => now(),
        ]);

        $submission = app(ServiceRequestSubmission::class);
        $preview = $submission->preview($ctx['citizen'], $service->fresh(), [
            'data' => [
                'child_name' => 'ليلى أحمد محمد السالمي',
                'child_gender' => 'أنثى',
                'birth_date' => '2025-05-01',
                'birth_place' => 'صنعاء',
                'father_national_id' => '99010011001',
                'father_name' => 'اسم أب مزوّر بالمعاينة',
                'mother_national_id' => '99010011002',
                'mother_name' => 'اسم أم مزوّر بالمعاينة',
                'birth_record_number' => 'REC-2025-99',
            ],
        ]);

        // preview() overwrites tampered browser names and stores parent_snapshots
        $this->assertSame('أحمد محمد علي السالمي', $preview['payload']['data']['father_name']);
        $this->assertSame('فاطمة حسن صالح العمري', $preview['payload']['data']['mother_name']);
        $this->assertSame('أحمد محمد علي السالمي', $preview['payload']['parent_snapshots']['father']['name']);
        $this->assertSame('فاطمة حسن صالح العمري', $preview['payload']['parent_snapshots']['mother']['name']);

        // Tamper with preview payload again before submit()
        $preview['payload']['data']['father_name'] = 'اسم أب مزوّر قبل الإرسال';
        $preview['payload']['data']['mother_name'] = 'اسم أم مزوّر قبل الإرسال';

        $request = $submission->submit($ctx['citizen'], $service->fresh(), (string) Str::uuid(), $preview);

        // submit() re-verifies inside the transaction and stores authoritative names + snapshots
        $this->assertSame('أحمد محمد علي السالمي', $request->request_data['father_name']);
        $this->assertSame('فاطمة حسن صالح العمري', $request->request_data['mother_name']);
        $this->assertSame('أحمد محمد علي السالمي', $request->request_data['parent_snapshots']['father']['name']);
        $this->assertSame('فاطمة حسن صالح العمري', $request->request_data['parent_snapshots']['mother']['name']);

        // Original mock_civil_persons records remain untouched
        $this->assertSame('أحمد محمد علي السالمي', DB::table('mock_civil_persons')->where('id', $ctx['fatherId'])->value('name'));
        $this->assertSame('فاطمة حسن صالح العمري', DB::table('mock_civil_persons')->where('id', $ctx['motherId'])->value('name'));
    }
}
