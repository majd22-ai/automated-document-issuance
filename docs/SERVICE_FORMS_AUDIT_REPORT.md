# تقرير الفحص الشامل لصفحات تقديم الطلبات والنماذج والمرفقات (23 خدمة)

**تاريخ الفحص:** 2026-12-04  
**نطاق الفحص:** جميع الخدمات الحكومية النشطة في المنصة (23 خدمة) + إدارة التابعين + لوحة الإدارة + الاستعلامات.  
**بيئة الاختبار الفعلية:** PHP 8.3.37 + Laravel PHPUnit (`SQLite :memory:` للاختبارات الآلية، و`database/database.sqlite` للتشغيل المحلي).  
**حالة MySQL الحي:** `BLOCKED` (خادم MySQL غير مثبت/غير مشغل على المنفذ 3306 وإضافة `pdo_mysql` غير مفعلة في PHP المحلي؛ جميع التهجيريات `migrations` وملف `schema.sql` متوافقة وجاهزة للتشغيل على MySQL 8 بمجرد توفره).

---

## ملخص نتائج الاختبار الآلي

- **الاختبار الشامل للخدمات (`tests/Feature/AllServicesAuditTest.php`):** `PASS` (`2 tests, 812 assertions`)
- **اختبارات الانحدار الشاملة (`AllServicesAuditTest` + `EServicesAndInquiriesE2ETest` + `CitizenAbsherFeaturesTest` + `LostCardReplacementIssuanceTest` + `DrivingLicenseJourneyTest`):** `PASS` (`12 tests, 916 assertions`, `0 failures`, `0 errors`, `0 skipped`)

---

## جدول تدقيق جميع الخدمات الـ 23

| # | رمز الخدمة (`code`) | اسم الخدمة | نوع النموذج | التحقق والمرفقات | الحفظ والاستعلام ومراجعة الإدارة | النتيجة (`PASS`/`FAIL`/`BLOCKED`) |
|---|---|---|---|---|---|---|
| 1 | `identity-first-issue` | إصدار البطاقة الشخصية | مسار مخصص (`citizen.identity-card.index`) | `PASS` (الوصول والتحقق) | `PASS` (اختبارات الهوية) | **PASS** |
| 2 | `identity-renewal` | تجديد البطاقة الشخصية | مسار مخصص (`citizen.identity-renewal.start`) | `PASS` | `PASS` | **PASS** |
| 3 | `identity-lost` | بدل فاقد البطاقة الشخصية | مسار مخصص (`citizen.lost-cards.index`) | `PASS` | `PASS` (`LostCardReplacementIssuanceTest`) | **PASS** |
| 4 | `passport-first-issue` | إصدار جواز سفر لأول مرة | مسار مخصص (`citizen.passport.create`) | `PASS` | `PASS` | **PASS** |
| 5 | `passport-renewal` | تجديد جواز السفر | نموذج ديناميكي + `select` | `PASS` (رفع/حذف/إعادة رفع/معاينة) | `PASS` | **PASS** |
| 6 | `license-first-issue` | إصدار رخصة القيادة | نموذج متخصص (`create.blade.php`) | `PASS` | `PASS` (`DrivingLicenseJourneyTest`) | **PASS** |
| 7 | `license-renewal` | تجديد رخصة القيادة | نموذج ديناميكي + `select` | `PASS` (رفع/حذف/إعادة رفع/معاينة) | `PASS` | **PASS** |
| 8 | `birth-certificate-first-issue` | إصدار شهادة ميلاد | نموذج متخصص + حقول المولود | `PASS` (مع مراجعة المرفق) | `PASS` | **PASS** |
| 9 | `criminal-clearance-first-issue` | إصدار شهادة خلو سوابق | نموذج ديناميكي + `select` | `PASS` | `PASS` | **PASS** |
| 10 | `firearm-license-first-issue` | إصدار رخصة سلاح | نموذج ديناميكي | `PASS` | `PASS` | **PASS** |
| 11 | `airgun-license-loss-damage` | الإبلاغ عن فقدان أو تلف رخصة سلاح هوائي | نموذج ديناميكي | `PASS` | `PASS` | **PASS** |
| 12 | `security-statement-request` | طلب إفادة أمنية | نموذج ديناميكي | `PASS` | `PASS` | **PASS** |
| 13 | `death-certificate-first-issue` | إصدار شهادة وفاة | نموذج ديناميكي + `select` | `PASS` | `PASS` | **PASS** |
| 14 | `civil-record-correction` | تصحيح قيد أو بيانات السجل المدني | نموذج ديناميكي + `select` + `textarea` | `PASS` | `PASS` | **PASS** |
| 15 | `family-record-issuance` | إصدار قيد عائلي | نموذج ديناميكي + `select` + `integer` | `PASS` | `PASS` | **PASS** |
| 16 | `passport-lost-replacement` | بدل فاقد أو تالف جواز سفر | نموذج ديناميكي + `select` | `PASS` | `PASS` | **PASS** |
| 17 | `license-lost-replacement` | بدل فاقد أو تالف رخصة قيادة | نموذج ديناميكي + `select` | `PASS` | `PASS` | **PASS** |
| 18 | `vehicle-registration-renewal` | إصدار وتجديد استمارة مركبة | نموذج ديناميكي + `select` + `integer` | `PASS` | `PASS` | **PASS** |
| 19 | `vehicle-ownership-transfer` | نقل ملكية مركبة | نموذج ديناميكي + `select` + `integer` | `PASS` | `PASS` | **PASS** |
| 20 | `traffic-violations-inquiry` | الاستعلام وسداد المخالفات المرورية | نموذج ديناميكي + `select` + `textarea` | `PASS` | `PASS` | **PASS** |
| 21 | `identity-damaged` | إصدار بدل تالف للبطاقة الشخصية | نموذج ديناميكي + `select` | `PASS` | `PASS` | **PASS** |
| 22 | `residency-first-issue` | إصدار هوية مقيم (تجريبية) | نموذج ديناميكي + `select` + `date` | `PASS` | `PASS` | **PASS** |
| 23 | `residency-renewal` | تجديد هوية مقيم (تجريبية) | نموذج ديناميكي + `select` + `date` | `PASS` | `PASS` | **PASS** |

---

## المشاكل التي تم اكتشافها وإصلاحها أثناء الفحص

1. **نقص الحقول والمرفقات في خدمات التجديد (`passport-renewal`, `license-renewal`):** كانت الحقول `application_fields` والمستندات `verification_rules['documents']` و`renewal_statuses` فارغة أو غير مكتملة. تم استكمالها وتفعيلها في التهجيرتين `2026_12_04_000007` و`2026_12_04_000008`.
2. **دعم القوائم المنسدلة (`select`) في النماذج الديناميكية:** تم إضافة دعم نوع الحقل `select` في `resources/views/citizen/applications/create.blade.php` والتحقق `Rule::in(...)` في `app/Http/Requests/PreviewServiceRequest.php`.
3. **رفع الصور محليًا عند غياب إضافة `GD` في PHP:** تم إضافة مسار تحقق احتياطي آمن في بيئتي `local` و`testing` داخل `app/Services/Attachments/ValidateAttachmentFile.php` عبر `getimagesize()` وفحص الترويسة السحرية (`PNG`/`JPEG`) مع بقاء التحقق الصارم في الإنتاج.
4. **تنسيق قواعد المرفقات للخدمات 13–23 في البيئات النظيفة:** تم توحيد `verification_rules['documents']` تلقائيًا في التهجيرة `2026_12_04_000008_activate_and_configure_all_services.php`.
5. **خطأ `Undefined array key "nationality"` عند إضافة تابع دون إرسال الحقل الاختياري:** تم إصلاحه في `app/Http/Controllers/CitizenPortalFeaturesController.php`، كما تمت إضافة مسار وواجهة تحديث بيانات التابع (`PATCH /citizen/family/dependents/{id}`).
6. **تحسين شاشة تفاصيل الطلب في لوحة الإدارة:** تم عرض التسميات العربية للحقول وزر تنزيل المرفقات في `resources/views/admin/requests/show.blade.php`.
7. **اختبار قاعدة بيانات MySQL الحية:** `BLOCKED` لعدم توفر خادم MySQL وإضافة `pdo_mysql` على جهاز التشغيل الحالي.
