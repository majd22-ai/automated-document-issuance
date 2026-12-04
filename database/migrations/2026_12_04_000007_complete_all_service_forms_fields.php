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

        $docRule = fn (string $code, string $name, bool $review = false): array => [
            'code' => $code,
            'name' => $name,
            'kind' => 'document',
            'allowed_mime_types' => ['image/jpeg', 'image/png', 'application/pdf'],
            'requires_review' => $review,
        ];

        $updates = [
            'passport-renewal' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل (مطابق للهوية)', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'previous_passport_number', 'label' => 'رقم جواز السفر الحالي', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'current_expiry', 'label' => 'تاريخ انتهاء الجواز الحالي', 'type' => 'date', 'required' => true],
                    ['key' => 'validity_years', 'label' => 'مدة الصلاحية المطلوبة', 'type' => 'select', 'required' => true, 'options' => ['5 سنوات', '10 سنوات']],
                    ['key' => 'issuing_branch', 'label' => 'فرع الجوازات المفضل', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'phone', 'label' => 'رقم الجوال للتواصل', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
                'required_documents' => ['صورة جواز السفر الحالي', 'صورة شخصية حديثة بخلفية بيضاء'],
                'verification_rules' => [
                    'restriction_source' => 'manual',
                    'documents' => [
                        $docRule('doc_1', 'صورة جواز السفر الحالي'),
                        $docRule('doc_2', 'صورة شخصية حديثة بخلفية بيضاء'),
                    ],
                ],
            ],
            'license-renewal' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'current_license_number', 'label' => 'رقم رخصة القيادة الحالية', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'license_class', 'label' => 'فئة الرخصة', 'type' => 'select', 'required' => true, 'options' => ['خصوصي', 'عمومي', 'نقل ثقيل', 'دراجة نارية']],
                    ['key' => 'current_expiry', 'label' => 'تاريخ انتهاء الرخصة الحالية', 'type' => 'date', 'required' => true],
                    ['key' => 'medical_check_reference', 'label' => 'رقم مرجع الفحص الطبي', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
                'required_documents' => ['صورة رخصة القيادة الحالية', 'تقرير الفحص الطبي المعتمد'],
                'verification_rules' => [
                    'restriction_source' => 'manual',
                    'documents' => [
                        $docRule('doc_1', 'صورة رخصة القيادة الحالية'),
                        $docRule('doc_2', 'تقرير الفحص الطبي المعتمد'),
                    ],
                ],
            ],
            'identity-damaged' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'damaged_card_number', 'label' => 'رقم البطاقة التالفة', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'damage_reason', 'label' => 'نوع وسبب التلف', 'type' => 'select', 'required' => true, 'options' => ['تلف مادي أو كسر', 'طمس البيانات أو الصورة', 'تلف الشريحة الذكية']],
                    ['key' => 'damage_date', 'label' => 'تاريخ وقوع التلف', 'type' => 'date', 'required' => true],
                    ['key' => 'city', 'label' => 'المدينة / المحافظة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
            ],
            'passport-lost-replacement' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'previous_passport_number', 'label' => 'رقم الجواز المفقود أو التالف', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'replacement_reason', 'label' => 'سبب البدل', 'type' => 'select', 'required' => true, 'options' => ['فقدان', 'تلف']],
                    ['key' => 'incident_date', 'label' => 'تاريخ الفقدان أو التلف', 'type' => 'date', 'required' => true],
                    ['key' => 'incident_place', 'label' => 'مكان الواقعة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'issuing_branch', 'label' => 'فرع الجوازات', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
            ],
            'license-lost-replacement' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'previous_license_number', 'label' => 'رقم الرخصة السابقة', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'license_class', 'label' => 'فئة الرخصة', 'type' => 'select', 'required' => true, 'options' => ['خصوصي', 'عمومي', 'نقل ثقيل', 'دراجة نارية']],
                    ['key' => 'replacement_reason', 'label' => 'سبب الإصدار', 'type' => 'select', 'required' => true, 'options' => ['فقدان', 'تلف']],
                    ['key' => 'incident_date', 'label' => 'تاريخ الواقعة', 'type' => 'date', 'required' => true],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
            ],
            'vehicle-registration-renewal' => [
                'application_fields' => [
                    ['key' => 'owner_national_id', 'label' => 'الرقم الوطني للمالك', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'plate_number', 'label' => 'رقم اللوحة', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'plate_type', 'label' => 'نوع اللوحة', 'type' => 'select', 'required' => true, 'options' => ['خصوصي', 'نقل', 'أجرة', 'دبلوماسي']],
                    ['key' => 'chassis_number', 'label' => 'رقم الهيكل (الشاصي)', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'vehicle_make_model', 'label' => 'نوع وطراز المركبة', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'vehicle_year', 'label' => 'سنة الصنع', 'type' => 'integer', 'required' => true],
                    ['key' => 'vehicle_color', 'label' => 'لون المركبة', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'insurance_policy_number', 'label' => 'رقم وثيقة التأمين السارية', 'type' => 'text', 'required' => true, 'max_length' => 60],
                ],
            ],
            'vehicle-ownership-transfer' => [
                'application_fields' => [
                    ['key' => 'plate_number', 'label' => 'رقم اللوحة', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'plate_type', 'label' => 'نوع اللوحة', 'type' => 'select', 'required' => true, 'options' => ['خصوصي', 'نقل', 'أجرة']],
                    ['key' => 'chassis_number', 'label' => 'رقم الهيكل (الشاصي)', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'seller_national_id', 'label' => 'الرقم الوطني للبائع', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'buyer_national_id', 'label' => 'الرقم الوطني للمشتري', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'sale_amount', 'label' => 'قيمة المبايعة المتفق عليها', 'type' => 'integer', 'required' => true],
                    ['key' => 'transfer_date', 'label' => 'تاريخ المبايعة', 'type' => 'date', 'required' => true],
                ],
            ],
            'traffic-violations-inquiry' => [
                'application_fields' => [
                    ['key' => 'owner_national_id', 'label' => 'الرقم الوطني للمالك أو السائق', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'plate_or_license', 'label' => 'رقم اللوحة أو رخصة القيادة', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'request_purpose', 'label' => 'نوع الطلب', 'type' => 'select', 'required' => true, 'options' => ['استعلام عن المخالفات', 'سداد مخالفة', 'تقديم اعتراض على مخالفة']],
                    ['key' => 'violation_number', 'label' => 'رقم المخالفة (إن وجد)', 'type' => 'text', 'required' => false, 'max_length' => 50],
                    ['key' => 'notes', 'label' => 'تفاصيل أو مبررات الاعتراض', 'type' => 'textarea', 'required' => false, 'max_length' => 500],
                ],
            ],
            'residency-first-issue' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل للمقيم', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'nationality', 'label' => 'الجنسية', 'type' => 'text', 'required' => true, 'max_length' => 60],
                    ['key' => 'gender', 'label' => 'الجنس', 'type' => 'select', 'required' => true, 'options' => ['ذكر', 'أنثى']],
                    ['key' => 'birth_date', 'label' => 'تاريخ الميلاد', 'type' => 'date', 'required' => true],
                    ['key' => 'passport_number', 'label' => 'رقم جواز السفر', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'passport_expiry', 'label' => 'تاريخ انتهاء جواز السفر', 'type' => 'date', 'required' => true],
                    ['key' => 'sponsor_name', 'label' => 'اسم الكفيل / جهة العمل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'sponsor_id', 'label' => 'رقم هوية الكفيل / المنشأة', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'city', 'label' => 'مدينة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
            ],
            'residency-renewal' => [
                'application_fields' => [
                    ['key' => 'residency_number', 'label' => 'رقم هوية المقيم الحالية', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'full_name', 'label' => 'الاسم الكامل للمقيم', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'passport_number', 'label' => 'رقم جواز السفر', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'current_expiry', 'label' => 'تاريخ انتهاء الإقامة الحالية', 'type' => 'date', 'required' => true],
                    ['key' => 'renewal_years', 'label' => 'مدة التجديد المطلوبة', 'type' => 'select', 'required' => true, 'options' => ['سنة واحدة', 'سنتان']],
                    ['key' => 'sponsor_name', 'label' => 'اسم الكفيل / جهة العمل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'city', 'label' => 'مدينة الإقامة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 25],
                ],
            ],
            'death-certificate-first-issue' => [
                'application_fields' => [
                    ['key' => 'deceased_name', 'label' => 'الاسم الكامل للمتوفى', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'deceased_national_id', 'label' => 'الرقم الوطني للمتوفى', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'death_date', 'label' => 'تاريخ الوفاة', 'type' => 'date', 'required' => true],
                    ['key' => 'death_place', 'label' => 'مكان الوفاة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'death_cause', 'label' => 'سبب الوفاة (حسب التبليغ الطبي)', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'reporter_name', 'label' => 'اسم المبلغ', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'reporter_relation', 'label' => 'صلة قرابة المبلغ بالمتوفى', 'type' => 'select', 'required' => true, 'options' => ['أب', 'أم', 'ابن', 'ابنة', 'زوج/زوجة', 'أخ/أخت', 'قريب آخر']],
                ],
            ],
            'civil-record-correction' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل لمقدم الطلب', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'record_number', 'label' => 'رقم القيد المدني', 'type' => 'text', 'required' => true, 'max_length' => 40],
                    ['key' => 'field_to_correct', 'label' => 'الحقل المطلوب تصحيحه', 'type' => 'select', 'required' => true, 'options' => ['الاسم الرباعي', 'تاريخ الميلاد', 'مكان الميلاد', 'الحالة الاجتماعية', 'اسم الأم/الأب']],
                    ['key' => 'current_value', 'label' => 'القيمة المسجلة حاليًا', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'requested_value', 'label' => 'القيمة الصحيحة المطلوبة', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'correction_reason', 'label' => 'سبب ومبررات التصحيح', 'type' => 'textarea', 'required' => true, 'max_length' => 600],
                ],
            ],
            'family-record-issuance' => [
                'application_fields' => [
                    ['key' => 'head_full_name', 'label' => 'اسم رب الأسرة الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'head_national_id', 'label' => 'الرقم الوطني لرب الأسرة', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'marital_status', 'label' => 'الحالة الاجتماعية', 'type' => 'select', 'required' => true, 'options' => ['متزوج', 'أرمل', 'مطلق']],
                    ['key' => 'members_count', 'label' => 'عدد أفراد الأسرة', 'type' => 'integer', 'required' => true],
                    ['key' => 'residence_governorate', 'label' => 'المحافظة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'residence_address', 'label' => 'عنوان السكن التفصيلي', 'type' => 'text', 'required' => true, 'max_length' => 200],
                ],
            ],
            'criminal-clearance-first-issue' => [
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 30],
                    ['key' => 'purpose', 'label' => 'الغرض من الشهادة', 'type' => 'select', 'required' => true, 'options' => ['توظيف حكومي أو خاص', 'سفر وإقامة', 'تراخيص مهنية', 'أغراض أخرى']],
                    ['key' => 'requesting_entity', 'label' => 'الجهة الطالبة للشهادة', 'type' => 'text', 'required' => true, 'max_length' => 150],
                    ['key' => 'residence_governorate', 'label' => 'المحافظة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'residence_address', 'label' => 'عنوان السكن الحالي', 'type' => 'text', 'required' => true, 'max_length' => 200],
                ],
            ],
        ];

        foreach ($updates as $code => $data) {
            $payload = [
                'application_fields' => json_encode($data['application_fields'], JSON_UNESCAPED_UNICODE),
                'updated_at' => now(),
            ];
            if (isset($data['required_documents'])) {
                $payload['required_documents'] = json_encode($data['required_documents'], JSON_UNESCAPED_UNICODE);
            }
            if (isset($data['verification_rules'])) {
                $payload['verification_rules'] = json_encode($data['verification_rules'], JSON_UNESCAPED_UNICODE);
            }
            DB::table('government_services')->where('code', $code)->update($payload);
        }
    }

    public function down(): void
    {
        // Non-destructive enrichment migration
    }
};
