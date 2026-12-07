<?php

namespace Tests\Feature;

use App\Models\PassportApplication;
use App\Models\PassportOffice;
use App\Models\User;
use Database\Seeders\PassportFirstIssueSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PassportFirstIssueTest extends TestCase
{
    use RefreshDatabase;

    public function test_adult_request_is_private_and_runs_from_review_to_delivery(): void
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        $this->seed(PassportFirstIssueSeeder::class);
        $office = PassportOffice::firstOrFail();
        $schedule = $office->schedules()->firstOrFail();
        $nationalId = '99182345678';
        $person = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'passport-test-adult', 'name' => 'مواطن تجريبي', 'national_id' => $nationalId,
            'birth_date' => '1990-01-01', 'birth_place' => 'إب', 'family_role' => 'father', 'complete' => true,
        ]);
        DB::table('mock_identity_cards')->insert(['person_id' => $person, 'number' => 'PASSPORT-TEST-CARD', 'status' => 'active']);
        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true, 'mock_person_id' => $person, 'phone' => '771234567']);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $this->actingAs($admin)->post(route('admin.passport.manage.store'), [
            'kind' => 'member', 'office_id' => $office->id, 'user_id' => $employee->id, 'is_active' => true,
            'can_review' => true, 'can_approve' => true, 'can_issue' => true, 'can_deliver' => true,
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.passport.manage', ['office' => $office->id]));
        PassportOffice::whereKeyNot($office->id)->firstOrFail()->employees()->create(['user_id' => $other->id, 'is_active' => true, 'can_review' => true]);

        $this->actingAs($citizen)->get(route('citizen.passport.create'))->assertOk();
        $identity = ['passport_holder_type' => 'self', 'national_id' => $nationalId];
        $this->postJson(route('citizen.passport.lookup'), $identity)->assertOk()->assertJsonPath('holder.national_id', $nationalId);
        $this->post(route('citizen.passport.submit'), $identity + [
            'office_id' => $office->id, 'governorate_id' => $office->governorate_id, 'declaration' => true,
            'occupation' => 'موظف', 'current_address' => 'إب', 'phone' => '771234567', 'issuance_reason' => 'visit',
            'files' => [
                'personal_photo' => UploadedFile::fake()->image('passport.png', 600, 600),
                'national_id_front' => UploadedFile::fake()->image('front.png'),
                'national_id_back' => UploadedFile::fake()->image('back.png'),
            ],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $passport = PassportApplication::firstOrFail();
        $request = $passport->serviceRequest;
        $action = route('employee.passport.action', $passport);
        $this->get(route('citizen.passport.show', $passport))->assertOk();
        $this->postJson(route('citizen.applications.payment-otp', $request), ['wallet_type' => 'jaib', 'phone' => '771234567'])->assertUnprocessable();
        $this->actingAs($other)->get(route('employee.passport.show', $passport))->assertForbidden();
        $this->post($action, ['action' => 'start'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.passport.manage', ['office' => $office->id]))->assertOk();
        $this->actingAs($employee)->get(route('employee.passport.show', $passport))->assertOk();
        $this->post($action, ['action' => 'start'])->assertRedirect();
        $this->post($action, ['action' => 'return', 'note' => 'تحديث المهنة والصورة', 'fields' => ['occupation'],
            'documents' => ['personal_photo']])->assertRedirect();
        $this->actingAs($citizen)->post(route('citizen.passport.correct', $passport), [
            'occupation' => 'مهندس', 'files' => ['personal_photo' => UploadedFile::fake()->image('updated.png', 600, 600)],
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame(2, $passport->attachments()->where('document_kind', 'personal_photo')->count());
        $this->assertSame('مهندس', $passport->refresh()->occupation);
        $this->actingAs($employee);
        $this->get(route('employee.passport.preview', $passport))->assertOk()->assertSee('مسودة');
        $this->post($action, ['action' => 'review', 'checklist' => array_fill_keys($passport->requiredChecklistKeys(), '1')])->assertRedirect();
        $schedule->update(['booked_count' => $schedule->capacity]);
        $this->post($action, ['action' => 'accept', 'schedule_id' => $schedule->id])->assertConflict();
        $this->assertNull($request->charge()->first());
        $schedule->update(['booked_count' => 0]);
        $this->post($action, ['action' => 'accept', 'schedule_id' => $schedule->id])->assertRedirect();

        $otp = $this->actingAs($citizen)->postJson(route('citizen.applications.payment-otp', $request),
            ['wallet_type' => 'jaib', 'phone' => '771234567'])->assertOk()->json('payment_code');
        $this->postJson(route('citizen.applications.payment-verify', $request),
            ['wallet_type' => 'jaib', 'phone' => '771234567', 'payment_code' => $otp === '000001' ? '000002' : '000001'])->assertUnprocessable();
        $this->postJson(route('citizen.applications.payment-verify', $request),
            ['wallet_type' => 'jaib', 'phone' => '771234567', 'payment_code' => $otp])->assertOk();
        $this->assertSame('Appointment Confirmed', $passport->refresh()->application_status);
        $this->postJson(route('citizen.applications.payment-otp', $request),
            ['wallet_type' => 'jaib', 'phone' => '771234567'])->assertUnprocessable();
        $this->assertSame(1, $schedule->refresh()->booked_count);
        $next = $office->schedules()->whereDate('schedule_date', '>', $schedule->schedule_date)->firstOrFail();
        $this->travelTo($schedule->schedule_date->copy()->setTimeFromTimeString($schedule->end_time)->addMinute());
        $this->actingAs($employee)->post($action, ['action' => 'no-show'])->assertRedirect();
        $this->assertSame('No Show', $passport->refresh()->application_status);
        $this->post($action, ['action' => 'reschedule', 'schedule_id' => $next->id])->assertRedirect();
        $this->assertSame('Appointment Confirmed', $passport->refresh()->application_status);
        $this->post($action, ['action' => 'issue'])->assertRedirect();
        $this->post($action, ['action' => 'deliver', 'proof_reference' => 'wrong-request-number'])->assertSessionHasErrors('proof_reference');
        $this->post($action, ['action' => 'deliver', 'proof_reference' => $passport->application_number])->assertSessionHasNoErrors();
        $this->assertSame('Delivered', $passport->refresh()->application_status);
        $this->actingAs($citizen)->get(route('citizen.passport.preview', ['passport' => $passport, 'pdf' => 1]))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_minor_is_matched_by_birth_record_and_duplicate_application_is_rejected(): void
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        $this->seed(PassportFirstIssueSeeder::class);
        $office = PassportOffice::firstOrFail();
        $family = DB::table('mock_civil_families')->insertGetId(['reference' => 'PASSPORT-TEST-FAMILY']);
        $guardian = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'passport-test-guardian', 'name' => 'ولي أمر تجريبي', 'national_id' => '99182345679',
            'birth_date' => '1990-01-01', 'birth_place' => 'إب', 'family_role' => 'father', 'family_id' => $family,
        ]);
        $minor = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'passport-test-minor', 'name' => 'قاصر تجريبي', 'birth_date' => today()->subYears(8),
            'birth_place' => 'إب', 'family_role' => 'son', 'family_id' => $family,
        ]);
        DB::table('mock_identity_cards')->insert(['person_id' => $guardian, 'number' => 'PASSPORT-GUARDIAN']);
        DB::table('mock_birth_records')->insert(['person_id' => $minor, 'number' => 'PASSPORT-BIRTH']);
        $citizen = User::factory()->create(['role' => 'citizen', 'mock_person_id' => $guardian]);
        $identity = ['passport_holder_type' => 'minor', 'national_id' => '99182345679', 'guardian_relationship' => 'father',
            'minor_birth_record_number' => 'PASSPORT-BIRTH'];
        $this->actingAs($citizen)->postJson(route('citizen.passport.lookup'), $identity)->assertOk()
            ->assertJsonPath('holder.id', $minor)->assertJsonPath('guardian.id', $guardian);
        $data = $identity + ['office_id' => $office->id, 'governorate_id' => $office->governorate_id,
            'declaration' => true, 'occupation' => 'طالب', 'current_address' => 'إب', 'phone' => '771234567', 'issuance_reason' => 'visit'];
        $documents = fn () => collect(['personal_photo', 'birth_certificate', 'guardian_id_front', 'guardian_id_back'])
            ->mapWithKeys(fn ($key) => [$key => UploadedFile::fake()->image($key.'.png')])->all();
        $this->post(route('citizen.passport.submit'), $data + ['files' => $documents()])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('passport_applications', ['passport_holder_civil_record_id' => $minor, 'guardian_civil_record_id' => $guardian]);
        $this->postJson(route('citizen.passport.submit'), $data + ['files' => $documents()])->assertUnprocessable()->assertJsonValidationErrors('national_id');
    }
}
