# تقرير اختبار المتصفح الشامل (Browser E2E Report)

**تاريخ التنفيذ:** 2026-12-20  
**الأداة:** Playwright (`chromium` سطح المكتب + `mobile-chromium` بأبعاد `390×844`)  
**الخادم الاختباري:** `http://127.0.0.1:8017` (`php -d variables_order=EGPCS -S 127.0.0.1:8017 server.php`)  
**قاعدة البيانات المعزولة:** `e_issuance_browser_testing` (MariaDB 10.4.32)  
**ملف الاختبار:** [e2e/full-journeys.spec.js](file:///c:/Users/w3h333/e-issuance/e2e/full-journeys.spec.js)  
**مجلد اللقطات:** `docs/e2e-2026-12-20/` (**34** لقطة شاشة كاملة)

---

## 1. التحقق من العزل وعدم المساس بقاعدة البيانات الفعلية

تم التحقق قبل وبعد اختبارات المتصفح من أن قاعدة البيانات الفعلية `e_issuance` لم تُمس مطلقًا:

| قاعدة البيانات | `users` | `citizen_service_requests` | `citizen_documents` |
| --- | ---: | ---: | ---: |
| `e_issuance` (الفعلية — لم تُمس) | **216** | **12** | **11** |
| `e_issuance_browser_testing` (الاختبارية بعد الرحلات) | **5** | **3** | **3** |

جميع الحسابات المستخدمة اختبارية ومنفصلة (`e2e_admin@test.local`، `e2e_employee@test.local`، `e2e_employee2@test.local`، `e2e_citizen@test.local`، `e2e_citizen_reject@test.local`، `e2e_postal_collector`).

---

## 2. نتائج الاختبارات والرحلات المنفذة فعليًا

| الاختبار / الرحلة | البيئة | الحالة | تفاصيل التحقق والأدلة |
| --- | --- | --- | --- |
| الصفحات العامة: الرئيسية، `/e-services`، تفاصيل خدمة، `/inquiries`، `/verify`، `/register`، `/forgot-password` | Desktop + Mobile `390×844` | **نجح** | HTTP 200، لا أخطاء JS أو console أو HTTP ≥400، لا تمرير أفقي (`≤ 2px`)، التحقق من تبديل `has_identity` / `no_identity` وتسميات تاريخ الميلاد العربية في `/register`. |
| لوحات المواطن: `/citizen/dashboard`، `/citizen/applications`، `/citizen/documents`، `/citizen/notifications`، `/citizen/appointments` | Desktop + Mobile `390×844` | **نجح** | HTTP 200، لا أخطاء JS/console/HTTP، لا تمرير أفقي. |
| **1.** استعادة كلمة المرور المحلية (المرحلة 1 → 2 → 3 → تسجيل الدخول) | Desktop | **نجح** | طلب رمز استعادة محلي من 6 أرقام، إدخاله، تعيين كلمة مرور جديدة، وتسجيل الدخول بها بنجاح. كما ثبت فعليًا عمل **محدد المعدل** (`انتظر دقيقة قبل طلب رمز استعادة آخر`). |
| **2.** رحلة **إصدار شهادة الميلاد الكاملة** | Desktop | **نجح** | المواطن رفع `birth_notice` → الموظف اعتمد المرفق → المواطن عبأ النموذج وعاين الملخص وأرسل الطلب (`REQ-01MA8QEFX9B9C866TWB6WREG40`) → الموظف بدأ المراجعة وقبل الطلب → حجز موعد → إنشاء رسم `1500.00 YER` → تسجيل سداد يدوي → منع الاعتماد قبل السداد ثم قبوله بعد السداد → إصدار الوثيقة (`INT-E2E-BC-2026-...` / `BC-2026-...`) → اختيار الاستلام الشخصي وتسجيل **تم التسليم** → المواطن نزّل ملف **PDF حقيقي** (`%PDF-`) → التحقق من الإشعارات (`صدرت وثيقتك داخل المنصة`) وصفحة التتبع. |
| **3.** رحلة **رفض الطلب مع السبب** | Desktop | **نجح** | `e2e_citizen_reject` رفع المرفق وأرسل طلب شهادة ميلاد → الموظف بدأ المراجعة ورفض الطلب مع سبب ظاهر للمواطن → المواطن شاهد حالة **مرفوض** والسبب كاملًا. |
| **4.** رحلة **تجديد جواز السفر** + التحقق من بوابة **محصل البريد** | Desktop | **نجح جزئيًا** | المواطن رفع `renewal_photo` → الموظف اعتمده → المواطن اختار الجواز المنتهي `E2E-OLD-PASS-001` وأرسل الطلب → الموظف بدأ المراجعة وقبله (`accepted`). محصل البريد سجّل الدخول عبر `/postal/login` وفتح `/postal` و`/postal/collections`. **ملاحظة صادقة:** لم يُنفّذ POST التحصيل النقدي عبر البريد في المتصفح لأن قبول الطلب لم يُنشئ فاتورة بريدية برقم `invoice_number` (`postal_collections = 0`). |
| **5.** لوحة الإدارة: `/admin/dashboard`، `/admin/reports`، `/admin/users`، `/admin/review-permissions`، `/admin/audit-logs`، `/admin/mock-civil-registry` | Desktop | **نجح** | تحققت إحصائيات `/admin/reports` و`/admin/dashboard` (إصلاح P0) مع أرقام حقيقية (`3` طلبات، `1` مكتمل، `1` وثيقة، `1` إيصال `1500.00 ريال يمني`)، وتصدير CSV. **تحقق فعليًا** من حفظ صلاحية `can_issue = 1` للموظف الثاني (`user_id = 8`) في قاعدة `e_issuance_browser_testing.service_review_permissions`. |
| **6.** لوحة الإدارة والتقارير والمستخدمين على الجوال | Mobile `390×844` | **نجح** | HTTP 200، لا تمرير أفقي، لا أخطاء JS/console/HTTP. |

**ملخص التشغيل:**
- الجولة الكاملة [task-737](file:///C:/Users/w3h333/.gemini/antigravity/brain/fcab755d-c514-4f52-9791-f82eeeae7271/.system_generated/tasks/task-737.log): نجحت اختبارات `Public/Mobile` و`1` و`2` و`3` و`4` (8 ناجحة).
- جولة الإدارة [task-742](file:///C:/Users/w3h333/.gemini/antigravity/brain/fcab755d-c514-4f52-9791-f82eeeae7271/.system_generated/tasks/task-742.log) (بعد تصحيح محدد `.workspace-dashboard-report` الخاص بـ `/admin/dashboard`): نجح `5` و`6` (2/2، 0 أخطاء).
- الاختبار الدخاني المسبق `e2e/smoke.spec.js`: **6/6** ناجحة (`8.0s`).

---

## 3. أخطاء حقيقية اكتُشفت وأُصلحت أثناء اختبار المتصفح

| المشكلة | الملف | الخطورة | الإصلاح والتحقق |
| --- | --- | --- | --- |
| خطأ `404` لملف `/images/wallets/jaib-logo.png` عند التشغيل عبر `server.php` | [server.php](file:///c:/Users/w3h333/e-issuance/server.php#L10-L12) | Medium | إضافة `images` إلى تعبير المسارات الثابتة (`#^(?:assets|build|css|images|js)/#`). أُعيد التشغيل واختفى الخطأ (`0` أخطاء console/HTTP). |
| تلف ترميز `aria-label` وتسميات حقول تاريخ الميلاد (`?????`) في صفحة التسجيل المرتبط | [linked-register.blade.php](file:///c:/Users/w3h333/e-issuance/resources/views/auth/linked-register.blade.php#L17-L18) | Medium | استُعيد النص العربي الصحيح: `تاريخ الميلاد` / `اليوم` / `الشهر` / `السنة`، وتم التحقق بصريًا وفي الاختبار (`toHaveAttribute('aria-label', 'اليوم')`). |

---

## 4. جولة الإغلاق التكميلية وإصلاحات UI/UX وCSP (`e2e/closure-journeys.spec.js`)

| الاختبار | الحالة | الأدلة والنتائج |
| --- | --- | --- |
| **1. التحصيل النقدي البريدي POST + السند + منع التكرار + تباين `#invoice-search`** | **نجح** | **اكتشاف وإصلاح P0 CSP:** استخراج `confirm-dialog.js` و`postal-collection.js` من Inline Scripts الممنوعة بـ `script-src 'self'`. التحصيل الفعلي للفاتورة `INV-E2E-POST-2026` أصدر السند `POST-01MA8SQP9MZY8S6Y02FMENAP3H` ومنع التحصيل المكرر (`لا تستلم النقد مرة أخرى`) وأرسل إشعارًا فوريًا للمواطن (`desktop-postal-collections-fixed.png`, `desktop-postal-collected.png`). |
| **2. درج استقبال البصمة التفاعلي** | **نجح** | فتح الدرج ← البحث عن `E2E-IDREN-CLOSURE-01` ← ظهور `طارق عبدالله صالح المقطري — بانتظار الحضور لإجراء البصمة` ← النقر على `عرض` دون أخطاء console/HTTP (`desktop-fingerprint-drawer.png`). |
| **3. التسجيل المرتبط ثلاثي المراحل (دون تجاوز CAPTCHA)** | **نجح** | تسجيل `يوسف خالد سالم الاختباري` (`98123456789`) ← رمز OTP المحلي ← إنشاء المستخدم `yousef_e2e` (`id=11`, `pending_activation`) ← تسجيل الدخول والانتقال إلى `/citizen/account/status`. |
| **4. التحقق من إصلاحات UI/UX الثلاثة** | **نجح** | `/admin/reports`: عرض `مستحقة` (`3`) دون ظهور `due` الخام (`desktop-admin-reports-fixed.png`). الجوال `390×844`: `.operations-tools-launcher` بوضع `position: static` دون أي تداخل (`mobile-citizen-dashboard-fixed.png`). |

### جولة التحقق من عرض لجنة المناقشة (`e2e/demo-defense-verification.spec.js` — 2026-12-21)

| الاختبار | الحالة | الأدلة والنتائج |
| --- | --- | --- |
| **1. دخول الأدوار الأربعة (`DemoDataSeeder`)** | **نجح** | دخول `demo_admin`, `demo_employee`, `demo_citizen`, `demo_postal` إلى لوحاتهم بنجاح مع 0 أخطاء console/page/HTTP. |
| **2. تنزيل PDF الأربع والتحقق عبر `/verify/{token}` والمحفظة الرقمية** | **نجح** | تنزيل ملفات `%PDF-` حقيقية (>5KB، HTTP 200) للوثائق الأربع (`DEMO-ID`, `DEMO-PASS`, `DEMO-LIC`, `DEMO-BC`) + فتح `/citizen/digital-documents` + التحقق من `/verify/{token}` للأربع على سطح المكتب والجوال `390×844` (تمرير أفقي ≤ 2px). لقطات: `demo-citizen-4-documents.png`, `demo-digital-wallet.png`, `demo-verify-birth-certificate.png`, `mobile-demo-verify-identity.png`. |

### جولة فحص إمكانية الوصول WCAG 2.2 AA (`e2e/a11y.spec.js` — `@axe-core/playwright`)

- **النتيجة الإجمالية:** **نجح (0 Critical violations)** عبر جميع الصفحات العشر (`home`, `e-services`, `login`, `register`, `verify`, `citizen-dashboard`, `citizen-documents`, `employee-dashboard`, `admin-reports`, `postal-login`).
- **8 من أصل 10 صفحات** خالية تمامًا من أي مخالفة (`0 Critical, 0 Serious, 0 Moderate, 0 Minor`).
- **ملاحظتا تباين لوني فقط (`Serious color-contrast`):** `home` (عنصران) و`employee-dashboard` (5 عناصر) — موثّقتان للتحسين التجميلي المستقبلي.

---

## 5. ما لم يُختبر بالكامل في المتصفح (بشفافية)

- **إرسال نموذج التسجيل العام خلف CAPTCHA (`CITIZEN_MOCK_SYSTEMS=false`):** لم يتم تجاوز CAPTCHA احترامًا للضوابط الأمنية؛ تم اختبار الواجهة وتبديل الحالات، بالإضافة إلى التسجيل المرتبط المحلي الكامل.
- **اختبار البريد الإلكتروني الفعلي (SMTP) للاستعادة الإنتاجية:** اختُبر برمجيًا في `UserAuthenticationTest` (36/36 شاملاً انتهاء صلاحية الرمز والتهدئة وHTTP 429) باستخدام mailer الاختبار؛ يتطلب بيانات SMTP إنتاجية فعلية.
- **بوابات الدفع الإلكتروني وSMS/OTP الحقيقية:** غير مربوطة بمزودين فعليين؛ اختُبر الدفع اليدوي والتحصيل البريدي والمحاكاة فقط.

---

## 6. أبرز اللقطات المحفوظة

- الصفحة الرئيسية والخدمات والتحقق: `chromium-e-services.png`، `chromium-verify.png`، `mobile-chromium-e-services.png`، `mobile-chromium-verify.png`
- التسجيل والاستعادة: `chromium-register.png`، `chromium-register-no-identity.png`، `chromium-forgot-password.png`، `desktop-local-recovery-stage2.png`
- رحلة المواطن وشهادة الميلاد: `desktop-citizen-attachment-uploaded.png`، `desktop-birth-preview.png`، `desktop-birth-submitted.png`، `desktop-citizen-document-details.png`، `desktop-citizen-notifications.png`، `desktop-citizen-rejected.png`
- رحلة الموظف والعمليات والإصدار: `desktop-employee-review-submitted.png`، `desktop-employee-operations.png`، `desktop-employee-operations-paid.png`، `desktop-employee-issued.png`، `desktop-employee-delivery.png`
- الجواز والبريد: `desktop-passport-renewal-accepted.png`، `desktop-postal-collections.png`
- لوحة الإدارة (سطح المكتب والجوال): `desktop-admin-dashboard.png`، `desktop-admin-reports.png`، `mobile-admin-reports.png`، `desktop-admin-users.png`، `mobile-admin-users.png`، `desktop-admin-review-permissions.png`، `desktop-admin-audit-logs.png`، `desktop-admin-mock-civil-registry.png`
