<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\GovernmentService;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Review\ReviewSnapshot;
use App\Services\ServiceRequestSubmission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class DocumentRenewalTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['passport-renewal', 'passport', 'renewal_photo', 6])]
    #[TestWith(['license-renewal', 'driving_license', 'renewal_medical', 5])]
    public function test_renewal_uses_postal_payment_and_ends_at_pickup(string $code, string $type, string $attachmentCode, int $years): void
    {
        config(['citizen_mock.enabled' => true, 'postal_network.enabled' => true]);
        Storage::fake('attachments');
        Storage::fake('documents');
        $service = GovernmentService::where('code', $code)->sole();
        $service->forceFill(['is_active' => true, 'rules_approved' => true, 'source_reference' => 'محاكاة أكاديمية للاختبار'])->save();
        $citizen = User::factory()->create(['username' => 'renewal-citizen', 'national_id' => '99123400987']);
        $employee = User::factory()->create(['role' => 'employee']);
        $admin = User::factory()->create(['role' => 'admin']);
        $outsider = User::factory()->create(['role' => 'citizen']);
        DB::table('mock_civil_persons')->insert(['fixture_key' => 'renewal-person', 'national_id' => $citizen->national_id,
            'name' => $citizen->name, 'birth_date' => '1990-01-01', 'birth_place' => 'صنعاء', 'family_role' => 'father']);
        (new ServiceReviewPermission)->forceFill(['user_id' => $employee->id, 'government_service_id' => $service->id,
            'can_review' => true, 'can_approve' => true, 'can_issue' => true, 'can_deliver' => true, 'granted_by' => $admin->id])->save();
        $old = $citizen->documents()->make(['document_type' => $service->name, 'document_type_code' => $type,
            'document_number' => 'OLD-RENEWAL', 'status' => 'expired', 'issued_at' => today()->subYears(8), 'expires_at' => today()->subDay()]);
        $old->forceFill(['holder_snapshot' => ['license_class' => 'خصوصي']])->save();

        $this->actingAs($citizen)->post(route('citizen.services.attachments.store', $service), [
            'document_code' => $attachmentCode, 'file' => UploadedFile::fake()->image('evidence.png', 600, 600),
        ])->assertSessionHasNoErrors()->assertRedirect();
        $submission = app(ServiceRequestSubmission::class);
        $extraData = $code === 'passport-renewal'
            ? [
                'full_name' => $citizen->name,
                'national_id' => $citizen->national_id,
                'previous_passport_number' => $old->document_number,
                'current_expiry' => $old->expires_at->toDateString(),
                'validity_years' => '5 سنوات',
                'issuing_branch' => 'مركز صنعاء التجريبي',
                'phone' => '777123456',
            ]
            : [
                'full_name' => $citizen->name,
                'national_id' => $citizen->national_id,
                'current_license_number' => $old->document_number,
                'license_class' => 'خصوصي',
                'current_expiry' => $old->expires_at->toDateString(),
                'medical_check_reference' => 'MED-RENEWAL-001',
                'phone' => '777123456',
            ];
        $preview = $submission->preview($citizen, $service, ['data' => ['previous_document_id' => $old->id] + $extraData]);
        $request = $submission->submit($citizen, $service, (string) Str::uuid(), $preview);
        $request = $request->transitionTo(ServiceRequestStatus::UnderReview, $employee);
        $attachment = $request->attachments()->sole();
        try {
            $request->transitionTo(ServiceRequestStatus::Accepted, $employee);
            $this->fail('Pending evidence must block acceptance.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('requirements', $error->errors());
        }
        $attachment->forceFill(['review_status' => 'approved', 'reviewed_by' => $employee->id, 'reviewed_at' => now()])->save();
        $request = $request->transitionTo(ServiceRequestStatus::Accepted, $employee);
        $this->assertNull($request->charge()->first());
        $request = $request->transitionTo(ServiceRequestStatus::Approved, $employee, context: [
            'visit_starts_at' => now()->addDays(4)->setTimezone(config('operations.timezone'))->format('Y-m-d\TH:i'),
            'visit_center' => 'مركز صنعاء التجريبي',
        ]);

        $issueUrl = route('employee.issuance.store', $request);
        $issue = fn () => ['operation_token' => (string) Str::uuid(), 'expected_version' => $request->fresh()->review_version,
            'expected_rules_version' => $service->rules_version, 'expected_fingerprint' => app(ReviewSnapshot::class)->fingerprint($request->fresh()),
            'previous_document_id' => $old->id];
        $this->actingAs($employee)->post($issueUrl, $issue())->assertSessionHasErrors('requirements');

        $charge = $request->charge()->sole();
        $this->assertSame('9500.00', $charge->amount);
        // الدفع الإلكتروني التجريبي متاح بالتوازي مع البريد التجريبي، ثم نُكمل السداد عبر البريد للتحقق من بقاء المسار البريدي
        $this->actingAs($citizen)->postJson(route('citizen.applications.payment-otp', $request),
            ['wallet_type' => 'jaib', 'phone' => '771234567'])->assertOk();
        $invoice = ['invoice' => $charge->invoice_number, 'operation_token' => (string) Str::uuid()];
        $this->actingAs($citizen)->postJson(route('citizen.demo-postal.pay'), $invoice)->assertOk();
        $this->postJson(route('citizen.demo-postal.pay'), $invoice)->assertOk();
        $this->assertSame(1, $charge->postalCollection()->count());
        $this->get(route('citizen.applications.payment-receipt.pdf', $request))->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertDatabaseHas('citizen_appointments', ['citizen_service_request_id' => $request->id, 'status' => 'confirmed']);
        $notice = $citizen->notifications()->where('data->kind', 'renewal_paid')->sole();
        $this->post(route('citizen.notifications.open', $notice->id))
            ->assertRedirect(route('citizen.notifications.index', ['visit' => $notice->id]));
        $this->get(route('citizen.notifications.index', ['visit' => $notice->id]))->assertOk()->assertSee('مركز صنعاء التجريبي');

        $this->actingAs($employee)->post($issueUrl, $issue())->assertSessionHasNoErrors();
        $document = $request->issuedDocument()->sole();
        $this->assertSame($old->id, $document->previous_document_id);
        $this->assertSame('superseded', $old->fresh()->status);
        $this->assertSame(today()->addYearsNoOverflow($years)->toDateString(), $document->expires_at->toDateString());
        if ($type === 'driving_license') {
            $this->assertSame('خصوصي', $document->holder_snapshot['license_class']);
        }
        $this->post($issueUrl, $issue())->assertSessionHasErrors('document');
        $this->post(route('employee.documents.delivery.status', $document), [
            'operation_token' => (string) Str::uuid(), 'expected_version' => $document->workflow_version,
            'status' => 'delivered', 'recipient_name' => $citizen->name, 'proof_reference' => $request->reference,
        ])->assertSessionHasNoErrors();
        $this->assertSame('completed', $request->fresh()->status);

        $download = route('citizen.documents.download', $document);
        $this->actingAs($outsider)->get($download)->assertNotFound();
        $this->actingAs($citizen)->get($download)->assertOk()->assertHeader('content-type', 'application/pdf');
    }
}
