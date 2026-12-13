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
        $page = $this->actingAs($citizen)->get(route('citizen.passport.create'))->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('href="#main-content"', false)
            ->assertSee('id="main-content" tabindex="-1"', false);
        $dom = new \DOMDocument;
        @$dom->loadHTML('<?xml encoding="UTF-8">'.$page->getContent());
        $xpath = new \DOMXPath($dom);
        $ids = [];
        foreach ($xpath->query('//*[@id]') as $element) {
            $id = $element->getAttribute('id');
            $this->assertArrayNotHasKey($id, $ids, 'Duplicate passport page ID: '.$id);
            $ids[$id] = true;
        }
        foreach (['guardian-relationship', 'guardian-phone', 'minor-national-id', 'minor-birth-record-number',
            'minor-name', 'minor-birth-date', 'minor-birth-place', 'minor-birth-cert-number',
            'minor-birth-cert-issued-at', 'minor-birth-cert-issuer'] as $suffix) {
            $id = 'passport-'.$suffix;
            $this->assertSame(1, $xpath->query('//*[@id="passport-minor"]//label[@for="'.$id.'"]')->length);
            $this->assertSame(1, $xpath->query('//*[@id="passport-minor"]//*[self::input or self::select][@id="'.$id.'"]')->length);
        }
        $this->actingAs($citizen)->postJson(route('citizen.passport.lookup'), $identity)->assertOk()
            ->assertJsonPath('holder.id', $minor)->assertJsonPath('guardian.id', $guardian);
        $data = $identity + ['office_id' => $office->id, 'governorate_id' => $office->governorate_id,
            'declaration' => true, 'occupation' => 'طالب', 'current_address' => 'إب', 'phone' => '771234567', 'issuance_reason' => 'visit'];
        $invalid = [...$data, 'guardian_relationship' => ''];
        $this->from(route('citizen.passport.create'))->post(route('citizen.passport.submit'), $invalid)
            ->assertRedirect(route('citizen.passport.create'))->assertSessionHasErrors('guardian_relationship');
        $this->get(route('citizen.passport.create'))->assertOk()
            ->assertSee('data-form-errors=', false)
            ->assertSee('value="PASSPORT-BIRTH"', false);
        $documents = fn () => collect(['personal_photo', 'birth_certificate', 'guardian_id_front', 'guardian_id_back'])
            ->mapWithKeys(fn ($key) => [$key => UploadedFile::fake()->image($key.'.png')])->all();
        $this->post(route('citizen.passport.submit'), $data + ['files' => $documents()])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('passport_applications', ['passport_holder_civil_record_id' => $minor, 'guardian_civil_record_id' => $guardian]);
        $this->postJson(route('citizen.passport.submit'), $data + ['files' => $documents()])->assertUnprocessable()->assertJsonValidationErrors('national_id');
    }

    public function test_employee_and_citizen_notification_modals_corrections_and_delivery_permissions(): void
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        $this->seed(PassportFirstIssueSeeder::class);
        $office = PassportOffice::firstOrFail();
        $schedule = $office->schedules()->firstOrFail();
        $nationalId = '99182345680';
        $person = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'passport-test-modal', 'name' => 'مواطن الإشعارات', 'national_id' => $nationalId,
            'birth_date' => '1992-05-05', 'birth_place' => 'عدن', 'family_role' => 'father', 'complete' => true,
        ]);
        DB::table('mock_identity_cards')->insert(['person_id' => $person, 'number' => 'PASS-MODAL-CARD', 'status' => 'active']);
        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true, 'mock_person_id' => $person, 'phone' => '771111222']);
        $reviewer = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $deliverer = User::factory()->create(['role' => 'employee', 'is_active' => true]);

        $office->employees()->create(['user_id' => $reviewer->id, 'is_active' => true, 'can_review' => true, 'can_approve' => true, 'can_issue' => true, 'can_deliver' => false]);
        $office->employees()->create(['user_id' => $deliverer->id, 'is_active' => true, 'can_deliver' => true]);

        $this->actingAs($citizen)->post(route('citizen.passport.submit'), [
            'passport_holder_type' => 'self', 'national_id' => $nationalId,
            'office_id' => $office->id, 'governorate_id' => $office->governorate_id, 'declaration' => true,
            'occupation' => 'محاسب', 'current_address' => 'عدن - المنصورة', 'phone' => '771111222', 'issuance_reason' => 'work',
            'files' => [
                'personal_photo' => UploadedFile::fake()->image('p.png', 600, 600),
                'national_id_front' => UploadedFile::fake()->image('f.png'),
                'national_id_back' => UploadedFile::fake()->image('b.png'),
            ],
        ])->assertSessionHasNoErrors();

        $passport = PassportApplication::firstOrFail();

        // Employee opens notification -> centered summary modal renders
        $empNotice = $reviewer->notifications()->latest('created_at')->firstOrFail();
        $openEmp = $this->actingAs($reviewer)->post(route('employee.notifications.open', $empNotice->id));
        $openEmp->assertRedirect(route('employee.notifications.index', ['passport_notice' => $empNotice->id]));
        $this->get(route('employee.notifications.index', ['passport_notice' => $empNotice->id]))
            ->assertOk()
            ->assertSee('employee-passport-summary')
            ->assertSee($passport->application_number)
            ->assertSee('مواطن الإشعارات')
            ->assertSee('مراجعة الطلب');

        // Employee edits additional field and verifies correction log & immutable civil snapshot
        $actionUrl = route('employee.passport.action', $passport);
        $this->post($actionUrl, ['action' => 'start'])->assertRedirect();
        $this->post($actionUrl, [
            'action' => 'edit',
            'occupation' => 'مدير مالي',
            'current_address' => 'عدن - خور مكسر',
            'phone' => '771111222',
            'issuance_reason' => 'work',
            'note' => 'تحديث المسمى الوظيفي وفق إفادة العمل',
        ])->assertSessionHasNoErrors()->assertRedirect();
        $this->assertDatabaseHas('passport_application_corrections', [
            'passport_application_id' => $passport->id,
            'field_name' => 'occupation',
            'old_value' => 'محاسب',
            'new_value' => 'مدير مالي',
        ]);
        $this->assertSame('مواطن الإشعارات', $passport->fresh()->holder_civil_snapshot['name']);

        // Preview, review, accept & pay
        $this->get(route('employee.passport.preview', $passport))->assertOk()->assertSee('نموذج تجريبي غير صالح للسفر')->assertSee('مسودة – غير معتمدة');
        $this->post($actionUrl, ['action' => 'review', 'checklist' => array_fill_keys($passport->requiredChecklistKeys(), '1')])->assertRedirect();
        $this->post($actionUrl, ['action' => 'accept', 'schedule_id' => $schedule->id])->assertRedirect();
        $this->assertNotNull($passport->serviceRequest->charge()->first()->invoice_number);

        $request = $passport->serviceRequest;
        $otp = $this->actingAs($citizen)->postJson(route('citizen.applications.payment-otp', $request), ['wallet_type' => 'jaib', 'phone' => '771111222'])
            ->assertOk()->json('payment_code');
        $this->postJson(route('citizen.applications.payment-verify', $request), ['wallet_type' => 'jaib', 'phone' => '771111222', 'payment_code' => $otp])
            ->assertOk();

        // Citizen opens paid/appointment notice -> appointment modal opens
        $paidNotice = $citizen->notifications()->where('data->kind', 'passport_paid')->latest('created_at')->firstOrFail();
        $this->actingAs($citizen)->post(route('citizen.notifications.open', $paidNotice->id))
            ->assertRedirect(route('citizen.notifications.index', ['passport_visit' => $paidNotice->id]));
        $this->get(route('citizen.notifications.index', ['passport_visit' => $paidNotice->id]))
            ->assertOk()
            ->assertSee('passport-visit-details')
            ->assertSee($office->name)
            ->assertSee('مدفوعة ومؤكدة');

        // Issue & test deliver authorization boundary
        $this->actingAs($reviewer)->post($actionUrl, ['action' => 'issue'])->assertRedirect();
        $this->actingAs($reviewer)->post($actionUrl, ['action' => 'deliver', 'proof_reference' => $passport->application_number])->assertForbidden();
        $this->actingAs($deliverer)->post($actionUrl, ['action' => 'deliver', 'proof_reference' => $passport->application_number])->assertRedirect();
        $this->assertSame('Delivered', $passport->refresh()->application_status);
    }

    public function test_admin_office_lifecycle_fee_freezing_day_blocking_and_failed_payments(): void
    {
        config(['citizen_mock.enabled' => true]);
        Storage::fake('attachments');
        $this->seed(PassportFirstIssueSeeder::class);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $office = PassportOffice::firstOrFail();
        $otherOffice = PassportOffice::whereKeyNot($office->id)->firstOrFail();

        // Deactivate otherOffice -> must not appear on citizen create form
        $this->actingAs($admin)->post(route('admin.passport.manage.store'), [
            'kind' => 'office', 'office_id' => $otherOffice->id, 'name' => $otherOffice->name,
            'code' => $otherOffice->code, 'governorate_id' => $otherOffice->governorate_id,
            'address' => $otherOffice->address, 'is_active' => 0, 'accepts_new_issuance' => 0,
        ])->assertSessionHasNoErrors();

        $citizenPerson = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'passport-test-admin', 'name' => 'مواطن الإدارة', 'national_id' => '99182345681',
            'birth_date' => '1991-01-01', 'birth_place' => 'تعز', 'family_role' => 'father', 'complete' => true,
        ]);
        DB::table('mock_identity_cards')->insert(['person_id' => $citizenPerson, 'number' => 'PASS-ADM-CARD', 'status' => 'active']);
        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true, 'mock_person_id' => $citizenPerson, 'phone' => '772222333']);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $office->employees()->create(['user_id' => $employee->id, 'is_active' => true, 'can_review' => true, 'can_approve' => true]);

        $this->actingAs($citizen)->get(route('citizen.passport.create'))
            ->assertOk()
            ->assertSee($office->name)
            ->assertDontSee($otherOffice->name);

        // Submit application & test schedule day blocking
        $schedule = $office->schedules()->firstOrFail();
        $this->actingAs($admin)->post(route('admin.passport.manage.store'), [
            'kind' => 'block_day', 'office_id' => $office->id,
            'schedule_date' => $schedule->schedule_date->toDateString(), 'is_day_blocked' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertFalse($schedule->fresh()->isAvailable());

        $this->actingAs($admin)->post(route('admin.passport.manage.store'), [
            'kind' => 'block_day', 'office_id' => $office->id,
            'schedule_date' => $schedule->schedule_date->toDateString(), 'is_day_blocked' => 0,
        ])->assertSessionHasNoErrors();
        $this->assertTrue($schedule->fresh()->isAvailable());

        $this->actingAs($citizen)->post(route('citizen.passport.submit'), [
            'passport_holder_type' => 'self', 'national_id' => '99182345681',
            'office_id' => $office->id, 'governorate_id' => $office->governorate_id, 'declaration' => true,
            'occupation' => 'تاجر', 'current_address' => 'تعز', 'phone' => '772222333', 'issuance_reason' => 'tourism',
            'files' => [
                'personal_photo' => UploadedFile::fake()->image('p.png', 600, 600),
                'national_id_front' => UploadedFile::fake()->image('f.png'),
                'national_id_back' => UploadedFile::fake()->image('b.png'),
            ],
        ])->assertSessionHasNoErrors();

        $passport = PassportApplication::firstOrFail();
        $actionUrl = route('employee.passport.action', $passport);
        $this->actingAs($employee)->post($actionUrl, ['action' => 'start'])->assertRedirect();
        $this->get(route('employee.passport.preview', $passport))->assertOk();
        $this->post($actionUrl, ['action' => 'review', 'checklist' => array_fill_keys($passport->requiredChecklistKeys(), '1')])->assertRedirect();
        $this->post($actionUrl, ['action' => 'accept', 'schedule_id' => $schedule->id])->assertRedirect();

        $charge = $passport->serviceRequest->charge()->firstOrFail();
        $frozenAmount = $charge->amount;

        // Admin changes fee after invoice was generated -> existing invoice keeps frozen amount
        $this->actingAs($admin)->post(route('admin.passport.manage.store'), [
            'kind' => 'fee', 'amount' => 25000, 'currency' => 'ريال يمني', 'effective_from' => today()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertSame($frozenAmount, $charge->fresh()->amount);

        // Failed payment (999999) and expired (888888) do not confirm appointment or mark paid
        $request = $passport->serviceRequest;
        $this->actingAs($citizen)->postJson(route('citizen.applications.payment-verify', $request), [
            'wallet_type' => 'jaib', 'phone' => '772222333', 'payment_code' => '999999',
        ])->assertUnprocessable();
        $this->actingAs($citizen)->postJson(route('citizen.applications.payment-verify', $request), [
            'wallet_type' => 'jaib', 'phone' => '772222333', 'payment_code' => '888888',
        ])->assertStatus(410);
        $this->assertSame('Awaiting Payment', $passport->fresh()->application_status);

        // Search & filters + Admin manage stats show failed payments
        $this->actingAs($admin)->get(route('admin.passport.index', ['search' => $passport->application_number, 'status' => 'Awaiting Payment']))
            ->assertOk()->assertSee($passport->application_number);
        $this->actingAs($admin)->get(route('admin.passport.manage', ['office' => $office->id]))
            ->assertOk()->assertSee('فاشلة');

        // Security checks: random citizen cannot view passport or attachment
        $stranger = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $this->actingAs($stranger)->get(route('citizen.passport.show', $passport))->assertForbidden();
        $file = $passport->currentAttachments()->firstOrFail();
        $this->actingAs($stranger)->get(route('citizen.passport.file', [$passport, $file]))->assertForbidden();
    }
}
