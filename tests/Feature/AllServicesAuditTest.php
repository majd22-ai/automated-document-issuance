<?php

namespace Tests\Feature;

use App\Models\CitizenAttachment;
use App\Models\CitizenDependent;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AllServicesAuditTest extends TestCase
{
    use RefreshDatabase;

    private const PNG_1X1_BASE64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=';

    private function createVerifiedCitizen(): User
    {
        $citizen = User::factory()->create([
            'role' => 'citizen',
            'is_active' => true,
            'username' => '1002003004',
            'national_id' => '1002003004',
            'phone' => '777123456',
            'national_address' => 'صنعاء - شارع الزبيري',
            'nationality' => 'يمني',
        ]);

        $citizen->documents()->create([
            'document_type' => 'بطاقة شخصية',
            'document_type_code' => 'identity',
            'document_number' => 'ID-1002003004',
            'status' => 'active',
            'issued_at' => now()->subYears(5),
            'expires_at' => now()->addDays(15),
        ]);
        $citizen->documents()->create([
            'document_type' => 'جواز سفر',
            'document_type_code' => 'passport',
            'document_number' => 'PP-998877',
            'status' => 'active',
            'issued_at' => now()->subYears(5),
            'expires_at' => now()->addDays(15),
        ]);
        $citizen->documents()->create([
            'document_type' => 'رخصة قيادة',
            'document_type_code' => 'driving_license',
            'document_number' => 'DL-554433',
            'status' => 'active',
            'issued_at' => now()->subYears(5),
            'expires_at' => now()->addDays(15),
        ]);

        return $citizen;
    }

    private function createAdmin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);
    }

    private function sampleDataForService(GovernmentService $service): array
    {
        if ($service->code === 'license-first-issue') {
            return [
                'license_class' => 'خصوصي',
                'city' => 'صنعاء',
                'residence_address' => 'شارع حدة - جولة المصباحي',
                'street' => 'شارع حدة',
                'building_number' => '14',
                'alternate_phone' => '777999888',
                'social_status' => 'متزوج',
                'education_level' => 'جامعي',
                'blood_type' => 'O+',
                'relative_one_name' => 'أحمد علي',
                'relative_one_relation' => 'أخ',
                'relative_one_phone' => '777111222',
                'relative_two_name' => 'خالد صالح',
                'relative_two_relation' => 'عم',
                'relative_two_phone' => '777333444',
                'training_completed' => '1',
            ];
        }

        $data = [];
        foreach ($service->application_fields ?? [] as $field) {
            $key = $field['key'];
            $type = $field['type'] ?? 'text';
            $data[$key] = match ($type) {
                'select' => $field['options'][0] ?? 'خيار',
                'integer' => 2022,
                'date' => '2025-05-15',
                'boolean' => '1',
                'textarea' => 'تفاصيل توضيحية للطلب التجريبي لخدمة '.$service->code,
                default => match ($key) {
                    'national_id', 'head_national_id', 'owner_national_id', 'seller_national_id', 'father_national_id', 'deceased_national_id' => '1002003004',
                    'buyer_national_id', 'mother_national_id' => '1002003099',
                    'phone' => '777123456',
                    'child_gender' => 'ذكر',
                    'members_count' => 4,
                    default => 'بيان تجريبي '.substr($key, 0, 12),
                },
            };
        }

        return $data;
    }

    public function test_all_form_services_end_to_end_lifecycle(): void
    {
        Storage::fake('attachments');
        $this->withoutMiddleware(ThrottleRequests::class);

        $citizen = $this->createVerifiedCitizen();
        $admin = $this->createAdmin();
        $employee = User::factory()->create(['role' => 'employee', 'is_active' => true]);

        $customFlows = [
            'identity-first-issue',
            'identity-renewal',
            'identity-lost',
            'passport-first-issue',
        ];

        $services = GovernmentService::whereNotIn('code', $customFlows)
            ->whereNotIn('document_type', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES)
            ->orderBy('id')->get();
        $this->assertCount(13, $services, 'Expected 13 public form-driven services.');

        $references = [];

        foreach ($services as $service) {
            // Explicitly activate and approve service rules within test setup (migration 000008 only auto-activates in local).
            $service->forceFill([
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => $service->source_reference ?: 'TEST-AUDIT-POLICY',
            ])->save();

            // Ensure citizen has verified assessment for this service
            $service->assessments()->create([
                'user_id' => $citizen->id,
                'rules_version' => $service->rules_version ?? 1,
                'identity_verified' => true,
                'conditions_met' => true,
                'age_requirement_met' => true,
                'driving_requirements_met' => true,
                'verification_reference' => 'AUDIT-'.strtoupper($service->code),
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ]);

            // 1. Public service page
            $this->actingAs($citizen)->get(route('services.catalog.show', $service))->assertOk();

            // 2. Attachment upload -> delete -> re-upload -> preview/download (before start when required)
            $docRules = $service->verification_rules['documents'] ?? [];
            $uploadedAttachment = null;
            if (! empty($docRules)) {
                $docCode = $docRules[0]['code'];
                $pngBytes = base64_decode(self::PNG_1X1_BASE64);

                $file1 = UploadedFile::fake()->createWithContent('first.png', $pngBytes);
                $this->actingAs($citizen)->post(route('citizen.services.attachments.store', $service), [
                    'document_code' => $docCode,
                    'file' => $file1,
                ])->assertRedirect(route('citizen.services.attachments.index', $service));

                $att1 = CitizenAttachment::where('user_id', $citizen->id)
                    ->where('government_service_id', $service->id)
                    ->whereNull('citizen_service_request_id')
                    ->firstOrFail();

                // Delete before submit
                $this->actingAs($citizen)->delete(route('citizen.attachments.destroy', $att1))
                    ->assertRedirect();
                $this->assertSoftDeleted('citizen_attachments', ['id' => $att1->id]);

                // Re-upload all required documents
                foreach ($docRules as $docRule) {
                    $file = UploadedFile::fake()->createWithContent($docRule['code'].'.png', $pngBytes);
                    $this->actingAs($citizen)->post(route('citizen.services.attachments.store', $service), [
                        'document_code' => $docRule['code'],
                        'file' => $file,
                    ])->assertRedirect(route('citizen.services.attachments.index', $service));

                    if (! empty($docRule['requires_review'])) {
                        $attToReview = CitizenAttachment::where('user_id', $citizen->id)
                            ->where('government_service_id', $service->id)
                            ->whereNull('citizen_service_request_id')
                            ->where('document_code', $docRule['code'])
                            ->firstOrFail();

                        $attToReview->forceFill([
                            'review_status' => 'approved',
                            'reviewed_by' => $employee->id,
                            'reviewed_at' => now(),
                        ])->save();
                    }
                }

                $uploadedAttachment = CitizenAttachment::where('user_id', $citizen->id)
                    ->where('government_service_id', $service->id)
                    ->whereNull('citizen_service_request_id')
                    ->firstOrFail();

                $this->actingAs($citizen)->get(route('attachments.preview', $uploadedAttachment))->assertOk();
                $this->actingAs($citizen)->get(route('attachments.download', $uploadedAttachment))->assertOk();
            }

            // 3. Start form & check expected fields
            $startResponse = $this->actingAs($citizen)->post(route('citizen.services.start', $service));
            if ($startResponse->status() !== 200) {
                preg_match('/<ul[^>]*>(.*?)<\/ul>/s', $startResponse->getContent(), $m);
                $this->fail("Service {$service->code} returned {$startResponse->status()} on start(): ".strip_tags($m[1] ?? substr($startResponse->getContent(), 0, 500)));
            }
            $startResponse->assertSee('data-request-wizard', false)
                ->assertSee('request-wizard.js', false);

            foreach ($service->application_fields ?? [] as $field) {
                $startResponse->assertSee($field['label'], false);
            }

            // 4. Validation check on empty required fields (when service has required fields)
            $hasRequired = collect($service->application_fields ?? [])->contains(fn ($f) => ! empty($f['required']));
            if ($hasRequired) {
                $this->actingAs($citizen)
                    ->post(route('citizen.services.preview', $service), ['data' => []])
                    ->assertSessionHasErrors();
            }

            // 5. Preview -> Submit
            $payload = $this->sampleDataForService($service);
            $previewResponse = $this->actingAs($citizen)
                ->post(route('citizen.services.preview', $service), [
                    'data' => $payload,
                    'notes' => 'ملاحظة اختبار '.$service->code,
                ]);
            $previewResponse->assertRedirect();
            $previewResponse->assertSessionHasNoErrors();
            $token = basename((string) $previewResponse->headers->get('Location'));
            $this->actingAs($citizen)->get((string) $previewResponse->headers->get('Location'))->assertOk();

            $submitResponse = $this->actingAs($citizen)
                ->post(route('citizen.services.submit', $service), [
                    'preview_token' => $token,
                    'declaration' => '1',
                ]);
            $submitResponse->assertRedirect();
            $submitResponse->assertSessionHasNoErrors();

            $application = CitizenServiceRequest::where('user_id', $citizen->id)
                ->where('service_code', $service->code)
                ->latest('id')
                ->first();
            $this->assertNotNull($application, "Service {$service->code} did not create CitizenServiceRequest. Redirected to: ".$submitResponse->headers->get('Location'));

            $this->assertNotEmpty($application->reference);
            $this->assertNotContains($application->reference, $references, 'Reference must be unique.');
            $references[] = $application->reference;

            if ($uploadedAttachment) {
                $this->assertDatabaseHas('citizen_attachments', [
                    'id' => $uploadedAttachment->id,
                    'citizen_service_request_id' => $application->id,
                ]);
            }

            // 5. Confirmation page
            $this->actingAs($citizen)
                ->get(route('citizen.applications.success', $application->id))
                ->assertOk()
                ->assertSee($application->reference);

            // 6. Inquiries hub search
            $this->actingAs($citizen)
                ->get(route('inquiries.index', ['q' => $application->reference]))
                ->assertOk()
                ->assertSee($application->reference);

            // 7. Citizen request details page
            $details = $this->actingAs($citizen)
                ->get(route('citizen.applications.show', $application->id))
                ->assertOk()
                ->assertSee($application->reference);
            if ($uploadedAttachment) {
                $details->assertSee($uploadedAttachment->display_name);
            }

            // 8. Admin review, details, and status update + notification
            $adminDetails = $this->actingAs($admin)
                ->get(route('admin.requests.show', $application->id))
                ->assertOk()
                ->assertSee($application->reference);
            if ($uploadedAttachment) {
                $adminDetails->assertSee($uploadedAttachment->display_name);
            }

            $this->actingAs($admin)
                ->post(route('admin.requests.status', $application->id), [
                    'action' => 'approve',
                    'reason' => 'تمت الموافقة في الاختبار الشامل',
                ])
                ->assertRedirect(route('admin.requests.show', $application->id));

            $application->refresh();
            $this->assertSame('approved', $application->status);
            $this->assertDatabaseHas('notifications', [
                'notifiable_id' => $citizen->id,
                'notifiable_type' => User::class,
            ]);
        }
    }

    public function test_custom_flow_services_are_accessible_and_dependent_update_works(): void
    {
        $citizen = $this->createVerifiedCitizen();

        $idFirst = GovernmentService::where('code', 'identity-first-issue')->firstOrFail();
        $this->actingAs($citizen)->get(route('services.catalog.show', $idFirst))->assertOk();
        $this->actingAs($citizen)->get(route('citizen.identity-card.index'))->assertOk();

        $idRenew = GovernmentService::where('code', 'identity-renewal')->firstOrFail();
        $this->actingAs($citizen)->get(route('services.catalog.show', $idRenew))->assertOk();
        $idRenewStart = $this->actingAs($citizen)->post(route('citizen.services.start', $idRenew));
        $this->assertTrue(in_array($idRenewStart->status(), [200, 302, 422], true));

        $idLost = GovernmentService::where('code', 'identity-lost')->firstOrFail();
        $this->actingAs($citizen)->get(route('services.catalog.show', $idLost))->assertOk();
        $this->actingAs($citizen)->post(route('citizen.services.start', $idLost))
            ->assertRedirect(route('citizen.lost-cards.index'));
        $this->actingAs($citizen)->get(route('citizen.lost-cards.index'))->assertOk();

        config(['citizen_mock.enabled' => true]);
        $ppFirst = GovernmentService::where('code', 'passport-first-issue')->firstOrFail();
        $this->actingAs($citizen)->get(route('services.catalog.show', $ppFirst))->assertOk();
        $this->actingAs($citizen)->get(route('citizen.passport.create'))->assertOk();

        // Dependent add + update + delete
        $this->actingAs($citizen)->post(route('citizen.family.dependents.store'), [
            'full_name' => 'سالم محمد',
            'relation' => 'ابن',
            'identity_number' => '1009998881',
            'birth_date' => '2018-04-10',
            'document_type' => 'شهادة ميلاد',
        ])->assertRedirect(route('citizen.family'));

        $dep = CitizenDependent::where('user_id', $citizen->id)->firstOrFail();

        $this->actingAs($citizen)->patch(route('citizen.family.dependents.update', $dep->id), [
            'relation' => 'ابن قاصر',
            'document_type' => 'جواز سفر تابع',
            'document_expiry' => '2029-01-01',
        ])->assertRedirect(route('citizen.family'));

        $this->assertDatabaseHas('citizen_dependents', [
            'id' => $dep->id,
            'relation' => 'ابن قاصر',
            'document_type' => 'جواز سفر تابع',
        ]);
    }
}
