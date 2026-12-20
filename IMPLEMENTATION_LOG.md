# سجل التنفيذ والإصلاحات (Implementation Log)

**تاريخ آخر تحديث:** 2026-12-20  
**نقطة الاستعادة المرجعية:** فرع `backup/pre-remediation-20261220` عند Commit `308d17e` (دون حذف أي تعديلات غير مودعة سابقة).

---

## 1. إصلاحات P0 والأمان

| # | المشكلة | الملفات المعدلة / المضافة | التحقق |
| --- | --- | --- | --- |
| 1 | اختفاء محتوى `/admin/reports` بسبب انقسام `<x-workspace-dashboard>` عبر `@if($dashboard)` | `resources/views/admin/reports/index.blade.php`، `resources/views/admin/reports/_body.blade.php` | `EmployeeReportingTest` (25/25) + تحقق حي بالمتصفح (`/admin/reports` و`/admin/dashboard` على Desktop وMobile). |
| 2 | تجاوز التحقق العام من المستندات في `identity-first-issue` | `app/Services/ServiceEligibility.php` | حُصر التجاوز في تدفق المعالج فقط؛ `ServiceRequirementsTest` (17/17)، `IdentityCardWizardTest` (24/24)، `InitialIdentityReviewTest` (11/11). |
| 3 | إسقاط `can_issue` بصمت عند حفظ صلاحيات الموظف | `app/Http/Controllers/ReviewPermissionController.php` | إضافة `'can_issue' => ['sometimes', 'boolean']`؛ `DocumentIssuanceTest` (29/29) + تحقق حي بالمتصفح وحفظ `can_issue=1` في `e_issuance_browser_testing`. |
| 4 | احتمال قبول صور غير معتمدة أو مرفوضة في `passport-renewal` | `app/Services/Issuance/IssueDocuments.php` | اشتراط `review_status = 'approved'` و`$photo->intact()` ورمي `ValidationException` عند غياب الصورة المعتمدة. |
| 5 | ثغرات Composer (97 إخطارًا) وNPM (ثغرتان) | `composer.json`، `composer.lock`، `package-lock.json` | تقييد `mpdf/mpdf: ^8.3`، تحديث مستهدف لـ `laravel/framework` (`v12.77.0`) و`guzzlehttp/guzzle` (`7.19.1`) و`symfony/yaml` (`v7.4.27`) و`vite` (`7.3.8`) و`follow-redirects` (`1.16.3`)؛ **`composer audit` = 0**، **`npm audit` = 0**. |

---

## 2. إصلاحات P1 وقواعد العمل والاختبارات الستة المتبقية

| # | المشكلة | الملفات المعدلة / المضافة | التحقق |
| --- | --- | --- | --- |
| 6 | الكتابة فوق `renewal_photo` و`renewal_medical` في ترحيل `000007` | `database/migrations/2026_12_04_000007_complete_all_service_forms_fields.php` | إزالة استبدال `required_documents` و`verification_rules`. |
| 7 | ضبط `renewal_statuses` على `['valid','expired']` والتفعيل التلقائي خارج `local` | `database/migrations/2026_12_04_000008_activate_and_configure_all_services.php` | التعديل إلى `['active','expired']` وقصر التفعيل على `local`. (**تنبيه:** يحتاج `e_issuance` القائم لتحديث بيانات معتمد قبل الإنتاج.) |
| 8 | تعارض مسار تجديد البطاقة الشخصية (Deadlock في `pending_fingerprint_attendance`) | `app/Models/CitizenServiceRequest.php` (`$skipFingerprintAttendance = $form->isLostReplacement();`) | `IdentityJourneyTest` (26/26)، `IdentityRenewalTest` (11/11 دون workaround)، `LostCardReplacementIssuanceTest` (7/7). |
| 9 | مزامنة الاختبارات المتبقية دون تخفيف أي Assertions | `tests/Feature/LocalServicePreparationTest.php`، `GovernmentServicesTest.php`، `IdentityJourneyTest.php`، `AllServicesAuditTest.php` | `LocalServicePreparationTest` (6/6)، `GovernmentServicesTest` (20/20)، `AllServicesAuditTest` (2/2). |
| 10 | إعداد CI وتشغيل فحوصات الجودة | `.github/workflows/ci.yml` | حظر الفشل عند `vendor/bin/pint --test` (إزالة `continue-on-error`) + `composer audit` + PHPUnit + `npm ci` + `npm audit` + `npm run build`. |
| 11 | التحقق الحي من `PhotoQualityTest` | `tests/Feature/.../PhotoQualityTest.php` | نجح مع `PHOTO_QUALITY_LIVE_TEST=1` و`.venv-photo` (5/5، 31 تأكيدًا). |

---

## 3. اختبارات التزامن (Integration) على MariaDB معزولة

- إنشاء قاعدة البيانات المعزولة `e_issuance_integration_testing` (MariaDB 10.4.32) وتطبيق جميع الترحيلات (`migrate:fresh --force`).
- إضافة `<testsuite name="Integration">` في `phpunit.xml`.
- إصلاح إعداد الاختبارات في `tests/Integration/RequestOperationsConcurrencyTest.php` (منح `can_review` وتنظيف `tearDown`)، `tests/Integration/IdentityAttestationConcurrencyTest.php` (ربط العاقل بـ `user_id` مع `can_attest=true`)، و`tests/Support/identity-attestation-worker.php` (تهيئة رمز جلسة التأكيد).
- **النتيجة النهائية:** **`OK (20 tests, 132 assertions)`** في `59.987s`.

---

## 4. استكمال المهام الهندسية المؤجلة

| المهمة | التنفيذ | التحقق |
| --- | --- | --- |
| استعادة كلمة مرور المواطنين في الإنتاج بالبريد | إنشاء `app/Services/Registration/MailPasswordRecovery.php`، إعداد `AUTH_MAIL_PASSWORD_RECOVERY` في `config/auth.php`، تحديث `routes/web.php` و`forgot-password.blade.php` و`employee-reset.blade.php` و`EmployeePasswordController.php`، وإنشاء `.env.production.example`. | `UserAuthenticationTest` (35/35، 328 تأكيدًا). |
| إزالة UTF-8 BOM من القوالب السبعة | إزالة BOM من 7 ملفات Blade (`admin/review-permissions`, `admin/users/index`, `components/driving-license-fields`, `driving-license/form-pdf`, `employee/dashboard`, `layouts/public`, `operations/request`). | `0` ملفات تحتوي BOM في `resources/views`, `app`, `routes`, `config`. |
| إصلاح `scripts/test_blade.php` وPint | إعادة كتابة `scripts/test_blade.php` وتشغيل `php vendor/bin/pint --no-interaction`. | `SUCCESS: Template compiled OK (42467 bytes)` و`pint --test: passed`. |
| تحسين حجم `public/assets` | تصغير الصور `≥450 KB` فقط مع الحفاظ على صور `config/responsive_images.php` وشعارات PDF. | انخفاض الحجم من **25.56 MB → 16.77 MB** (توفير **8.78 MB / 34.4%**). `ResponsiveImagesTest` (3/3)، `tests/Feature/Pdf` (9/9). |
| البحث العربي المفهرس `normalized_name` | إنشاء `app/Support/ArabicNameNormalizer.php` وترحيل قابل للعكس `database/migrations/2026_12_20_000001_add_normalized_name_columns.php` مع `down()` كاملة، وربط `User::booted()` و`AccountSearchSuggestions` و`MockCivilRegistry`. | `AccountSearchSuggestionsTest` (4/4)، `MockCivilRegistryTest` (11/11). |
| تقسيم `routes/web.php` | فصل `routes/postal.php` و`routes/demo_registry.php` و`routes/admin.php` وإبقاء استدعاءات `require` في `routes/web.php`. | `route:list --json` = **352** مسارًا بالضبط. |
| مراجعة الترحيلات التي لا تحتوي `down()` | فحص 23 ترحيلًا قديمًا؛ تأكد أنها تعليقات حماية غير تدميرية متعمدة للسجلات الرسمية والمالية. الترحيل الجديد `2026_12_20_000001` يحتوي `down()` كاملة. | مراجعة يدوية مكتملة. |

---

## 5. إصلاحات إضافية أثناء اختبار المتصفح E2E والإغلاق النهائي

- [server.php](file:///c:/Users/w3h333/e-issuance/server.php#L10-L12): إضافة `images` لخدمة `/images/wallets/jaib-logo.png` دون `404`.
- [linked-register.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/auth/linked-register.blade.php#L17-L18): تصحيح ترميز تسميات تاريخ الميلاد (`?????` → `تاريخ الميلاد` / `اليوم` / `الشهر` / `السنة`).
- **إصلاح P0 CSP في بوابة البريد:** استخراج السكربتات المدمجة الممنوعة بسياسة `script-src 'self'` إلى [public/js/confirm-dialog.js](file:///c:/Users/w3h333/e-issuance/public/js/confirm-dialog.js) و[public/js/postal-collection.js](file:///c:/Users/w3h333/e-issuance/public/js/postal-collection.js) وتحديث [confirm-dialog.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/components/confirm-dialog.blade.php) و[collection.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/postal/collection.blade.php).
- **إصلاحات UI/UX الثلاثة:**
  1. [AdminDisplay.php](file:///c:/Users/w3h333/e-issuance/app/Support/AdminDisplay.php#L77-L80): تعريب `due` → `مستحقة` و`not_required` → `غير مطلوبة`.
  2. [postal-network.css](file:///c:/Users/w3h333/e-issuance/public/css/postal-network.css) و[postal/layout.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/postal/layout.blade.php#L7): إعطاء `.postal-page .form-control` خلفية بيضاء وحدودًا واضحة (`1.5px solid #64748b`) بعد اكتشاف غياب متغيرَي `--border-input` و`--background-main` في تخطيط البريد، وإضافة `?v=filemtime`.
  3. [operations-tools.css](file:///c:/Users/w3h333/e-issuance/public/css/operations-tools.css#L57): تحويل `.operations-tools-launcher` على الجوال (`max-width: 640px`) إلى `position: static` بعرض كامل وارتفاع `44px` دون أي تداخل.
- **خطة الترحيل الآمنة والنسخة الاحتياطية:** [docs/MIGRATION_PLAN_2026-12-20.md](file:///c:/Users/w3h333/e-issuance/docs/MIGRATION_PLAN_2026-12-20.md) + `backup_e_issuance_2026-12-20.sql` (`2.96 MB`).
- **اختبارات الإغلاق:** إضافة اختبار انتهاء الصلاحية والتهدئة وHTTP 429 في `tests/Feature/UserAuthenticationTest.php` (`36/36`)، وإنشاء [e2e/full-journeys.spec.js](file:///c:/Users/w3h333/e-issuance/e2e/full-journeys.spec.js) و[e2e/closure-journeys.spec.js](file:///c:/Users/w3h333/e-issuance/e2e/closure-journeys.spec.js).
- **تحديث الرسم المعرفي:** `graphify update .` → `5,531` عقدة، `13,208` علاقة، `627` مجتمعًا.

---

## 6. تجهيز التسليم للجنة المناقشة (2026-12-21)

- **P0.2 تنظيف Git:** أخذ نسخة احتياطية لـ `output.txt` وحذفه، وتنظيم الـ 224 ملفًا في 5 Commits محلية نظيفة (`8a8e135`, `14f3c30`, `77c0745`, `997eada`, `ef71a2f`) دون الدفع إلى GitHub.
- **P0.3 بيانات العرض (`DemoDataSeeder.php` + `setup-demo.bat`):** إنشاء بذّار Idempotent لـ 4 حسابات عرض آمنة + 4 وثائق مُصدرة مع PDF حقيقية ورموز QR للتحقق (`DEMO-ID/PASS/LIC/BC-2026-0001`) + جواز منتهٍ للتجديد، واختباره مرتين متتاليتين (`SEED1=0`, `SEED2=0`) + التحقق عبر [e2e/demo-defense-verification.spec.js](file:///c:/Users/w3h333/e-issuance/e2e/demo-defense-verification.spec.js) (`2/2 passed`).
- **P1 ملفات التسليم الأكاديمي:** تحديث [README.md](file:///c:/Users/w3h333/e-issuance/README.md)، وإنشاء [DEMO_SCRIPT.md](file:///c:/Users/w3h333/e-issuance/DEMO_SCRIPT.md)، و[DEPLOYMENT.md](file:///c:/Users/w3h333/e-issuance/DEPLOYMENT.md)، و[DESIGN_SYSTEM.md](file:///c:/Users/w3h333/e-issuance/DESIGN_SYSTEM.md) (مع مخطط ERD).
- **P2 فحص الأدوات الاختيارية:** التحقق الصريح من عدم تثبيت `mailpit` و`phpstan/larastan` على الجهاز الحالي؛ وتثبيت وتشغيل `@axe-core/playwright` (`0 vulnerabilities`) عبر [e2e/a11y.spec.js](file:///c:/Users/w3h333/e-issuance/e2e/a11y.spec.js) على 10 صفحات رئيسية (**0 Critical**، 8/10 صفحات نظيفة تمامًا).
- **تطبيق الترحيلات على `e_issuance` (بموافقة المستخدم الصريحة):** نسخة احتياطية فورية (`backup_e_issuance_pre_apply_2026-12-21.sql`, `2.90 MB`) ← التحقق من `normalized_name` (`users=216/216`, `mock=102`) ← تحديث `renewal_statuses` للخدمات الثلاث إلى `["active","expired"]` ← تشغيل `DemoDataSeeder` بنجاح (`DEMO_SEED_EXIT=0`).
