<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('departments') && ! DB::table('departments')->where('name', 'الأمن العام')->exists()) {
            DB::table('departments')->insert([
                'name' => 'الأمن العام',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if (Schema::hasTable('government_services') && ! DB::table('government_services')->where('code', 'criminal-clearance-first-issue')->exists()) {
            $serviceId = DB::table('government_services')->insertGetId([
                'code' => 'criminal-clearance-first-issue',
                'name' => 'إصدار شهادة خلو سوابق',
                'document_type' => 'criminal_clearance',
                'operation' => 'issue',
                'description' => 'خدمة الأمن العام لإصدار شهادة خلو سوابق (صحيفة الحالة الجنائية) إلكترونيًا بعد مراجعة الهوية والتحقق الأمني.',
                'conditions' => json_encode([
                    'وجود حساب مواطن مفعّل وموثق الهوية.',
                    'إرفاق صورة واضحة للبطاقة الشخصية أو جواز السفر وصورة شخصية حديثة.',
                    'عدم وجود موانع أو قيود أمنية مسجلة تمنع الإصدار.',
                ], JSON_THROW_ON_ERROR),
                'required_documents' => json_encode([
                    'صورة البطاقة الشخصية أو جواز السفر',
                    'صورة شخصية حديثة',
                ], JSON_THROW_ON_ERROR),
                'required_fields' => json_encode(['name', 'username', 'email', 'phone'], JSON_THROW_ON_ERROR),
                'application_fields' => json_encode([
                    ['key' => 'full_name', 'label' => 'الاسم الرباعي الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'purpose', 'label' => 'الغرض من الشهادة (توظيف / سفر / دراسة / أخرى)', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'requesting_entity', 'label' => 'الجهة الطالبة للشهادة (اختياري)', 'type' => 'text', 'required' => false, 'max_length' => 200],
                    ['key' => 'residence_governorate', 'label' => 'محافظة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'residence_address', 'label' => 'عنوان السكن التفصيلي', 'type' => 'textarea', 'required' => true, 'max_length' => 500],
                ], JSON_THROW_ON_ERROR),
                'verification_rules' => json_encode([
                    'documents' => [
                        [
                            'code' => 'identity_copy',
                            'name' => 'صورة البطاقة الشخصية أو جواز السفر',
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
                    'source_reference' => 'الأمن العام — نموذج إصدار شهادة خلو سوابق',
                    'expiry' => ['required' => true, 'validity_days' => 90],
                    'number_prefix' => 'SEC-CLR',
                    'include_year' => true,
                    'electronic_copy' => 'internal_html',
                    'citizen_download' => true,
                    'completion_stage' => 'issuance',
                    'delivery' => [
                        'methods' => ['pickup', 'address'],
                        'centers' => ['مقر الأمن العام — صنعاء', 'مركز الأمن العام — عدن', 'مركز الأمن العام — تعز'],
                    ],
                ], JSON_THROW_ON_ERROR),
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => 'الأمن العام — دليل الخدمات الأمنية',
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

        if (! Schema::hasTable('criminal_clearances')) {
            Schema::create('criminal_clearances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_document_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('citizen_service_request_id')->unique()->constrained()->restrictOnDelete();
                $table->string('certificate_number', 100)->unique();
                $table->text('verification_token');
                $table->string('verification_token_hash', 64)->unique();
                $table->longText('certificate_data');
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
        // Retain issued certificates, requests, and department records.
    }
};
