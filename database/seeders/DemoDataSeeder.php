<?php

namespace Database\Seeders;

use App\Models\CitizenDocument;
use App\Models\Department;
use App\Models\GovernmentService;
use App\Models\PostalCollector;
use App\Models\PostalOffice;
use App\Models\ServiceReviewPermission;
use App\Models\User;
use App\Services\Pdf\PdfGenerator;
use App\Support\ArabicNameNormalizer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Idempotent graduation-defense demo data seeder.
 *
 * Creates 4 isolated academic demo accounts (admin, employee, citizen, postal collector),
 * ensures active services + appointment slots, and issues 4 verifiable demo documents
 * (identity card, passport, driving license, birth certificate) with PDF + QR verification tokens.
 *
 * Contains ZERO real citizen data.
 */
class DemoDataSeeder extends Seeder
{
    public const DEMO_TOKENS = [
        'identity' => '1111111111111111111111111111111111111111111111111111111111111111',
        'passport' => '2222222222222222222222222222222222222222222222222222222222222222',
        'driving_license' => '3333333333333333333333333333333333333333333333333333333333333333',
        'birth_certificate' => '4444444444444444444444444444444444444444444444444444444444444444',
    ];

    public function run(): void
    {
        $deptName = 'إدارة الإصدار الآلي (بيئة العرض الأكاديمي)';
        $department = Department::where('name', $deptName)->first() ?? new Department;
        $department->forceFill([
            'name' => $deptName,
            'is_active' => true,
        ])->save();

        $admin = $this->upsertUser('demo_admin@e-issuance.local', [
            'name' => 'أحمد علي محمد المدير',
            'username' => 'demo_admin',
            'role' => 'admin',
            'national_id' => '97000000001',
            'phone' => '+967770000001',
            'password' => Hash::make('DemoAdmin123!'),
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'department_id' => $department->id,
            'can_access_demo_civil_registry' => true,
            'can_export_reports' => true,
        ]);

        $employee = $this->upsertUser('demo_employee@e-issuance.local', [
            'name' => 'سالم حسن صالح الموظف',
            'username' => 'demo_employee',
            'role' => 'employee',
            'national_id' => '97000000002',
            'phone' => '+967770000002',
            'password' => Hash::make('DemoEmp123!'),
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'department_id' => $department->id,
            'employee_number' => 'EMP-DEMO-01',
            'can_access_demo_civil_registry' => true,
            'can_export_reports' => true,
        ]);

        $citizen = $this->upsertUser('demo_citizen@e-issuance.local', [
            'name' => 'طارق عبدالله صالح التجريبي',
            'username' => 'demo_citizen',
            'role' => 'citizen',
            'national_id' => '97000000003',
            'phone' => '+967770000003',
            'password' => Hash::make('DemoCitizen123!'),
            'is_active' => true,
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
            'nationality' => 'يمني',
            'national_address' => 'صنعاء - شارع الزبيري - حي العرض التجريبي',
        ]);

        // Ensure postal demo office & collector exist
        $office = PostalOffice::where('code', 'DEMO-POST-01')->first() ?? new PostalOffice;
        $office->forceFill([
            'code' => 'DEMO-POST-01',
            'name' => 'مكتب بريد العرض الأكاديمي — صنعاء',
            'area' => 'صنعاء — التحرير',
            'address' => 'شارع علي عبدالمغني — مكتب العرض التجريبي',
            'status' => 'active',
            'is_demo' => true,
        ])->save();

        $collector = PostalCollector::where('username', 'demo_postal')->first() ?? new PostalCollector;
        $collector->forceFill([
            'postal_office_id' => $office->id,
            'name' => 'خالد ناصر محصل البريد',
            'username' => 'demo_postal',
            'password' => Hash::make('DemoPostal123!'),
            'is_active' => true,
            'can_collect' => true,
        ])->save();

        // Grant demo employee permissions across all active services and ensure upcoming slots
        $services = GovernmentService::query()->where('is_active', true)->get();
        foreach ($services as $service) {
            if (in_array($service->code, ['identity-renewal', 'passport-renewal', 'license-renewal'], true)) {
                $service->forceFill([
                    'renewal_statuses' => ['active', 'expired'],
                    'renewal_window_days' => 365,
                ])->save();
            }

            $perm = ServiceReviewPermission::where('user_id', $employee->id)
                ->where('government_service_id', $service->id)
                ->first() ?? new ServiceReviewPermission;
            $perm->forceFill([
                'user_id' => $employee->id,
                'government_service_id' => $service->id,
                'granted_by' => $admin->id,
                'can_review' => true,
                'can_approve' => true,
                'can_assign' => true,
                'can_issue' => true,
                'can_deliver' => true,
                'can_verify' => true,
                'can_manage_finance' => true,
                'can_manage_medical' => true,
                'can_manage_tests' => true,
                'can_activate' => $service->code === 'identity-first-issue',
            ])->save();

            $hasUpcomingSlot = DB::table('appointment_slots')
                ->where('government_service_id', $service->id)
                ->where('is_active', true)
                ->where('starts_at', '>', now()->addHours(6))
                ->exists();

            if (! $hasUpcomingSlot) {
                DB::table('appointment_slots')->insert([
                    'government_service_id' => $service->id,
                    'center' => 'مركز الإصدار الآلي — العرض الأكاديمي (صنعاء)',
                    'starts_at' => now()->addDays(2)->setTime(10, 0),
                    'ends_at' => now()->addDays(2)->setTime(10, 30),
                    'capacity' => 25,
                    'is_active' => true,
                    'created_by' => $admin->id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Seed 4 verifiable active demo documents (Identity, Passport, Driving License, Birth Certificate)
        $docSpecs = [
            [
                'number' => 'DEMO-ID-2026-0001',
                'type_code' => 'identity',
                'type_label' => 'البطاقة الشخصية',
                'service_code' => 'identity-first-issue',
                'token' => self::DEMO_TOKENS['identity'],
                'expires_at' => now()->addYears(10)->toDateString(),
                'snapshot' => [
                    'full_name' => $citizen->name,
                    'national_id' => $citizen->national_id,
                    'birth_date' => '1994-06-15',
                    'birth_place' => 'صنعاء',
                    'nationality' => 'يمني',
                    'gender' => 'ذكر',
                    'blood_type' => 'O+',
                    'governorate' => 'أمانة العاصمة',
                    'issuing_center' => 'مركز الإصدار الآلي الموحد — صنعاء',
                ],
            ],
            [
                'number' => 'DEMO-PASS-2026-0001',
                'type_code' => 'passport',
                'type_label' => 'جواز السفر',
                'service_code' => 'passport-first-issue',
                'token' => self::DEMO_TOKENS['passport'],
                'expires_at' => now()->addYears(6)->toDateString(),
                'snapshot' => [
                    'full_name' => $citizen->name,
                    'full_name_en' => 'TARIQ ABDULLAH SALEH ALTAJRIBI',
                    'national_id' => $citizen->national_id,
                    'birth_date' => '1994-06-15',
                    'birth_place' => 'صنعاء',
                    'nationality' => 'يمني',
                    'gender' => 'ذكر',
                    'issuing_branch' => 'مصلحة الهجرة والجوازات — صنعاء',
                ],
            ],
            [
                'number' => 'DEMO-LIC-2026-0001',
                'type_code' => 'driving_license',
                'type_label' => 'رخصة القيادة',
                'service_code' => 'license-first-issue',
                'token' => self::DEMO_TOKENS['driving_license'],
                'expires_at' => now()->addYears(5)->toDateString(),
                'snapshot' => [
                    'full_name' => $citizen->name,
                    'national_id' => $citizen->national_id,
                    'license_class' => 'خصوصي',
                    'blood_type' => 'O+',
                    'birth_date' => '1994-06-15',
                    'issuing_center' => 'الإدارة العامة للمرور — صنعاء',
                ],
            ],
            [
                'number' => 'DEMO-BC-2026-0001',
                'type_code' => 'birth_certificate',
                'type_label' => 'شهادة الميلاد',
                'service_code' => 'birth-certificate-first-issue',
                'token' => self::DEMO_TOKENS['birth_certificate'],
                'expires_at' => null,
                'snapshot' => [
                    'child_name' => 'أنس طارق عبدالله التجريبي',
                    'child_gender' => 'ذكر',
                    'birth_date' => '2026-05-10',
                    'birth_place' => 'صنعاء',
                    'father_name' => $citizen->name,
                    'father_national_id' => $citizen->national_id,
                    'mother_name' => 'هدى علي محمد التجريبية',
                    'mother_national_id' => '97000000099',
                    'birth_record_number' => 'DEMO-BR-2026-0001',
                    'hospital_name' => 'مستشفى العرض الأكاديمي',
                ],
            ],
        ];

        $pdfGenerator = app(PdfGenerator::class);

        foreach ($docSpecs as $spec) {
            $svc = GovernmentService::where('code', $spec['service_code'])->first();
            $doc = CitizenDocument::where('document_number', $spec['number'])->first();
            if (! $doc) {
                $doc = new CitizenDocument;
                $doc->forceFill([
                    'user_id' => $citizen->id,
                    'government_service_id' => $svc?->id,
                    'document_type' => $spec['type_label'],
                    'document_type_code' => $spec['type_code'],
                    'document_number' => $spec['number'],
                    'status' => 'active',
                    'issued_at' => now()->toDateString(),
                    'expires_at' => $spec['expires_at'],
                    'issued_by' => $employee->id,
                    'issued_recorded_at' => now(),
                    'issuance_rules' => [
                        'enabled' => true,
                        'electronic_copy' => 'internal_html',
                        'citizen_download' => true,
                        'delivery' => [
                            'methods' => ['pickup'],
                            'centers' => ['مركز الإصدار الآلي — العرض الأكاديمي (صنعاء)'],
                        ],
                    ],
                    'holder_snapshot' => $spec['snapshot'],
                    'verification_token' => $spec['token'],
                    'verification_token_hash' => hash('sha256', $spec['token']),
                    'verification_revoked_at' => null,
                ])->save();
            }

            $hasPdf = DB::table('document_copies')
                ->where('citizen_document_id', $doc->id)
                ->where('format', 'pdf')
                ->exists();
            if (! $hasPdf) {
                try {
                    $pdfGenerator->generate($doc, $spec['type_code'], $employee);
                } catch (\Throwable $e) {
                    $this->command?->warn("PDF generation note for {$spec['number']}: {$e->getMessage()}");
                }
            }
        }

        // Also seed an expired passport ready for renewal demo (idempotent)
        if (! CitizenDocument::where('document_number', 'DEMO-PASS-OLD-0001')->exists()) {
            $expiredPass = new CitizenDocument;
            $expiredPass->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => GovernmentService::where('code', 'passport-first-issue')->value('id'),
                'document_type' => 'جواز السفر',
                'document_type_code' => 'passport',
                'document_number' => 'DEMO-PASS-OLD-0001',
                'status' => 'expired',
                'issued_at' => now()->subYears(6)->subMonth()->toDateString(),
                'expires_at' => now()->subMonth()->toDateString(),
                'issued_by' => $employee->id,
                'issued_recorded_at' => now()->subYears(6),
                'holder_snapshot' => [
                    'full_name' => $citizen->name,
                    'national_id' => $citizen->national_id,
                ],
            ])->save();
        }

        $this->command?->info('DemoDataSeeder completed: 4 demo accounts + 4 verifiable PDF/QR documents seeded.');
    }

    /** @param array<string, mixed> $attributes */
    private function upsertUser(string $email, array $attributes): User
    {
        $user = User::where('email', $email)->first() ?? new User;
        if (ArabicNameNormalizer::hasNormalizedColumn('users') && isset($attributes['name'])) {
            $attributes['normalized_name'] = ArabicNameNormalizer::normalize((string) $attributes['name']);
        }
        $user->forceFill(array_merge(['email' => $email], $attributes))->save();

        return $user;
    }
}
