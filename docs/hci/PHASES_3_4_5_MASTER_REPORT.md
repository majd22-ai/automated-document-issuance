# التقرير النهائي الموحد — المراحل 3 و4 و5 (UX Architecture + Accessibility + Component System)

**التاريخ:** 2026-12-21  
**النطاق:** تدقيق وتحليل وتوثيق وتخطيط فقط — **لم يُعدَّل أي ملف من ملفات التطبيق (CSS / Blade / JS / PHP / Routes / DB)**، ولم تُثبَّت أي حزمة جديدة، ولم يُنفَّذ `graphify update .`.

---

## 1. جدول حالة المراحل الثلاث

| المرحلة | التحليل | التوثيق | التنفيذ |
| --- | --- | --- | --- |
| **Phase 3 — UX Architecture** | مكتمل (26 صفحة حية + 352 مسارًا + 9 رحلات) | مكتمل (`docs/hci/phase-3/`) | **لم يبدأ** |
| **Phase 4 — Accessibility (WCAG 2.2 AA)** | مكتمل (26 صفحة × 5 مقاسات = 130 قياسًا + axe + تباين فعلي) | مكتمل (`docs/hci/phase-4/`) | **لم يبدأ** |
| **Phase 5 — Component System** | مكتمل (53 مكوّن Blade + 32 ملف CSS + ربط Phase 2 Tokens) | مكتمل (`docs/hci/phase-5/`) | **لم يبدأ** |

---

## 2. الملخص التنفيذي بالأرقام المثبتة

| المؤشر | القيمة المثبتة | مصدر الدليل |
| --- | ---: | --- |
| عدد الصفحات المفحوصة حيًا في المتصفح | **26 صفحة** (13 عامة/مصادقة + 5 مواطن + 3 موظف + 3 إدارة + 2 بريد) | Playwright على `e_issuance_browser_testing` |
| عدد تركيبات المقاسات المفحوصة | **130 تركيبة** (`1440`, `1024`, `390`, `375`, `320`) | `overflow=0px` في جميع الـ130 تركيبة |
| عدد المسارات المجردة | **352 مسارًا** | `php artisan route:list` + Graphify |
| عدد رحلات المستخدم المحللة | **9 رحلات** | `docs/hci/phase-3/user-journeys.md` |
| عدد مشكلات UX الموثقة | **10 مشكلات** (1 `P0`، 3 `P1`، 4 `P2`، 2 `P3`) | `docs/hci/phase-3/ux-issues.json` |
| عدد فئات مخالفات WCAG 2.2 AA | **5 فئات** (`6` عقد `axe color-contrast` + `3` عقد `scrollable-region-focusable` + `33` هدف لمس `<24px` + `5` صفحات `h1` مزدوج + `7` صور طباعة بلا `alt`) | `docs/hci/phase-4/wcag-violations.json` |
| نسب التباين المحسوبة فعليًا | **54/66 عينة ناجحة (`≥4.5:1`)** مقابل **12/66 عينة فاشلة (`3.12:1`)** للون `#149fbe` مع `#ffffff` | `docs/hci/phase-4/contrast-report.json` |
| عدد مكونات Blade المجردة | **53 مكوّنًا** (52 مستخدمة + 1 غير مستدعى مباشرة: `integration-rules-editor`) | `docs/hci/phase-5/component-matrix.json` |
| أنماط/مكونات متشابهة أو مكررة | **4 مجموعات رئيسية** (أزرار، بطاقات، حالات فارغة، رسائل أخطاء) | `docs/hci/phase-5/component-consistency-report.md` |
| قيم ألوان Hardcoded خارج `:root` في CSS | **860 قيمة** (مع **875** سمة `style=` في Blade، و**3** تعارضات Cascade، و**7** توكنز غير مستخدمة) | `docs/hci/phase-5/design-token-mapping.json` |

---

## 3. ترتيب الأولويات (P0 / P1 / P2 / P3)

| الأولوية | البنود | الأثر | الجهد المقدر | المخاطر |
| --- | --- | --- | --- | --- |
| **P0 (حرج — تباين WCAG AA)** | توحيد لون الأزرار `.btn-primary`/`.btn-outline` وروابط الجداول في `/services/*` و`/employee/applications` من `#149fbe` (`3.12:1`) إلى `--primary-cyan-aa` (`#0b6b82`، `5.97:1`) و`--primary-cyan-text-aa` (`#0b6378`، `6.55:1`) | إغلاق 100% من مخالفات `color-contrast` دون مساس بالهوية اليمنية | منخفض (1–2 ساعة) | منخفضة جدًا |
| **P1 (عالي — لوحة المفاتيح، اللمس، العناوين)** | 1) إضافة `tabindex="0"` + `role="region"` لحاويات الجداول (`320px`)؛ 2) رفع أهداف اللمس `< 24px` في 14 صفحة إلى `≥ 44px`؛ 3) توحيد `<h1>` واحد لكل صفحة في 5 صفحات | إغلاق 100% من مخالفات `axe` الآلية و`WCAG 2.5.8` و`1.3.1` | متوسط (3–4 ساعات) | منخفضة |
| **P2 (متوسط — اتساق المكونات والنماذج)** | إنشاء `<x-ui.table-wrap>`, `<x-ui.status-badge>`, `<x-ui.empty-state>`, `<x-ui.form-field>`؛ إضافة `scope="col"` للـ300 خلية `<th>`؛ تحسين توضيح `/appointments/book`؛ تقليص `style=` المضمنة والألوان Hardcoded | رفع قابلية الصيانة واتساق النماذج والجداول | متوسط (6–8 ساعات) | منخفضة–متوسطة |
| **P3 (تحسينات وتنظيف)** | إضافة `alt` لـ7 صور في قوالب الطباعة؛ توحيد `postal-network.css`؛ مراجعة الملفات والتوكنز الـ7 غير المستخدمة | إغلاق آخر الفجوات البسيطة والديون التقنية | منخفض (2 ساعة) | منخفضة |

---

## 4. خطة التنفيذ المقترحة على دفعات صغيرة (بعد موافقتك فقط)

1. **الدفعة 1 (Phase 4 — P0 Contrast):** تعديل `public/css/portal-theme.css` و`public/css/operations-workspace.css` لتطبيق `--primary-cyan-aa` / `--primary-cyan-text-aa` على `.btn-primary`, `.btn-outline`, وروابط الجداول.
2. **الدفعة 2 (Phase 4 + Phase 3 — P1 Keyboard, Touch Targets & H1):** إضافة `tabindex="0"` لحاويات الجداول، رفع أهداف اللمس `< 24px` في `portal-theme.css` و`postal-network.css` و`registration.css`، وتوحيد `<h1>` في الصفحات الـ5.
3. **الدفعة 3 (Phase 5 — P2 Core UI Components & Table Scope):** بناء `<x-ui.table-wrap>`, `<x-ui.status-badge>`, `<x-ui.empty-state>` وإضافة `scope="col"` للجداول الرئيسية وتوحيد تعارضات `--radius-button`/`--radius-card`.
4. **الدفعة 4 (Phase 4/5 — P3 Polish & Print Alt):** إضافة `alt` لـ7 صور طباعة وتنظيف التوكنز/القوالب غير المستخدمة بعد تأكيد Graphify.

---

## 5. الملفات المتوقع تعديلها مستقبلًا (عند الموافقة)
- **CSS:** `public/css/portal-theme.css`, `public/css/operations-workspace.css`, `public/css/postal-network.css`, `public/css/registration.css`, `resources/css/design-system.css`.
- **Blade (محدود ومستهدف):** `resources/views/layouts/public.blade.php`, `resources/views/postal/layout.blade.php`, `resources/views/public/verify.blade.php`, `resources/views/auth/terms.blade.php`, `resources/views/citizen/applications/index.blade.php`, `resources/views/admin/reports/_body.blade.php`, ومكونات جديدة تحت `resources/views/components/ui/`.
- **الاختبارات:** توسيع `e2e/a11y.spec.js` ليشمل التحقق من التباين وحاويات الجداول و`h1Count === 1` و`target-size ≥ 24px`.

---

## 6. التأثير على الهوية البصرية والمخاطر واختبارات التحقق
- **الهوية البصرية:** محفوظة **100%** (لا تغيير للشعارات أو الصور أو Hero أو الهيدر أو الفوتر أو الذهبي `#d9b83f` أو السماوي `#149fbe` للعناصر الزخرفية). التغيير البصري الوحيد الملحوظ هو تغميق خلفية/نص `.btn-primary` و`.btn-outline` إلى `#0b6b82` / `#0b6378` (نفس الدرجة المعتمدة بالفعل في بطاقات الكتالوج `/e-services`) لتحقيق تباين `≥ 5.97:1`.
- **المخاطر والاعتماديات:** عزل `portal-demo` وقوالب PDF (`mPDF`) يحمي من أي كسر؛ والاختبار اليدوي بـ NVDA وتكبير 200% يبقى متطلبًا بشريًا مكملًا.
- **اختبارات التحقق المطلوبة بعد كل دفعة:** `npm run build`، `php vendor/bin/pint --test`، `php scripts/test_blade.php`، `php artisan test`، وPlaywright (`smoke`, `demo-defense-verification`, `a11y` على 26 صفحة × 5 مقاسات) + لقطات Before/After.

---

## 7. فهرس جميع المخرجات المنشأة (17 ملفًا)
- **Phase 3:** `ux-architecture-report.md`, `site-map.md`, `user-journeys.md`, `heuristic-evaluation.md`, `ux-issues.json`
- **Phase 4:** `accessibility-audit.md`, `wcag-violations.json`, `contrast-report.json`, `manual-testing-checklist.md`, `accessibility-remediation-plan.md`
- **Phase 5:** `component-inventory.md`, `component-matrix.json`, `component-consistency-report.md`, `design-token-mapping.json`, `proposed-component-architecture.md`, `component-remediation-plan.md`
- **Master:** `docs/hci/PHASES_3_4_5_MASTER_REPORT.md`
