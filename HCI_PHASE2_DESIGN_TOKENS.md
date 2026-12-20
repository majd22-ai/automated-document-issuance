# المرحلة 2 — تحليل الهوية البصرية واستخراج Design Tokens

**النوع:** تدقيق وتوثيق فقط — لا إعادة تصميم ولا تعديل تنفيذي  
**المرجع السابق:** `HCI_PHASE1_UI_UX_AUDIT.md` (قُرئ كاملًا قبل البدء)  
**الأدلة:** `docs/hci/phase-2/raw-css-analysis.json`، `docs/hci/phase-2/computed-styles.json`، `docs/hci/phase-2/design-tokens.json`  
**فحص المتصفح:** Playwright الحالي دون تعديل إعداداته — 14 صفحة عامة × 5 مقاسات = 70 قياسًا، كلها HTTP 200، وبمتغيرات جذر محسوبة عددها 43 في كل الصفحات.

> **قاعدة الهوية:** لم تُقترح أي ألوان أو خطوط جديدة. كل القيم هنا مستخرجة كما هي؛ و«الأسماء الموحدة» في §12 مقترحات تسمية مستقبلية فقط.

---

## 1. الملخص التنفيذي

| الفئة | العدد المستخرج |
|---|---:|
| متغيرات `:root` الفعالة على الصفحات العامة | **43** |
| — ألوان (خلفية/نص/حدود/حالة/علامة) | 28 |
| — خطوط | 2 |
| — أبعاد تخطيط | 3 |
| — أنصاف أقطار | 5 |
| — ظلال | 3 |
| — انتقالات/حركة | 2 |
| قيم ألوان نصية مختلفة (lexical) في CSS المحمّل | **310** |
| نقاط توقف مختلفة | **17** |
| ملفات CSS محمّلة فعليًا (في سياق ما) | 26 |

أهم ثلاث نتائج:

1. **تعارض قيم cascade مقصود فعليًا لكنه غير موثّق:** `platform-colors.css` يُحمَّل بعد حزمة Vite فيعيد تعريف ألوان العلامة بقيم مختلفة عن `design-system.css`، و`public/css/portal-theme.css` يعيد تعريف نصفي قطر (`radius-button/card`) بقيم مختلفة. القيم الفعالة المحسوبة في المتصفح هي قيم الملف المتأخر دائمًا.
2. **310 قيم لونية مختلفة** في الملفات المحمّلة (أكثرها `#fff` ×103)، بينما المتغيرات المعرّفة 28 لونًا فقط — أي أغلب الألوان Hardcoded داخل المكونات والملفات الفرعية.
3. **لا خطوط ويب محمّلة إطلاقًا:** لا `@font-face` ولا Google Fonts في CSS المحمّل؛ كل النصوص بـ`system-ui, sans-serif` النظامية.

---

## 2. مصادر التصميم الفعلية وخريطة تحميل CSS

### 2.1 ما يثبته المتصفح (Performance Resources)

في كل الصفحات العامة العادية ظهرت نفس السبع حزم CSS:

```text
/build/assets/design-system-*.css   (من resources/css/design-system.css عبر Vite)
/build/assets/citizen-*.css         (من resources/css/citizen.css عبر Vite)
/css/platform-colors.css
/css/portal-theme.css
/css/password-visibility.css
/css/service-banner.css
/css/icons.css
```

استثناءات مضافة أثبتها المتصفح: `portal-demo.css` في حجز المواعيد، `registration.css` في التسجيل، `local-password-recovery.css` في الاستعادة (والتسجيل).

### 2.2 خريطة Layout → صفحات → CSS → Tokens

| Layout | الصفحات | CSS المحمّل | Tokens الفعالة |
|---|---|---|---|
| `layouts/public` (+`auth` يرثه) | كل العام/المواطن/الموظف/المدير | الأساسيات السبع أعلاه دائمًا؛ وعند المصادقة: `notification-toast`+`mock-wallet-payment`؛ وعند مساحة العمليات: `operations-workspace`؛ ومع المحاكاة: `operations-tools`+`identity-workflow`+`demo-civil-registry`+`identity-attestation`؛ وبدفعات صفحات: `registration`، `local-password-recovery`، `service-detail`، `identity-card-wizard`، `lost-cards`، `request-wizard`، `simulation-modals`، `service-settings`، `activation-visit`، `account-activation`، `portal-demo` | 43 متغيرًا من `design-system` كما عُدّلت لاحقًا بـ`platform-colors` و`portal-theme` |
| `postal/layout` | بوابة البريد فقط | `platform-colors` + `postal-network` + `service-banner` + `operations-workspace` — **بلا** `design-system`/`citizen`/`portal-theme` | ألوان platform المشتركة فقط؛ بقية القيم من ملفات البريد/التشغيل الخاصة |
| قوالب مستقلة (طباعة/معاينة) | `identity-workflow/print`، `passport/preview` | `platform-colors` + ملفها الخاص | جزئية حسب القالب |

### 2.3 تصنيف ملفات CSS بالأدلة

| التصنيف | الملفات |
|---|---|
| مستخدم دائمًا (عام) | `resources/css/design-system.css`، `resources/css/citizen.css`، `public/css/platform-colors.css`، `portal-theme.css`، `password-visibility.css`، `service-banner.css`، `icons.css` |
| مستخدم مشروطًا (حسب الدور/المسار/المكوّن) | باقي ملفات `public/css` الـ17: `notification-toast`، `mock-wallet-payment`، `operations-workspace`، `operations-tools`، `identity-workflow`، `demo-civil-registry`، `identity-attestation`، `registration`، `local-password-recovery`، `service-detail`، `identity-card-wizard`، `lost-cards`، `request-wizard`، `simulation-modals`، `service-settings`، `activation-visit`، `account-activation`، `portal-demo`، `postal-network` |
| مبني بـVite لكن لا Blade يحمّله حاليًا | `resources/css/public.css` (مدخل Vite)، `resources/js/homepage-fix.js` (مدخل Vite) — لا استدعاء `@vite` لهما في القوالب المفحوصة |
| مستخدم لصفحة يتيمة فقط | `resources/css/app.css` (Tailwind) — يستدعيه `welcome.blade.php` فقط، ولا مسار له في `routes/` |
| لم يُعثر على أي تحميل | `resources/css/admin.css`، `employee.css`، `portal-theme.css` (نسخة ثانية تكرر قيم platform)، `homepage-fix.css` |

> ملفات JavaScript المؤثرة في المظهر/الحالات (جُردت ولم تُعدَّل): `portal-theme.js` (قوائم)، `form-errors.js` (حالات الحقول)، `request-wizard.js` و`registration.js` (خطوات)، `operations-workspace.js`/`operations-tools.js` (مساحة العمل)، `mock-wallet-payment.js` و`simulation-modals.js` (نوافذ)، `password-visibility.js`.

---

## 3. جدول Design Tokens للألوان

القيمة الفعالة = المحسوبة في المتصفح على الصفحات العامة. عند التعارض يُذكر المصدر الفائز.

| Token الحالي | الاسم المستقبلي المقترح | القيمة الفعالة | الاستخدام | مصدر القيمة الفعالة | تعريفات أخرى متعارضة |
|---|---|---|---|---|---|
| `--primary-cyan` | `color.brand.primary` | `#149fbe` | روابط وأزرار أساسية وروابط نشطة | platform-colors (بعد Vite) | design-system: `#1CA7C9` |
| `--primary-cyan-hover` | `color.brand.primary-hover` | `#107f98` | Hover للأساسي | platform-colors | design-system: `#168EAB` |
| `--primary-cyan-light` | `color.brand.primary-soft` | `#edf9fc` | خلفيات خفيفة وشارات | platform-colors | design-system: `#EAF7FB` |
| `--primary-gold` | `color.brand.accent` | `#d9b83f` | فواصل ذهبية وتفاصيل هوية | platform-colors | design-system: `#DDBB4D` |
| `--primary-gold-light` | `color.brand.accent-soft` | `#f5e9b9` | خلفيات ذهبية خفيفة | platform-colors | design-system: `#F3DE9A` |
| `--primary-black` | `color.ink.strong` | `#080808` | زر ثانوي/داكن | platform-colors | design-system: `#000000` |
| `--primary` | `color.brand.primary` (alias) | `var(--primary-cyan)` | اختصار قديم | platform-colors | — |
| `--text-main` | `color.text.primary` | `#30343b` | نص أساسي وعناوين | platform-colors | design-system: `#333333` |
| `--text-secondary` | `color.text.secondary` | `#60666d` | نص ثانوي وتذييل/تلميح | platform-colors | design-system: `#555555` |
| `--text-muted` | `color.text.muted` | `#777777` | نص باهت (لم يُعدَّل) | design-system | — |
| `--text-white` | `color.text.inverse` | `#FFFFFF` | نص على داكن | design-system | — |
| `--background-main` | `color.surface.page` | `#FFFFFF` | خلفية الصفحة/البطاقات | design-system (ويُكتب `#fff` Hardcoded كثيرًا) | — |
| `--background-secondary` | `color.surface.subtle` | `#F5F5F5` | أسطح ثانوية | design-system | بدائل Hardcoded قريبة: `#faf9f5`×7، `#f9fafb`×5 |
| `--background-soft` | `color.surface.soft` | `#F9FAFB` | أسطح ناعمة/Scrollbar | design-system | — |
| `--background-table-header` | `color.surface.table-header` | `#F3F8FA` | رأس الجداول | design-system | جداول تشغيلية بقيم خاصة |
| `--background-table-hover` | `color.surface.table-hover` | `#F9FCFD` | Hover صفوف | design-system | — |
| `--background-footer` | `color.surface.footer` | `#555555` | تذييل (تعريف؛ الفعلي من portal-theme) | design-system | التذييل الفعلي بخلافات portal-theme |
| `--border-light` | `color.border.light` | `#e2e7eb` | حدود بطاقات/فواصل | platform-colors | design-system: `#D9E3E8` |
| `--border-soft` | `color.border.soft` | `#EAEAEA` | حدود خفيفة وتنقلات | design-system | مقاربات Hardcoded متعددة |
| `--border-input` | `color.border.input` | `#D6DDE3` | حدود الحقول | design-system | حقول تشغيلية بقيم أخرى |
| `--success` (+`-light`) | `color.status.success(-soft)` | `#28A745` / `#E6F4EA` | نجاح | design-system | أشكال شارات/تنبيهات خاصة |
| `--warning` (+`-light`) | `color.status.warning(-soft)` | `#FFC107` / `#FFF8E1` | تحذير (نص أصفر داكن مخصص `#B8860B` للشارات) | design-system | — |
| `--danger` (+`-light`) | `color.status.danger(-soft)` | `#DC3545` / `#FDEAEC` | خطأ/حذف | design-system | ألوان حمراء Hardcoded كثيرة: `#991b1b`، `#b91c1c`، `#b42318` |
| `--info` (+`-light`) | `color.status.info(-soft)` | `#17A2B8` / `#E3F4F7` | معلومات | design-system | قريبة جدًا من cyan العلامة |

**ملاحظات لونية موثّقة:**

- 310 قيم لونية نصية مختلفة في CSS المحمّل؛ الأعلى `#fff` ×103 تليها `#ffffff` ×7 — أي تمثيلان للون نفسه غير موحّدين نصيًا.
- أحمر موزّع: تعريف `--danger` واحد مقابل عائلة Hardcoded (`#991b1b`، `#b91c1c`، `#a51d22`، `#b42318`…) في ملفات المحفظة/المحاكاة/التنبيهات.
- لا توجد قاعدة لونية لحالات Disabled موحّدة بالمتغيرات؛ تُعالج موضعيًا.
- Hover/Focus الأساسي يأتي من المتغيرات (`.btn-primary:hover` بلون hover + ظل صغير + رفع 1px) بينما Focus الحقول بحدود cyan وظل حلقي `rgba(28,167,201,.15)` Hardcoded.

---

## 4. جدول Typography

| العنصر | القيمة الفعالة (متصفح) | المصدر | ملاحظة |
|---|---|---|---|
| عائلة الخط | `system-ui, sans-serif` في كل الصفحات | `--font-arabic/--font-english` في design-system | لا `@font-face` ولا Google Fonts إطلاقًا |
| حجم Body | `16px` | `html{font-size:16px}` + body | ثابت على كل الصفحات |
| ارتفاع سطر Body | `1.7` (تعريف) | design-system | قيم فعلية منتشرة: 1.9×17، 1.8×14، 2×8 في ملفات فرعية |
| H1 (محسوب) | 22px (دخول) حتى 32px؛ على Mobile حتى 20px لبعض الصفحات | تعارض: أصناف `.text-h1{34px}` + بنرات بحجومها + Inline في Auth | 4 مقاسات مختلفة للحظة نفسها دلاليًا |
| H2 (محسوب) | 17–29px (Desktop)، 17–24px (Mobile) | Banner + صفحات + `.text-h2{27px}` | 6 مقاسات مختلفة |
| نص أساسي/ثانوي | `.text-body{16px}`، `.text-sm{14px}`، `.text-muted{13px}` | design-system | — |
| تسميات الحقول | 15px/600 | `.form-label` | حقول تشغيلية بأحجام 12–14px موضعيًا |
| أزرار | 15px/600 (و`.btn-lg` ‏16px، `.btn-sm` ‏14px) | design-system | أزرار خدمات عامة 14px/700 (portal-theme) |
| جداول | 14px، رأس 600 | `.table` في design-system | جداول مساحة العمل بأحجامها الخاصة |
| أوزان مستخدمة | 700 (الأكثر) ثم 600 ثم 800 و400 | عدّ CSS | لا متغيرات أوزان |

---

## 5. جدول Spacing وSizing

| الفئة | القيم الفعالة/المتكررة | المصدر | ملاحظة |
|---|---|---|---|
| عرض المحتوى | `--content-max-width:1280px` + حشوة جانبية 24px (`.container`) | design-system | بوابات تشغيلية بعروضها الخاصة |
| الشريط الجانبي | `--sidebar-width:260px` | design-system | يُستخدم في مساحة العمليات فعليًا بقيم portal/ops |
| ارتفاع الشريط العلوي | `--topbar-height:70px` | design-system | البنر الفعلي أطول بكثير (صور) |
| حشوة زر أساسي | `12px 24px` (محسوب) | `.btn` | بدائل محسوبة: `14px 32px` (كبير)، `7px 14px` (زر خدمات) |
| ارتفاع حقل | `46px` (تعريف `.form-control`)؛ محسوب فعليًا ارتفاعات/حشوات متغيرة | design-system | حقول بحث تشغيلية 40–42px |
| بطاقة مصادقة | `max-width:480px`، حشوة `40px 36px 32px` | citizen.css | تُحسب أكبر بطاقة على Mobile |
| تباعد متكرر | 0، 12px، 8px، 10px، 16px، 14px، 24px، 18px، 20px، 1rem… | عدّ كل المحمّل | لا مقياس-spacing بمتغيرات؛ أرقام مباشرة |
| أدوات مسافات | `.gap-1/2/3` = 8/16/24 و`.mt-1..4`/`.mb-1..4` = 8/16/24/32 | design-system | استخدامها الفعلي محدود مقابل المباشر |
| أهداف لمس صغيرة | 38px (بدء خدمة/ترقيم)، 32px (تفاصيل/نسخ صورة)، 34px (نوافذ تجريبية)، 42px (أزرار عمليات) | portal-theme/design-system/ops | دون الحد المستهدف 44px (مرحلة لاحقة بموافقتك) |

---

## 6. جدول Radius وBorders وShadows

| الفئة | المعرّف في design-system | الفعال في المتصفح | الاستخدام/التكرار | ملاحظة |
|---|---|---|---|---|
| `--radius-input` | 8px | **8px** | var مستخدم ×16 | متسق نسبيًا |
| `--radius-button` | 10px | **5px** (portal-theme يفوز) | أزرار محسوبة 5px أو 0px بمواضع | تعارض cascade رئيسي |
| `--radius-card` | 12px | **9px** (portal-theme يفوز) | بطاقات محسوبة 9px | تعارض cascade رئيسي |
| `--radius-panel` | 14px | 14px عند الاستخدام | استخدام متغير محدود | معظم اللوحات Hardcoded |
| `--radius-dialog` | 16px | 16px عند الاستخدام | حوارات | بطاقة المصادقة Hardcoded بـ16px |
| Border Width | — | 1px ×155، 2px ×9، 3px ×6 | الغالب 1px | حدود جانبية 4px للتنبيهات (border-right) |
| `--shadow-small` | `0 2px 6px rgba(0,0,0,.06)` | كما هو | استخدام var ×5 | — |
| `--shadow-card` | `0 4px 12px rgba(0,0,0,.08)` | كما هو عند الاستخدام | استخدام var ×1 | معظم ظلال البطاقات Hardcoded مختلفة |
| `--shadow-dialog` | `0 12px 32px rgba(0,0,0,.12)` | كما هو عند الاستخدام | نادر | بطاقة الدخول بظل خاص `0 8px 32px .10` |
| Focus الحقول | — | حد cyan + حلقة `0 0 0 3px rgba(28,167,201,.15)` | Hardcoded rgba مشتق من cyan القديم | لا يتبع `--primary-cyan` الفعال آليًا |

---

## 7. Breakpoints وResponsive Rules

قيم `max/min-width` المميزة في CSS المحمّل (17 قيمة):

| النقطة | 480 | 520 | 600 | 639 | 640 | 650 | 680 | 700 | 720 | 760 | 767 | 800 | 850 | 900 | 1000 | 1023 | 1100 |
|---|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|---:|
| التكرار | 2 | 1 | 9 | 1 | 5 | 1 | 1 | 2 | 1 | 2 | 3 | 1 | 1 | 4 | 1 | 1 | 2 |

ملاحظات: لا نظام نقاط توقف بمتغيرات؛ قيم متقاربة مزدوجة (639/640، 767 دون 768 إلا بلا تكرار، 1023 بدل 1024)؛ وشبكات design-system تستخدم 1100/1023/639 بينما مكونات الصفحات تستخدم غيرها. رغم ذلك، أثبت فحص المرحلة 1 صفر تجاوز أفقي في الصفحات العامة على المقاسات الخمسة.

---

## 8. جرد مكونات الواجهة

| المكوّن | الملفات/الأصناف | الحالات الموجودة | الاتساق والملاحظات |
|---|---|---|---|
| أزرار | `.btn` + primary/outline/secondary/success/danger/warning/sm/lg/block (design-system)؛ `.service-start-button`/`.service-details-link` (portal-theme) | hover/focus/disabled موضعية | `btn-danger` مستخدم مرتين فقط في القوالب؛ أزرار الخدمات بنصف قطر/ارتفاع مختلفين عن `.btn` |
| حقول إدخال | `.form-control` (46px/8px)، حقول تشغيلية في operations، حقول مصادقة في citizen | focus، invalid (border danger) | ارتفاعات 40–46px متفاوتة؛ `is-invalid` معرف لكن ربط الرسالة يعتمد JS/يدوي |
| قوائم منسدلة | `<select>` أصيلة بكلاسات الصفحة | native | لا مكوّن موحّد؛ ارتفاعات حسب الصفحة |
| اختيار/مربعات | radio بطاقات التسجيل، checkbox الشروط/تذكرني | checked يدوي | أنماط موضعية غير موحدة |
| بطاقات | `.card` (تعريف) قليل الاستخدام الفعلي؛ بطاقات خدمات/إحصاءات/مصادقة خاصة | hover لبعضها | نصف قطر محسوب 9px رغم تعريف 12px |
| جداول | `.table`+`.table-wrapper` (wrapper غير مستخدم في أي قالب) + جداول تشغيلية خاصة | hover صفوف في ops | لا رأس ثابت؛ `scope` 101/401 |
| تنبيهات وأخطاء | `.alert-*` ×96 استخدام، `.form-error` | success/danger/warning/info | خطأ الحقل موحد جزئيًا (§6 المرحلة 1) |
| شارات حالات | `.badge-*` (25 استخدامًا) | success/warning/danger/info/cyan | ألوان نص warning مخصصة `#B8860B` |
| حوارات/نوافذ | `confirm-dialog` (<dialog>)، مودالات محفظة/محاكاة/تفعيل خاصة | trap في confirm-dialog فقط كاملًا | أنماط متعددة بلا مدير موحّد |
| تنقل | public-header (قوائم منسدلة)، operations-sidebar، gov footer | expanded/current | حالة Current ناقصة في الهيدر العام |
| تبويبات | passport-manage (tablist كامل) | selected/أسهم RTL | موضع واحد مكتمل؛ غيره تبويبات بسيطة |
| ترقيم | `.pagination` (38px) | hover/active | أقل من هدف اللمس المستهدف |
| تحميل/فراغ | سبينرات موضعية، حالات فراغ نصية/بطاقة واحدة غنية | جزئي | لا Skeleton ولا مكوّن فراغ معياري |
| إشعارات | Toast أحادي + announcer | auto-dismiss 5s | بلا زر إغلاق |

---

## 9. تحليل التكرار والتعارض

| الرقم | التعارض/التكرار | الدليل | الأثر |
|---|---|---|---|
| DC-01 | ألوان العلامة معرفة مرتين بقيمتين؛ الفائز هو المتأخر (`platform-colors`) | design-system:9-14 مقابل platform-colors:3-8؛ والمتصفح يحسب قيم platform | أي تعديل future على design-system لن يظهر للألوان المُعاد تعريفها |
| DC-02 | نسخة ثالثة ميتة من تعريفات الألوان ونصف القطر في `resources/css/portal-theme.css` | لا تحميل لها في أي Blade (بحث شامل) لكنها تكرر قيم platform | التباس عند الصيانة |
| DC-03 | `--radius-button/card` تُعاد كتابتهما في portal-theme العام بقيم 5px/9px | computed على الصفحات | قيم design-system (10/12px) لا تصبح فعالة أبدًا |
| DC-04 | 310 قيم لونية Hardcoded مقابل 28 متغيرًا | عدّ آلي للملفات المحمّلة | التوحيد اللاحق يحتاج مسحًا ملفًا ملفًا؛ لا «استبدال لون» آليًا |
| DC-05 | تمثيلات مكافئة غير موحدة (`#fff`×103 و`#ffffff`×7 و`rgb(255,255,255)`) | عدّ ألوان | ضجيج إحصائي وصيانة |
| DC-06 | ظلال البطاقات/الحوارات Hardcoded مختلفة رغم وجود 3 توكنز ظل | عدّ box-shadow | عمق بصري متفاوت بين البوابات |
| DC-07 | أحجام خطوط px وrem مختلطة (px هي الغالبة) وارتفاعات سطر 1.4–2.0 | تحليل تكرار | إيقاع نصي متفاوت بين الصفحات |
| DC-08 | 862 سمة `style=` مضمّنة في القوالب | عدّ شامل | قيم بصرية خارج أي توكن |
| DC-09 | `.table-wrapper` معرّف وغير مستخدم؛ و`.card` قليل الاستخدام مقابل بطاقات خاصة | بحث قوالب | توكنز/أصناف «نظرية» لا تعكس الواقع |
| DC-10 | نقاط توقف متقاربة مزدوجة 639/640 وغياب 768 كقيمة مقصودة | عدّ media queries | سلوكيات حدّية مختلفة بين المكونات |
| DC-11 | `resources/css/public.css` و`app.css`/Tailwind لا يصلان فعليًا لصفحات التطبيق | لا `@vite` لهما إلا welcome اليتيمة | افتراض «Tailwind يحرّك الواجهة» خاطئ حاليًا |

---

## 10. الفروقات بين البيئات والـLayouts

| وجه المقارنة | عام/مواطن/موظف/مدير | مصادقة | بريد | طباعة/معاينة مستقلة |
|---|---|---|---|---|
| ملفات الأساس | design-system+citizen+platform+portal+… | نفس العام عبر الوراثة + registration/recovery | platform+postal-network+service-banner+operations-workspace فقط | platform+ملف خاص |
| Tokens المتاحة | 43 كاملة (بقيم platform الفعالة) | 43 | ألوان platform فقط + ما يعرّفه postal/ops | جزئية |
| الخط | system-ui للكل | system-ui | system-ui (من ops/portal غياب design-system) | system-ui |
| الحوارات/الحالات | confirm-dialog + مودالات خاصة | recovery dialogs | تأكيد تحصيل خاص | — |

## 11. القيم غير الموحدة والقيم الشاذة

- ألوان: 310 قيمة؛ أبرز الشواذ عائلات حمراء/رمادية Hardcoded في ملفات المحاكاة والمحفظة والسجل التجريبي.
- نصف قطر: من 3px إلى 50% (٪ للحالات الدائرية legitimately)، والقيم العملية المتضاربة 5/6/7/8/9/10/12px.
- ظلال: أكثر من 15 صيغة مختلفة، أغلبها استخدام وحيد.
- ارتفاعات سطر: 1.9 هي الأكثر (17) لكن body الأساسي 1.7 والعناوين 1.4.
- أوزان شاذة: 650 في مواضع تشغيلية، و`bold` نصي في مواضع أخرى.
- Breakpoints: 17 قيمة بلا نظام.

## 12. اقتراح أسماء Design Tokens موحدة مستقبلًا

الأسماء الكاملة (43) في `docs/hci/phase-2/design-tokens.json` تحت `proposedFutureName`، بصيغة دلالية دون تغيير أي قيمة:

| الحالي | المقترح | الحالي | المقترح |
|---|---|---|---|
| `--primary-cyan` | `color.brand.primary` | `--radius-input` | `radius.control.input` |
| `--primary-gold` | `color.brand.accent` | `--radius-button` | `radius.control.button` |
| `--primary-black` | `color.ink.strong` | `--radius-card` | `radius.card` |
| `--text-main` | `color.text.primary` | `--shadow-small/card/dialog` | `shadow.small/card/dialog` |
| `--background-main` | `color.surface.page` | `--font-arabic` | `font.family.arabic` |
| `--border-light` | `color.border.light` | `--content-max-width` | `size.layout.content-max` |
| `--success/--danger/...` | `color.status.*` | `--transition-fast/standard` | `motion.fast/standard` |

**قاعدة التوحيد المقترحة عند التنفيذ لاحقًا (لا الآن):** القيمة الفعالة المحسوبة في المتصفح هي المرجع الوحيد للتوحيد — أي قيم `platform-colors` للألوان وقيم `portal-theme` لنصف القطر — ثم تُحذف التعريفات المغلوبة والنسخ الميتة بحذر واختبارات بصرية.

## 13. توصيات التحسين المستقبلية مع الحفاظ على الهوية

1. تجميد القيم الفعالة الحالية مرجعًا، ثم توحيد التعريفات المكررة (DC-01..03) دون تغيير أي قيمة محسوبة.
2. استبدال الأحمر/الرمادي Hardcoded تدريجيًا بمتغيرات الحالة والأسطح الموجودة أصلًا.
3. توحيد تمثيل الأبيض (`#fff`) ومراجعة الظلال والزوايا الشاذة ضمن قيم التوكنز الحالية.
4. اعتماد مقياس نقاط توقف وحيد في المكونات الجديدة لاحقًا بعد التحقق بصرًا بالمقاسات الخمسة.
5. تحويل الأنماط المضمّنة المتكررة (862) إلى أصناف/توكنز على دفعات صغيرة مع لقطات مقارنة قبل/بعد.
6. كل تغيير بياني مستقبلي يسبقه: لقطات Phase 1/2 الحالية مرجعًا، ثم Playwright بنفس المقاسات، ثم تقرير قبل الانتقال.

## 14. القيود والمناطق التي لم يمكن فحصها

- لم تُفحص Computed Styles للصفحات المحمية (مواطن/موظف/مدير/بريد) لعدم وجود حسابات اختبار آمنة موثّقة — التحليل لها كودي فقط.
- لم تُقَس نسب تباين رقمية في هذه المرحلة (جُمعت قيم الألوان المحسوبة ولم تُحسب النسب).
- مخطط Graphify الحالي Code-Only لا يمثّل CSS Tokens، فكان مصدر الحقيقة ملفات CSS + قياسات المتصفح.
- بعض الملفات المصغّرة (minified/one-line) أنتجت في تحليل آلي قيمًا ملتبسة مثل أوصاف أوزان ملحقة بأسماء أصناف؛ اعتُمدت القيم النظيفة فقط في الجداول.
- تغيّرت شجرة العمل أثناء المراحل السابقة والجارية بتعديلات متزامنة كثيرة؛ لم يُمسّ أيٌّ منها، وقيم التخطيط العام أُعيد التحقق منها عند بدء هذه المرحلة.

## 15. قائمة الملفات التي تم تحليلها

**تقارير ومراجع:** `HCI_PHASE1_UI_UX_AUDIT.md` كاملًا.

**CSS محمّل فعليًا (26):** كل ملفات `public/css/*.css` (24) + `resources/css/design-system.css` + `resources/css/citizen.css`.

**CSS غير محمّل/يتيم (6):** `resources/css/app.css`، `public.css`، `admin.css`، `employee.css`، `portal-theme.css`، `homepage-fix.css`.

**تخطيطات وقوالب مرجعية:** `layouts/public`، `layouts/auth`، `postal/layout`، وبحث شامل في `resources/views` لاستدعاءات `@vite` و`@push('styles')` وروابط `asset('css/...')`.

**إعدادات:** `vite.config.js`، `tailwind` عبر `resources/css/app.css` وتبعية `@tailwindcss/vite` (دون أي ملف إعداد Tailwind منفصل عُثر عليه)، و`playwright.config.js` للقراءة فقط.

**JavaScript مؤثر في الحالات (جرد فقط):** `portal-theme.js`، `form-errors.js`، `request-wizard.js`، `registration.js`، `operations-workspace.js`، `operations-tools.js`، `mock-wallet-payment.js`، `simulation-modals.js`، `password-visibility.js`، `notification-count.js`.

**مرفقات أُنشئت في هذه المرحلة:** `docs/hci/phase-2/raw-css-analysis.json`، `computed-styles.json`، `design-tokens.json` — كلها توثيقية غير مربوطة بالتطبيق.

---

*نهاية تقرير المرحلة 2. لم يُعدّل أي CSS أو Blade أو JavaScript أو PHP أو إعدادات في هذه المرحلة. بانتظار موافقتك الصريحة على المرحلة التالية.*
