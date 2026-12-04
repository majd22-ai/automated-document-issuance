<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $demoEmployee = Schema::hasTable('users')
            ? DB::table('users')->where('email', 'employee@demo.com')->where('role', 'employee')->first()
            : null;
        $demoAdmin = Schema::hasTable('users')
            ? DB::table('users')->where('role', 'admin')->first()
            : null;

        if (Schema::hasTable('government_services') && ! DB::table('government_services')->where('code', 'airgun-license-loss-damage')->exists()) {
            $airgunId = DB::table('government_services')->insertGetId([
                'code' => 'airgun-license-loss-damage',
                'name' => 'الإبلاغ عن فقدان أو تلف رخصة سلاح هوائي',
                'document_type' => 'airgun_loss_report',
                'operation' => 'issue',
                'description' => 'خدمة الأمن العام لتقديم بلاغ إلكتروني عن فقدان أو تلف رخصة سلاح هوائي وإصدار محضر/وثيقة بلاغ معتمدة.',
                'conditions' => json_encode([
                    'وجود حساب مواطن مفعّل وموثق الهوية.',
                    'ألا يقل عمر المتقدم عن 18 عامًا.',
                    'تحديد رقم الرخصة السابقة وبيانات السلاح الهوائي وتاريخ الواقعة.',
                    'إرفاق صورة الهوية وصورة الرخصة التالفة أو إقرار الفقدان.',
                ], JSON_THROW_ON_ERROR),
                'required_documents' => json_encode([
                    'صورة البطاقة الشخصية',
                    'صورة الرخصة التالفة أو إقرار الفقدان',
                ], JSON_THROW_ON_ERROR),
                'required_fields' => json_encode(['name', 'username', 'email', 'phone'], JSON_THROW_ON_ERROR),
                'minimum_age' => 18,
                'application_fields' => json_encode([
                    ['key' => 'full_name', 'label' => 'الاسم الرباعي الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'report_type', 'label' => 'نوع البلاغ (فقدان رخصة / تلف رخصة)', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'previous_license_number', 'label' => 'رقم رخصة السلاح الهوائي السابقة', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'airgun_type', 'label' => 'نوع السلاح الهوائي وعياره', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'incident_date', 'label' => 'تاريخ الفقدان أو التلف', 'type' => 'date', 'required' => true],
                    ['key' => 'incident_location', 'label' => 'مكان الفقدان أو سبب التلف', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'incident_details', 'label' => 'تفاصيل البلاغ', 'type' => 'textarea', 'required' => true, 'max_length' => 1000],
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
                            'code' => 'damaged_license_or_declaration',
                            'name' => 'صورة الرخصة التالفة أو إقرار الفقدان',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                        ],
                    ],
                    'restriction_source' => 'manual',
                ], JSON_THROW_ON_ERROR),
                'issuance_rules' => json_encode([
                    'enabled' => true,
                    'source_reference' => 'الأمن العام — نظام بلاغات فقدان وتلف رخص الأسلحة الهوائية',
                    'expiry' => ['required' => true, 'validity_days' => 180],
                    'number_prefix' => 'SEC-AIR',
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
                'source_reference' => 'الأمن العام — دليل بلاغات الرخص الهوائية',
                'rules_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($demoEmployee && Schema::hasTable('service_review_permissions')) {
                DB::table('service_review_permissions')->insertOrIgnore([
                    'user_id' => $demoEmployee->id,
                    'government_service_id' => $airgunId,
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

        if (Schema::hasTable('government_services') && ! DB::table('government_services')->where('code', 'security-statement-request')->exists()) {
            $statementId = DB::table('government_services')->insertGetId([
                'code' => 'security-statement-request',
                'name' => 'طلب إفادة أمنية',
                'document_type' => 'security_statement',
                'operation' => 'issue',
                'description' => 'خدمة الأمن العام لتقديم طلبات الإفادة الأمنية الموجهة للجهات الرسمية أو الخاصة وإصدارها إلكترونيًا.',
                'conditions' => json_encode([
                    'وجود حساب مواطن مفعّل وموثق الهوية.',
                    'توضيح موضوع الإفادة والجهة الموجهة إليها.',
                    'إرفاق صورة الهوية أو جواز السفر (وخطاب الجهة الطالبة إن وجد).',
                ], JSON_THROW_ON_ERROR),
                'required_documents' => json_encode([
                    'صورة البطاقة الشخصية أو جواز السفر',
                ], JSON_THROW_ON_ERROR),
                'required_fields' => json_encode(['name', 'username', 'email', 'phone'], JSON_THROW_ON_ERROR),
                'application_fields' => json_encode([
                    ['key' => 'full_name', 'label' => 'الاسم الرباعي الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'statement_subject', 'label' => 'موضوع الإفادة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'directed_to', 'label' => 'الجهة الموجهة إليها الإفادة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'residence_governorate', 'label' => 'محافظة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'statement_purpose', 'label' => 'تفاصيل والغرض من الإفادة', 'type' => 'textarea', 'required' => true, 'max_length' => 1000],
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
                            'code' => 'supporting_letter',
                            'name' => 'خطاب الجهة الطالبة أو المرفق الداعم',
                            'kind' => 'document',
                            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
                            'requires_review' => true,
                            'optional' => true,
                        ],
                    ],
                    'restriction_source' => 'manual',
                ], JSON_THROW_ON_ERROR),
                'issuance_rules' => json_encode([
                    'enabled' => true,
                    'source_reference' => 'الأمن العام — نظام طلبات الإفادة الأمنية',
                    'expiry' => ['required' => true, 'validity_days' => 60],
                    'number_prefix' => 'SEC-STMT',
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
                'source_reference' => 'الأمن العام — دليل طلبات الإفادة',
                'rules_version' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($demoEmployee && Schema::hasTable('service_review_permissions')) {
                DB::table('service_review_permissions')->insertOrIgnore([
                    'user_id' => $demoEmployee->id,
                    'government_service_id' => $statementId,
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

        if (! Schema::hasTable('airgun_loss_reports')) {
            Schema::create('airgun_loss_reports', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_document_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('citizen_service_request_id')->unique()->constrained()->restrictOnDelete();
                $table->string('report_number', 100)->unique();
                $table->text('verification_token');
                $table->string('verification_token_hash', 64)->unique();
                $table->longText('report_data');
                $table->string('pdf_path')->unique();
                $table->string('pdf_sha256', 64);
                $table->unsignedBigInteger('pdf_byte_size');
                $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
                $table->dateTime('issued_at');
                $table->dateTime('expires_at');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('security_statements')) {
            Schema::create('security_statements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('citizen_document_id')->unique()->constrained()->restrictOnDelete();
                $table->foreignId('citizen_service_request_id')->unique()->constrained()->restrictOnDelete();
                $table->string('statement_number', 100)->unique();
                $table->text('verification_token');
                $table->string('verification_token_hash', 64)->unique();
                $table->longText('statement_data');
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
        // Retain issued reports, statements, and service history.
    }
};
