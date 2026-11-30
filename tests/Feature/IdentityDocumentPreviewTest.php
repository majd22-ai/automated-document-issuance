<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\AppointmentSlot;
use App\Models\CitizenAppointment;
use App\Models\CitizenAttachment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\IdentityDocumentReview;
use App\Models\IdentityDocumentReviewLog;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class IdentityDocumentPreviewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('In-memory database required');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        Storage::fake('attachments');
        Storage::fake('documents');
        $this->app['env'] = 'local';
        $this->withoutMiddleware(\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class);
    }

    private function createFixture(string $status = 'accepted', bool $hasAppointment = true, bool $withPhoto = true): array
    {
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'name' => 'سالم محمد عبدالله الأحمدي',
            'username' => 'salem_'.Str::random(6),
            'national_id' => '1010101010',
        ]);

        $employee = User::factory()->create([
            'role' => 'employee',
            'name' => 'الموظف علي أحمد',
            'username' => 'emp_'.Str::random(6),
            'is_active' => true,
        ]);

        $service = GovernmentService::where('code', 'identity-first-issue')->first() ?? GovernmentService::create([
            'code' => 'identity-first-issue',
            'name' => 'إصدار بطاقة شخصية لأول مرة',
            'document_type' => 'identity',
            'operation' => 'first_issue',
            'fee' => 3500.00,
            'currency' => 'YER',
            'is_active' => true,
            'rules_approved' => true,
            'rules_version' => 1,
            'source_reference' => 'test-ref',
        ]);

        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'can_review' => true,
            'can_approve' => true,
            'can_assign' => true,
            'granted_by' => $employee->id,
        ])->save();

        $request = (new CitizenServiceRequest)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'service_code' => $service->code,
            'service_name' => $service->name,
            'service_fee' => 3500.00,
            'service_currency' => 'YER',
            'reference' => 'REQ-'.Str::ulid(),
            'status' => $status,
            'assigned_to' => $employee->id,
            'review_version' => 1,
            'submitted_at' => now()->subDay(),
        ]);
        $request->save();

        $attachmentId = null;
        if ($withPhoto) {
            $photo = UploadedFile::fake()->image('citizen.png', 600, 600);
            $path = 'citizen-files/'.Str::uuid().'.png';
            Storage::disk('attachments')->put($path, file_get_contents($photo->getRealPath()));

            $attachment = (new CitizenAttachment)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'citizen_service_request_id' => $request->id,
                'document_code' => 'synthetic_photo',
                'document_name' => 'صورة اصطناعية',
                'kind' => 'photo',
                'slot_key' => hash('sha256', (string) Str::uuid()),
                'rules_version' => $service->rules_version,
                'storage_path' => $path,
                'version_token' => (string) Str::uuid(),
                'display_name' => 'citizen.png',
                'mime_type' => 'image/png',
                'size' => $photo->getSize(),
                'sha256' => hash_file('sha256', $photo->getRealPath()),
                'review_status' => 'approved',
                'reviewed_by' => $employee->id,
                'reviewed_at' => now(),
            ]);
            $attachment->save();
            $attachmentId = $attachment->id;
        }

        $form = (new IdentityCardForm)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'journey_version' => 1,
            'reference' => 'FORM-'.Str::ulid(),
            'status' => 'pending_fingerprint_attendance',
            'submitted_at' => now()->subDay(),
            'current_step' => 7,
            'version' => 1,
            'citizen_attachment_id' => $attachmentId,
            'data' => [
                'first_name' => 'سالم',
                'father_name' => 'محمد',
                'grandfather_name' => 'عبدالله',
                'surname' => 'الأحمدي',
                'sex' => 'male',
                'nationality' => 'يمنية',
                'birth_gregorian' => '1995-05-15',
                'birth_hijri' => '1415/11/15',
                'birth_place' => 'صنعاء',
                'birth_governorate' => 'أمانة العاصمة',
                'birth_district' => 'السبعين',
                'blood_group' => 'O+',
                'marital_status' => 'أعزب',
                'occupation' => 'مهندس',
                'residence_governorate' => 'أمانة العاصمة',
                'residence_district' => 'السبعين',
                'neighborhood' => 'حي الأصبحي',
                'street' => 'شارع 14 أكتوبر',
            ],
        ]);
        $form->save();

        if ($hasAppointment) {
            $slot = (new AppointmentSlot)->forceFill([
                'government_service_id' => $service->id,
                'center' => 'فرع مصلحة الأحوال المدنية - السبعين',
                'starts_at' => now()->addDays(3)->setTime(9, 0),
                'ends_at' => now()->addDays(3)->setTime(9, 30),
                'capacity' => 10,
                'is_active' => true,
                'created_by' => $employee->id,
            ]);
            $slot->save();

            (new CitizenAppointment)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'citizen_service_request_id' => $request->id,
                'appointment_slot_id' => $slot->id,
                'status' => 'booked',
                'recorded_by' => $employee->id,
            ])->save();
        }

        return [$citizen, $employee, $service, $request->fresh(), $form->fresh()];
    }

    public function test_preview_button_only_visible_when_accepted_and_appointment_exists(): void
    {
        // 1. When under_review without appointment -> button not visible
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('under_review', false);
        $response = $this->actingAs($employee)->get(route('employee.applications.review', $request->id));
        $response->assertStatus(200);
        $response->assertDontSee('مراجعة الوثيقة');

        // 2. When accepted but NO appointment -> button not visible
        DB::table('citizen_service_requests')->where('id', $request->id)->update(['status' => 'accepted']);
        $response = $this->actingAs($employee)->get(route('employee.applications.review', $request->id));
        $response->assertStatus(200);
        $response->assertDontSee('مراجعة الوثيقة');

        // 3. When accepted AND appointment is booked -> button appears
        $slot2 = (new AppointmentSlot)->forceFill([
            'government_service_id' => $service->id,
            'center' => 'فرع الأمانة',
            'starts_at' => now()->addDays(2),
            'ends_at' => now()->addDays(2)->addMinutes(30),
            'capacity' => 10,
            'is_active' => true,
            'created_by' => $employee->id,
        ]);
        $slot2->save();

        (new CitizenAppointment)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $request->id,
            'appointment_slot_id' => $slot2->id,
            'status' => 'booked',
            'recorded_by' => $employee->id,
        ])->save();

        $response = $this->actingAs($employee)->get(route('employee.applications.review', $request->id));
        $response->assertStatus(200);
        $response->assertSee('مراجعة الوثيقة');
        $response->assertSee(route('employee.applications.document-preview', ['application' => $request->id, 'citizen_id' => $citizen->id]));
    }

    public function test_unauthorized_user_cannot_access_preview_page(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true);

        // Citizen cannot access employee preview
        $response = $this->actingAs($citizen)->get(route('employee.applications.document-preview', ['application' => $request->id]));
        $response->assertStatus(403);

        // Unauthorized employee (without permission) cannot access
        $otherEmployee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $response = $this->actingAs($otherEmployee)->get(route('employee.applications.document-preview', ['application' => $request->id]));
        $response->assertStatus(403);
    }

    public function test_access_rejected_if_citizen_id_mismatched(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true);
        $otherCitizen = User::factory()->create(['role' => 'citizen']);

        $response = $this->actingAs($employee)->get(route('employee.applications.document-preview', [
            'application' => $request->id,
            'citizen_id' => $otherCitizen->id,
        ]));

        $response->assertStatus(403);
    }

    public function test_authorized_employee_can_view_document_preview_with_citizen_data(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, true);

        $response = $this->actingAs($employee)->get(route('employee.applications.document-preview', [
            'application' => $request->id,
            'citizen_id' => $citizen->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('مراجعة ومعاينة وثيقة البطاقة الشخصية');
        $response->assertSee('معاينة إلكترونية غير رسمية - غير صالحة للاستخدام الرسمي');
        // Citizen data assertions
        $response->assertSee('سالم محمد عبدالله الأحمدي');
        $response->assertSee('1010101010');
        $response->assertSee('1995-05-15');
        $response->assertSee('O+');
        $response->assertSee('مهندس');
        $response->assertSee('حي الأصبحي');
        $response->assertSee('البيانات مكتملة');
    }

    public function test_missing_critical_data_flags_deficiencies_and_blocks_completion(): void
    {
        // Fixture without photo
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, false);

        // Also clear full name to verify validation
        $data = $form->data;
        unset($data['first_name'], $data['surname']);
        $form->forceFill(['data' => $data])->save();

        $response = $this->actingAs($employee)->get(route('employee.applications.document-preview', [
            'application' => $request->id,
            'citizen_id' => $citizen->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('توجد بيانات ناقصة');
        $response->assertSee('الصورة الشخصية للمواطن غير متوفرة');
        $response->assertSee('حقول الاسم الرباعي غير مكتملة');

        // Attempting to complete review must fail with validation exception
        $postResponse = $this->actingAs($employee)->post(route('employee.applications.document-preview.status', $request->id), [
            'status' => 'review_completed',
            'notes' => 'محاولة اعتماد مع وجود نواقص',
        ]);

        $postResponse->assertSessionHasErrors('status');
        $this->assertDatabaseMissing('identity_document_reviews', [
            'citizen_service_request_id' => $request->id,
            'status' => 'review_completed',
        ]);
    }

    public function test_employee_can_update_status_and_audit_log_is_recorded(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, true);

        // Update status to data_reviewed
        $response = $this->actingAs($employee)->post(route('employee.applications.document-preview.status', $request->id), [
            'status' => 'data_reviewed',
            'notes' => 'تم فحص صورة المواطن وبيانات الميلاد وتطابقها.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('identity_document_reviews', [
            'citizen_service_request_id' => $request->id,
            'status' => 'data_reviewed',
            'reviewer_id' => $employee->id,
        ]);

        $this->assertDatabaseHas('identity_document_review_logs', [
            'citizen_service_request_id' => $request->id,
            'user_id' => $employee->id,
            'new_status' => 'data_reviewed',
            'notes' => 'تم فحص صورة المواطن وبيانات الميلاد وتطابقها.',
        ]);

        // Next transition to review_completed
        $completeResponse = $this->actingAs($employee)->post(route('employee.applications.document-preview.status', $request->id), [
            'status' => 'review_completed',
            'notes' => 'اكتملت المراجعة والوثيقة جاهزة للطباعة بعد حضور المواطن للموعد.',
        ]);

        $completeResponse->assertRedirect();
        $this->assertDatabaseHas('identity_document_reviews', [
            'citizen_service_request_id' => $request->id,
            'status' => 'review_completed',
        ]);

        $review = IdentityDocumentReview::where('citizen_service_request_id', $request->id)->first();
        $this->assertNotNull($review->completed_at);
        $this->assertCount(2, $review->logs);
    }

    public function test_employee_can_download_preview_pdf_report(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, true);

        $response = $this->actingAs($employee)->get(route('employee.applications.document-preview.pdf', [
            'application' => $request->id,
        ]));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringContainsString('document-preview-' . $request->reference . '.pdf', $response->headers->get('content-disposition'));
    }

    public function test_first_issue_without_prior_national_id_uses_reference_with_temporary_note(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, true);

        // Citizen has no national ID
        $citizen->forceFill(['national_id' => null])->save();

        $response = $this->actingAs($employee)->get(route('employee.applications.document-preview', [
            'application' => $request->id,
            'citizen_id' => $citizen->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee($request->reference);
        $response->assertSee('(رقم الطلب - مؤقت حتى الطباعة النهائية)');
    }

    public function test_attendance_allowed_anytime_on_the_same_day_of_appointment(): void
    {
        [$citizen, $employee, $service, $request, $form] = $this->createFixture('accepted', true, true);

        $journey = app(\App\Services\Identity\IdentityJourney::class);
        $booking = $request->appointments()->first();

        // 1. Move time to 3 hours AFTER the 30-min slot ends, but on the SAME DAY
        $this->travelTo($booking->slot->ends_at->addHours(3));
        $reasons = $journey->arrivalReasons($form);

        // Should NOT have the arrival time failure reason anymore
        $this->assertNotContains('يلزم موعد حضور صالح لهذا الطلب؛ تسجيل الحضور متاح في نفس يوم الموعد.', $reasons);

        // 2. Move time to NEXT DAY -> should reject
        $this->travelTo($booking->slot->ends_at->addDay());
        $reasonsNextDay = $journey->arrivalReasons($form);
        $this->assertContains('يلزم موعد حضور صالح لهذا الطلب؛ تسجيل الحضور متاح في نفس يوم الموعد.', $reasonsNextDay);
    }
}
