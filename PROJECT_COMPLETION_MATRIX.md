# مصفوفة اكتمال المشروع (Project Completion Matrix)

**تاريخ التحديث:** 2026-12-20  
**المشروع:** منصة الإصدار الآلي للوثائق الرسمية (`e-issuance`) — Laravel 12 / PHP 8.2.12 / MariaDB 10.4.32

| المجال / الوحدة | حالة التنفيذ | الاختبارات الآلية (PHPUnit / Integration) | اختبار المتصفح E2E | ملاحظات ومخاطر متبقية |
| --- | --- | --- | --- | --- |
| البنية الأساسية والمسارات (`352` مسارًا) | مكتمل | ناجح | ناجح | تم تقسيم `routes/web.php` إلى `postal.php` و`demo_registry.php` و`admin.php` دون فقدان أي مسار. |
| الصفحات العامة، الكتالوج، التحقق، الاستعلام | مكتمل | ناجح | ناجح (Desktop + Mobile) | لا أخطاء console/HTTP أو تمرير أفقي. |
| التسجيل وتفعيل الحساب | مكتمل | ناجح (`CitizenActivationConcurrencyTest` 3/3) | ناجح (التسجيل المرتبط ثلاثي المراحل `yousef_e2e`) | أُصلح ترميز `aria-label` في `linked-register.blade.php`. وضع CAPTCHA العام (`CITIZEN_MOCK_SYSTEMS=false`) لم يُتجاوز التزامًا بالضوابط الأمنية. |
| المصادقة واستعادة كلمة المرور | مكتمل | ناجح (`UserAuthenticationTest` 36/36: انتهاء الصلاحية + التهدئة + 429) | ناجح (الاستعادة المحلية 1→2→3 + دخول) | أُضيفت `MailPasswordRecovery` للإنتاج؛ يتطلب إعداد SMTP خارجي فعلي عند الإطلاق. |
| طلبات الخدمات ورفع المرفقات والمراجعة | مكتمل | ناجح + `PhotoQualityTest` حي (5/5) | ناجح (شهادة ميلاد كاملة + رفض + تجديد جواز) | تم تشديد فحص اعتماد الصورة في `IssueDocuments.php` وإلغاء تجاوز `ServiceEligibility` خارج المعالج. |
| البطاقة الشخصية (أول مرة / تجديد / بدل فاقد) | مكتمل | ناجح (`IdentityJourneyTest` 26/26، `IdentityRenewalTest` 11/11، `LostCard` 7/7، التزامن 3/3) | ناجح (فتح درج البصمة التفاعلي + بحث + `عرض`) | أُصلح Deadlock `pending_fingerprint_attendance` في `CitizenServiceRequest.php`. |
| المواعيد والفحوصات والسداد اليدوي | مكتمل | ناجح (`RequestOperationsConcurrencyTest` 2/2) | ناجح (حجز موعد + إنشاء رسم + سداد يدوي) | لا توجد بوابة دفع إلكترونية حقيقية متكاملة (محاكاة/سداد يدوي موثق). |
| بوابة محصل البريد التجريبية | مكتمل | ناجح | ناجح (إصلاح P0 CSP + POST تحصيل + سند `POST-...` + منع التكرار + إشعار) | أُصلح حظر CSP لـ `confirm-dialog.js` و`postal-collection.js`، وأُصلح تباين `#invoice-search`. |
| الإصدار والتسليم وملفات PDF وQR | مكتمل | ناجح (`DocumentIssuanceTest` 29/29، `Pdf` 9/9، التزامن 3/3) | ناجح (إصدار + استلام شخصي + تسليم + تنزيل `%PDF-`) | تم تقييد `mpdf/mpdf: ^8.3`. |
| التتبع والإشعارات | مكتمل | ناجح (`NotificationsConcurrencyTest` 3/3) | ناجح (إشعار فوري + إشعار التحصيل البريدي + التتبع) | — |
| لوحة الإدارة والتقارير وتصدير CSV | مكتمل | ناجح (`EmployeeReportingTest` 25/25) | ناجح (Desktop + Mobile) | أُصلح اختفاء محتوى `/admin/reports`، وتم تعريب `due` → `مستحقة` والتحقق بصريًا. |
| إدارة المستخدمين وصلاحيات الموظفين | مكتمل | ناجح | ناجح (حفظ `can_issue=1` في DB) | أُصلح إسقاط `can_issue` في `ReviewPermissionController`. |
| البحث العربي المفهرس (`normalized_name`) | مكتمل | ناجح (`AccountSearchSuggestionsTest` 4/4، `MockCivilRegistryTest` 11/11) | ناجح (فتح `/admin/mock-civil-registry`) | تم اختبار `rollback/migrate` على `e_issuance_integration_testing`، وإعداد نسخة احتياطية وخطة `MIGRATION_PLAN_2026-12-20.md`. |
| الأمان وتبعيات Composer/NPM | مكتمل | `composer audit`: 0، `npm audit`: 0 | لا أخطاء CSP أو HTTP ≥400 | استُخرجت السكربتات المدمجة في البريد دون إضعاف CSP `script-src 'self'`. |
| جودة الكود والتنسيق والبناء وCI | مكتمل | `pint --test`: passed، `test_blade.php`: OK، `vite build`: `455ms` | — | `.github/workflows/ci.yml` جاهز مع حظر فشل Pint. |
| تحسين الأصول الثابتة (`public/assets`) | مكتمل | `ResponsiveImagesTest` (3/3) | صور الشعارات والمحافظ تظهر (`server.php` أُصلح) | انخفض حجم `public/assets` من `25.56 MB` إلى `16.77 MB` (`-34.4%`). |
| جاهزية UI/UX للجوال وسطح المكتب | مكتمل | — | ناجح (`390×844` وDesktop) | أُصلح موضع `.operations-tools-launcher` (`static`) على الجوال، وحدود `#invoice-search`، وتعريب `due`. |
| جاهزية قاعدة البيانات الفعلية (`e_issuance`) | مكتمل | `renewal_statuses=["active","expired"]` + `normalized_name` `216/216` + `DemoDataSeeder` | ناجح | نُفِّذ بموافقة صريحة بعد نسخة احتياطية `2.90 MB`. |
| ملفات التسليم والعرض الأكاديمي (P1) | مكتمل | `DemoDataSeeder` (Idempotent 2/2) + `pint --test` passed | ناجح (`e2e/demo-defense-verification.spec.js` 2/2: 4 أدوار + 4 PDFs + QR `/verify/{token}`) | `README.md`, `DEMO_SCRIPT.md`, `DEPLOYMENT.md`, `DESIGN_SYSTEM.md`, `DemoDataSeeder.php`, `setup-demo.bat`. |
| إمكانية الوصول (`@axe-core/playwright`) وأدوات P2 | مكتمل (a11y) / غير مثبت (`Mailpit`, `Larastan`) | `e2e/a11y.spec.js`: **0 Critical** على 10 صفحات | 8/10 صفحات نظيفة تمامًا | ملاحظتا تباين لوني فقط (`home`: 2 nodes، `employee-dashboard`: 5 nodes)؛ `npm audit` = **0**. |
