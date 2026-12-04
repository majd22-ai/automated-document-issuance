# تقرير الاختبارات الشاملة (Test Report)

**تاريخ آخر تشغيل:** 2026-12-04  
**بيئة الاختبار المنفذة:** PHP 8.3، SQLite `:memory:` للاختبارات الآلية + SQLite محلي لفحص المسارات والحفظ.

---

## 1. ملخص النتائج الفعلية

| الاختبار / الفحص | النتيجة | التفاصيل الملاحظة |
|---|---|---|
| فحص صياغة PHP (`php -l` عبر `app`, `routes`, `database`) | **PASS** | `PHP_SYNTAX_ERRORS=0` |
| `Tests\Feature\CitizenAbsherFeaturesTest` | **PASS** | 1/1 (لوحة التحكم، تنبيهات انتهاء الوثائق، تحديث التواصل، التابعين، المركبات والمخالفات، QR، التقارير، `/verify`) |
| `Tests\Feature\LostCardWorkflowTest` | **PASS** | 2/2 datasets |
| `Tests\Feature\LostCardReplacementIssuanceTest` | **PASS** | 7/7 (شروط البلاغ، الاعتماد، الدفع، الهوية، الصلاحيات + التدقيق، منع التكرار، فشل منتصف الإصدار) |
| `Tests\Feature\DrivingLicenseJourneyTest` | **PASS** | 1/1 (الفحص الطبي، النظري + الإعادة، العملي، التدريب، السداد، PDF، التسليم والإغلاق) |
| `Tests\Feature\UserAuthenticationTest` | **PARTIAL / FAIL (2/34)** | نجح 32 من 34؛ فشل اختبارا تسجيل مواطن قديمين لشرط الاسم الرباعي في `RegisterCitizenRequest` |
| فحص المسارات العامة وكتالوج الخدمات (20 خدمة) | **PASS** | جميعها أعادت `HTTP=200` |
| فحص الحفظ الفعلي في قاعدة البيانات النشطة (`SQLite`) | **PASS** | `USER_PERSISTENCE=PASS`, `DEPENDENT_PERSISTENCE=PASS`, `VEHICLE_VIOLATION_PERSISTENCE=PASS`, `NEW_SERVICE_REQUEST_PERSISTENCE=PASS` |
| اختبار الاتصال المباشر بخادم **MySQL** | **BLOCKED** | خادم MySQL غير مثبت/غير مشغّل على الجهاز (المنفذ `3306` مغلق) وإضافة `pdo_mysql` غير مفعّلة في `php.ini` |
