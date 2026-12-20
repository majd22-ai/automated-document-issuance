<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AppointmentSlot;
use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\LostCardCase;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\FingerprintService;
use App\Services\Identity\InitialIdentityReview;
use App\Services\Identity\VisitEvidence;
use App\Services\Review\ReviewSnapshot;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class LostCardWorkflowTest extends TestCase
{
    private function prepareEnvironment(): array
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();
        $this->app['env'] = 'local';
        $this->withoutMiddleware(ValidateCsrfToken::class);
        config([
            'citizen_mock.enabled' => true,
            'postal_network.enabled' => true,
            'postal_network.citizen_simulation' => true,
            'identity_card.simulation_enabled' => true,
            'identity_card.fingerprint.simulation_enabled' => true,
        ]);
        Storage::fake('documents');
        Storage::fake('attachments');
        Process::fake(['*photo_quality.py*' => Process::result(output: '{"version":1,"status":"completed","accepted":true,"errors":[]}')]);

        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create([
            'name' => 'سالم أحمد ناصر العمري',
            'username' => 'lost_citizen_'.Str::random(5),
            'national_id' => '99010000111',
            'phone' => '+967771234567',
        ]);
        $personId = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => 'lost-flow-test',
            'name' => $citizen->name,
            'national_id' => $citizen->national_id,
            'birth_date' => '1995-01-01',
            'birth_place' => 'صنعاء',
            'family_role' => 'father',
            'gender' => 'ذكر',
            'nationality' => 'اليمنية',
        ]);
        $citizen->forceFill(['mock_person_id' => $personId])->save();

        $staff = User::factory()->create(['role' => 'employee']);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'name' => 'مواطن آخر غير مخول']);
        $otherStaff = User::factory()->create(['role' => 'employee']);

        $service = GovernmentService::where('code', 'identity-lost')->firstOrFail();
        $service->update([
            'is_active' => true,
            'rules_approved' => true,
            'source_reference' => 'Synthetic test',
            'fee' => '3500.00',
            'currency' => 'ريال يمني',
        ]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $staff->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_issue' => true,
            'can_deliver' => true,
            'granted_by' => $admin->id,
        ])->save();

        return compact('admin', 'citizen', 'personId', 'staff', 'otherCitizen', 'otherStaff', 'service');
    }

    public function test_loss_report_validation_idempotency_and_unauthorized_access(): void
    {
        $ctx = $this->prepareEnvironment();
        $citizen = $ctx['citizen'];
        $otherCitizen = $ctx['otherCitizen'];

        $this->get(route('citizen.lost-cards.index'))->assertRedirect(route('login'));
        $this->actingAs($ctx['admin'])->get(route('citizen.lost-cards.index'))->assertRedirect(route('admin.lost-cards.index'));
        $this->actingAs($ctx['staff'])->get(route('citizen.lost-cards.index'))->assertRedirect(route('employee.lost-cards.index'));
        $this->actingAs($ctx['otherStaff'])->get(route('citizen.lost-cards.index'))->assertOk()->assertViewIs('lost-cards.access');

        // Missing required fields & invalid/future date
        $this->actingAs($citizen)->post(route('citizen.lost-cards.report'), [
            'holder_name' => 'سالم فقط',
            'lost_on' => now()->addDay()->format('Y-m-d'),
            'loss_place' => '',
        ])->assertSessionHasErrors(['holder_name', 'lost_on', 'loss_place']);

        // Valid submission with optional fields left blank + repeated click idempotency
        $reportToken = (string) Str::uuid();
        $payload = [
            'holder_name' => $citizen->name,
            'national_id' => '',
            'loss_place' => 'صنعاء - التحرير',
            'lost_on' => '2026-01-01',
            'loss_circumstances' => '',
            'report_token' => $reportToken,
        ];
        $this->actingAs($citizen)->post(route('citizen.lost-cards.report'), $payload)->assertRedirect();
        $case = LostCardCase::sole();
        $this->assertNull($case->national_id);
        $this->assertNull($case->loss_circumstances);

        // Repeated click with same report_token returns same case without duplicate row
        $this->actingAs($citizen)->post(route('citizen.lost-cards.report'), $payload)->assertRedirect(route('citizen.lost-cards.show', $case));
        $this->assertDatabaseCount('lost_card_cases', 1);

        // Success modal message rendered
        $this->actingAs($citizen)->get(route('citizen.lost-cards.show', $case))
            ->assertOk()
            ->assertSee($case->reference)
            ->assertSee('تم تسجيل بلاغ فقدان البطاقة الشخصية بنجاح')
            ->assertSee('صحيفة الثورة')
            ->assertSee('موافق');

        // Unauthorized citizen blocked from viewing/confirming/accessing replacement form
        $this->actingAs($otherCitizen)->get(route('citizen.lost-cards.show', $case))->assertNotFound();
        $this->actingAs($otherCitizen)->post(route('citizen.lost-cards.confirm', $case))->assertNotFound();
        $this->actingAs($otherCitizen)->get(route('citizen.lost-cards.form', $case))->assertNotFound();
    }

    #[TestWith(['wallet'])]
    #[TestWith(['postal'])]
    public function test_complete_staged_lost_card_replacement_matches_renewal_journey(string $channel): void
    {
        $ctx = $this->prepareEnvironment();
        $citizen = $ctx['citizen'];
        $personId = $ctx['personId'];
        $staff = $ctx['staff'];
        $service = $ctx['service'];

        $card = $citizen->documents()->create([
            'document_type' => 'بطاقة شخصية',
            'document_type_code' => 'identity',
            'document_number' => 'TEST-CARD-1',
            'status' => 'active',
            'issued_at' => '2020-01-02',
        ]);
        DB::table('mock_identity_cards')->insert(['person_id' => $personId, 'number' => 'TEST-CARD-1', 'status' => 'active']);

        // Phase 1: submit loss report
        $this->actingAs($citizen)->post(route('citizen.lost-cards.report'), [
            'holder_name' => $citizen->name,
            'national_id' => $citizen->national_id,
            'loss_place' => 'جولة المصباحي',
            'lost_on' => '2026-01-05',
            'loss_circumstances' => 'فُقدت المحفظة أثناء المواصلات',
            'report_token' => (string) Str::uuid(),
        ])->assertRedirect();
        $case = LostCardCase::sole();

        // Form cannot be accessed before clicking موافق
        $this->actingAs($citizen)->get(route('citizen.lost-cards.form', $case))->assertConflict();

        // Click موافق -> invalidates previous card to lost, links replacement_form_id without new case
        $this->actingAs($citizen)->post(route('citizen.lost-cards.confirm', $case))
            ->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 1]));
        $case->refresh();
        $this->assertNotNull($case->citizen_confirmed_at);
        $this->assertSame('lost', $card->fresh()->status);
        $this->assertDatabaseHas('mock_identity_cards', ['person_id' => $personId, 'status' => 'lost']);
        $this->assertDatabaseCount('lost_card_cases', 1);

        $form = IdentityCardForm::findOrFail($case->replacement_form_id);

        // Phase 2 Step 1: mismatched name/phone rejected
        $this->actingAs($citizen)->post(route('citizen.lost-cards.send-otp', $case), [
            'full_name' => 'اسم آخر غير مطابق أبدًا',
            'phone' => '771234567',
            'version' => $form->version,
        ])->assertSessionHasErrors('full_name');

        $this->actingAs($citizen)->post(route('citizen.lost-cards.send-otp', $case), [
            'full_name' => $citizen->name,
            'phone' => '770000000',
            'version' => $form->version,
        ])->assertSessionHasErrors('phone');

        // Matching name & phone -> sends OTP and flashes SMS simulation popup code
        $sendResponse = $this->actingAs($citizen)->post(route('citizen.lost-cards.send-otp', $case), [
            'full_name' => $citizen->name,
            'phone' => '771234567',
            'version' => $form->version,
        ]);
        $sendResponse->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 1]));
        $otpCode = Crypt::decryptString(session('lost_card_sms_code'));
        $this->assertMatchesRegularExpression('/^\d{6}$/', $otpCode);

        // Verify wrong OTP fails, then right OTP advances to Step 2
        $form->refresh();
        $this->actingAs($citizen)->post(route('citizen.lost-cards.verify-otp', $case), [
            'otp' => '000000',
            'version' => $form->version,
        ])->assertSessionHasErrors('otp');

        $this->actingAs($citizen)->post(route('citizen.lost-cards.verify-otp', $case), [
            'otp' => $otpCode,
            'version' => max(1, $form->version - 1),
        ])->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 2]));

        // Step 2: displays verified civil data + national ID + case reference; persists across refresh and back navigation
        $form->refresh();
        $this->actingAs($citizen)->get(route('citizen.lost-cards.form', ['case' => $case, 'step' => 2]))
            ->assertOk()
            ->assertSee($citizen->national_id)
            ->assertSee($case->reference)
            ->assertSee('صنعاء');

        // Back to step 1 works and preserves verification
        $this->actingAs($citizen)->get(route('citizen.lost-cards.form', ['case' => $case, 'step' => 1]))
            ->assertOk()
            ->assertSee('تم التحقق من الاسم الرباعي');

        // Advance from step 2 -> step 3
        $this->actingAs($citizen)->post(route('citizen.lost-cards.save', $case), [
            'step' => 2,
            'action' => 'next',
            'version' => $form->version,
        ])->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 3]));
        $form->refresh();

        // Step 3: upload compliant personal photo (600x600 JPEG) & save draft
        $photo = UploadedFile::fake()->image('selfie.jpg', 700, 700);
        $this->actingAs($citizen)->post(route('citizen.lost-cards.save', $case), [
            'step' => 3,
            'action' => 'next',
            'version' => $form->version,
            'photo' => $photo,
        ])->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 4]));
        $form->refresh();
        $this->assertNotNull($form->citizen_attachment_id);

        // Refresh on step 4 retains draft and renders review summary + loss reference
        $reviewPage = $this->actingAs($citizen)->get(route('citizen.lost-cards.form', ['case' => $case, 'step' => 4]));
        $reviewPage->assertOk()->assertSee($case->reference)->assertSee($citizen->national_id);
        preg_match('/name="review_token" value="([^"]+)"/', $reviewPage->getContent(), $matches);
        $reviewToken = $matches[1] ?? '';
        $this->assertNotEmpty($reviewToken);

        // Submit final replacement request
        $this->actingAs($citizen)->post(route('citizen.lost-cards.submit', $case), [
            'version' => $form->version,
            'review_token' => $reviewToken,
            'declaration' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect(route('citizen.lost-cards.form', ['case' => $case, 'step' => 4]));

        $application = $case->fresh()->application;
        $this->assertNotNull($application);
        $this->assertSame('identity-lost', $application->service_code);
        $this->assertSame($case->reference, $application->request_data['loss_reference']);

        // Renewal-style staff review: start -> approve photo task -> accept with pickup slot
        $application = $application->transitionTo(ServiceRequestStatus::UnderReview, $staff);
        $reviewView = $this->actingAs($staff)->get(route('employee.applications.review', $application->id));
        $reviewView->assertOk()->assertSee('أدلة الفقد والنشر التجريبية');

        $tasks = app(InitialIdentityReview::class)->tasks($form->fresh());
        $this->actingAs($staff)->post(route('employee.applications.identity-step', $application->id), [
            'task' => 'photo',
            'outcome' => 'approved',
            'decision_token' => (string) Str::uuid(),
            'fingerprint' => $tasks['photo']['fingerprint'],
            'confirmed' => '1',
        ])->assertSessionHasNoErrors()->assertRedirect();

        $slot = (new AppointmentSlot)->forceFill([
            'government_service_id' => $service->id,
            'center' => 'مركز الأحوال المدنية - أمانة العاصمة',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addMinutes(30),
            'capacity' => 5,
            'created_by' => $staff->id,
            'is_active' => true,
        ]);
        $slot->save();

        $application = $application->fresh()->transitionTo(ServiceRequestStatus::Accepted, $staff, null, [
            'appointment_slot_id' => $slot->id,
            'renewal_review_confirmed' => true,
        ]);
        $this->assertSame('accepted', $application->status);
        $this->assertTrue($citizen->notifications()->where('data->kind', 'renewal_invoice')->where('request_id', $application->id)->exists());

        // Citizen payment (wallet OR postal) + pickup form + second notification
        if ($channel === 'wallet') {
            $wallet = ['wallet_type' => 'jaib', 'phone' => '771234567'];
            $code = $this->actingAs($citizen)->postJson(route('citizen.applications.payment-otp', $application), $wallet)->assertOk()->json('payment_code');
            $this->postJson(route('citizen.applications.payment-verify', $application), $wallet + ['payment_code' => $code])->assertOk();
        } else {
            $invoice = ['invoice' => $application->charge()->sole()->invoice_number, 'operation_token' => (string) Str::uuid()];
            $this->actingAs($citizen)->postJson(route('citizen.demo-postal.pay'), $invoice)->assertOk()->assertJsonPath('status', 'paid');
        }
        $this->assertTrue($citizen->notifications()->where('data->kind', 'renewal_paid')->where('request_id', $application->id)->exists());
        $this->actingAs($citizen)->get(route('citizen.identity-renewal.pickup-form', $form))->assertOk()->assertHeader('content-type', 'application/pdf');

        // Renewal-style attendance / photo / fingerprint / administrative approval & issuance
        $booking = $application->appointments()->with('slot')->latest('id')->firstOrFail();
        $booking->slot->forceFill(['starts_at' => now()->startOfHour(), 'ends_at' => now()->startOfHour()->addHours(2), 'is_active' => true])->save();
        $fingerprints = app(FingerprintService::class);
        $form->fresh()->forceFill(['status' => 'pending_fingerprint_attendance'])->save();
        $form = $fingerprints->arrive($staff, $form->fresh(), ['version' => $form->fresh()->version, 'evidence_reference' => 'ARR-LOST-1']);
        $evidenceRow = app(VisitEvidence::class)->store(
            $staff,
            $form->fresh(),
            'card_photo',
            UploadedFile::fake()->image('card_photo.png', 600, 600),
            $form->fresh()->version
        );
        app(VisitEvidence::class)->review($staff, $evidenceRow, 'approved', null, $form->fresh()->version);
        $fingerprints->capture($staff, $form->fresh(), ['version' => $form->fresh()->version, 'operation_token' => (string) Str::uuid()]);
        $fingerprints->administer($staff, $form->fresh(), [
            'version' => $form->fresh()->version,
            'action' => 'approved',
            'decision_token' => (string) Str::uuid(),
        ]);
        $application = $application->fresh();
        $this->assertSame('approved', $application->status);

        $issueData = [
            'operation_token' => (string) Str::uuid(),
            'expected_version' => $application->review_version,
            'expected_rules_version' => $service->fresh()->rules_version,
            'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($application),
        ];
        $this->actingAs($staff)->post(route('employee.issuance.store', $application), $issueData)->assertSessionHasNoErrors()->assertRedirect();
        $document = $application->fresh()->issuedDocument()->sole();
        $this->assertSame($card->id, $document->previous_document_id);
        $this->assertSame('completed', $application->fresh()->status);
        $this->actingAs($citizen)->get(route('citizen.documents.electronic-card', $document))->assertOk();
    }
}
