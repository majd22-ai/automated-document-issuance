<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenAttachment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\SimulatedPoliceReport;
use App\Models\SimulatedPublicationRequest;
use App\Models\User;
use App\Services\PhotoQuality;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LostCardSubmissionIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function prepareJourney(User $citizen, ?string $submissionToken = null): array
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
                'source_reference' => 'اختبار المرحلة الثانية',
                'fee' => '3500.00',
                'currency' => 'ريال يمني',
                'rules_version' => 1,
            ]
        );

        $this->actingAs($citizen)->post(route('simulation.lost-card.police.store'), [
            'citizen_name' => $citizen->name,
            'residence' => 'صنعاء',
            'loss_date' => now()->subDay()->format('Y-m-d'),
            'loss_location' => 'شارع الزبيري',
        ]);
        $report = SimulatedPoliceReport::where('citizen_id', $citizen->id)->latest('id')->firstOrFail();

        $this->actingAs($citizen)->post(route('simulation.lost-card.publication.store'), [
            'police_report_number' => $report->report_number,
            'card_issue_governorate' => 'صنعاء',
            'phone_number' => '771234567',
            'declaration' => '1',
        ]);
        $publication = SimulatedPublicationRequest::where('citizen_id', $citizen->id)->latest('id')->firstOrFail();

        $session = [
            'citizen_id' => $citizen->id,
            'submission_token' => $submissionToken ?? (string) Str::uuid(),
            'police_report_id' => $report->id,
            'police_report_number' => $report->report_number,
            'publication_request_id' => $publication->id,
            'publication_register_number' => $publication->publication_register_number,
            'phone_number' => '771234567',
            'civil_data' => [
                'name' => $citizen->name,
                'national_id' => $citizen->national_id ?: '0101010101',
                'birth_date' => '1995-01-01',
                'birth_place' => 'صنعاء',
                'nationality' => 'يمني',
            ],
            'otp_hash' => Hash::make('123456'),
            'otp_expires_at' => now()->addMinutes(10)->timestamp,
            'otp_verified' => true,
        ];

        return compact('service', 'report', 'publication', 'session');
    }

    private function mockPhotoQuality(): void
    {
        $this->mock(PhotoQuality::class, function ($mock) {
            $mock->shouldReceive('inspect')->andReturnNull();
        });
    }

    public function test_valid_submission_creates_single_submitted_request_with_keys_and_attachment(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');
        $this->mockPhotoQuality();

        $citizen = User::factory()->create(['name' => 'أحمد محمد علي السالمي', 'national_id' => '0101001122', 'role' => 'citizen', 'is_active' => true]);
        $ctx = $this->prepareJourney($citizen);

        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $ctx['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $application = CitizenServiceRequest::where('user_id', $citizen->id)->sole();
        $this->assertSame('submitted', $application->status);
        $this->assertSame($ctx['session']['submission_token'], $application->submission_token);
        $this->assertSame(
            CitizenServiceRequest::activeKey($citizen->id, $ctx['service']->id, $application->request_type),
            $application->active_request_key
        );
        $this->assertNotNull($application->declared_at);

        $attachment = CitizenAttachment::where('citizen_service_request_id', $application->id)->sole();
        $this->assertSame('personal_photo', $attachment->document_code);
        $this->assertSame('pending', $attachment->review_status);
        Storage::disk('attachments')->assertExists($attachment->storage_path);
        $this->assertTrue(LostCardCase::where('application_id', $application->id)->exists());
    }

    public function test_replayed_submission_with_same_token_does_not_create_duplicate(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');
        $this->mockPhotoQuality();

        $citizen = User::factory()->create(['name' => 'سالم حسن محمد العمري', 'national_id' => '0101001133', 'role' => 'citizen', 'is_active' => true]);
        $token = (string) Str::uuid();
        $ctx = $this->prepareJourney($citizen, $token);

        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $ctx['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $ctx['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(1, CitizenServiceRequest::where('user_id', $citizen->id)->count());
        $this->assertSame(1, LostCardCase::where('user_id', $citizen->id)->count());
        $this->assertSame(1, CitizenAttachment::where('user_id', $citizen->id)->count());
    }

    public function test_second_active_request_with_different_token_is_blocked(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');
        $this->mockPhotoQuality();

        $citizen = User::factory()->create(['name' => 'ماجد علي سعيد القحطاني', 'national_id' => '0101001144', 'role' => 'citizen', 'is_active' => true]);
        $first = $this->prepareJourney($citizen);
        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $first['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $second = $this->prepareJourney($citizen);
        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $second['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait2.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertSessionHasErrors('submission');

        $this->assertSame(1, CitizenServiceRequest::where('user_id', $citizen->id)->count());
    }

    public function test_attachment_db_failure_rolls_back_request_and_cleans_orphan_file(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');
        $this->mockPhotoQuality();

        $citizen = User::factory()->create(['name' => 'خالد ناصر محمد الحداد', 'national_id' => '0101001155', 'role' => 'citizen', 'is_active' => true]);
        $ctx = $this->prepareJourney($citizen);

        $fail = true;
        CitizenAttachment::creating(function () use (&$fail) {
            if ($fail) {
                throw new \RuntimeException('Simulated DB failure while creating attachment');
            }
        });

        try {
            $this->actingAs($citizen)
                ->withSession(['lost_card_sim_journey' => $ctx['session']])
                ->post(route('citizen.lost-cards.sim.submit'), [
                    'photo' => UploadedFile::fake()->image('portrait.jpg', 600, 750),
                    'confirm_submission' => '1',
                ])
                ->assertSessionHasErrors('photo');
        } finally {
            $fail = false;
        }

        $this->assertSame(0, CitizenServiceRequest::where('user_id', $citizen->id)->count());
        $this->assertSame(0, LostCardCase::where('user_id', $citizen->id)->count());
        $this->assertSame(0, CitizenAttachment::where('user_id', $citizen->id)->count());
        $this->assertSame([], Storage::disk('attachments')->allFiles('citizen-files'));
    }

    public function test_citizen_can_submit_new_request_after_previous_request_is_terminal(): void
    {
        Storage::fake('local');
        Storage::fake('attachments');
        $this->mockPhotoQuality();

        $citizen = User::factory()->create(['name' => 'يوسف صالح أحمد النعيمي', 'national_id' => '0101001166', 'role' => 'citizen', 'is_active' => true]);
        $first = $this->prepareJourney($citizen);
        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $first['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait1.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $old = CitizenServiceRequest::where('user_id', $citizen->id)->firstOrFail();
        $old->forceFill(['status' => ServiceRequestStatus::Rejected->value, 'active_request_key' => null])->saveQuietly();

        $second = $this->prepareJourney($citizen);
        $this->actingAs($citizen)
            ->withSession(['lost_card_sim_journey' => $second['session']])
            ->post(route('citizen.lost-cards.sim.submit'), [
                'photo' => UploadedFile::fake()->image('portrait2.jpg', 600, 750),
                'confirm_submission' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(2, CitizenServiceRequest::where('user_id', $citizen->id)->count());
        $this->assertSame(1, CitizenServiceRequest::where('user_id', $citizen->id)->whereNotNull('active_request_key')->count());
    }
}
