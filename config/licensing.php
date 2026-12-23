<?php

return [
    // أنواع الاختبارات وبادئات الأكواد
    'types' => [
        'medical' => ['prefix' => 'MED', 'label' => 'الفحص الطبي', 'ttl_days' => 90],
        'theory' => ['prefix' => 'THY', 'label' => 'الاختبار النظري', 'ttl_days' => 180],
        'practical' => ['prefix' => 'PRC', 'label' => 'اختبار القيادة العملي', 'ttl_days' => 180],
    ],
    'code_attempts' => ['max' => 8, 'decay_seconds' => 600],
    'theory_pass_mark' => 70,
    'practical_pass_mark' => 70,
    'practical_min_criterion' => 5, // من 10
    'license_validity_years' => 10,
    'license_classes' => ['دراجة نارية', 'خصوصي', 'أجرة', 'نقل خفيف', 'نقل ثقيل', 'حافلة'],
    'sms_simulation_notice' => 'محاكاة رسالة SMS داخل البيئة التجريبية — لم تُرسل عبر أي شبكة اتصالات.',
];
