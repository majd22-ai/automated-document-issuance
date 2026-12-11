<?php

namespace Tests\Feature;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenAttachment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\RequestCharge;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class UnifiedRequestProgressTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        if (DB::connection()->getDatabaseName() !== ':memory:' && ! str_ends_with(DB::connection()->getDatabaseName(), '_testing')) {
            throw new \RuntimeException('Isolated testing database required');
        }
        $this->artisan('migrate', ['--force' => true])->assertSuccessful();
        DB::beginTransaction();
        $this->beforeApplicationDestroyed(fn () => DB::rollBack());
    }

    private function createRequestFixture(string $status = 'submitted'): array
    {
        $citizen = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $other = User::factory()->create(['role' => 'citizen', 'is_active' => true]);
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        $service = GovernmentService::where('code', 'residency-first-issue')->firstOrFail();
        (new ServiceReviewPermission)->forceFill([
            'user_id' => $employee->id,
            'government_service_id' => $service->id,
            'granted_by' => $admin->id,
            'can_review' => true,
            'can_approve' => true,
        ])->save();

        $application = $citizen->serviceRequests()->create([
            'reference' => 'REQ-PROG-'.strtoupper(Str::random(6)),
            'service_code' => $service->code,
            'status' => $status,
        ]);
        DB::table('citizen_service_requests')->where('id', $application->id)->update(['submitted_at' => now()]);
        $application->refresh();

        return [$citizen, $other, $employee, $admin, $service, $application];
    }

    public function test_citizen_can_inquire_by_reference_alone_and_see_persistent_requests(): void
    {
        [$citizen, $other, , , , $application] = $this->createRequestFixture('under_review');

        // Guest is redirected to login to protect government service data.
        $this->get(route('inquiry.reference'))->assertRedirect(route('login'));

        // Returning citizen sees submitted services list and can look up by reference without specifying service.
        $this->actingAs($citizen)->get(route('inquiry.reference'))
            ->assertOk()
            ->assertSee($application->reference)
            ->assertSee('قيد المراجعة والمعاملة');

        $this->get(route('inquiry.reference', ['reference' => strtolower($application->reference)]))
            ->assertRedirect(route('citizen.applications.show', $application->id));

        // Other citizen cannot look up this reference.
        $this->actingAs($other)->get(route('inquiry.reference', ['reference' => $application->reference]))
            ->assertOk()
            ->assertSee('لم يُعثر على طلب في حسابك');
    }

    public function test_fee_due_and_rejected_photo_progress_are_visible_to_citizen_employee_and_admin(): void
    {
        [$citizen, , $employee, $admin, $service, $application] = $this->createRequestFixture('accepted');

        (new RequestCharge)->forceFill([
            'citizen_service_request_id' => $application->id,
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'amount' => '150.00',
            'currency' => 'YER',
            'status' => 'due',
        ])->save();

        (new CitizenAttachment)->forceFill([
            'user_id' => $citizen->id,
            'government_service_id' => $service->id,
            'citizen_service_request_id' => $application->id,
            'document_code' => 'personal_photo',
            'document_name' => 'صورة شخصية',
            'kind' => 'request',
            'rules_version' => 1,
            'slot_key' => 'slot-'.Str::random(12),
            'version_token' => (string) Str::uuid(),
            'display_name' => 'photo.jpg',
            'storage_path' => 'private/test-photo.jpg',
            'mime_type' => 'image/jpeg',
            'size' => 1024,
            'sha256' => hash('sha256', 'test'),
            'review_status' => 'rejected',
        ])->save();

        // Citizen sees fee due, rejected photo action alert, and progress stepper.
        $this->actingAs($citizen)->get(route('citizen.applications.show', $application->id))
            ->assertOk()
            ->assertSee('حالة تقدم المعاملة')
            ->assertSee('مطلوب دفع الرسوم:')
            ->assertSee('150.00 YER')
            ->assertSee('صورة شخصية');

        // Employee sees the same detailed status & progress in tracking views.
        $this->actingAs($employee)->get(route('employee.tracking.index'))
            ->assertOk()
            ->assertSee($application->reference)
            ->assertSee('مقبول — بانتظار دفع الرسوم');

        $this->get(route('employee.tracking.show', $application->id))
            ->assertOk()
            ->assertSee('بانتظار سداد الرسوم من المواطن:')
            ->assertSee('بانتظار استكمال المواطن:');

        // Admin sees requests link in sidebar, detailed status, progress stepper, and timeline after updating status.
        $this->actingAs($admin)->get(route('inquiry.mine'))->assertRedirect(route('admin.requests.index'));

        $this->get(route('admin.requests.index'))
            ->assertOk()
            ->assertSee(route('admin.requests.index'))
            ->assertSee('مقبول — بانتظار دفع الرسوم');

        $this->get(route('admin.requests.show', $application->id))
            ->assertOk()
            ->assertSee('حالة تقدم المعاملة')
            ->assertSee('بانتظار سداد الرسوم من المواطن:');

        $this->post(route('admin.requests.status', $application->id), [
            'action' => 'complete',
            'reason' => 'اكتملت المعاملة والوثيقة جاهزة للاستلام',
        ])->assertRedirect(route('admin.requests.show', $application->id));

        $this->get(route('admin.requests.show', $application->id))
            ->assertOk()
            ->assertSee('جاهز ومكتمل')
            ->assertSee('الخط الزمني لتقدم الطلب')
            ->assertSee('إكمال الطلب');
    }
}
