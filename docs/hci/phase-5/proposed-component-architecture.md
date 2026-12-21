# معمارية نظام المكونات المقترحة (Proposed Component Architecture)

**القيود المعمارية المحترمة بالكامل:**
- Blade Components خالصة (Laravel 12) — **بلا Livewire أو Inertia أو React أو Vue**.
- CSS وVanilla JS الحاليان فقط مع التزام كامل بسياسة **`CSP script-src 'self'`** (صفر سكربتات مضمنة).
- الحفاظ التام على نظام تحميل CSS الحالي والهوية اليمنية (`#149fbe`, `#d9b83f`, `#080808`).

---

## المكونات المعيارية المقترحة (6 مكونات Blade خفيفة ومستهدفة)

| المكوّن المقترح | سبب الحاجة | الصفحات المستفيدة | الملفات المتوقع تأثرها | المخاطر وكيفية التحقق |
| --- | --- | --- | --- | --- |
| `<x-ui.table-wrap>` | إغلاق `WCAG-02` (`scrollable-region-focusable`) وتوحيد `.ops-table-wrap` بـ`tabindex="0"` و`role="region"` و`aria-label` | `/citizen/applications`, `/employee/applications`, `/admin/reports`, `/admin/users` | قوالب الجداول الأساسية + `operations-workspace.css` | مخاطر منخفضة جدًا؛ التحقق بـ `axe-core` عند `320px` و`1440px`. |
| `<x-ui.status-badge>` | توحيد شارات الحالات (`submitted`, `approved`, `rejected`, `issued`, `paid`, `due`) بألوان AA ونص عربي موحد | بوابات المواطن والموظف والمدير | قوالب الطلبات والمدفوعات + `portal-theme.css` | مخاطر منخفضة؛ التحقق باختبارات Feature + Playwright. |
| `<x-ui.empty-state>` | توحيد 4 أنماط متفرقة (`.empty-state`, `.ops-empty`, `.gov-catalog-empty`, `.pd-empty`) في مكوّن واحد | جميع القوائم والبحث والوثائق والمواعيد | القوالب التي تعرض قوائم فارغة | مخاطر منخفضة؛ فحص بصري على Desktop/Mobile. |
| `<x-ui.form-field>` | توحيد `<label>` و`hint` و`aria-invalid` و`aria-describedby` و`aria-errormessage` عبر النماذج | نماذج الدخول والتسجيل والملف الشخصي والخدمات | قوالب النماذج الجديدة والمُحدَّثة تدريجيًا | مخاطر متوسطة إذا عُمّم دفعة واحدة؛ يُطبق تدريجيًا على دفعات صغيرة مع PHPUnit. |
| `<x-ui.page-header>` | ضمان `<h1>` واحد فقط لكل صفحة وحل ازدواجية البانر/المحتوى (`WCAG-04`) | `/verify`, `/appointments/book`, `/terms`, `/postal/*` | `layouts/public.blade.php`, `postal/layout.blade.php` والصفحات الـ5 | مخاطر منخفضة؛ التحقق بـ `h1Count === 1` في Playwright. |
| `<x-ui.button>` | توحيد الارتفاع (`min-height: 44px`) والتباين (`--primary-cyan-aa` `#0b6b82`) وحالة التحميل `.is-loading` | جميع الصفحات العامة والتشغيلية | `portal-theme.css`, `operations-workspace.css`, `postal-network.css` | مخاطر منخفضة مع فحص بصري Before/After. |

---

## مبدأ التعايش التدريجي (Zero-Breakage Strategy)
- لا يُستبدل أي مكوّن قائم دفعة واحدة؛ تُبنى المكونات تحت `resources/views/components/ui/` وتُعتمد تدريجيًا بدءًا بالصفحات التي سجّلت مخالفات فعلية في Phase 4.
- تبقى مكونات الطباعة (`documents/*`) وبوابة العرض (`portal-demo`) معزولة لحماية توافق `mPDF` و`print` styles.
