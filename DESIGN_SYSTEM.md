# نظام التصميم ومخطط قاعدة البيانات (`DESIGN_SYSTEM.md`)

**المشروع:** منصة الإصدار الآلي للوثائق الرسمية (`e-issuance`)  
**المصدر:** مستخلص وموحّد من القياسات الفعلية في [HCI_PHASE2_DESIGN_TOKENS.md](file:///c:/Users/w3h333/e-issuance/HCI_PHASE2_DESIGN_TOKENS.md) و[HCI_PHASE3_DESIGN_SYSTEM.md](file:///c:/Users/w3h333/e-issuance/HCI_PHASE3_DESIGN_SYSTEM.md) وهيكلة جداول MariaDB الفعلية.

---

## 1. الهوية البصرية وDesign Tokens الفعالة

تعتمد المنصة تصميمًا حكوميًا رسميًا باللغة العربية (**RTL كامل `dir="rtl"`**) مع **43 متغير CSS جذري** دون تحميل خطوط ويب خارجية (لضمان سرعة العرض والعمل بدون إنترنت Offline).

### 1.1 لوحة الألوان (Semantic Colors)

| الدور الدلالي | المتغير الفعلي | القيمة | الاستخدام |
| --- | --- | --- | --- |
| أساسي العلامة | `--primary-cyan` | `#149fbe` | الأزرار الأساسية والروابط |
| تمرير أساسي | `--primary-cyan-hover` | `#107f98` | حالة Hover والتركيز |
| خلفية ناعمة للعلامة | `--primary-cyan-light` | `#edf9fc` | الشارات والبطاقات التمييزية |
| الذهبي الرسمي | `--primary-gold` | `#d9b83f` | الفواصل والشرائط العلوية |
| النص الرئيسي | `--text-main` | `#30343b` | النصوص والعناوين |
| النص الثانوي | `--text-secondary` | `#60666d` | الأوصاف والتوضيحات |
| خلفية الصفحة/البطاقة | `--background-main` | `#ffffff` | الأسطح الرئيسية |
| رأس الجداول | `--background-table-header` | `#f3f8fa` | ترويسات الجداول |
| حدود البطاقات | `--border-light` | `#e2e7eb` | فواصل البطاقات |
| حدود الحقول | `--border-input` | `#d6dde3` / `#64748b` (البريد) | حقول الإدخال |
| نجاح | `--success` / `--success-light` | `#28a745` / `#e6f4ea` | قبول / إصدار / سداد |
| تحذير | `--warning` / `--warning-light` | `#ffc107` / `#fff8e1` | قيد الانتظار / استكمال |
| خطر / رفض | `--danger` / `--danger-light` | `#dc3545` / `#fdeaec` | رفض / أخطاء تحقق |

### 1.2 الطباعة والأبعاد والاستجابة (Typography & Responsive)

- **الخط:** `system-ui, sans-serif` (توافق فوري مع العربية على Windows/macOS/Android دون تأخير تحميل).
- **مقياس الأحجام:** النص الأساسي `16px` (`line-height: 1.7`)، الجداول والحقول `14px`، النصوص المساعدة `13px`.
- **أهداف اللمس (WCAG 2.2 AA):** حد أدنى `44px` لارتفاع الحقول وأزرار الإجراءات الأساسية.
- **نقاط التوقف المختبرة:** سطح المكتب (`1366px`, `1440px`, `1920px`)، الأجهزة اللوحية (`768px`)، الجوال (`360px`, `390×844` مع تحويل زر المحاكاة `.operations-tools-launcher` إلى `position: static` دون أي تداخل أو تمرير أفقي).
- **أمان السكربتات (CSP):** جميع مكونات الواجهة (بما فيها `confirm-dialog.js` و`postal-collection.js`) محمّلة كملفات خارجية متوافقة مع `script-src 'self'`.

---

## 2. مخطط علاقات قاعدة البيانات الأساسية (ERD)

```mermaid
erDiagram
    DEPARTMENTS ||--o{ USERS : "employs"
    USERS ||--o{ SERVICE_REVIEW_PERMISSIONS : "granted"
    GOVERNMENT_SERVICES ||--o{ SERVICE_REVIEW_PERMISSIONS : "scoped_to"

    USERS ||--o{ CITIZEN_SERVICE_REQUESTS : "submits"
    GOVERNMENT_SERVICES ||--o{ CITIZEN_SERVICE_REQUESTS : "defines"

    CITIZEN_SERVICE_REQUESTS ||--o{ CITIZEN_ATTACHMENTS : "has"
    CITIZEN_SERVICE_REQUESTS ||--o{ APPLICATION_REVIEWS : "reviewed_by"
    CITIZEN_SERVICE_REQUESTS ||--o{ CITIZEN_APPOINTMENTS : "books"
    APPOINTMENT_SLOTS ||--o{ CITIZEN_APPOINTMENTS : "reserves"

    CITIZEN_SERVICE_REQUESTS ||--o| REQUEST_CHARGES : "incurs"
    REQUEST_CHARGES ||--o| POSTAL_COLLECTIONS : "collected_via"
    POSTAL_OFFICES ||--o{ POSTAL_COLLECTORS : "assigns"
    POSTAL_COLLECTORS ||--o{ POSTAL_COLLECTIONS : "records"

    CITIZEN_SERVICE_REQUESTS ||--o| IDENTITY_CARD_FORMS : "wizard_form"
    CITIZEN_SERVICE_REQUESTS ||--o| CITIZEN_DOCUMENTS : "issues"
    CITIZEN_DOCUMENTS ||--o{ DOCUMENT_COPIES : "renders_pdf"
    CITIZEN_DOCUMENTS ||--o| DOCUMENT_DELIVERIES : "tracks_delivery"
    CITIZEN_DOCUMENTS ||--o| BIRTH_CERTIFICATES : "birth_record"

    USERS ||--o{ AUDIT_EVENTS : "acts_in"
    MOCK_CIVIL_PERSONS ||--o{ MOCK_CIVIL_DOCUMENTS : "owns_mock"
```

### أبرز خصائص سلامة البيانات
1. **عدم قابلية تعديل الوثيقة الصادرة:** نموذج `CitizenDocument` يمنع تعديل الحقول الأساسية أو الحذف بعد تعيين `issued_by`.
2. **البحث العربي المفهرس:** عمود `normalized_name` (مع فهرس مستقل) في `users` و`mock_civil_persons` عبر `ArabicNameNormalizer`.
3. **حماية التزامن:** مفاتيح فريدة (`operation_token`, `invoice_number`, `verification_token_hash`, `active_request_key`) مع أقفال `lockForUpdate()`.
