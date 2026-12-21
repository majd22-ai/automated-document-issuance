# خريطة الموقع وبنية المعلومات (Site Map & Information Architecture)

**المصدر:** `php artisan route:list` (`352` مسارًا) + Graphify (`6,308` عقدة) + فحص المتصفح الحي لـ `26` صفحة.

---

## 1. شجرة الموقع حسب الأدوار ومستويات التنقل

```text
منصة الإصدار الآلي للوثائق الرسمية (/)
├── 1. البوابة العامة (Guest / Public — 65 مسارًا)
│   ├── الرئيسية (/) — شريط الإجراءات السريعة + بطاقات القطاعات + روابط الدخول
│   ├── دليل الخدمات الإلكترونية (/e-services) — بحث فوري + تصفية حسب القطاع + 17 خدمة
│   │   ├── خدمات الأحوال المدنية (/services/identity)
│   │   ├── خدمات الجوازات (/services/passports)
│   │   ├── خدمات رخص القيادة والمرور (/services/driving-licenses)
│   │   └── تفاصيل ومتطلبات الخدمة (/services/{slug})
│   ├── الاستعلامات (/inquiries) — استعلام برقم الطلب / طلباتي
│   ├── التحقق العام من الوثائق (/verify و /verify/{token}) — رمز QR ورقم الوثيقة
│   ├── بوابة المواعيد التعريفية (/appointments/book) — توجيه للمواطن + معاينة تجريبية مطوية
│   ├── معلومات المنصة (/platform/about, /platform/guide, /platform/privacy, /platform/faq)
│   └── التواصل والدعم (/contact)
│
├── 2. المصادقة والتسجيل (Auth — 21 مسارًا)
│   ├── تسجيل الدخول (/login)
│   ├── إنشاء حساب لأول مرة (/register — 3 مراحل: بيانات المواطن → التحقق من الهاتف → كلمة المرور)
│   ├── استعادة كلمة المرور (/forgot-password و /reset-password/{token})
│   └── شروط الاستخدام (/terms)
│
├── 3. بوابة المواطن (Citizen — 91 مسارًا — auth + role:citizen)
│   ├── لوحة المواطن (/citizen/dashboard)
│   ├── طلباتي (/citizen/applications → إنشاء / معاينة / تصحيح / عمليات الطلب)
│   ├── معالجات متخصصة (الهوية لأول مرة، تجديد الهوية، بدل فاقد، الجواز، الرخصة، شهادة الميلاد)
│   ├── وثائقي الرقمية والطباعة (/citizen/documents و /citizen/digital-documents)
│   ├── مواعيدي (/citizen/appointments — تقويم شهري RTL + قائمة الحجوزات)
│   ├── بياناتي وأسرتي ومركباتي (/citizen/data, /citizen/family, /citizen/vehicles)
│   ├── الإشعارات (/citizen/notifications)
│   └── الملف الشخصي (/profile)
│
├── 4. مساحة الموظف (Employee — 84 مسارًا — auth + role:employee + Sidebar)
│   ├── لوحة الموظف (/employee/dashboard)
│   ├── مراجعة الطلبات والمرفقات (/employee/applications, /employee/attachments)
│   ├── الإصدار والتسليم (/employee/issuance, /employee/deliveries)
│   ├── إدارة المواعيد وفتراتها (/employee/appointments, /employee/appointment-slots)
│   ├── حسابات المواطنين والسجل المدني التجريبي (/employee/accounts, /employee/citizens)
│   └── سير عمل الهوية والبصمة (/identity-workflow/*)
│
├── 5. لوحة الإدارة (Admin — 84 مسارًا — auth + role:admin + Sidebar)
│   ├── لوحة القيادة والتقارير (/admin/dashboard, /admin/reports)
│   ├── إدارة الطلبات والخدمات (/admin/requests, /admin/services)
│   ├── المستخدمون والأدوار وصلاحيات المراجعة (/admin/users, /admin/roles, /admin/review-permissions)
│   ├── الموظفون وعقال الحارات وشبكة البريد (/admin/employees, /admin/neighborhood-officials, /admin/postal-network)
│   └── سجل التدقيق والمدفوعات التجريبية (/admin/audit-logs, /admin/mock-payments)
│
└── 6. بوابة البريد المستقلة (Postal Collector — 6 مسارات — postal.layout)
    ├── دخول محصّل البريد (/postal/login)
    └── تحصيل فواتير البريد وإصدار الإيصال (/postal و /postal/collections)
```

---

## 2. تحليل مستويات التنقل ونقاط الدخول والخروج

| المعيار | الوضع الحالي المثبت | ملاحظة UX |
| --- | --- | --- |
| عمق التنقل الأقصى | 3–4 نقرات من `/` للوصول إلى أي خدمة أو عملية | جيد، وقلّص شريط الإجراءات السريعة الوصول للخدمات الأكثر طلبًا إلى نقرة واحدة |
| نقاط الدخول للتحقق | رابط مباشر في الهيدر `/verify` + بطاقة في شريط الإجراءات السريعة | واضح ومباشر |
| نقاط الدخول للمواعيد | مساران: `/appointments/book` (تعريفي) و`/citizen/appointments` (فعلي) | قد يسبب التباسًا للمواطن المسجّل؛ يحتاج تمييزًا أوضح |
| روابط مكررة أو يتيمة | `welcome.blade.php` قالب يتيم بلا مسار في `routes/`؛ و`resources/css/public.css` مبني بـVite دون استدعاء | دين تقني غير مرئي للمستخدم لكنه يزيد تعقيد الصيانة |
| صفحات يصعب الوصول إليها | بوابة البريد `/postal/login` معزولة قصديًا عن الهيدر العام (مناسب أمنيًا)؛ تقارير الموظف وتصحيحات الطلبات تتطلب الدخول من صفحة تفاصيل الطلب | مقبول أمنيًا للبريد، ويُحسّن للمواطن عبر تنبيهات إجراءات مطلوبة في لوحة التحكم |
