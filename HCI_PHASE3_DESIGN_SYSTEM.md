# المرحلة 3 — تأسيس Design System (مواصفات مقترحة)

**النوع:** هيكل ومواصفات وتوثيق فقط — لا تنفيذ ولا توحيد فعلي لتعريفات CSS  
**المراجع:** `HCI_PHASE1_UI_UX_AUDIT.md`، `HCI_PHASE2_DESIGN_TOKENS.md`، `docs/hci/phase-2/design-tokens.json`، `computed-styles.json`، `raw-css-analysis.json`  
**المرفق الآلي:** `docs/hci/phase-3/design-system.json` (توثيقي، غير مربوط بالتطبيق)  
**قاعدة الهوية:** تُحفظ الألوان والخطوط الحالية كما هي. «التوحيد» المقترح يعني أولًا إزالة التعريفات المغلوبة/المكررة مع **عدم تغيير أي قيمة محسوبة فعلية**.

---

## 1. الملخص التنفيذي

بنية Design System المقترحة من ثلاث طبقات:

```text
Primitive Tokens (قيم خام فعالة)
  → Semantic Tokens (أدوار دلالية: brand/surface/text/status)
    → Component Specs (أزرار، حقول، بطاقات، جداول، حوارات...)
```

| البند | العدد/الحالة |
|---|---:|
| Tokens جذر فعالة مؤسَّسة | 43 (28 لونًا، 2 خط، 3 أبعاد تخطيط، 5 radius، 3 ظلال، 2 حركة) |
| أسماء دلالية مقترحة | 43 (ملف JSON كاملًا) |
| مواصفات مكونات رئيسية | 8 مجموعات |
| تعارضات Cascade يجب حسمها عند الترحيل | DC-01..03 من تقرير المرحلة 2 |
| قيم تحتاج قرار اعتماد قبل أي تغيير | 6 قرارات (§11) |

---

## 2. مبادئ حاكمة

1. **الهوية أولًا:** لا تغيير في لوحة الألوان أو الخطوط أو الطابع الحكومي الرسمي.
2. **الفعال هو المرجع:** القيمة المحسوبة في المتصفح (Phase 2) هي canonical؛ التعريف المغلوب يوثَّق كدين تقني لا يُبنى عليه.
3. **لا Big Bang:** ترحيل تدريجي بمكونات صغيرة ولقطات مقارنة قبل/بعد على المقاسات الخمسة.
4. **الحالات قبل الشاشات:** كل مكوّن يُعرَّف بحالاته (default/hover/focus/active/disabled/loading/error/empty) لا بمظهره وحده.
5. **اللون لا يحمل المعنى وحده:** كل حالة لونية تقترن بنص/أيقونة/موضع.
6. **لا افتراض تطابق غير المفحوص:** مواصفات البيئات المحمية مكتوبة بدرجة «كودية» حتى تُفحص بحسابات اختبار معتمدة.

---

## 3. معمارية Tokens

### 3.1 Semantic Tokens — الألوان (القيم الفعالة)

| الاسم الدلالي المقترح | الحالي | القيمة الفعالة | الاستخدام |
|---|---|---|---|
| `color.brand.primary` | `--primary-cyan` | `#149fbe` | أساسي/روابط |
| `color.brand.primary-hover` | `--primary-cyan-hover` | `#107f98` | Hover أساسي |
| `color.brand.primary-soft` | `--primary-cyan-light` | `#edf9fc` | خلفية خفيفة/شارات |
| `color.brand.accent` | `--primary-gold` | `#d9b83f` | ذهبي هوية/فواصل |
| `color.brand.accent-soft` | `--primary-gold-light` | `#f5e9b9` | ذهبي خفيف |
| `color.ink.strong` | `--primary-black` | `#080808` | داكن/ثانوي |
| `color.surface.page` | `--background-main` | `#FFFFFF` | صفحة/بطاقات |
| `color.surface.subtle` | `--background-secondary` | `#F5F5F5` | أسطح ثانوية |
| `color.surface.soft` | `--background-soft` | `#F9FAFB` | أسطح ناعمة |
| `color.surface.table-header` | `--background-table-header` | `#F3F8FA` | رؤوس جداول |
| `color.surface.table-hover` | `--background-table-hover` | `#F9FCFD` | Hover صفوف |
| `color.surface.footer` | `--background-footer` | `#555555` (تعريف) | تذييل؛ الفعلي من portal-theme |
| `color.text.primary` | `--text-main` | `#30343b` | نص رئيسي |
| `color.text.secondary` | `--text-secondary` | `#60666d` | نص ثانوي |
| `color.text.muted` | `--text-muted` | `#777777` | نص باهت |
| `color.text.inverse` | `--text-white` | `#FFFFFF` | نص على داكن |
| `color.border.light` | `--border-light` | `#e2e7eb` | حدود بطاقات |
| `color.border.soft` | `--border-soft` | `#EAEAEA` | حدود خفيفة |
| `color.border.input` | `--border-input` | `#D6DDE3` | حدود حقول |
| `color.status.success(-soft)` | `--success(-light)` | `#28A745` / `#E6F4EA` | نجاح |
| `color.status.warning(-soft)` | `--warning(-light)` | `#FFC107` / `#FFF8E1` | تحذير (نص شارة `#B8860B`) |
| `color.status.danger(-soft)` | `--danger(-light)` | `#DC3545` / `#FDEAEC` | خطأ/خطر |
| `color.status.info(-soft)` | `--info(-light)` | `#17A2B8` / `#E3F4F7` | معلومات |

> `--primary` اسم قديم Alias لـ`--primary-cyan` يُقترح إسقاطه عند الترحيل بعد التأكد من صفر استخدامات.

### 3.2 Typography Tokens

| Token | القيمة المقترحة (من الفعلي) | ملاحظة |
|---|---|---|
| `font.family.arabic/latin` | `system-ui, sans-serif` | لا خطوط ويب؛ لا تغيير |
| `font.size.body` | 16px / سطر 1.7 | ثابت مثبت بالمتصفح |
| `font.size.sm` | 14px | `.text-sm` وجداول/تلميحات |
| `font.size.xs/muted` | 13px | `.text-muted` وتسميات صغيرة |
| `font.size.control` | 15px (أزرار/حقول) | `.btn`/`.form-control` |
| `font.weight.regular/medium/bold/display` | 400 / 600 / 700 / 800 | لا متغيرات حاليًا؛ تُعرَّف عند الترحيل |
| `font.lineheight.heading` | 1.4 | تعريف design-system |
| أدوار عناوين | `display` ≤32px، `title` ‏21–27px، `subtitle` ‏17–21px | **قرار D-04:** توحيد H1/H2 الحالية (22–32px و17–29px) على أدوار يحتاج اعتمادًا |

### 3.3 Spacing وSizing

مقياس مقترح مشتق من القيم الأكثر تكرارًا دون إدخال قيم جديدة:

| Token | القيمة | مصدر فعلي |
|---|---:|---|
| `space.0/1/2/3/4/5/6/8/10` | 0 / 4 / 8 / 12 / 16 / 20 / 24 / 32 / 40px | تكرارات CSS + أدوات `.gap/.mt/.mb` ‏(8/16/24/32) |
| `size.layout.content-max` | 1280px | `--content-max-width` |
| `size.layout.sidebar` | 260px | `--sidebar-width` |
| `size.layout.topbar` | 70px (تعريف) | البنر الفعلي أطول؛ يوثّق كما هو |
| `size.control.height` | **46px حالي** للحقول؛ وأزرار بلا min-height صريح | `.form-control` / `.btn` |
| `size.touch-target` (مستقبلي) | **44px هدفًا** | قرار D-03 — تغيير لاحق لا فوري |

### 3.4 Radius وBorders وShadows وMotion

| الفئة | الحالي الفعال | المقترح الدلالي |
|---|---|---|
| Radius Input | 8px | `radius.control.input` |
| Radius Button | **5px** (portal-theme يفوز على 10px) | `radius.control.button = 5px` مرجعًا |
| Radius Card | **9px** (يفوز على 12px) | `radius.card = 9px` مرجعًا |
| Radius Panel/Dialog | 14px / 16px | `radius.panel/dialog` |
| Border | 1px غالبًا؛ 4px حافة جانبية للتنبيهات | `border.width.default/accent` |
| Shadow Small/Card/Dialog | 3 تعريفات توكنز | `shadow.small/card/dialog` — استخدامها الحالي محدود والبدائل Hardcoded تُرحّل تدريجيًا |
| Motion | `150ms` سريع، `250ms` قياسي | `motion.fast/standard` + احترام `prefers-reduced-motion` |

### 3.5 Breakpoints

الحالي: 17 قيمة (480–1100). المقترح المستقبلي (قرار D-05، لا يُطبّق الآن): `{640, 768, 1024, 1280}` مع إبقاء قواعد المكونات المتجاوزة حتى تُراجع بصريًا كلٌّ على حدة.

---

## 4. مواصفات المكونات والحالات التفاعلية

### 4.1 الأزرار Buttons

| البند | المواصفة |
|---|---|
| التشريح | Label فعلي + أيقونة اختيارية + حالة انشغال |
| الأنماط الحالية | `.btn-primary/outline/secondary/success/warning/danger` + `sm/lg/block`؛ وأزرار خدمات خاصة (`.service-start-button` 38px، `.service-details-link` 32px) |
| Tokens | brand primary/hover، radius button الفعال 5px، shadow small عند Hover |
| الحالات | default، hover (لون hover + ظل صغير + رفع 1px للأساسي)، focus-visible، active، disabled، loading (`aria-busy` + تعطيل)، destructive (لون خطر + فصل مكاني + تسمية عاقبة) |
| قاعدة | زر أساسي واحد واضح لكل خطوة؛ أسماء بأفعال («تقديم طلب الهوية» لا «إرسال»)؛ زر الخطر لا يجاور الأساسي |
| الفجوة | `btn-danger` شبه غير مستخدم؛ ارتفاعات 32–42px دون هدف 44px (قرار D-03)؛ زر خدمات بنصف قطر 4px على حافة البطاقة |

### 4.2 الحقول Fields (Input/Select/Textarea)

| البند | المواصفة |
|---|---|
| التشريح | Label فوق الحقل + تلميح مربوط + حقل + رسالة خطأ مربوطة |
| Tokens | border-input، radius-input ‏8px، نص أساسي، danger للخطأ |
| الارتفاع الحالي | `.form-control` ‏46px؛ حقول تشغيلية 40–46px |
| الحالات | default، hover، focus (حد cyan + حلقة 3px)، filled، invalid (`aria-invalid`+رسالة مرتبطة+تركيز أول خطأ)، disabled، readonly |
| التحقق | عند Blur للبريد، وعند انتقال الخطوة في المعالجات، وإعادة تحقق حي بعد ظهور الخطأ؛ الخادم يطابق الحقل كاملًا حيث فُعِّلت السمة |
| الفجوات | `aria-required` غائب؛ تلميحات يتيمة؛ حلقة Focus Hardcoded بقيمة cyan القديمة؛ أنواع/إكمال تلقائي متفاوتة |

### 4.3 البطاقات Cards

| البند | المواصفة |
|---|---|
| التشريح | Header اختياري + محتوى + Footer إجراءات اختياري |
| Tokens | surface page، border-light، radius-card الفعال 9px، shadow-card |
| الحالات | default، hover (للبطاقات القابلة للنقر فقط مع مؤشر واضح)، selected/current |
| الفجوة | `.card` العام قليل الاستخدام؛ بطاقات الخدمات/الإحصاء/المصادقة خاصة بظلال وحشوات (24px غالبًا، بطاقة مصادقة 40/36/32) |
| قاعدة | البطاقة التفاعلية كاملة قابلة للتركيز والتنشيط بلوحة المفاتيح؛ إجراءاها لا يقلّان عن هدف اللمس المعتمد |

### 4.4 الجداول Tables

| البند | المواصفة |
|---|---|
| التشريح | ملخص/عنوان + فلاتر + رأس + صفوف + إجراءات صف + عدّاد/ترقيم |
| Tokens | surface table-header/hover، border-soft، نص ثانوي للخلايا |
| الحالات | default، hover row، فرز (مستقبلي بـ`aria-sort`)، تحميل، فراغ (أول استخدام/لا نتائج/مكتمل) |
| قواعد مستقبلية | `scope="col"` لكل رأس؛ رأس ثابت للجداول الطويلة؛ أول عمود معرف بشري مقروء؛ عدّاد «X–Y من N»؛ إجراءات ظاهرة باللمس |
| الفجوة | 124 جدولًا؛ scope ‏101/401؛ لا فرز؛ `.table-wrapper` معرّف وغير مستخدم؛ جداول تشغيلية بأنماطها |

### 4.5 التنبيهات والشارات Alerts & Badges

| البند | المواصفة |
|---|---|
| الأنماط | success/warning/danger/info/neutral بأزواج (soft + نص داكن) |
| التشريح | أيقونة اختيارية + نص حالة صريح + إجراء/إغلاق اختياري |
| الحالات | ثابتة (خطأ إجراء) مقابل عابرة (نجاح)؛ الخطأ القابل لتصحيح مكاني يُعرض بجانب الحقل لا في Toast وحده |
| الفجوة | نص warning مخصص `#B8860B` خارج التوكنز؛ صيغ عرض flash/summary متفاوتة |

### 4.6 النوافذ Dialogs/Modals

| البند | المواصفة |
|---|---|
| النمط المرجعي | `confirm-dialog`: `<dialog>` أصيل، عنوان ووصف عواقب، أزرار مسماة بالعاقبة، تركيز أولي على الخيار الآمن، Trap، Escape، عودة تركيز، `aria-busy` |
| Tokens | radius-dialog ‏16px، shadow-dialog |
| الحالات | open، busy، error داخل الحوار، closed |
| قاعدة | Undo قبل Confirm للإجراءات القابلة للتراجع؛ التأكيد فقط لغير القابل للتراجع |
| الفجوة | مودالا التقييد والمحفظة والمحاكاة بلا إدارة تركيز كاملة (PH1-03) |

### 4.7 التنقل Navigation

| البند | المواصفة |
|---|---|
| التشريح | Brand + تنقل أساسي + إجراءات حساب + مؤشر حالي |
| الحالات | default، current (`aria-current`)، expanded (جوال)، focus-visible |
| القواعد | Breadcrumb لعمق >2؛ URL-addressable للتبويبات/الفلاتر؛ رجوع يحفظ السياق |
| الفجوة | Current ناقص في الهيدر العام؛ لا Breadcrumbs دلالية موحّدة |

### 4.8 أنماط مساندة Tabs/Pagination/Toast/Loading/Empty

- **Tabs:** النمط الناضج في `passport-manage` (tablist + أسهم RTL) هو المرجع؛ يُقترح حفظ الحالة في URL.
- **Pagination:** الحالي 38px؛ الهدف 44px قرار D-03.
- **Toast:** نجاح عابر (4–6s)، خطأ ثابت حتى إغلاق يدوي، Undo ‏8–10s مع زر إغلاق وإيقاف عند التركيز.
- **Loading:** Skeleton مطابق للتخطيط للشاشات الكاملة (لا إطار فارغ)، Spinner داخل الوحدة، Progress للعمليات الطويلة.
- **Empty:** تمييز أول استخدام/لا نتائج/اكتمل + إجراء أساسي واحد على الأقل.

---

## 5. خريطة المكونات الحالية → المواصفات المقترحة

| الحالي (ملف/صنف) | المواصفة المقترحة | الحالة/الدليل | الأولوية |
|---|---|---|---|
| `.btn*` في design-system | Button | مقاس بصريًا جزئيًا (عام) + كودي محميًا | P1 |
| `.service-start-button/.service-details-link` في portal-theme | Button (variant خدمة) | بصري (عام) | P1 |
| `.form-control/.form-label` + حقول ops/auth | Field | بصري عام + كودي محمي | P1 |
| `.card` + بطاقات خدمات ومصادقة وإحصاء | Card | بصري عام | P2 |
| `.table` + جداول ops خاصة | Table | كودي فقط للجداول الحقيقية | P1 |
| `.alert-*/.badge-*` | Alert/Badge | بصري عام جزئي + كودي | P1 |
| `confirm-dialog` | Dialog (مرجع) | كودي + استخدام بريد فعلي | P0/P1 |
| مودالات wallet/simulation/bc-restrict | Dialog | كودي (غير مفحوصة بصريًا بمصادقة) | P0 |
| public-header/operations-sidebar | Navigation | بصري عام + sidebar كودي | P1 |
| passport-manage tabs | Tabs | كودي | P1 |
| `.pagination` | Pagination | كودي | P1 |
| Toast + Spinner موضعية | Toast/Loading | بصري عام (toast) + كودي | P1 |
| حالات فراغ صفحات | Empty State | بصري: inquiries جيدة؛ الباقي كودي | P1 |

---

## 6. خطة الترحيل التدريجية (لا تُنفّذ الآن)

| المرحلة | النطاق | المخاطر | بوابة الانتقال |
|---|---|---|---|
| 0 تجميد المرجع | اعتماد القيم الفعالة في هذا الملف + لقطات Phase 1/2 | منخفضة | موافقتك على §10 |
| 1 توحيد التعريفات | حذف التعريفات المغلوبة/الميتة (DC-01..03, DC-11) مع بقاء القيم المحسوبة مطابقة | متوسطة (ترتيب Cascade) | Playwright بالمقاسات الخمسة: صفر فرق بصري في الصفحات العامة |
| 2 البدائيات | أزرار وحقول وشارات وتنبيهات بحالاتها | متوسطة | اختبارات حالات: hover/focus/disabled/error/loading |
| 3 الأنماط | جداول وتنقل وتبويبات وترقيم وحوارات وToast وحالات | متوسطة-عالية | اختبار لوحة مفاتيح + فراغ/نتائج/تحميل |
| 4 البيئات | محاذاة المواطن/الموظف/المدير/البريد (بما فيها تخطيط البريد) | عالية (مصادقة/صلاحيات) | حسابات اختبار معتمدة وقرارك الصريح |
| 5 تنظيف | Hardcoded colors/shadows و862 style مضمّن على دفعات | متوسطة | مراجعة لقطات قبل/بعد لكل دفعة |

مبدأ التراجع: كل دفعة في Git مستقلة وقابلة للعكس؛ لا دفعات مجمعة ضخمة.

---

## 7. التوافق مع Tokens المرحلة الثانية والتعارضات

- كل القيم في هذا المقترح مطابقة حرفيًا لـ`design-tokens.json` الفعالة؛ لم يُستحدث أي لون أو خط.
- التعارضات الموثّقة DC-01..11 (مرحلة 2) تظل قائمة في الكود الحالي — هذا الملف يصف حلها المستقبلي ولا يحلها.
- أي توحيد مستقبلي يجب أن يبدأ بإثبات «صفر فرق محسوب» قبل قبول أي تغيير بصري.

## 8. القيود

- مواصفات البيئات المحمية مبنية على الكود فقط؛ لم تُفحص بصريًا.
- لم تُقَس نسب التباين؛ تُقاس لاحقًا بأداة تُعتمد صراحة.
- التعديلات المتزامنة الكثيفة على شجرة العمل (77 مدخلًا عند بدء المرحلة 2، وأكثر عند بدء هذه) لم تُمَسّ؛ وأي تنفيذ لاحق يحتاج إعادة جرد للملفات المتغيرة قبل اللمس.

## 9. الملفات المرجعية والمنشأة

- مرجعية: `HCI_PHASE1_UI_UX_AUDIT.md`، `HCI_PHASE2_DESIGN_TOKENS.md`، `docs/hci/phase-2/*.json`.
- منشأة في هذه المرحلة: `HCI_PHASE3_DESIGN_SYSTEM.md`، `docs/hci/phase-3/design-system.json`.

---

## 10. قرارات تحتاج موافقتك قبل التنفيذ

| الرقم | القرار | التوصية |
|---|---|---|
| D-01 | اعتماد القيم الفعالة مرجعًا وحذف التعريفات المغلوبة لاحقًا | اعتماد (لا تغيير قيم) |
| D-02 | مصير ملفات CSS الميتة/اليتيمة (app/public/admin/employee/portal-theme المكرر/homepage-fix) | أرشفة/حذف في مرحلة تنفيذ منفصلة بعد اختبارات |
| D-03 | اعتماد 44px حدًا أدنى لأهداف اللمس الأساسية | اعتماد تدريجي بالمكونات |
| D-04 | توحيد مقياس العناوين على أدوار (display/title/subtitle) | اعتماد بعد مراجعة لقطات |
| D-05 | تقليص Breakpoints إلى ‏640/768/1024/1280 مستقبلًا | اعتماد مبدئي لا فوري |
| D-06 | توحيد مدير الحوارات على نمط confirm-dialog + Undo | اعتماد (يربط PH1-02/03) |
| D-07 | محاذاة تخطيط البريد مع Tokens العامة دون إبطاء مهمة التحصيل | اعتماد مشروط باختبار بصري |

---

*نهاية وثيقة المرحلة 3. لم يُعدّل أي ملف تطبيق أو CSS أو Blade أو JavaScript أو إعدادات. بانتظار موافقتك الصريحة على القرارات في §10 قبل بدء أي تنفيذ.*
