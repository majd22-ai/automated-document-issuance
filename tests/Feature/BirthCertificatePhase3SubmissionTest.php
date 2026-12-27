<?php

namespace Tests\Feature;

use App\Models\BirthCertificateDraft;
use App\Models\BirthCertificateWitness;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\ServiceRequestSubmission;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class BirthCertificatePhase3SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function seedScenario(): array
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');

        $service = GovernmentService::where('code', 'birth-certificate-first-issue')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'اختبار المرحلة الثالثة لشهادة الميلاد',
            'required_documents' => [],
            'verification_rules' => ['documents' => [], 'restriction_source' => 'manual'],
        ]);

        $fatherId = $this->createPerson('p3_father', 'أحمد محمد علي السالمي', '99030011001', 'male', 'father');
        $this->createCard($fatherId, 'CARD-P3-F');

        $motherId = $this->createPerson('p3_mother', 'فاطمة حسن صالح العمري', '99030011002', 'female', 'mother');
        $this->createCard($motherId, 'CARD-P3-M');

        $witnessId = $this->createPerson('p3_witness', 'خالد سعيد يحيى القباطي', '99030011011', 'male', 'head');
        $this->createCard($witnessId, 'CARD-P3-W');
        $this->createDocument($witnessId, 'بطاقة شخصية', 'DOC-P3-W1');

        $citizen = User::factory()->create(['role' => 'citizen', 'username' => 'P3-CITIZEN', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->fresh()->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'TEST ONLY',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        return compact('service', 'citizen', 'admin', 'fatherId', 'motherId', 'witnessId');
    }

    private function createPerson(string $key, string $name, string $nid, string $gender, string $role): int
    {
        return DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key,
            'name' => $name,
            'gender' => $gender,
            'family_role' => $role,
            'national_id' => $nid,
            'birth_date' => '1985-05-05',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'phone' => '771234567',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createCard(int $personId, string $number): void
    {
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => $number,
            'status' => 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createDocument(int $personId, string $type, string $number): void
    {
        DB::table('mock_civil_documents')->insert([
            'person_id' => $personId,
            'document_type' => $type,
            'document_number' => $number,
            'status' => 'active',
            'issued_place' => 'صنعاء',
            'issued_at' => now()->subYear()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_full_submission_atomically_binds_witness_clears_draft_link_and_saves_snapshots(): void
    {
        $ctx = $this->seedScenario();

        // Save witness on draft
        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99030011011',
                'selfie' => UploadedFile::fake()->image('witness.jpg', 600, 600),
            ])
            ->assertCreated();

        $draft = BirthCertificateDraft::where('user_id', $ctx['citizen']->id)->firstOrFail();
        $witness = BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)->firstOrFail();
        $selfiePath = $witness->selfie_path;

        $submission = app(ServiceRequestSubmission::class);
        $preview = $submission->preview($ctx['citizen'], $ctx['service']->fresh(), [
            'data' => [
                'child_name' => 'ياسر أحمد محمد السالمي',
                'child_gender' => 'ذكر',
                'birth_date' => '2025-06-01',
                'birth_place' => 'صنعاء',
                'father_national_id' => '99030011001',
                'father_name' => 'اسم مزوّر',
                'mother_national_id' => '99030011002',
                'mother_name' => 'اسم أم مزوّر',
                'birth_record_number' => 'REC-P3-100',
            ],
        ]);

        $request = $submission->submit($ctx['citizen'], $ctx['service']->fresh(), (string) Str::uuid(), $preview);

        // Authoritative parent & witness snapshots persisted
        $this->assertSame('أحمد محمد علي السالمي', $request->request_data['father_name']);
        $this->assertSame('فاطمة حسن صالح العمري', $request->request_data['mother_name']);
        $this->assertSame('خالد سعيد يحيى القباطي', $request->request_data['witness_snapshots'][0]['name']);

        // Witness transferred atomically to request and draft link cleared
        $witnessFresh = $witness->fresh();
        $this->assertSame($request->id, $witnessFresh->citizen_service_request_id);
        $this->assertNull($witnessFresh->birth_certificate_draft_id);

        // Deleting the draft afterwards must NOT delete the transferred witness or its selfie!
        $draft->delete();
        $this->assertTrue(BirthCertificateWitness::whereKey($witness->id)->exists());
        Storage::disk('attachments')->assertExists($selfiePath);

        // Duplicate active submission blocked
        $this->expectException(ValidationException::class);
        $submission->submit($ctx['citizen'], $ctx['service']->fresh(), (string) Str::uuid(), $preview);
    }

    public function test_deleting_unlinked_draft_cleans_up_witness_and_selfie(): void
    {
        $ctx = $this->seedScenario();

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99030011011',
                'selfie' => UploadedFile::fake()->image('witness.jpg', 600, 600),
            ])
            ->assertCreated();

        $draft = BirthCertificateDraft::where('user_id', $ctx['citizen']->id)->firstOrFail();
        $witness = BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)->firstOrFail();
        $path = $witness->selfie_path;
        Storage::disk('attachments')->assertExists($path);

        $draft->delete();

        $this->assertFalse(BirthCertificateWitness::whereKey($witness->id)->exists());
        Storage::disk('attachments')->assertMissing($path);
    }

    public function test_tampered_witness_selfie_blocks_submission_and_creates_no_request(): void
    {
        $ctx = $this->seedScenario();

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99030011011',
                'selfie' => UploadedFile::fake()->image('witness.jpg', 600, 600),
            ])
            ->assertCreated();

        $witness = BirthCertificateWitness::sole();
        Storage::disk('attachments')->put($witness->selfie_path, 'tampered');

        $submission = app(ServiceRequestSubmission::class);
        $preview = $submission->preview($ctx['citizen'], $ctx['service']->fresh(), [
            'data' => [
                'child_name' => 'نور أحمد محمد السالمي',
                'child_gender' => 'أنثى',
                'birth_date' => '2025-06-01',
                'birth_place' => 'صنعاء',
                'father_national_id' => '99030011001',
                'father_name' => 'أحمد محمد علي السالمي',
                'mother_national_id' => '99030011002',
                'mother_name' => 'فاطمة حسن صالح العمري',
                'birth_record_number' => 'REC-P3-101',
            ],
        ]);

        try {
            $submission->submit($ctx['citizen'], $ctx['service']->fresh(), (string) Str::uuid(), $preview);
            $this->fail('Expected ValidationException for tampered witness selfie.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('witness', $e->errors());
        }

        $this->assertSame(0, CitizenServiceRequest::where('user_id', $ctx['citizen']->id)->count());
    }

    public function test_db_unique_constraint_prevents_duplicate_witness_person_in_same_draft(): void
    {
        $ctx = $this->seedScenario();

        $this->actingAs($ctx['citizen'])
            ->postJson(route('citizen.birth-certificates.witnesses.store'), [
                'position' => 1,
                'national_id' => '99030011011',
                'selfie' => UploadedFile::fake()->image('witness.jpg', 600, 600),
            ])
            ->assertCreated();

        $first = BirthCertificateWitness::sole();

        $this->expectException(QueryException::class);
        (new BirthCertificateWitness)->forceFill([
            'birth_certificate_draft_id' => $first->birth_certificate_draft_id,
            'user_id' => $first->user_id,
            'position' => 2,
            'person_id' => $first->person_id,
            'national_id' => $first->national_id,
            'name' => $first->name,
            'document_type' => $first->document_type,
            'document_number' => $first->document_number,
            'issued_at' => $first->issued_at,
            'selfie_path' => $first->selfie_path,
            'selfie_mime' => $first->selfie_mime,
            'selfie_sha256' => $first->selfie_sha256,
            'selfie_size' => $first->selfie_size,
            'verified_at' => now(),
        ])->save();
    }
}
