<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('government_services') && ! DB::table('government_services')->where('code', 'firearm-license-first-issue')->exists()) {
            $serviceId = DB::table('government_services')->insertGetId([
                'code' => 'firearm-license-first-issue',
                'name' => 'إصدار رخصة سلاح',
                'document_type' => 'firearm_license',
                'operation' => 'issue',
                'description' => 'خدمة الأمن العام لإصدار ترخيص حمل أو حيازة سلاح بعد استيفاء الفحص الأمني والطبي والوثائق المطلوبة.',
                'conditions' => json_encode([
                    'وجود حساب مواطن مفعّل وموثق الهوية.',
                    'ألا يقل عمر المتقدم عن 21 عامًا.',
                    'إرفاق شهادة خلو سوابق سارية وتقرير لياقة طبية ومستند ملكية السلاح.',
                    'عدم وجود موانع أو قيود أمنية مسجلة.',
                ], JSON_THROW_ON_ERROR),
                'required_documents' => json_encode([
                    'صورة البطاقة الشخصية',
                    'شهادة خلو سوابق سارية',
                    'مستند ملكية السلاح أو فاتورة الشراء',
                    'تقرير اللياقة الطبية والنفسية',
                    'صورة شخصية حديثة',
                ], JSON_THROW_ON_ERROR),
                'required_fields' => json_encode(['name', 'username', 'email', 'phone'], JSON_THROW_ON_ERROR),
                'minimum_age' => 21,
                'application_fields' => json_encode([
                    ['key' => 'full_name', 'label' => 'الاسم الرباعي الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'weapon_type', 'label' => 'نوع السلاح', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'weapon_caliber', 'label' => 'العيار', 'type' => 'text', 'required' => true, 'max_length' => 60],
                    ['key' => 'weapon_serial', 'label' => 'الرقم التسلسلي للسلاح', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'license_purpose', 'label' => 'مبرر الترخيص (حماية شخصية / صيد / حراسة)', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'residence_governorate', 'label' => 'محافظة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'residence_address', 'label' => 'عنوان السكن التفصيلي', 'type' => 'textarea', 'required' => true, 'max_length' => 500],
                ], JSON_THROW_ON_ERROR),
                'verification_rules' => json_encode([
                    'documents' => [
                        [
                            'code' => 'identity_copy',
                            'name' => 'صورة البطاقة الشخصية',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                        ],
                        [
                            'code' => 'clearance_certificate',
                            'name' => 'شهادة خلو سوابق سارية',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                        ],
                        [
                            'code' => 'weapon_ownership',
                            'name' => 'مستند ملكية السلاح أو فاتورة الشراء',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                        ],
                        [
                            'code' => 'medical_report',
                            'name' => 'تقرير اللياقة الطبية والنفسية',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                        ],
                        [
                            'code' => 'personal_photo',
                            'name' => 'صورة شخصية حديثة',
                            'kind' => 'photo',
                            'allowed_mime_types' => ['image/jpeg', 'image/png'],
                            'requires_review' => true,
                        ],
                    ],
                    'restriction_source' => 'manual',
                ], JSON_THROW_ON_ERROR),
                'issuance_rules' => json_encode([
                    'enabled' => true,
                    'source_reference' => 'الأمن العام — نظام تراخيص الأسلحة',
                    'expiry' => ['required' => true, 'validity_days' => 365],
                    'number_prefix' => 'SEC-ARM',
                    'include_year' => true,
                    'electronic_copy' => 'internal_html',
                    'citizen_download' => true,
                    'completion_stage' => 'issuance',
                    'delivery' => [
                        'methods' => ['pickup'],
                        'centers' => ['مقر الأمن العام — صنعاء', 'مركز الأمن العام — عدن', 'مركز الأمن العام — تعز'],
                    ],
                ], JSON_THROW_ON_ERROR),
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => 'الأمن العام — دليل تراخيص الأسلحة',
                'rules_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if (Schema::hasTable('service_review_permissions')) {
                $demoEmployee = DB::table('users')->where('email', 'employee@demo.com')->where('role', 'employee')->first();
                $demoAdmin = DB::table('users')->where('role', 'admin')->first();
                if ($demoEmployee) {
                    DB::table('service_review_permissions')->insertOrIgnore([
                        'user_id' => $demoEmployee->id,
                        'government_service_id' => $serviceId,
                        'can_review' => true,
                        'can_approve' => true,
                        'can_assign' => true,
                        'can_issue' => true,
                        'can_deliver' => true,
                        'can_verify' => true,
                        'can_activate' => false,
                        'granted_by' => $demoAdmin?->id ?? $demoEmployee->id,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        }

        if (! Schema::hasTable('firearm_licenses')) {
            Schema::create('firearm_licenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_document_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('citizen_service_request_id')->unique()->constrained()->restrictOnDelete();
                $table->string('license_number', 100)->unique();
                $table->text('verification_token');
                $table->string('verification_token_hash', 64)->unique();
                $table->longText('license_data');
                $table->string('pdf_path')->unique();
                $table->string('pdf_sha256', 64);
                $table->unsignedBigInteger('pdf_byte_size');
                $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
                $table->dateTime('issued_at');
                $table->dateTime('expires_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        // Retain issued firearm licenses and service history.
    }
};
