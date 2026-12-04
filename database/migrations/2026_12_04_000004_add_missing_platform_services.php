<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('government_services')) {
            return;
        }

        $now = now();
        $defaultIssuance = static fn (string $prefix): string => json_encode([
            'enabled' => true,
            'source_reference' => 'اللائحة التنظيمية للمنصة الوطنية الموحدة',
            'number_prefix' => $prefix,
            'include_year' => true,
            'expiry' => ['required' => true, 'validity_days' => 1825],
            'electronic_copy' => 'internal_html',
            'citizen_download' => true,
            'completion_stage' => 'delivery',
            'delivery' => [
                'methods' => ['pickup'],
                'centers' => ['المركز الرئيسي الموحد - صنعاء'],
            ],
        ], JSON_THROW_ON_ERROR);

        $services = [
            [
                'code' => 'death-certificate-first-issue',
                'name' => 'إصدار شهادة وفاة',
                'document_type' => 'death_certificate',
                'operation' => 'issue',
                'description' => 'خدمة الأحوال المدنية لإصدار شهادة وفاة رسمية بعد التحقق من البلاغ الطبي وبيانات السجل المدني.',
                'conditions' => ['وجود بلاغ وفاة طبي معتمد من مستشفى أو جهة صحية.', 'تطابق بيانات المتوفى والمبلّغ مع السجل المدني.'],
                'required_documents' => ['تقرير أو شهادة الوفاة الطبية', 'صورة هوية المبلّغ'],
                'application_fields' => [
                    ['key' => 'deceased_name', 'label' => 'الاسم الرباعي للمتوفى', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'deceased_national_id', 'label' => 'الرقم الوطني للمتوفى', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'death_date', 'label' => 'تاريخ الوفاة', 'type' => 'date', 'required' => true],
                    ['key' => 'death_place', 'label' => 'مكان الوفاة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'reporter_relation', 'label' => 'صلة قرابة المبلّغ', 'type' => 'text', 'required' => true, 'max_length' => 100],
                ],
                'fee' => '1000.00',
                'prefix' => 'DTH',
            ],
            [
                'code' => 'civil-record-correction',
                'name' => 'تصحيح قيد أو بيانات السجل المدني',
                'document_type' => 'civil_correction',
                'operation' => 'issue',
                'description' => 'خدمة الأحوال المدنية لتقديم طلب تصحيح أو تعديل خطأ مادي أو إملائي في السجل المدني أو الأسرة.',
                'conditions' => ['تقديم الوثائق المؤيدة للتصحيح.', 'مطابقة الطلب لدى لجنة التصحيح المختصة.'],
                'required_documents' => ['الوثيقة المراد تصحيحها', 'مستند مؤيد للتصحيح أو حكم محكمة'],
                'application_fields' => [
                    ['key' => 'record_number', 'label' => 'رقم القيد أو الوثيقة', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'field_to_correct', 'label' => 'البيان المطلوب تصحيحه', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'current_value', 'label' => 'القيمة المسجلة حاليًا', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'requested_value', 'label' => 'القيمة الصحيحة المطلوبة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'correction_reason', 'label' => 'مبرر التصحيح', 'type' => 'textarea', 'required' => true, 'max_length' => 500],
                ],
                'fee' => '1500.00',
                'prefix' => 'COR',
            ],
            [
                'code' => 'family-record-issuance',
                'name' => 'إصدار قيد عائلي',
                'document_type' => 'family_record',
                'operation' => 'issue',
                'description' => 'خدمة الأحوال المدنية لاستخراج سجل وبيان القيد العائلي الموحد للأسرة.',
                'conditions' => ['توثيق هوية رب الأسرة.', 'ارتباط أفراد الأسرة في السجل المدني.'],
                'required_documents' => ['صورة البطاقة الشخصية لرب الأسرة', 'وثيقة الزواج أو شهادات الميلاد'],
                'application_fields' => [
                    ['key' => 'head_full_name', 'label' => 'الاسم الكامل لرب الأسرة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'head_national_id', 'label' => 'الرقم الوطني لرب الأسرة', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'members_count', 'label' => 'عدد أفراد الأسرة', 'type' => 'integer', 'required' => true],
                    ['key' => 'residence_governorate', 'label' => 'محافظة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                ],
                'fee' => '1500.00',
                'prefix' => 'FAM',
            ],
            [
                'code' => 'passport-lost-replacement',
                'name' => 'بدل فاقد أو تالف جواز سفر',
                'document_type' => 'passport',
                'operation' => 'issue',
                'description' => 'خدمة مصلحة الهجرة والجوازات لإصدار جواز سفر بديل في حال الفقدان أو التلف بعد تقديم البلاغ الرسمي.',
                'conditions' => ['تقديم بلاغ فقدان أو إرفاق الجواز التالف.', 'خلو السجل من موانع السفر.'],
                'required_documents' => ['صورة البطاقة الشخصية', 'محضر بلاغ فقدان أو صورة الجواز التالف', 'صور شخصية حديثة'],
                'application_fields' => [
                    ['key' => 'previous_passport_number', 'label' => 'رقم الجواز السابق (إن وجد)', 'type' => 'text', 'required' => false, 'max_length' => 80],
                    ['key' => 'replacement_reason', 'label' => 'سبب الاستبدال (فقدان / تلف)', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'incident_place', 'label' => 'مكان وتاريخ الواقعة', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'issuing_branch', 'label' => 'فرع مصلحة الجوازات المطلوب', 'type' => 'text', 'required' => true, 'max_length' => 150],
                ],
                'fee' => '5000.00',
                'prefix' => 'PP-REP',
            ],
            [
                'code' => 'license-lost-replacement',
                'name' => 'بدل فاقد أو تالف رخصة قيادة',
                'document_type' => 'driving_license',
                'operation' => 'issue',
                'description' => 'خدمة الإدارة العامة للمرور لإصدار رخصة قيادة بديلة في حال الفقدان أو التلف.',
                'conditions' => ['وجود رخصة قيادة مسجلة مسبقًا.', 'عدم وجود إيقاف أو حجز على الرخصة.'],
                'required_documents' => ['صورة البطاقة الشخصية', 'محضر فقدان أو صورة الرخصة التالفة'],
                'application_fields' => [
                    ['key' => 'previous_license_number', 'label' => 'رقم رخصة القيادة السابقة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'license_class', 'label' => 'فئة الرخصة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'replacement_reason', 'label' => 'السبب (فقدان / تلف)', 'type' => 'text', 'required' => true, 'max_length' => 120],
                ],
                'fee' => '3000.00',
                'prefix' => 'DL-REP',
            ],
            [
                'code' => 'vehicle-registration-renewal',
                'name' => 'إصدار وتجديد استمارة مركبة',
                'document_type' => 'vehicle_registration',
                'operation' => 'issue',
                'description' => 'خدمة الإدارة العامة للمرور لإصدار أو تجديد رخصة تسيير المركبة (الاستمارة) إلكترونيًا.',
                'conditions' => ['سلامة الفحص الفني للمركبة.', 'سداد الرسوم والمخالفات المرورية المستحقة.'],
                'required_documents' => ['الاستمارة السابقة أو البيان الجمركي', 'وثيقة الفحص الفني للمركبة', 'صورة البطاقة الشخصية للمالك'],
                'application_fields' => [
                    ['key' => 'plate_number', 'label' => 'رقم اللوحة', 'type' => 'text', 'required' => true, 'max_length' => 60],
                    ['key' => 'chassis_number', 'label' => 'رقم الهيكل (القعيدة)', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'vehicle_make_model', 'label' => 'نوع المركبة وموديلها', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'vehicle_color', 'label' => 'لون المركبة', 'type' => 'text', 'required' => true, 'max_length' => 60],
                ],
                'fee' => '4000.00',
                'prefix' => 'VREG',
            ],
            [
                'code' => 'vehicle-ownership-transfer',
                'name' => 'نقل ملكية مركبة',
                'document_type' => 'vehicle_transfer',
                'operation' => 'issue',
                'description' => 'خدمة الإدارة العامة للمرور لتوثيق المبايعة ونقل ملكية المركبة بين البائع والمشتري.',
                'conditions' => ['توثيق هوية البائع والمشتري.', 'خلو المركبة من القيود والمخالفات والرهن.'],
                'required_documents' => ['استمارة المركبة الأصلية', 'عقد المبايعة الموثق', 'صور الهوية للبائع والمشتري'],
                'application_fields' => [
                    ['key' => 'plate_number', 'label' => 'رقم لوحة المركبة', 'type' => 'text', 'required' => true, 'max_length' => 60],
                    ['key' => 'chassis_number', 'label' => 'رقم الهيكل', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'seller_national_id', 'label' => 'الرقم الوطني للبائع', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'buyer_national_id', 'label' => 'الرقم الوطني للمشتري', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'sale_amount', 'label' => 'قيمة المبايعة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                ],
                'fee' => '5000.00',
                'prefix' => 'VTRN',
            ],
            [
                'code' => 'traffic-violations-inquiry',
                'name' => 'الاستعلام وسداد المخالفات المرورية',
                'document_type' => 'traffic_violation',
                'operation' => 'issue',
                'description' => 'خدمة الإدارة العامة للمرور للاستعلام عن المخالفات المرورية المسجلة وسدادها واستخراج براءة ذمة مرورية.',
                'conditions' => ['تحديد رقم اللوحة أو رخصة القيادة.', 'سداد قيمة المخالفات والرسوم لإصدار إشعار براءة الذمة.'],
                'required_documents' => ['صورة رخصة القيادة أو استمارة المركبة'],
                'application_fields' => [
                    ['key' => 'plate_or_license', 'label' => 'رقم اللوحة أو رخصة القيادة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'owner_national_id', 'label' => 'الرقم الوطني للمالك', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'request_purpose', 'label' => 'الغرض (سداد / براءة ذمة مرورية)', 'type' => 'text', 'required' => true, 'max_length' => 150],
                ],
                'fee' => '500.00',
                'prefix' => 'TVIO',
            ],
        ];

        foreach ($services as $item) {
            if (DB::table('government_services')->where('code', $item['code'])->exists()) {
                continue;
            }
            DB::table('government_services')->insert([
                'code' => $item['code'],
                'name' => $item['name'],
                'document_type' => $item['document_type'],
                'operation' => $item['operation'],
                'description' => $item['description'],
                'conditions' => json_encode($item['conditions'], JSON_THROW_ON_ERROR),
                'required_documents' => json_encode($item['required_documents'], JSON_THROW_ON_ERROR),
                'required_fields' => json_encode(['name', 'username', 'email', 'phone'], JSON_THROW_ON_ERROR),
                'application_fields' => json_encode($item['application_fields'], JSON_THROW_ON_ERROR),
                'verification_rules' => json_encode(['restriction_source' => 'manual'], JSON_THROW_ON_ERROR),
                'workflow_rules' => json_encode(['payment' => ['required' => true, 'stage' => 'processing']], JSON_THROW_ON_ERROR),
                'issuance_rules' => $defaultIssuance($item['prefix']),
                'fee' => $item['fee'],
                'currency' => 'ريال يمني',
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => 'اللائحة التنظيمية للمنصة الوطنية الموحدة',
                'rules_version' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('government_services')) {
            return;
        }
        DB::table('government_services')->whereIn('code', [
            'death-certificate-first-issue',
            'civil-record-correction',
            'family-record-issuance',
            'passport-lost-replacement',
            'license-lost-replacement',
            'vehicle-registration-renewal',
            'vehicle-ownership-transfer',
            'traffic-violations-inquiry',
        ])->delete();
    }
};
