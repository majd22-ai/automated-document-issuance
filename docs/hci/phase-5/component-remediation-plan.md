# خطة تنفيذ نظام المكونات وتوحيد التوكنز (Component Remediation Plan — Phase 5)

> **ملاحظة:** خطة مقترحة فقط — لم يُنفَّذ أي تعديل ولن يبدأ قبل موافقتك الصريحة.

---

## الدفعة 5A — الأولوية P1: توحيد الأزرار وحاويات الجداول وعناوين الصفحات
- إنشاء `<x-ui.table-wrap>` وتطبيقه على `/citizen/applications` و`/admin/reports` و`/employee/applications`.
- توحيد تباين `.btn-primary`/`.btn-outline` وارتفاعها (`min-height: 44px`) في `portal-theme.css` و`postal-network.css`.
- حل تعارض `--radius-button` (`5px` vs `10px`) و`--radius-card` (`9px` vs `12px`) بتوثيق القيمة المعتمدة فعليًا في المتصفح وإزالة التعارض في `design-system.css` أو `portal-theme.css` دون تغيير الشكل المعتمد.
- **الجهد والمخاطر:** جهد منخفض–متوسط (2–3 ساعات) | مخاطر منخفضة.
- **التحقق:** `npm run build` + `e2e/a11y.spec.js` (26 صفحة × 5 مقاسات) + `e2e/smoke.spec.js`.

## الدفعة 5B — الأولوية P2: المكونات المشتركة وتقليص `style=` المضمنة
- إنشاء `<x-ui.status-badge>` و`<x-ui.empty-state>` وتطبيقهما تدريجيًا في بوابات المواطن والموظف والمدير.
- تقليص الأنماط المضمنة الأعلى تكرارًا (`padding:1.5rem`, `overflow-x:auto`) ونقلها إلى فئات CSS نظيفة.
- مراجعة الألوان الحمراء Hardcoded واستبدالها بمتغيرات `--danger` / `--danger-text-aa`.
- **الجهد والمخاطر:** جهد متوسط (4–6 ساعات) | مخاطر منخفضة–متوسطة.
- **التحقق:** PHPUnit `Unit,Feature` + `scripts/test_blade.php` + لقطات Before/After.

## الدفعة 5C — الأولوية P3: التنظيف التقني غير المرئي للمستخدم
- التحقق من الملفات غير المستدعاة (`resources/views/welcome.blade.php`, `resources/views/components/integration-rules-editor.blade.php`, المتغيرات الـ7 غير المستخدمة، وملفات CSS غير المحمّلة في `resources/css/`) وأرشفتها أو إزالتها فقط بعد موافقة صريحة.
- **الجهد والمخاطر:** جهد منخفض (1–2 ساعة) | مخاطر منخفضة (مع مراجعة Graphify قبل أي حذف).
