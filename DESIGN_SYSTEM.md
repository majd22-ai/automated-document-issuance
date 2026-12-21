# نظام التصميم الموحد — `DESIGN_SYSTEM.md`

مرجع مختصر للهوية البصرية، متغيرات التصميم (Design Tokens)، وقواعد واجهات RTL في منصة `e-issuance`.  
**المصدر:** مستخرج فعليًا من [HCI_PHASE2_DESIGN_TOKENS.md](HCI_PHASE2_DESIGN_TOKENS.md) و[HCI_PHASE3_DESIGN_SYSTEM.md](HCI_PHASE3_DESIGN_SYSTEM.md) دون تغيير الألوان أو الطابع الرسمي القائم.

---

## 1. مبادئ الهوية
- **طابع حكومي رسمي وهادئ** باللغة العربية الكاملة (`dir="rtl"`).
- **الحالات قبل الشاشات:** كل مكوّن يغطي حالات الاستخدام (default / hover / focus / disabled / loading / error / empty).
- **اللون لا يحمل المعنى وحده:** تُقرن كل حالة لونية بنص أو أيقونة أو موضع واضح.
- **المرجع الفعلي:** القيمة المحسوبة في المتصفح (`platform-colors.css` و`portal-theme.css` بعد Vite) هي القيمة المعتمدة.

---

## 2. الألوان المعتمدة (Effective Semantic Tokens)

| الدور الدلالي | المتغير الحالي | القيمة الفعالة | الاستخدام |
| --- | --- | --- | --- |
| أساسي العلامة | `--primary-cyan` | `#149fbe` | الهوية البصرية، الحدود، العناصر الزخرفية (موحد بين `design-system.css` و`platform-colors.css`) |
| تفاعل الأساسي | `--primary-cyan-hover` | `#107f98` | Hover/Focus للعناصر الأساسية |
| أساسي متباين AA | `--primary-cyan-aa` | `#0b6b82` | الأزرار ذات النص الأبيض والبطاقات النشطة (`≥ 5.9:1` WCAG 2.2 AA) |
| تفاعل متباين AA | `--primary-cyan-aa-dark` | `#085466` | حالة Hover للأزرار المتباينة |
| نص أساسي متباين AA | `--primary-cyan-text-aa` | `#0b6378` | الروابط والعناوين والأيقونات فوق الخلفية البيضاء/الفاتحة |
| خلفية أساسية خفيفة | `--primary-cyan-light` | `#edf9fc` | خلفيات الشارات والأقسام اللطيفة |
| ذهبي الهوية | `--primary-gold` | `#d9b83f` | الفواصل الذهبية، حدود التركيز والهوية |
| ذهبي خفيف | `--primary-gold-light` | `#f5e9b9` | خلفيات التنويه والشارات |
| داكن رئيسي | `--primary-black` | `#080808` | الأشرطة والأزرار الداكنة |
| سطح الصفحة/البطاقة | `--background-main` | `#FFFFFF` | الخلفية الرئيسية والبطاقات |
| سطح ثانوي | `--background-secondary` | `#F5F5F5` | الأسطح المساندة |
| سطح ناعم | `--background-soft` | `#F9FAFB` | مناطق التجميع الهادئة |
| رأس الجدول | `--background-table-header` | `#F3F8FA` | صفوف العناوين في الجداول |
| نص رئيسي | `--text-main` | `#30343b` | العناوين والنصوص الأساسية |
| نص ثانوي | `--text-secondary` | `#60666d` | الأوصاف والتلميحات |
| نص باهت AA | `--text-muted` / `--text-muted-aa` | `#555d66` | التسميات المساعدة بوضوح متوافق مع WCAG AA |
| نص فرعي AA | `--text-subtle-aa` | `#4f575f` | عدادات وتسميات واجهات التصفية والتقويم |
| حدود خفيفة | `--border-light` | `#e2e7eb` | حدود البطاقات |
| حدود البطاقة الهوائية | `--border-card` | `#e3e3e3` | بطاقات الخدمات والوصول السريع (`--radius-card-lg: 1rem`) |
| ظل البطاقة الهوائية | `--shadow-card-airy` | `0 17px 33px -2px rgba(28, 39, 49, 0.05)` | الارتفاع اللطيف للبطاقات (مستوحى من أبشر) |
| حدود الحقول | `--border-input` | `#D6DDE3` | حقول الإدخال |
| نجاح | `--success` / `--success-light` | `#28A745` / `#E6F4EA` | الحالات المكتملة والمعتمدة |
| تحذير | `--warning` / `--warning-light` | `#FFC107` / `#FFF8E1` | التنبيهات وحالات الانتظار |
| خطأ/خطر | `--danger` / `--danger-light` | `#DC3545` / `#FDEAEC` | الأخطاء والإجراءات المدمرة |
| معلومات | `--info` / `--info-light` | `#17A2B8` / `#E3F4F7` | الملاحظات الإرشادية |

---

## 3. الطباعة (Typography)
- **العائلة:** خطوط النظام (`system-ui, sans-serif`) للعمل الكامل دون اتصال بالإنترنت (Offline).
- **الأحجام القياسية:**
  - النص الأساسي: `16px` / ارتفاع سطر `1.7`.
  - عناصر التحكم (`.btn`, `.form-control`): `15px`.
  - الجداول والتلميحات (`.text-sm`): `14px`.
  - التسميات الصغيرة (`.text-muted`): `13px`.
- **الأوزان:** `400` عادي، `600` متوسط، `700` عريض، `800` عناوين بارزة.

---

## 4. التخطيطات والمكونات الأساسية
- **التخطيط العام (`layouts/public.blade.php`):** يخدم البوابة العامة، المواطن، الموظف، والمدير، ويحمّل:
  - رابط تخطّي المحتوى (`gov-skip-link`).
  - `design-system.css` و`citizen.css` (عبر Vite) + `platform-colors.css` + `portal-theme.css`.
  - `form-errors.js` تلقائيًا عند وجود أخطاء تحقق.
- **بوابة البريد (`postal/layout.blade.php`):** تخطيط مستقل معزول؛ زُوّد برابط تخطّي المحتوى (`postal-skip-link`) و`form-errors.js`.
- **نوافذ التأكيد (`components/confirm-dialog.blade.php`):** عنصر `<dialog>` دلالي يدعم Focus Trap، زر الإلغاء كتركيز افتراضي، `Escape`، وحالة `aria-busy`؛ يُربط تصريحيًا بالنماذج المدمرة عبر `public/js/confirm-form.js` دون سكربتات مدمجة (متوافق مع `CSP`).
- **التقويم الشهري للمواعيد (`public/js/appointments-calendar.js` + `public/js/portal-demo.js`):** عرض شهري تفاعلي RTL لصفحة المواعيد الفعلية `/citizen/appointments` والمعاينة `/appointments/book` مع تمييز اليوم والمواعيد المحجوزة ودعم `aria-live="polite"`.
- **مقياس قوة كلمة المرور ومؤشر التحميل (`public/js/password-strength.js` + `public/js/ux-polish.js`):** مقياس حي لقوة كلمة المرور مع قائمة معايير وإعلانات `role="status"`، وحالة تحميل غير معطّلة عند إرسال النماذج + أداة `.ux-skeleton` متوافقة مع `prefers-reduced-motion`.
- **صفحات الأخطاء (`resources/views/errors/`):** صفحات عربية مستقلة (`403`, `404`, `419`, `500`) بنفس الهوية البصرية وأزرار عودة واضحة.

---

## 5. قواعد RTL وإمكانية الوصول
- استخدام الخصائص المنطقية (`margin-inline`, `padding-inline`, `inset-inline-start`, `border-inline-start`) بدل اليمين/اليسار الثابت.
- عزل الأرقام المرجعية والرموز اللاتينية بـ `dir="ltr"`.
- إبقاء حد أدنى لمساحة اللمس (`min-height: 44px`) في الأزرار وحقول الإدخال.
- ربط كل خطأ تحقق بالحقل المقابل عبر `aria-invalid` و`aria-describedby`.
- عدم استخدام Inline Scripts للحفاظ على سياسة `CSP` (`script-src 'self'`).
