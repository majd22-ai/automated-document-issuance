# تقرير اتساق المكونات وربط Design Tokens (Component Consistency & Token Mapping)

**المصدر:** [component-matrix.json](component-matrix.json) و[design-token-mapping.json](design-token-mapping.json) مقابل `docs/hci/phase-2/design-tokens.json`.

---

## 1. ملخص ربط Design Tokens (بدون أي تعديل فعلي)

| المؤشر | القيمة المقاسة |
| --- | ---: |
| ملفات CSS المفحوصة (`public/css` + `resources/css`) | **32** |
| متغيرات `:root` الفعالة في مرجع Phase 2 | **43** |
| إجمالي المتغيرات المعرفة عبر كل ملفات CSS | **52** (منها 45 مستخدمة فعليًا) |
| متغيرات معرفة وغير مستخدمة (`unusedTokens`) | **7** (`--primary`, `--font-sans`, `--background-secondary`, `--background-footer`, `--sidebar-width`, `--topbar-height`, `--radius-panel`) |
| متغيرات بها تعارض Cascade (`cascadeConflicts`) | **3** (`--radius-button`, `--radius-card`, `--profile-label-width`) |
| قيم ألوان Hardcoded خارج `:root` في ملفات CSS | **860** |
| سمات `style=` مضمنة في قوالب Blade | **875** |

---

## 2. تحليل أوجه عدم الاتساق بين المكونات المتشابهة

1. **الأزرار (Buttons):**
   - `.btn-primary` و`.btn-outline` تستخدمان `#149fbe` (`3.12:1`) بينما `.gov-catalog-card__cta` و`.pd-button` تستخدمان `#0b6b82` (`5.97:1`).
   - `--radius-button` يعرّف بقيمتين متعارضتين: `10px` في `resources/css/design-system.css` مقابل `5px` في `public/css/portal-theme.css` (الفائز في Cascade هو `5px`).
   - ارتفاع الأزرار والروابط الشبيهة بالأزرار يتفاوت بين `19px` (في `/postal`) و`44px` (في الكتالوج والمواعيد).
2. **البطاقات (Cards):**
   - `--radius-card` متعارض بين `12px` (`design-system.css`) و`9px` (`portal-theme.css`)، بينما البطاقات الهوائية الجديدة تستخدم `--radius-card-lg: 1rem` (`16px`).
   - 6 فئات بطاقات متشابهة (`.card`, `.ops-card`, `.gov-service-card`, `.gov-catalog-card`, `.pd-card`, `.ux-calendar-card`) بـpadding وظلال غير موحدة.
3. **الحقول وأخطاء النماذج (Form Controls & Errors):**
   - وجود 3 أنماط لرسائل الخطأ (`.field-error`, `.server-field-error`, `.form-error`).
   - مربعات الاختيار والراديو بلا غلاف لمس موحد (`13px` في `/login` و`18px` في `/register`).
4. **الشارات والحالات الفارغة والجداول:**
   - 4 أنماط مختلفة للحالة الفارغة (`.empty-state`, `.ops-empty`, `.gov-catalog-empty`, `.pd-empty`).
   - 124 جدولًا في القوالب بدون مكوّن حاوية موحد يضمن `tabindex="0"` و`scope="col"`.
5. **مكونات متشابهة لا يُنصح باستبدالها عشوائيًا:**
   - مكونات `portal-demo` (`.pd-*`) معزولة داخل `[data-portal-demo]` لأغراض العرض الأكاديمي والطباعة؛ يجب الإبقاء على عزلها مع توحيد التباين والتوكنز فقط.
   - قوالب PDF والطباعة (`documents/*`) تحتاج CSS خاصًا متوافقًا مع `mPDF`/`dompdf` ولا يجوز دمجها مع `portal-theme.css`.
