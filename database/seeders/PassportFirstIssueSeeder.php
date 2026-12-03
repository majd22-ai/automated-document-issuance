<?php

namespace Database\Seeders;

use App\Models\GovernmentService;
use App\Models\PassportFeeSetting;
use App\Models\PassportOffice;
use App\Models\PassportOfficeSchedule;
use App\Models\ResidenceGovernorate;
use Illuminate\Database\Seeder;

class PassportFirstIssueSeeder extends Seeder
{
    public function run(): void
    {
        $governorates = ResidenceGovernorate::all()->keyBy('name');

        if ($governorates->isEmpty()) {
            return;
        }

        $officePlan = [
            'أمانة العاصمة' => [
                ['code' => 'PASS-OFF-SA-01', 'name' => 'مكتب جوازات أمانة العاصمة - المجمع المركزي (تجريبي)', 'address' => 'شارع الستين - أمانة العاصمة (بيانات محاكاة)', 'phone' => '01-000101'],
                ['code' => 'PASS-OFF-SA-02', 'name' => 'مكتب جوازات أمانة العاصمة - فرع التحرير (تجريبي)', 'address' => 'ميدان التحرير - أمانة العاصمة (بيانات محاكاة)', 'phone' => '01-000102'],
                ['code' => 'PASS-OFF-SA-03', 'name' => 'مكتب جوازات أمانة العاصمة - فرع حدة (تجريبي)', 'address' => 'منطقة حدة - أمانة العاصمة (بيانات محاكاة)', 'phone' => '01-000103'],
            ],
            'صنعاء' => [
                ['code' => 'PASS-OFF-SN-01', 'name' => 'مكتب جوازات محافظة صنعاء - المركز الرئيسي (تجريبي)', 'address' => 'محيط صنعاء - القطاع الشمالي (بيانات محاكاة)', 'phone' => '01-000201'],
                ['code' => 'PASS-OFF-SN-02', 'name' => 'مكتب جوازات محافظة صنعاء - فرع سنحان (تجريبي)', 'address' => 'مديرية سنحان - محافظة صنعاء (بيانات محاكاة)', 'phone' => '01-000202'],
            ],
            'عدن' => [
                ['code' => 'PASS-OFF-AD-01', 'name' => 'مكتب جوازات عدن - خور مكسر (تجريبي)', 'address' => 'خور مكسر - محافظة عدن (بيانات محاكاة)', 'phone' => '02-000101'],
                ['code' => 'PASS-OFF-AD-02', 'name' => 'مكتب جوازات عدن - المنصورة (تجريبي)', 'address' => 'المنصورة - محافظة عدن (بيانات محاكاة)', 'phone' => '02-000102'],
                ['code' => 'PASS-OFF-AD-03', 'name' => 'مكتب جوازات عدن - كريتر (تجريبي)', 'address' => 'كريتر - محافظة عدن (بيانات محاكاة)', 'phone' => '02-000103'],
            ],
            'تعز' => [
                ['code' => 'PASS-OFF-TZ-01', 'name' => 'مكتب جوازات تعز - المركز الرئيسي (تجريبي)', 'address' => 'المدينة - محافظة تعز (بيانات محاكاة)', 'phone' => '04-000101'],
                ['code' => 'PASS-OFF-TZ-02', 'name' => 'مكتب جوازات تعز - التربة (تجريبي)', 'address' => 'التربة - محافظة تعز (بيانات محاكاة)', 'phone' => '04-000102'],
            ],
            'إب' => [
                ['code' => 'PASS-OFF-IB-01', 'name' => 'مكتب جوازات إب - المركز الرئيسي (تجريبي)', 'address' => 'شارع تعز - محافظة إب (بيانات محاكاة)', 'phone' => '04-000201'],
                ['code' => 'PASS-OFF-IB-02', 'name' => 'مكتب جوازات إب - فرع يريم (تجريبي)', 'address' => 'يريم - محافظة إب (بيانات محاكاة)', 'phone' => '04-000202'],
            ],
            'الحديدة' => [
                ['code' => 'PASS-OFF-HD-01', 'name' => 'مكتب جوازات الحديدة - المركز الرئيسي (تجريبي)', 'address' => 'الميناء - محافظة الحديدة (بيانات محاكاة)', 'phone' => '03-000101'],
                ['code' => 'PASS-OFF-HD-02', 'name' => 'مكتب جوازات الحديدة - باجل (تجريبي)', 'address' => 'باجل - محافظة الحديدة (بيانات محاكاة)', 'phone' => '03-000102'],
            ],
            'حضرموت' => [
                ['code' => 'PASS-OFF-HM-01', 'name' => 'مكتب جوازات حضرموت - المكلا (تجريبي)', 'address' => 'المكلا - محافظة حضرموت (بيانات محاكاة)', 'phone' => '05-000101'],
                ['code' => 'PASS-OFF-HM-02', 'name' => 'مكتب جوازات حضرموت - سيئون (تجريبي)', 'address' => 'سيئون - محافظة حضرموت (بيانات محاكاة)', 'phone' => '05-000102'],
                ['code' => 'PASS-OFF-HM-03', 'name' => 'مكتب جوازات حضرموت - الشحر (تجريبي)', 'address' => 'الشحر - محافظة حضرموت (بيانات محاكاة)', 'phone' => '05-000103'],
            ],
            'مأرب' => [
                ['code' => 'PASS-OFF-MR-01', 'name' => 'مكتب جوازات مأرب - المجمع الحكومي (تجريبي)', 'address' => 'مدينة مأرب (بيانات محاكاة)', 'phone' => '06-000101'],
            ],
            'ذمار' => [
                ['code' => 'PASS-OFF-DH-01', 'name' => 'مكتب جوازات ذمار - المركز الرئيسي (تجريبي)', 'address' => 'مدينة ذمار (بيانات محاكاة)', 'phone' => '06-000201'],
            ],
            'شبوة' => [
                ['code' => 'PASS-OFF-SH-01', 'name' => 'مكتب جوازات شبوة - عتق (تجريبي)', 'address' => 'عتق - محافظة شبوة (بيانات محاكاة)', 'phone' => '05-000201'],
            ],
        ];

        foreach ($governorates as $govName => $gov) {
            $entries = $officePlan[$govName] ?? [
                [
                    'code' => 'PASS-OFF-' . strtoupper($gov->code ?? ('G' . $gov->id)) . '-01',
                    'name' => "مكتب جوازات {$govName} - المركز الرئيسي (تجريبي)",
                    'address' => "مركز محافظة {$govName} (بيانات محاكاة)",
                    'phone' => '01-900' . str_pad((string) $gov->id, 3, '0', STR_PAD_LEFT),
                ],
            ];

            foreach ($entries as $entry) {
                PassportOffice::updateOrCreate(
                    ['code' => $entry['code']],
                    [
                        'name' => $entry['name'],
                        'governorate_id' => $gov->id,
                        'address' => $entry['address'],
                        'phone' => $entry['phone'],
                        'is_active' => true,
                        'accepts_new_issuance' => true,
                        'is_demo' => true,
                    ]
                );
            }
        }

        if (! PassportFeeSetting::where('is_active', true)->exists()) {
            PassportFeeSetting::create([
                'amount' => 15000.00,
                'currency' => 'ريال يمني',
                'effective_from' => today()->toDateString(),
                'is_active' => true,
                'notes' => 'رسوم تجريبية افتراضية لمحاكاة خدمة إصدار جواز السفر لأول مرة (أكاديمية غير رسمية)',
            ]);
        }

        $activeFee = PassportFeeSetting::activeFee();

        $service = GovernmentService::where('code', 'passport-first-issue')->first();
        if ($service) {
            $service->forceFill([
                'name' => 'إصدار جواز سفر لأول مرة',
                'description' => 'خدمة محاكاة تعليمية لإصدار جواز سفر يمني لأول مرة للبالغين وللقاصرين عبر ولي الأمر، مرتبطة بالسجل المدني المحاكى ونظام المواعيد وبوابة الدفع.',
                'conditions' => [
                    'أن يكون صاحب الجواز يمني الجنسية ومقيداً في السجل المدني المحاكى.',
                    'للبالغين: وجود بطاقة شخصية سارية ومطابقة لحساب المواطن.',
                    'للقاصرين: تقديم الطلب عبر ولي الأمر مع التحقق من هويته وشهادة ميلاد القاصر أو إثبات الولاية.',
                    'عدم وجود جواز سفر سارٍ سابق أو طلب إصدار مفتوح لنفس الشخص.',
                    'اختيار مكتب جوازات فعّال وسداد الرسوم وتثبيت موعد الحضور.',
                ],
                'required_documents' => [
                    'صورة شخصية حديثة مطابقة للمواصفات.',
                    'صورة البطاقة الشخصية من الأمام والخلف (للبالغ أو للقاصر إن وُجدت).',
                    'صورة شهادة الميلاد ومستند إثبات الولاية عند تقديم طلب لقاصر.',
                    'بطاقة ولي الأمر ومستندات داعمة إضافية عند الحاجة.',
                ],
                'required_fields' => ['name', 'phone'],
                'fee' => $activeFee?->amount ?? 15000.00,
                'currency' => $activeFee?->currency ?? 'ريال يمني',
                'estimated_duration' => 'من 3 إلى 7 أيام عمل (محاكاة)',
                'is_active' => true,
                'rules_approved' => true,
                'source_reference' => 'تجربة أكاديمية داخلية محاكية لخدمة إصدار جواز السفر لأول مرة — ليست جهة رسمية',
                'issuance_rules' => [
                    'enabled' => true,
                    'source_reference' => 'تجربة داخلية غير رسمية — لا يوجد اعتماد حكومي',
                    'expiry' => ['required' => true, 'validity_days' => 2190],
                    'number_prefix' => 'PASS',
                    'include_year' => true,
                    'electronic_copy' => 'internal_html',
                    'citizen_download' => true,
                    'delivery' => ['methods' => ['pickup'], 'centers' => []],
                    'completion_stage' => 'delivery',
                ],
            ])->save();
        }

        if (PassportOfficeSchedule::count() === 0) {
            $offices = PassportOffice::where('is_active', true)->get();
            $slots = [
                ['08:30:00', '10:30:00'],
                ['10:30:00', '12:30:00'],
            ];
            for ($day = 1; $day <= 5; $day++) {
                $date = today()->addDays($day);
                if ($date->isFriday()) {
                    continue;
                }
                foreach ($offices as $office) {
                    foreach ($slots as [$start, $end]) {
                        PassportOfficeSchedule::firstOrCreate(
                            [
                                'office_id' => $office->id,
                                'schedule_date' => $date->toDateString(),
                                'start_time' => $start,
                            ],
                            [
                                'end_time' => $end,
                                'capacity' => 15,
                                'booked_count' => 0,
                                'is_active' => true,
                                'is_day_blocked' => false,
                            ]
                        );
                    }
                }
            }
        }
    }
}
