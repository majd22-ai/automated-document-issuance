<?php

namespace Tests\Feature;

use App\Models\AuditEvent;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class EServicesAndInquiriesE2ETest extends TestCase
{
    public function test_e_services_hub_inquiries_sectors_submission_and_admin_workflow(): void
    {
        if (DB::connection()->getDatabaseName() !== ':memory:') {
            throw new \RuntimeException('Isolated database required');
        }
        $this->artisan('migrate')->assertSuccessful();
        Storage::fake('attachments');

        $admin = User::factory()->create(['role' => 'admin']);
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'name' => 'أحمد سالم يحيى العمري',
            'username' => '99020000111',
            'national_id' => '99020000111',
            'phone' => '777555444',
            'nationality' => 'يمني',
            'national_address' => 'صنعاء - حدة',
        ]);
        $otherCitizen = User::factory()->create(['role' => 'citizen', 'national_id' => '99020000222']);

        // Configure residency-first-issue for streamlined E2E
        $service = GovernmentService::where('code', 'residency-first-issue')->firstOrFail();
        $service->update([
            'required_documents' => [],
            'verification_rules' => ['restriction_source' => 'manual'],
        ]);
        $service->assessments()->create([
            'user_id' => $citizen->id,
            'rules_version' => $service->rules_version,
            'identity_verified' => true,
            'conditions_met' => true,
            'verification_reference' => 'E2E-VERIFY',
            'reviewed_by' => $admin->id,
            'reviewed_at' => now(),
        ]);

        // 1. E-Services hub displays all sectors & services
        $this->get(route('e-services.index'))
            ->assertOk()
            ->assertSee('الخدمات الإلكترونية')
            ->assertSee('إصدار هوية مقيم (تجريبية)')
            ->assertSee('إصدار بدل تالف للبطاقة الشخصية');

        // 2. Check auto-prefill on create form
        $this->actingAs($citizen)->get('/citizen/applications/new?service=residency-first-issue')
            ->assertOk()
            ->assertSee('أحمد سالم يحيى العمري');

        // 3. Submit request via preview -> submit
        $previewRes = $this->actingAs($citizen)->post(route('citizen.services.preview', $service), [
            'data' => [
                'full_name' => 'أحمد سالم يحيى العمري',
                'nationality' => 'يمني',
                'gender' => 'ذكر',
                'birth_date' => '1994-05-15',
                'passport_number' => 'PP-E2E-101',
                'passport_expiry' => '2030-05-15',
                'sponsor_name' => 'شركة اختبارية',
                'sponsor_id' => '700100200',
                'city' => 'صنعاء',
                'phone' => '777555444',
            ],
        ]);
        $previewRes->assertRedirect();
        $location = $previewRes->headers->get('Location');
        $token = basename((string) $location);

        $this->actingAs($citizen)->post(route('citizen.services.submit', $service), [
            'preview_token' => $token,
            'declaration' => '1',
        ])->assertRedirect();

        $created = CitizenServiceRequest::where('user_id', $citizen->id)
            ->where('service_code', 'residency-first-issue')
            ->firstOrFail();

        // 4. Inquiries hub search by reference & all 9 sector pages
        $this->actingAs($citizen)->get(route('inquiries.index', ['reference' => $created->reference]))
            ->assertOk()
            ->assertSee($created->reference)
            ->assertSee('إصدار هوية مقيم (تجريبية)');

        foreach (['identity', 'passports', 'residency', 'traffic', 'public_security', 'appointments', 'documents', 'dependents', 'payments'] as $sec) {
            $this->actingAs($citizen)->get(route('inquiries.sector', $sec))->assertOk();
        }

        // 5. Isolation: other citizen cannot view this request or access admin panel
        $this->actingAs($otherCitizen)->get(route('citizen.applications.show', $created->id))->assertNotFound();
        $this->actingAs($citizen)->get(route('admin.requests.index'))->assertForbidden();

        // 6. Admin filters, opens details, approves request -> audit & notification created
        $this->actingAs($admin)->get(route('admin.requests.index', ['reference' => $created->reference]))
            ->assertOk()
            ->assertSee($created->reference);

        $this->actingAs($admin)->get(route('admin.requests.show', $created->id))
            ->assertOk()
            ->assertSee('PP-E2E-101');

        $this->actingAs($admin)->post(route('admin.requests.status', $created->id), [
            'action' => 'approve',
            'reason' => 'تمت الموافقة بعد مطابقة المرفقات',
        ])->assertRedirect(route('admin.requests.show', $created->id));

        $this->assertSame('approved', $created->fresh()->status);
        $this->assertTrue(AuditEvent::where('event', 'admin.request_status_updated')->where('subject_id', (string) $created->id)->exists());
        $this->assertGreaterThan(0, $citizen->fresh()->unreadNotifications()->count());
    }
}
