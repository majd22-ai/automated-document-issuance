<?php

namespace Tests\Feature;

use App\Models\BirthCertificateWitness;
use App\Models\GovernmentService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BirthCertificateWitnessTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): array
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'اختبار المرحلة الثانية لشهادة الميلاد',
        ]);

        // Applicant citizen linked to mock person
        $applicantPersonId = $this->createPerson('test_app', 'سالم أحمد علي السالمي', '99020000001', true);
        $this->createDocument($applicantPersonId, 'بطاقة شخصية', 'DOC-APP-1', 'active', now()->subYears(2)->toDateString());

        $witness1Id = $this->createPerson('test_w1', 'خالد محمد سعيد العمري', '99020000011', true);
        $this->createDocument($witness1Id, 'بطاقة شخصية', 'DOC-W1-1', 'active', now()->subYear()->toDateString());

        $witness2Id = $this->createPerson('test_w2', 'علي ناصر يحيى القباطي', '99020000022', true);
        $this->createDocument($witness2Id, 'بطاقة شخصية', 'DOC-W2-1', 'active', now()->subYear()->toDateString());

        $incompleteId = $this->createPerson('test_inc', 'مازن ناقص سجل اختبار', '99020000033', false);
        $this->createDocument($incompleteId, 'بطاقة شخصية', 'DOC-INC-1', 'active', now()->subYear()->toDateString());

        $noDocId = $this->createPerson('test_nodoc', 'يوسف بدون وثيقة اختبار', '99020000044', true);

        $futureDocId = $this->createPerson('test_future', 'طارق وثيقة مستقبلية اختبار', '99020000055', true);
        $this->createDocument($futureDocId, 'بطاقة شخصية', 'DOC-FUT-1', 'active', now()->addDay()->toDateString());

        $citizen = User::factory()->create([
            'role' => 'citizen',
            'is_active' => true,
            'national_id' => '99020000001',
        ]);
        $citizen->forceFill(['mock_person_id' => $applicantPersonId])->save();

        $otherCitizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        return compact('service', 'citizen', 'otherCitizen', 'employee', 'admin', 'witness1Id', 'witness2Id');
    }

    private function createPerson(string $key, string $name, string $nationalId, bool $complete): int
    {
        return DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key,
            'name' => $name,
            'gender' => 'male',
            'family_role' => 'head',
            'national_id' => $nationalId,
            'birth_date' => '1990-01-01',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'phone' => '771234567',
            'complete' => $complete,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDocument(int $personId, string $type, string $number, string $status, string $issuedAt): void
    {
        DB::table('mock_civil_documents')->insert([
            'person_id' => $personId,
            'document_type' => $type,
            'document_number' => $number,
            'status' => $status,
            'issued_place' => 'صنعاء',
            'issued_at' => $issuedAt,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_valid_witness_lookup_and_store_with_private_selfie_and_integrity_check(): void
    {
        $ctx = $this->seedFixtures();

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.lookup-witness'), [
                'national_id' => '99020000011',
            ])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonPath('witness.name', 'خالد محمد سعيد العمري')
            ->assertJsonPath('witness.document_number', 'DOC-W1-1');

        $selfie = UploadedFile::fake()->image('witness.jpg', 600, 600);
        $this->actingAs($ctx['citizen'])
            ->post(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99020000011',
                'name' => 'خالد محمد سعيد العمري',
                'document_number' => 'DOC-W1-1',
                'selfie' => $selfie,
            ])
            ->assertCreated()
            ->assertJsonPath('witness.name', 'خالد محمد سعيد العمري');

        $witness = BirthCertificateWitness::sole();
        $this->assertTrue($witness->selfieIntact());
        Storage::disk('attachments')->assertExists($witness->selfie_path);

        // Owner can download selfie
        $this->actingAs($ctx['citizen'])
            ->get(route('citizen.birth-certificates.witnesses.selfie', $witness))
            ->assertOk();

        // Another citizen cannot access selfie
        $this->actingAs($ctx['otherCitizen'])
            ->get(route('citizen.birth-certificates.witnesses.selfie', $witness))
            ->assertForbidden();

        // Tampering with stored file breaks selfieIntact() and returns 404
        Storage::disk('attachments')->put($witness->selfie_path, 'corrupted-bytes');
        $this->assertFalse($witness->fresh()->selfieIntact());
        $this->actingAs($ctx['citizen'])
            ->get(route('citizen.birth-certificates.witnesses.selfie', $witness))
            ->assertNotFound();
    }

    public function test_rejects_invalid_witness_eligibility_cases(): void
    {
        $ctx = $this->seedFixtures();

        foreach ([
            '99999999999', // Missing
            '99020000033', // Incomplete record
            '99020000044', // No active document
            '99020000055', // Future issued_at
            '99020000001', // Applicant themselves
        ] as $badId) {
            $this->actingAs($ctx['citizen'])
                ->postJson(route('citizen.birth-certificates.lookup-witness'), [
                    'national_id' => $badId,
                ])
                ->assertStatus(422)
                ->assertJsonValidationErrors('national_id');
        }
    }

    public function test_rejects_duplicate_witness_and_mismatched_fields_and_missing_selfie(): void
    {
        $ctx = $this->seedFixtures();

        // Missing selfie rejected
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99020000011',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('selfie');

        // Mismatched name rejected
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99020000011',
                'name' => 'اسم مزوّر غير مطابق',
                'selfie' => UploadedFile::fake()->image('w1.jpg', 600, 600),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('name');

        // Store witness 1 validly
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99020000011',
                'selfie' => UploadedFile::fake()->image('w1.jpg', 600, 600),
            ])
            ->assertCreated();

        // Attempt to reuse same witness in position 2 -> rejected
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 2,
                'national_id' => '99020000011',
                'selfie' => UploadedFile::fake()->image('w2.jpg', 600, 600),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('national_id');

        $this->assertSame(1, BirthCertificateWitness::count());
    }

    public function test_role_isolation_blocks_guest_employee_and_admin(): void
    {
        $ctx = $this->seedFixtures();

        $this->postJson(route('citizen.birth-certificates.lookup-witness'), [
            'national_id' => '99020000011',
        ])->assertUnauthorized();

        foreach ([$ctx['employee'], $ctx['admin']] as $staff) {
            $this->actingAs($staff)
                ->postJson(route('citizen.birth-certificates.lookup-witness'), [
                    'national_id' => '99020000011',
                ])
                ->assertForbidden();

            $this->actingAs($staff)
                ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                    'position' => 1,
                    'national_id' => '99020000011',
                ])
                ->assertForbidden();
        }
    }
}
