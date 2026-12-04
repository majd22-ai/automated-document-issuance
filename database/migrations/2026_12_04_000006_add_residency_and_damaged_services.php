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
                'code' => 'identity-damaged',
                'name' => 'إصدار بدل تالف للبطاقة الشخصية',
                'document_type' => 'identity',
                'operation' => 'issue',
                'description' => 'خدمة الأحوال المدنية لإصدار بطاقة شخصية بديلة في حال تلف البطاقة الحالية.',
                'conditions' => ['وجود بطاقة شخصية سابقة تعرضت للتلف.', 'إرفاق صورة البطاقة التالفة ومطابقة الهوية.'],
                'required_documents' => ['صورة البطاقة الشخصية التالفة', 'صورة شخصية حديثة'],
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الرباعي الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'national_id', 'label' => 'الرقم الوطني', 'type' => 'text', 'required' => true, 'max_length' => 50],
                    ['key' => 'damaged_card_number', 'label' => 'رقم البطاقة التالفة', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'damage_reason', 'label' => 'سبب التلف', 'type' => 'textarea', 'required' => true, 'max_length' => 500],
                    ['key' => 'city', 'label' => 'المدينة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 30],
                ],
                'fee' => '2500.00',
                'prefix' => 'ID-DMG',
            ],
            [
                'code' => 'residency-first-issue',
                'name' => 'إصدار هوية مقيم (تجريبية)',
                'document_type' => 'residency',
                'operation' => 'issue',
                'description' => 'خدمة شؤون المقيمين لإصدار هوية مقيم تجريبية وربطها ببيانات الجواز والتابع.',
                'conditions' => ['توافر بيانات جواز سفر ساري المفعول.', 'استيفاء الفحص والبيانات الأساسية للمقيم.'],
                'required_documents' => ['صورة جواز السفر', 'صورة شخصية حديثة'],
                'application_fields' => [
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'nationality', 'label' => 'الجنسية', 'type' => 'text', 'required' => true, 'max_length' => 100],
                    ['key' => 'birth_date', 'label' => 'تاريخ الميلاد', 'type' => 'date', 'required' => true],
                    ['key' => 'passport_number', 'label' => 'رقم الجواز', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'passport_expiry', 'label' => 'تاريخ انتهاء الجواز', 'type' => 'date', 'required' => true],
                    ['key' => 'sponsor_name', 'label' => 'اسم صاحب العمل / الكفيل التجريبي', 'type' => 'text', 'required' => false, 'max_length' => 150],
                    ['key' => 'city', 'label' => 'المدينة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 30],
                ],
                'fee' => '3000.00',
                'prefix' => 'RES',
            ],
            [
                'code' => 'residency-renewal',
                'name' => 'تجديد هوية مقيم (تجريبية)',
                'document_type' => 'residency',
                'operation' => 'issue',
                'description' => 'خدمة شؤون المقيمين لتجديد صلاحية هوية المقيم التجريبية إلكترونيًا.',
                'conditions' => ['وجود رقم إقامة تجريبية مسجل مسبقًا.', 'سريان جواز السفر وسداد الرسوم.'],
                'required_documents' => ['صورة الإقامة الحالية', 'صورة جواز السفر'],
                'application_fields' => [
                    ['key' => 'residency_number', 'label' => 'رقم الإقامة التجريبي', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'full_name', 'label' => 'الاسم الكامل', 'type' => 'text', 'required' => true, 'max_length' => 200],
                    ['key' => 'passport_number', 'label' => 'رقم الجواز', 'type' => 'text', 'required' => true, 'max_length' => 80],
                    ['key' => 'current_expiry', 'label' => 'تاريخ انتهاء الإقامة الحالي', 'type' => 'date', 'required' => true],
                    ['key' => 'city', 'label' => 'المدينة', 'type' => 'text', 'required' => true, 'max_length' => 120],
                    ['key' => 'phone', 'label' => 'رقم الجوال', 'type' => 'text', 'required' => true, 'max_length' => 30],
                ],
                'fee' => '3000.00',
                'prefix' => 'RES-RNW',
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
        if (Schema::hasTable('government_services')) {
            DB::table('government_services')->whereIn('code', [
                'identity-damaged',
                'residency-first-issue',
                'residency-renewal',
            ])->delete();
        }
    }
};
