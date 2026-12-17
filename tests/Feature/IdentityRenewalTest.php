<?php

namespace Tests\Feature;

use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\User;
use App\Services\Identity\IdentityRenewals;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IdentityRenewalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== ':memory:') throw new \RuntimeException('In-memory database required');
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        $this->withoutMiddleware(ValidateCsrfToken::class);
        Storage::fake('attachments');
        Process::fake(['*photo_quality.py*' => Process::result(output: '{"version":1,"status":"completed","accepted":true,"errors":[]}')]);
    }

    private function fixture(): array
    {
        $owner = User::factory()->create(['username' => 'RENEWAL-TEST', 'national_id' => '99012345678']);
        $service = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
        $service->update(['is_active' => true, 'rules_approved' => true, 'source_reference' => 'Synthetic renewal',
            'renewal_statuses' => ['active'], 'required_documents' => [], 'application_fields' => [], 'required_fields' => [],
            'verification_rules' => ['renewal_validity' => 'any']]);
        $service->assessments()->create(['user_id' => $owner->id, 'rules_version' => $service->rules_version,
            'identity_verified' => true, 'conditions_met' => true, 'reviewed_by' => $owner->id, 'reviewed_at' => now(), 'verification_reference' => 'SYNTHETIC']);
        $previous = $owner->documents()->create(['document_type' => 'identity', 'document_type_code' => 'identity', 'document_number' => 'RENEWAL-OLD', 'status' => 'active', 'issued_at' => today()->subYears(5), 'expires_at' => today()->subDay()]);
        $this->actingAs($owner)->get(route('citizen.identity-renewal.start'))->assertRedirect();
        return [$owner, $service, $previous, IdentityCardForm::sole()];
    }

    private function payload($form): array
    {
        return ['version' => $form->version, 'action' => 'save',
            'photo' => UploadedFile::fake()->image('portrait.png', 600, 600), 'previous_card' => UploadedFile::fake()->image('old-card.png', 600, 600),
            'previous_card_back' => UploadedFile::fake()->image('old-card-back.png', 601, 600)];
    }

    public function test_citizen_can_save_review_and_submit_renewal_without_witnesses_or_attestation(): void
    {
        [$owner, $service, $previous, $form] = $this->fixture();
        config(['postal_network.citizen_simulation' => true]);
        $service->update(['fee' => '6500.00', 'currency' => 'YER']);
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk()
            ->assertSee('تجديد البطاقة الشخصية')->assertSee('id="renewal-national-id"', false)
            ->assertDontSee('اختر البطاقة المراد تجديدها')->assertDontSee('العنوان والتواصل');
        $this->post(route('citizen.identity-renewal.save', $form), [
            'version' => $form->version, 'action' => 'lookup', 'national_id' => $owner->national_id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk()
            ->assertSee($previous->document_number)->assertSee('readonly', false)
            ->assertSeeInOrder(['صورة البطاقة المنتهية من الأمام', 'صورة البطاقة المنتهية من الخلف', 'الصورة الشخصية الجديدة'])->assertDontSee('name="previous_document_id"', false);
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form))->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();
        $this->assertSame(7, $form->current_step);
        $this->assertSame(0, $form->witnesses()->count());
        $this->assertNull($form->attestation);
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk();
        $reviews = session('identity_card_reviews');
        $token = array_key_last($reviews);
        $this->post(route('citizen.identity-card.submit', $form), ['version' => $form->version, 'declaration' => 1, 'review_token' => $token])->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();
        $this->assertNotNull($form->submitted_at);
        $this->assertSame('identity-renewal', $form->application->service_code);
        $this->assertSame($previous->id, $form->application->request_data['previous_document_id']);
        $this->assertNull($form->application->charge);
        $staff = User::factory()->create(['role' => 'employee']);
        (new \App\Models\ServiceReviewPermission)->forceFill(['user_id' => $staff->id, 'government_service_id' => $form->government_service_id, 'can_review' => true, 'granted_by' => $staff->id])->save();
        $application = $form->application->transitionTo(\App\Enums\ServiceRequestStatus::UnderReview, $staff);
        $application->transitionTo(\App\Enums\ServiceRequestStatus::RequiresCorrection, $staff, 'أرفق صورة أوضح', ['deficiencies' => [['target_type' => 'attachment', 'target_key' => 'renewal_previous_card', 'description' => 'أرفق صورة أوضح للبطاقة']]]);
        $form->refresh();
        $payload = $this->payload($form);
        $this->post(route('citizen.identity-renewal.save', $form), $payload)->assertSessionHasNoErrors();
        $this->get(route('citizen.identity-renewal.show', $form));
        $token = array_key_last(session('identity_card_reviews'));
        $this->post(route('citizen.identity-card.submit', $form), ['version' => $form->fresh()->version, 'declaration' => 1, 'review_token' => $token])->assertSessionHasNoErrors();
        $this->assertSame('submitted', $application->fresh()->status);
        $deficiency = $application->deficiencies()->where('target_key', 'renewal_previous_card')->firstOrFail();
        $resolution = app(\App\Services\Review\ReviewDeficiencies::class);
        try {
            $resolution->assertResolution($application->fresh(), $deficiency);
            $this->fail('A replacement upload still requires employee review');
        } catch (\Illuminate\Validation\ValidationException) {
            $this->assertSame('awaiting_review', $deficiency->status);
        }
        $reviewer = app(\App\Services\Identity\InitialIdentityReview::class);
        $application = $application->fresh()->transitionTo(\App\Enums\ServiceRequestStatus::UnderReview, $staff);
        $this->actingAs($staff)->get(route('employee.applications.review', $application))
            ->assertOk()->assertSee('نتائج التحقق الآلي من طلب التجديد')
            ->assertSee('مطابقة الاسم والبيانات مع السجل المدني')
            ->assertSee('تكبير صورة البطاقة الأمامية')
            ->assertSeeInOrder(['تكبير الوجه الأمامي', 'تكبير الوجه الخلفي']);
        foreach (['renewal_previous_card', 'renewal_previous_card_back'] as $code) {
            $attachment = $application->attachments()->where('document_code', $code)->sole();
            $this->get(route('attachments.preview', $attachment))->assertOk()->assertHeader('Content-Type', 'image/png');
        }
        $task = $reviewer->tasks($form->fresh())['previous_card'];
        $reviewUrl = route('employee.applications.review', $application);
        $reviewStepUrl = route('employee.applications.identity-step', $application);
        $this->post($reviewStepUrl, ['task' => 'previous_card', 'outcome' => 'approved', 'fingerprint' => $task['fingerprint'],
            'decision_token' => (string) \Illuminate\Support\Str::uuid(), 'confirmed' => 1])
            ->assertRedirect($reviewUrl.'#identity-task-photo');
        $resolution->assertResolution($application->fresh(), $deficiency);
        app(\App\Services\Review\ReviewAdministration::class)->resolve($staff, $application->fresh(), $deficiency, [
            'resolution_note' => 'تم التحقق من الصورة البديلة',
        ]);
        $task = $reviewer->tasks($form->fresh())['photo'];
        $this->post($reviewStepUrl, ['task' => 'photo', 'outcome' => 'approved', 'fingerprint' => $task['fingerprint'],
            'decision_token' => (string) \Illuminate\Support\Str::uuid(), 'confirmed' => 1])
            ->assertRedirect($reviewUrl.'#renewal-pickup-booking');
        $this->get($reviewUrl)->assertOk()->assertSee('id="renewal-pickup-booking"', false);

        $application->refresh();
        $decision = [
            'action' => 'accept', 'decision_token' => (string) \Illuminate\Support\Str::uuid(),
            'expected_version' => $application->review_version, 'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(\App\Services\Review\ReviewSnapshot::class)->fingerprint($application),
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز الاستلام التجريبي، شارع المركز',
        ];
        $decisionUrl = route('employee.applications.decisions', $application);
        $this->post($decisionUrl, $decision)->assertSessionHasErrors('renewal_review_confirmed');
        $this->post($decisionUrl, $decision + ['renewal_review_confirmed' => 1])->assertSessionHasNoErrors();
        $this->assertSame('accepted', $application->fresh()->status);
        $charge = $application->charge()->firstOrFail();
        $this->assertSame('due', $charge->status);
        $this->assertTrue($owner->notifications()->where('data->kind', 'renewal_invoice')->exists());

        $this->actingAs($owner)->postJson(route('citizen.demo-postal.pay'), [
            'invoice' => $charge->invoice_number, 'operation_token' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertOk()->assertJsonPath('status', 'paid');
        $this->get(route('citizen.identity-renewal.pickup-form', $form))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertNull($form->fresh()->arrived_at);
    }

    public function test_foreign_card_and_foreign_draft_are_rejected(): void
    {
        [, , $previous, $form] = $this->fixture();
        $foreign = User::factory()->create();
        $otherCard = $foreign->documents()->create($previous->only(['document_type', 'document_type_code', 'status', 'issued_at', 'expires_at']) + ['document_number' => 'FOREIGN']);
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form) + ['previous_document_id' => $otherCard->id])->assertSessionHasErrors('previous_document_id');
        $this->post(route('citizen.identity-renewal.save', $form), ['version' => $form->version, 'action' => 'lookup', 'national_id' => '99000000000'])->assertSessionHasErrors('national_id');
        $this->assertNull(data_get($form->fresh()->data, 'previous_document_id'));
        $this->actingAs($foreign)->get(route('citizen.identity-renewal.show', $form))->assertForbidden();
    }

    public function test_missing_card_copy_and_stale_preview_prevent_submission(): void
    {
        [$owner, , $previous, $form] = $this->fixture();
        $this->post(route('citizen.identity-renewal.save', $form), ['version' => $form->version, 'action' => 'lookup', 'national_id' => $owner->national_id])->assertSessionHasNoErrors();
        $form->refresh();
        $payload = $this->payload($form);
        unset($payload['previous_card_back']);
        $this->post(route('citizen.identity-renewal.save', $form), $payload)->assertSessionHasNoErrors();
        $this->get(route('citizen.identity-renewal.show', $form));
        $token = array_key_last(session('identity_card_reviews'));
        $this->post(route('citizen.identity-card.submit', $form), ['version' => $form->fresh()->version, 'declaration' => 1, 'review_token' => $token])->assertSessionHasErrors('previous_card_back');
        $form->refresh();
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form))->assertSessionHasNoErrors();
        $this->post(route('citizen.identity-card.submit', $form), ['version' => $form->fresh()->version, 'declaration' => 1, 'review_token' => $token])->assertSessionHasErrors('review_token');
        $this->assertNull($form->fresh()->submitted_at);
    }

    public function test_lookup_links_only_the_owners_expired_simulation_card(): void
    {
        [$owner, , $previous, $form] = $this->fixture();
        $previous->delete();
        config(['citizen_mock.enabled' => true]);
        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'renewal-fixture', 'name' => $owner->name, 'national_id' => $owner->national_id,
            'birth_date' => '1990-02-03', 'birth_place' => 'صنعاء', 'family_role' => 'father',
        ]);
        $owner->forceFill(['mock_person_id' => $personId])->save();
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId, 'number' => $owner->national_id, 'status' => 'expired',
        ]);

        $this->post(route('citizen.identity-renewal.save', $form), [
            'version' => $form->version, 'action' => 'lookup', 'national_id' => $owner->national_id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $card = $owner->documents()->sole();
        $this->assertTrue($card->expires_at->lt(today()));
        $this->assertSame($card->id, $form->fresh()->data['previous_document_id']);
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk()
            ->assertSee('1990-02-03')->assertSee('readonly', false)
            ->assertSeeInOrder(['صورة البطاقة المنتهية من الأمام', 'صورة البطاقة المنتهية من الخلف', 'الصورة الشخصية الجديدة']);
        $form->service->assessments()->where('user_id', $owner->id)->delete();
        $form->refresh();
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form))->assertSessionHasNoErrors();
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk();
        $token = array_key_last(session('identity_card_reviews'));
        $this->post(route('citizen.identity-card.submit', $form), [
            'version' => $form->fresh()->version, 'declaration' => 1, 'review_token' => $token,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $application = $form->fresh()->application;
        $this->assertSame('submitted', $application->status);
        $report = app(\App\Services\ServiceEligibility::class)->evaluate(
            $owner, $form->service, $application, \App\Enums\ServiceRequestStatus::Accepted
        );
        $this->assertFalse($report->eligible());
        $this->assertTrue($report->checks['identity']->mandatory);
        $this->assertFalse($report->checks['restrictions']->mandatory);
    }

    public function test_generic_wizard_cannot_modify_renewal_identity_fields(): void
    {
        [, , , $form] = $this->fixture();
        $this->post(route('citizen.identity-card.save', $form), ['version' => $form->version, 'step' => 1, 'action' => 'save', 'data' => ['applicant_name' => 'Changed identity']])->assertStatus(409);
        $this->assertNotSame('Changed identity', $form->fresh()->data['applicant_name']);
    }

    public function test_postal_payment_for_accepted_identity_renewal_requires_an_appointment(): void
    {
        [$owner, $service, , $form] = $this->fixture();
        config(['postal_network.citizen_simulation' => true]);
        $service->update(['fee' => '6500.00', 'currency' => 'YER']);
        $request = $owner->serviceRequests()->create([
            'service_code' => $service->code, 'status' => 'accepted', 'reference' => 'RENEWAL-POSTAL-TEST',
        ]);
        $form->forceFill(['citizen_service_request_id' => $request->id, 'submitted_at' => now()])->save();
        $charge = app(\App\Services\Operations\RequestCharges::class)->ensure($request);
        $this->assertNotNull($charge?->invoice_number);
        $formUrl = route('citizen.identity-renewal.pickup-form', $form);
        $this->get($formUrl)->assertNotFound();
        $payload = ['invoice' => $charge->invoice_number, 'operation_token' => (string) \Illuminate\Support\Str::uuid()];
        $this->postJson(route('citizen.demo-postal.pay'), $payload)->assertUnprocessable()->assertJsonValidationErrors('invoice');
        $this->assertSame('due', $charge->fresh()->status);

        $employee = User::factory()->create(['role' => 'employee']);
        app(\App\Services\Operations\AppointmentBookings::class)->reserveForAcceptance($employee, $owner, $service, $request, [
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز التجديد',
        ]);
        $paid = $this->postJson(route('citizen.demo-postal.pay'), $payload)->assertOk()->assertJsonPath('status', 'paid');
        $this->postJson(route('citizen.demo-postal.pay'), $payload)->assertOk()
            ->assertJsonPath('receipt_reference', $paid->json('receipt_reference'));
        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame('confirmed', $request->appointments()->sole()->status);
        $notice = $owner->notifications()->where('data->kind', 'renewal_paid')->sole();
        $details = route('citizen.notifications.index', ['visit' => $notice->id]);
        $this->post(route('citizen.notifications.open', $notice->id))->assertRedirect($details);
        $this->get($details)->assertOk()->assertSee('استلام النموذج الإلكتروني')->assertSee('مركز التجديد');
        $this->get($formUrl)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs(User::factory()->create())->get($formUrl)->assertForbidden();
        $checks = app(\App\Services\Identity\IdentityJourney::class)->checks(
            $request->fresh(), \App\Enums\ServiceRequestStatus::Approved,
        );
        $this->assertSame(['identity_renewal_payment', 'identity_renewal_pickup'], array_column($checks, 'code'));
        foreach ($checks as $check) {
            $this->assertSame(\App\Enums\RequirementState::Met, $check->state);
        }
        $this->assertNull($form->fresh()->arrived_at);
    }

    public function test_local_setup_is_idempotent_and_preserves_configured_fee(): void
    {
        $service = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
        $this->artisan('identity:prepare-renewal', ['--database' => ':memory:'])->assertSuccessful();
        $this->assertSame('6500.00', $service->fresh()->fee);
        $this->assertSame('YER', $service->fresh()->currency);
        $service->refresh()->update(['fee' => '125.00', 'currency' => 'YER']);
        $this->artisan('identity:prepare-renewal', ['--database' => ':memory:'])->assertSuccessful();
        $this->assertSame('125.00', $service->fresh()->fee);
    }

    public function test_linked_registry_renewal_shows_citizen_data_and_accepts_without_manual_assessment(): void
    {
        config(['citizen_mock.enabled' => true]);
        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'renewal_linked_test',
            'name' => 'سالم محمد علي',
            'gender' => 'ذكر',
            'national_id' => '99010009999',
            'birth_date' => '1999-05-10',
            'birth_place' => 'صنعاء',
            'nationality' => 'يمني',
            'father_name' => 'محمد علي حسن',
            'mother_name' => 'فاطمة أحمد',
            'family_role' => 'son',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => '99010009999',
            'status' => 'expired',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $owner = User::factory()->create([
            'name' => 'سالم محمد علي',
            'username' => '99010009999',
            'national_id' => '99010009999',
            'mock_person_id' => $personId,
        ]);
        $service = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'Synthetic renewal',
            'renewal_statuses' => ['active', 'expired'],
            'required_documents' => [],
            'application_fields' => [],
            'required_fields' => [],
            'verification_rules' => ['renewal_validity' => 'any'],
            'fee' => '6500.00',
            'currency' => 'YER',
        ]);

        $this->actingAs($owner)->get(route('citizen.identity-renewal.start'))->assertRedirect();
        $form = IdentityCardForm::sole();
        $this->post(route('citizen.identity-renewal.save', $form), [
            'version' => $form->version,
            'action' => 'lookup',
            'national_id' => $owner->national_id,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form))->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk();
        $token = array_key_last(session('identity_card_reviews'));
        $this->post(route('citizen.identity-card.submit', $form), [
            'version' => $form->version,
            'declaration' => 1,
            'review_token' => $token,
        ])->assertSessionHasNoErrors()->assertRedirect();
        $form->refresh();

        $staff = User::factory()->create(['role' => 'employee']);
        (new \App\Models\ServiceReviewPermission)->forceFill([
            'user_id' => $staff->id,
            'government_service_id' => $form->government_service_id,
            'can_review' => true,
            'can_approve' => true,
            'granted_by' => $staff->id,
        ])->save();

        $application = $form->application->transitionTo(\App\Enums\ServiceRequestStatus::UnderReview, $staff);
        $this->actingAs($staff)->get(route('employee.applications.review', $application))
            ->assertOk()
            ->assertSeeInOrder([
                'نتائج التحقق الآلي من طلب التجديد',
                'بيانات المواطن للتحقق من محاكاة السجل المدني',
                'سالم محمد علي',
                '99010009999',
                '1999-05-10',
                'صنعاء',
            ]);

        $reviewer = app(\App\Services\Identity\InitialIdentityReview::class);
        $stepUrl = route('employee.applications.identity-step', $application);
        foreach (['previous_card', 'photo'] as $taskKey) {
            $task = $reviewer->tasks($form->fresh())[$taskKey];
            $this->post($stepUrl, [
                'task' => $taskKey,
                'outcome' => 'approved',
                'fingerprint' => $task['fingerprint'],
                'decision_token' => (string) \Illuminate\Support\Str::uuid(),
                'confirmed' => 1,
            ])->assertRedirect();
        }

        $application->refresh();
        $this->post(route('employee.applications.decisions', $application), [
            'action' => 'accept',
            'decision_token' => (string) \Illuminate\Support\Str::uuid(),
            'expected_version' => $application->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(\App\Services\Review\ReviewSnapshot::class)->fingerprint($application),
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز الاستلام التجريبي',
            'renewal_review_confirmed' => 1,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertSame('accepted', $application->fresh()->status);
    }

    public function test_identity_renewal_completes_on_issuance_with_readonly_citizen_card_and_employee_print(): void
    {
        $this->app['env'] = 'local';
        config([
            'citizen_mock.enabled' => true,
            'postal_network.citizen_simulation' => true,
            'identity_card.simulation_enabled' => true,
            'identity_card.fingerprint.simulation_enabled' => true,
        ]);
        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'renewal_electronic_lifecycle',
            'name' => 'طارق عبدالله يحيى',
            'gender' => 'ذكر',
            'national_id' => '99010008888',
            'birth_date' => '1995-03-15',
            'birth_place' => 'تعز',
            'nationality' => 'يمني',
            'father_name' => 'عبدالله يحيى',
            'mother_name' => 'أمة الله علي',
            'family_role' => 'son',
            'complete' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('mock_identity_cards')->insert([
            'person_id' => $personId,
            'number' => '99010008888',
            'status' => 'expired',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $owner = User::factory()->create([
            'name' => 'طارق عبدالله يحيى',
            'username' => '99010008888',
            'national_id' => '99010008888',
            'mock_person_id' => $personId,
        ]);
        $service = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'Synthetic renewal',
            'renewal_statuses' => ['active', 'expired'],
            'required_documents' => [],
            'application_fields' => [],
            'required_fields' => [],
            'verification_rules' => ['renewal_validity' => 'any'],
            'issuance_rules' => [
                'enabled' => true,
                'source_reference' => 'Synthetic renewal issuance',
                'expiry' => ['required' => true, 'validity_days' => 1825],
                'number_prefix' => 'ID-REN',
                'include_year' => true,
                'electronic_copy' => 'internal_html',
                'citizen_download' => false,
                'completion_stage' => 'issuance',
                'delivery' => ['methods' => ['pickup'], 'centers' => ['المركز الرئيسي']],
            ],
            'fee' => '6500.00',
            'currency' => 'YER',
        ]);

        // 1. المواطن يقدم طلب التجديد
        $this->actingAs($owner)->get(route('citizen.identity-renewal.start'))->assertRedirect();
        $form = IdentityCardForm::sole();
        $this->post(route('citizen.identity-renewal.save', $form), [
            'version' => $form->version, 'action' => 'lookup', 'national_id' => $owner->national_id,
        ])->assertSessionHasNoErrors();
        $form->refresh();
        $this->post(route('citizen.identity-renewal.save', $form), $this->payload($form))->assertSessionHasNoErrors();
        $form->refresh();
        $this->get(route('citizen.identity-renewal.show', $form))->assertOk();
        $token = array_key_last(session('identity_card_reviews'));
        $this->post(route('citizen.identity-card.submit', $form), [
            'version' => $form->version, 'declaration' => 1, 'review_token' => $token,
        ])->assertSessionHasNoErrors();
        $form->refresh();
        $previousDoc = $owner->documents()->sole();

        // لا يمكن عرض بطاقة غير صادرة بعد
        $this->actingAs($owner)->get(route('citizen.documents.electronic-card', $previousDoc))->assertNotFound();

        // 2. الموظف يراجع ويقبل الطلب مبدئياً
        $staff = User::factory()->create(['role' => 'employee']);
        (new \App\Models\ServiceReviewPermission)->forceFill([
            'user_id' => $staff->id,
            'government_service_id' => $form->government_service_id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'can_deliver' => true,
            'granted_by' => $staff->id,
        ])->save();

        $application = $form->application->transitionTo(\App\Enums\ServiceRequestStatus::UnderReview, $staff);
        $reviewer = app(\App\Services\Identity\InitialIdentityReview::class);
        foreach (['previous_card', 'photo'] as $taskKey) {
            $task = $reviewer->tasks($form->fresh())[$taskKey];
            $this->actingAs($staff)->post(route('employee.applications.identity-step', $application), [
                'task' => $taskKey, 'outcome' => 'approved', 'fingerprint' => $task['fingerprint'],
                'decision_token' => (string) \Illuminate\Support\Str::uuid(), 'confirmed' => 1,
            ])->assertRedirect();
        }
        $application->refresh();
        $this->actingAs($staff)->post(route('employee.applications.decisions', $application), [
            'action' => 'accept', 'decision_token' => (string) \Illuminate\Support\Str::uuid(),
            'expected_version' => $application->review_version, 'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(\App\Services\Review\ReviewSnapshot::class)->fingerprint($application),
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'المركز الرئيسي', 'renewal_review_confirmed' => 1,
        ])->assertSessionHasNoErrors();

        // 3. المواطن يسدد الرسوم
        $charge = $application->charge()->firstOrFail();
        $this->actingAs($owner)->postJson(route('citizen.demo-postal.pay'), [
            'invoice' => $charge->invoice_number, 'operation_token' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertOk()->assertJsonPath('status', 'paid');

        // 4. الحضور والبصمة والاعتماد الإداري
        $booking = $application->appointments()->with('slot')->latest('id')->firstOrFail();
        $booking->slot->forceFill(['starts_at' => now()->startOfHour(), 'ends_at' => now()->startOfHour()->addHours(2), 'is_active' => true])->save();
        $fingerprints = app(\App\Services\FingerprintService::class);
        $form->forceFill(['status' => 'pending_fingerprint_attendance'])->save();
        $form = $fingerprints->arrive($staff, $form->fresh(), ['version' => $form->fresh()->version, 'evidence_reference' => 'ARR-100']);
        $evidenceRow = app(\App\Services\Identity\VisitEvidence::class)->store(
            $staff, $form->fresh(), 'card_photo', UploadedFile::fake()->image('card_photo.png', 600, 600), $form->fresh()->version
        );
        app(\App\Services\Identity\VisitEvidence::class)->review($staff, $evidenceRow, 'approved', null, $form->fresh()->version);
        $fingerprints->capture($staff, $form->fresh(), ['version' => $form->fresh()->version, 'operation_token' => (string) \Illuminate\Support\Str::uuid()]);

        $fingerprints->administer($staff, $form->fresh(), [
            'version' => $form->fresh()->version, 'action' => 'approved', 'decision_token' => (string) \Illuminate\Support\Str::uuid(),
        ]);
        $application->refresh();
        $this->assertSame('approved', $application->status);

        // 5. إصدار البطاقة من الموظف -> إكمال الطلب تلقائياً دون دورة تسليم
        $this->actingAs($staff)->post(route('employee.issuance.store', $application->id), [
            'operation_token' => (string) \Illuminate\Support\Str::uuid(),
            'expected_version' => $application->review_version,
            'expected_rules_version' => $service->rules_version,
            'expected_fingerprint' => app(\App\Services\Review\ReviewSnapshot::class)->fingerprint($application),
            'previous_document_id' => $previousDoc->id,
        ])->assertSessionHasNoErrors()->assertRedirect();

        $application->refresh();
        $issuedDoc = $application->issuedDocument()->firstOrFail();
        $this->assertSame('completed', $application->status);
        $this->assertSame($previousDoc->id, $issuedDoc->previous_document_id);
        $this->assertSame('superseded', $previousDoc->fresh()->status);
        $this->assertNull($issuedDoc->delivery);
        $this->assertNotNull($issuedDoc->copies()->latest('id')->first()?->contents());

        // 6. المواطن يشاهد البطاقة للعرض فقط ولا يرى نموذج تسليم ولا زر طباعة
        $this->actingAs($owner)->get(route('citizen.applications.show', $application))
            ->assertOk()->assertSee('عرض البطاقة الإلكترونية');
        $this->actingAs($owner)->get(route('citizen.documents.show', $issuedDoc))
            ->assertOk()->assertSee('عرض البطاقة الإلكترونية')->assertDontSee('الاستلام والتسليم');
        $this->actingAs($owner)->get(route('citizen.documents.electronic-card', $issuedDoc))
            ->assertOk()
            ->assertSee('طارق عبدالله يحيى')
            ->assertSee($issuedDoc->document_number)
            ->assertSee('99010008888')
            ->assertDontSee('id="print-identity-card"', false)
            ->assertSee('لا يُسمح بالتعديل')
            ->assertDontSee('<textarea', false);

        // مواطن آخر لا يستطيع عرض البطاقة
        $this->actingAs(User::factory()->create())->get(route('citizen.documents.electronic-card', $issuedDoc))->assertNotFound();

        // 7. الموظف يشاهد البطاقة ويملك زر الطباعة، ولا تنشأ وثائق أو نسخ مكررة عند التحديث/الطباعة
        $docCountBefore = \App\Models\CitizenDocument::count();
        $copyCountBefore = \App\Models\DocumentCopy::count();
        $this->actingAs($staff)->get(route('employee.documents.electronic-card', $issuedDoc))
            ->assertOk()
            ->assertSee('طارق عبدالله يحيى')
            ->assertSee('id="print-identity-card"', false)
            ->assertSee('طباعة البطاقة');
        $this->actingAs($staff)->get(route('employee.documents.electronic-card', $issuedDoc))->assertOk();
        $this->assertSame($docCountBefore, \App\Models\CitizenDocument::count());
        $this->assertSame($copyCountBefore, \App\Models\DocumentCopy::count());

        // محاولة استخدام مسار التسليم لخدمة تجديد البطاقة مرفوضة
        $this->actingAs($staff)->post(route('employee.documents.delivery.status', $issuedDoc), [
            'operation_token' => (string) \Illuminate\Support\Str::uuid(),
            'expected_version' => $issuedDoc->workflow_version,
            'status' => 'delivered',
            'proof_reference' => $application->reference,
        ])->assertForbidden();
    }

    public function test_renewal_invoice_notification_opens_payment_modal_and_postal_payment_sends_second_notification_with_steps(): void
    {
        [$owner, $service, , $form] = $this->fixture();
        config(['postal_network.citizen_simulation' => true]);
        $service->update(['fee' => '6500.00', 'currency' => 'YER']);
        $request = $owner->serviceRequests()->create([
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'status' => 'accepted',
            'service_fee' => '6500.00',
            'service_currency' => 'YER',
            'reference' => 'RENEWAL-MODAL-001',
            'submitted_at' => now(),
        ]);
        $form->forceFill(['citizen_service_request_id' => $request->id, 'submitted_at' => now()])->save();
        $employee = User::factory()->create(['role' => 'employee']);
        app(\App\Services\Operations\AppointmentBookings::class)->reserveForAcceptance($employee, $owner, $service, $request, [
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز استلام صنعاء',
        ]);
        $charge = app(\App\Services\Operations\RequestCharges::class)->ensure($request);
        app(\App\Services\Identity\IdentityJourney::class)->notify(
            $owner,
            $request,
            'invoice:'.$charge->id,
            'تم قبول طلبك مبدئيًا',
            'تم قبول طلب تجديد وثيقتك بعد مراجعة البيانات والصور. يرجى سداد الرسوم المطلوبة لاستكمال الخدمة.',
            'renewal_invoice'
        );

        // 1. صفحة الإشعارات تعرض زر "استكمال الدفع" المرتبط بالمودال المنبثق
        $this->actingAs($owner)->get(route('citizen.notifications.index'))
            ->assertOk()
            ->assertSee('data-open-payment-modal="'.$request->id.'"', false)
            ->assertSee('استكمال الدفع');

        // 2. تفاصيل المودال تعرض بيانات الطلب والرقم البريدي القابل للنسخ وتخفي الموعد قبل السداد
        $this->actingAs($owner)->getJson(route('citizen.applications.payment-details', $request))
            ->assertOk()
            ->assertJson([
                'reference' => 'RENEWAL-MODAL-001',
                'payment_number' => $charge->invoice_number,
                'postal_invoice_number' => $charge->invoice_number,
                'can_pay_wallet' => true,
                'is_paid' => false,
                'appointment' => null,
            ]);

        // 3. السداد عبر مكتب البريد التجريبي يصدر الإشعار الثاني بالموعد وخطوات الاستلام
        $this->actingAs($owner)->postJson(route('citizen.demo-postal.pay'), [
            'invoice' => $charge->invoice_number,
            'operation_token' => (string) \Illuminate\Support\Str::uuid(),
        ])->assertOk()->assertJsonPath('status', 'paid');

        $secondNotice = $owner->notifications()->where('data->kind', 'renewal_paid')->sole();
        $this->assertStringContainsString('RENEWAL-MODAL-001', $secondNotice->data['body']);
        $this->assertStringContainsString('مركز استلام صنعاء', $secondNotice->data['body']);

        $visitUrl = route('citizen.notifications.index', ['visit' => $secondNotice->id]);
        $this->post(route('citizen.notifications.open', $secondNotice->id))->assertRedirect($visitUrl);
        $this->get($visitUrl)->assertOk()
            ->assertSee('RENEWAL-MODAL-001')
            ->assertSee('مركز استلام صنعاء')
            ->assertSee('خطوات استلام الوثيقة')
            ->assertSee('استلام النموذج الإلكتروني');
    }

    public function test_accepted_identity_renewal_can_be_paid_via_mock_wallets_and_sends_second_notification(): void
    {
        [$owner, $service, , $form] = $this->fixture();
        $owner->forceFill(['phone' => '771234567'])->save();
        $service->update(['fee' => '6500.00', 'currency' => 'YER']);
        $request = $owner->serviceRequests()->create([
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'status' => 'accepted',
            'service_fee' => '6500.00',
            'service_currency' => 'YER',
            'reference' => 'RENEWAL-WALLET-001',
            'submitted_at' => now(),
        ]);
        $form->forceFill([
            'citizen_service_request_id' => $request->id,
            'submitted_at' => now(),
            'data' => array_replace($form->data ?? [], ['phone' => '771234567']),
        ])->save();
        $employee = User::factory()->create(['role' => 'employee']);
        app(\App\Services\Operations\AppointmentBookings::class)->reserveForAcceptance($employee, $owner, $service, $request, [
            'visit_starts_at' => now(config('operations.timezone'))->addDays(2)->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز المحفظة للتجديد',
        ]);
        $charge = app(\App\Services\Operations\RequestCharges::class)->ensure($request);
        $this->assertNotNull($charge?->invoice_number);

        $otp = $this->actingAs($owner)->postJson(route('citizen.applications.payment-otp', $request), [
            'wallet_type' => 'jaib',
            'phone' => '771234567',
        ])->assertOk()->assertJsonPath('ok', true);

        $this->actingAs($owner)->postJson(route('citizen.applications.payment-verify', $request), [
            'wallet_type' => 'jaib',
            'payment_code' => $otp->json('payment_code'),
            'phone' => '771234567',
        ])->assertOk()->assertJsonPath('status', 'SUCCESS');

        $this->assertSame('paid', $charge->fresh()->status);
        $this->assertSame('confirmed', $request->appointments()->sole()->status);
        $secondNotice = $owner->notifications()->where('data->kind', 'renewal_paid')->sole();
        $this->assertStringContainsString('مركز المحفظة للتجديد', $secondNotice->data['body']);

        $this->actingAs($owner)->getJson(route('citizen.applications.payment-details', $request))
            ->assertOk()
            ->assertJsonPath('is_paid', true)
            ->assertJsonPath('appointment.center', 'مركز المحفظة للتجديد');
    }
}
