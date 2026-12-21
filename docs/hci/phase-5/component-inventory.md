# المرحلة 5 — جرد مكونات الواجهة (Component Inventory)

**النوع:** جرد وتوثيق فقط — لا توحيد أو تعديل على أي مكوّن حالي  
**المصدر:** فحص 53 قالبًا في `resources/views/components/` + 32 ملف CSS (`public/css/` و`resources/css/`) + ملفات JS في `public/js/` + ربطها مع `docs/hci/phase-2/design-tokens.json`.  
**البيانات التفصيلية المهيكلة:** [component-matrix.json](component-matrix.json) و[design-token-mapping.json](design-token-mapping.json).

---

## 1. التصنيف الشامل للمكونات (الفئات الـ16)

| # | الفئة | مكونات Blade / CSS / JS الموجودة فعليًا | الحالة الحالية |
| --- | --- | --- | --- |
| 1 | **Layout Components** | `layouts/public`, `layouts/auth`, `postal/layout`, `page-banner`, `service-banner`, `workspace-dashboard`, `workspace-heading`, `operations-tool-fragment` (6 مكونات Blade + 3 تخطيطات) | `postal/layout` معزول عن `design-system.css` |
| 2 | **Navigation Components** | `public-header`, `public-footer`, قائمة الشريط الجانبي التشغيلي، رابط التخطي (`gov-skip-link`, `postal-skip-link`) (3 مكونات Blade + `portal-theme.js` + `footer-mobile.js`) | متسق في العام، منفصل في البريد |
| 3 | **Buttons** | فئات CSS: `.btn`, `.btn-primary`, `.btn-outline`, `.btn-secondary`, `.btn-danger`, `.gov-catalog-card__cta`, `.pd-button`, `.postal-submit-btn` (`347` عنصر `<button>` في القوالب) | **تفاوت ملحوظ** في الارتفاع (`19px–44px`) والـ radius (`5px` vs `10px`) والتباين (`3.12:1` vs `5.97:1`) |
| 4 | **Form Controls** | 5 مكونات Blade + `.form-control`, `.form-group`, `.form-label`, `password-visibility.js`, `password-strength.js`, `form-errors.js` (`203` نموذجًا) | تعدد أنماط الحقول وتفاوت حجم checkboxes/radios (`13–18px`) |
| 5 | **Cards** | 7 مكونات Blade (`service-catalog-card`, `identity-card-summary`, وغيرها) + `.card`, `.ops-card`, `.gov-service-card`, `.gov-catalog-card`, `.pd-card`, `.ux-calendar-card` | تفاوت radius (`9px` vs `12px` vs `16px`) وpadding وshadow |
| 6 | **Tables** | 1 مكوّن Blade + `124` جدولًا في القوالب + `.ops-table-wrap`, `.pd-table-wrap` | `300/401` خلية `<th>` بلا `scope`، وغياب `tabindex="0"` على الحاويات |
| 7 | **Alerts** | `.alert`, `.alert-success`, `.alert-danger`, `.alert-info`, `.pd-notice`, `operations/messages.blade.php` | متعددة الأنماط وبها ألوان حمراء Hardcoded متعددة |
| 8 | **Badges** | `.badge`, `.pd-badge`, `.gov-catalog-card__fee`, شارات الحالات التشغيلية | لا يوجد مكوّن Blade موحد `<x-status-badge>` |
| 9 | **Dialogs / Modals** | 2 مكوّن Blade (`confirm-dialog`, `review-image-dialog`) + `confirm-dialog.js` + `simulation-modals.js` (`27` وسم `<dialog>`) | جيد دلاليًا (يدعم `Escape`)، لكن بعض الحوارات مكررة في القوالب |
| 10 | **Tabs** | تبويبات/أزرار تصفية القطاعات `.gov-catalog-pill` وتبويبات المراحل في المعالجات | مبعثرة كفئات CSS موضعية دون مكوّن موحد |
| 11 | **Pagination** | `{{ $items->links() }}` الافتراضي من Laravel | يعمل جيدًا، يحتاج توحيد حجم أهداف اللمس على الجوال |
| 12 | **Toast Notifications** | `public/css/notification-toast.css` + إشعارات الجلسة | محمّلة للمستخدمين المصادقين فقط |
| 13 | **Empty States** | `.empty-state`, `.ops-empty`, `.gov-catalog-empty`, `.pd-empty` | 4 أنماط مختلفة للحالة الفارغة دون مكوّن Blade موحد |
| 14 | **Loading States** | `.btn.is-loading` (`ux-polish.js`), `.ux-skeleton`, `.postal-loading-spinner` | متوفرة في CSS/JS حديثًا لكنها غير موحدة مع البريد |
| 15 | **Service Components** | 29 مكوّن Blade (`service-catalog-card`, `requirements-result`, `attachment-list`, `request-details`, `identity-attestation-stamp`, `portal-demo`, وغيرها) | قلب المنصة؛ عالية التخصص ومستخدمة بكثافة |
| 16 | **Authentication Components** | نماذج `/login`, `/register`, `/forgot-password`, `/reset-password` + `registration.js` + `local-password-recovery.js` + `password-strength.js` | متماسكة وظيفيًا، وتحتاج توحيد حجم checkboxes و`.btn-primary` |

---

## 2. أعلى المكونات استخدامًا والمكونات غير المستخدمة

- **أكثر المكونات استخدامًا:** `icon` (`64` مرة)، `responsive-image` (`10`)، `workspace-heading` (`8`)، `requirements-result` (`7`)، `workspace-dashboard` (`7`)، `identity-attestation-stamp` (`5`)، `request-details` (`5`)، `review-image-dialog` (`5`).
- **مكوّن بلا استدعاء مباشر مرصود:** `resources/views/components/integration-rules-editor.blade.php` (`usageCount = 0` — يُراجع قبل أي حذف مستقبلي للتأكد من عدم استدعائه ديناميكيًا).
