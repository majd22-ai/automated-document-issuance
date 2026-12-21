# خطة إصلاح إمكانية الوصول (Accessibility Remediation Plan — Phase 4)

> **ملاحظة:** هذه خطة مقترحة فقط — لم يُنفَّذ أي تعديل بعد، ولن يبدأ التنفيذ إلا بعد موافقتك الصريحة.

---

## الدفعة 4A — الأولوية P0: إصلاح تباين الألوان (`WCAG 1.4.3`)
- **المخالفات المستهدفة:** `WCAG-01` (6 عقد `axe serious` + 12 عينة تباين `3.12:1`).
- **الإصلاح المقترح:** استبدال `#149fbe` في `.btn-primary` و`.btn-outline` وروابط الجداول التشغيلية بـ `var(--primary-cyan-aa)` (`#0b6b82`، `5.97:1`) و`var(--primary-cyan-text-aa)` (`#0b6378`، `6.55:1`) مع الإبقاء التام على `#149fbe` للهوية والحدود.
- **الملفات المتوقع تأثرها:** `public/css/portal-theme.css`، `public/css/operations-workspace.css`، `resources/css/design-system.css`.
- **التأثير على الهوية البصرية:** طفيف ومضبوط (تغميق درجة السماوي في النصوص/الأزرار فقط مع الحفاظ على نفس العائلة اللونية اليمنية والذهبي `#d9b83f`).
- **التحقق:** إعادة تشغيل `e2e/a11y.spec.js` وفحص التباين على الصفحات الـ26 (`0` مخالفات `color-contrast`).

## الدفعة 4B — الأولوية P1: لوحة المفاتيح وأهداف اللمس وتسلسل العناوين (`2.1.1`, `2.5.8`, `1.3.1`)
- **المخالفات المستهدفة:** `WCAG-02`, `WCAG-03`, `WCAG-04`.
- **الإصلاح المقترح:**
  1. إضافة `tabindex="0"` و`role="region"` و`aria-label` لحاويات `.ops-table-wrap` وجدول `/citizen/applications`.
  2. رفع `min-height` إلى `44px` (أو `≥ 24px` كحد أدنى) لروابط صفحات `/services/*`، رابط «مساحة الموظف/الإدارة»، رابط بوابة البريد، وتغليف checkboxes/radios بـ`label` بمساحة لمس مريحة.
  3. إزالة ازدواجية `<h1>` في `/verify` و`/appointments/book` و`/terms` و`/postal/*` وإضافة `scope="col"` لرؤوس الجداول الأساسية.
- **الملفات المتوقع تأثرها:** `resources/views/citizen/applications/index.blade.php`، `resources/views/admin/reports/_body.blade.php`، `resources/views/layouts/public.blade.php`، `resources/views/postal/layout.blade.php`، `public/css/portal-theme.css`، `public/css/postal-network.css`.
- **التحقق:** `axe-core` على `1440px` و`320px` + فحص Playwright للأبعاد و`h1Count === 1` على الصفحات الـ26.

## الدفعة 4C — الأولوية P2: النصوص البديلة للطباعة وربط أخطاء النماذج (`1.1.1`, `3.3.1`)
- **المخالفات المستهدفة:** `WCAG-05` + تعميم `aria-required` و`aria-errormessage`.
- **الإصلاح المقترح:** إضافة `alt` للصور الـ7 في قوالب الطباعة والمعاينة، وتعميم ربط الأخطاء في النماذج عبر مكوّن حقل موحد.
- **التحقق:** فحص Blade ثابت (`imgNoAltCount === 0`) + اختبارات PHPUnit وPlaywright.
