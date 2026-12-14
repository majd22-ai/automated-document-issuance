# خطة نظام PDF الموحد للوثائق الرسمية
## مشروع التخرج — منصة الإصدار الآلي (e-issuance)

**الإصدار:** 4.2  
**تاريخ المراجعة:** 2026-12-14  
**الحالة:** مسودة للمراجعة — **لا تنفيذ، لا migrations، لا تعديل قاعدة بيانات**  
**نطاق المستند:** خطة تقنية فقط.

---

## 1. ملخص تنفيذي

تعتمد الخطة على **أربع وثائق** داخل **ثلاث جهات**، بمحرك PDF واحد ودورة تحقق واحدة:

| الجهة | الوثيقة | الكود الموحد |
|--------|---------|---------------|
| الأحوال المدنية | البطاقة الشخصية | `identity` |
| الأحوال المدنية | شهادة الميلاد | `birth_certificate` |
| الجوازات | جواز السفر | `passport` |
| المرور | رخصة القيادة | `driving_license` |

### 1.1 قرارات الإصدار 4.2 النهائية

1. **مصدر الحقيقة للوثيقة:** `citizen_documents`.
2. **شهادة الميلاد:** `birth_certificates` سجل تفصيلي **مرتبط 1:1** بـ `citizen_documents`، وليس وثيقة موازية.
3. **رمز التحقق:** يُنشأ **مرة واحدة** عند الإصدار، ويُخزَّن **Hash للبحث** + **الأصل مشفرًا لإعادة توليد QR**.
4. **QR:** يُولَّد في `PdfGenerator` فقط، من نفس الرمز المخزَّن، ولا يُولَّد في `DocumentDataPreparer` ولا في `BirthCertificateIssuance`.
5. **قاعدة البيانات:** **ميجريشنان فقط**، بإضافة **5 أعمدة** إجمالًا، دون حذف أو إعادة تسمية أي عمود.
6. **لا Backfill:** الوثائق القديمة تبقى كما هي، ويعمل التحقق القديم بالتوافق الخلفي.
7. **القوالب:** جداول HTML فقط، بلا CSS Grid، بلا `transform`، بلا CSS Variables.
8. **العربية:** لا يُعتبر دعم dompdf للعربية مُثبتًا؛ يوجد **اختبار جدوى إلزامي** قبل بناء القوالب.

### 1.2 ما لم يتم

- لم يُعدَّل أي ملف من ملفات التطبيق.
- لم تُنشأ أي Migration.
- لم تُنفَّذ أي أوامر تغيّر قاعدة البيانات.
- تصاميم القوالب النهائية **معلّقة** حتى استلام الصور المرجعية الأربع.

---

## 2. التصحيحات الجوهرية بين 4.1 و4.2

| # | الخطأ في 4.1 | الحقيقة بعد الفحص | تصحيح 4.2 |
|---|--------------|-------------------|------------|
| 1 | ادّعى وجود `verification_token` و`verification_token_hash` و`security_hash` في `citizen_documents` | الأعمدة **غير موجودة** فعليًا | إضافة `verification_token` و`verification_token_hash` و`verification_revoked_at` فقط |
| 2 | اقترح إضافة `citizen_service_request_id` و`government_service_id` و`security_hash` و`workflow_version` إلى `birth_certificates` | `citizen_service_request_id` و`citizen_document_id` و`verification_token` و`verification_token_hash` و`pdf_*` **موجودة** | **صفر تعديلات** على `birth_certificates` |
| 3 | اقترح `status` و`version` و`security_hash` و`signature_data` و`revoked_at` في `document_copies` | الجدول الحالي بسيط، و`DocumentCopy` **immutable** (يمنع التحديث) | إضافة `format` و`version` فقط، بلا `status` وبلا تحديث صفوف قديمة |
| 4 | استخدم `security_hash` كأنه موجود | غير موجود في أي جدول | **لا يُضاف**؛ البصمة موجودة في `document_copies.sha256` و`birth_certificates.pdf_sha256` |
| 5 | أضاف `workflow_version` لشهادة الميلاد | موجود في `citizen_documents` فقط، وغير مطلوب للشهادة | **لا يُضاف**، ولا يُزاد عند توليد PDF |
| 6 | استخدم `$owner` و`$service` داخل `BirthCertificateIssuance` بلا تعريف | المتغيران متاحان فقط داخل `LockedRequest` في `IssueDocuments` | `BirthCertificateIssuance` يستقبل `CitizenDocument` + `request` + `actor` + `token` فقط |
| 7 | خلط بين نتيجة `BirthCertificateIssuance` و`CitizenDocument` | الدالة تُرجع `BirthCertificate` | المتغيرات منفصلة: `$document` و`$certificate` |
| 8 | ولّد رقم شهادة ميلاد ثانيًا (`BC-...`) | رقم الوثيقة موجود مسبقًا | `certificate_number = citizen_document.document_number` |
| 9 | قال «Hash فقط» ثم خزّن الرمز الأصلي | تناقض صريح | سياسة واحدة: Hash للبحث + الأصل **مشفر** لإعادة توليد QR |
| 10 | كرّر توليد QR في `PdfGenerator` و`DocumentDataPreparer` | تكرار ينتج رمزين مختلفين | `QrCodeService` يُستدعى من `PdfGenerator` فقط |
| 11 | بحث عن `verification_token` كنص صريح | الحقل `encrypted` في `BirthCertificate`، لذا المقارنة النصية **لا تعمل** | البحث عبر `verification_token_hash` فقط |
| 12 | تجاهل مسار إصدار الجواز المستقل | `PassportApplicationController@action` يصدر الجواز خارج `IssueDocuments` | دمج توليد الرمز وPDF داخل مسار الجواز نفسه |
| 13 | مرّر أبعاد mm إلى `setPaper` | dompdf يتوقع **points** (1/72 بوصة) | تحويل mm → pt، والهوامش عبر `@page` |
| 14 | استخدم `transform: rotate` و`grid` و`font-feature-settings` | غير مدعومة فعليًا في dompdf | إزالة Transform/Grid، وجدول + شريط إشعار واضح |
| 15 | أبقى اسم صاحب الوثيقة في صفحة التحقق | الصفحة الحالية تعرض `holder_name` | حذف الاسم نهائيًا من الاستعلام والعرض |
| 16 | كرّر اختبار `DocumentExpiryRevocationTest` | تكرار | قائمة اختبارات واحدة بلا تكرار |

---

## 3. حقائق المشروع الحالية (تم التحقق منها فعليًا)

### 3.1 البيئة

| العنصر | القيمة |
|--------|--------|
| Laravel | 12.x |
| PHP | 8.2+ |
| قاعدة التطوير | MySQL (`e_issuance`) |
| قاعدة الاختبارات | SQLite `:memory:` أو قاعدة تنتهي بـ `_testing` |
| dompdf | `barryvdh/laravel-dompdf` **3.1.2** / `dompdf/dompdf` |
| QR | `endroid/qr-code` **5.1.0** |
| الاختبارات | PHPUnit **11.5+** |
| التخزين | `documents` → `storage/app/issued-documents`، `private`، `serve=false` |

### 3.2 المخطط الفعلي للأعمدة

**`citizen_documents` (18 عمودًا):**

```text
id, user_id, document_type, document_number, status, issued_at, expires_at,
created_at, updated_at, document_type_code, citizen_service_request_id,
government_service_id, previous_document_id, issued_by, issued_recorded_at,
issuance_rules, holder_snapshot, workflow_version
```

**`birth_certificates` (14 عمودًا):**

```text
id, citizen_document_id, citizen_service_request_id, certificate_number,
verification_token, verification_token_hash, certificate_data, pdf_path,
pdf_sha256, pdf_byte_size, issued_by, issued_at, created_at, updated_at
```

**`document_copies` (9 أعمدة):**

```text
id, citizen_document_id, storage_path, sha256, byte_size, template,
created_by, created_at, updated_at
```

**`passport_document_records` (مختصر):**

```text
id, passport_application_id, citizen_document_id, passport_number,
verification_code, holder_name, holder_snapshot, office_id, status,
issued_by, issued_at, delivered_by, delivered_at, pdf_path, timestamps
```

### 3.3 المسارات والخدمات القائمة

| المسار الحالي | السلوك | ملاحظة |
|----------------|--------|--------|
| `GET/POST /verify` | `UnifiedVerificationController` | يعرض `holder_name` حاليًا، ويبحث عن الرمز كنص صريح |
| `GET /verify/birth-certificate/{token}` | تحقق شهادة الميلاد | يستخدم Hash ثم `hash_equals` |
| `citizen.documents.download` | تحميل HTML أو PDF الشهادة | التحميل خلف `auth` + Policy |
| `employee.documents.download` | نفس المنطق للموظف | خلف `auth` + Policy |
| `passport.*.verify` | تحقق الجواز | يتطلب `Gate::authorize('view')` وليس عامًا |
| `documents.identity-card.pdf` | PDF ديناميكي من HTML | `setPaper([0,0,280,190])` بوحدات points |

**مسارات الإصدار:**

- `IssueDocuments::issue()` — البطاقة، الرخصة، شهادة الميلاد.
- `PassportApplicationController@action` بحالة `issue` — الجواز، **خارج** `IssueDocuments`.
- `BirthCertificateIssuance::issue()` — توليد PDF الشهادة ورمز مستقل.

### 3.4 عيوب مؤكدة يجب إصلاحها

1. `UnifiedVerificationController` يبحث عن `verification_token` نصًا صريحًا، بينما الحقل `encrypted` → **لن يطابق أبدًا**.
2. صفحة التحقق العامة تعرض اسم صاحب الوثيقة.
3. الجواز لا يمر عبر محرك PDF الموحد، وله رمز تحقق منفصل.
4. رخصة القيادة والجواز لا يملكان PDF مخزّنًا؛ فقط HTML.
5. شهادة الميلاد تنشئ رقمًا مستقلًا ورمزًا مستقلًا.
6. `DocumentCopy` مخصص لملفات HTML فقط (`copies/*.html`).
7. قالب البطاقة الحالي يستخدم CSS Grid.
8. dompdf لا يدعم `transform` ولا CSS Grid، ودعم تشكيل العربية غير مضمون.

---

## 4. النطاق والمبادئ

### 4.1 داخل النطاق

- توحيد توليد PDF للوثائق الأربع.
- رمز تحقق واحد لكل وثيقة.
- صفحة تحقق عامة ببيانات مخففة.
- حفظ خاص + SHA-256 + سجل نسخ.
- اختبارات وظيفية وأمنية.

### 4.2 خارج النطاق

- التوقيع الرقمي وPKI.
- الاعتماد الحكومي أو التكامل الرسمي.
- تعديل كتالوج الخدمات أو قواعد الاستحقاق.
- حذف أو استبدال أي سجل أو جدول قائم.
- تصميم القوالب النهائي قبل استلام الصور المرجعية.

### 4.3 مبادئ إلزامية

- Laravel Native فقط: Models, Migrations, Controllers, Services, Policies, Blade, Storage, DB.
- كل الوثائق تحمل: **«وثيقة تجريبية صادرة عن منصة محاكاة تعليمية — غير صالحة للاستخدام الرسمي»**.
- لا وصول مباشر لملفات PDF؛ الوصول عبر Controller + Policy.
- SHA-256 = سلامة الملف، **وليس توقيعًا رقميًا**.

---

## 5. قاعدة البيانات

### 5.1 جدول القرار النهائي

| الجدول | الموجود فعليًا | الناقص للخطة | القرار |
|--------|----------------|--------------|--------|
| `citizen_documents` | `status`, `document_number`, `document_type_code`, `holder_snapshot`, `workflow_version`, `issued_by`, `issued_at`, `expires_at`, `government_service_id` | رمز التحقق (أصل + Hash)، وقت الإلغاء | **إضافة 3 أعمدة** |
| `birth_certificates` | `citizen_document_id`, `citizen_service_request_id`, `certificate_number`, `verification_token`, `verification_token_hash`, `certificate_data`, `pdf_path`, `pdf_sha256`, `pdf_byte_size` | لا شيء | **صفر تعديل** |
| `document_copies` | `storage_path`, `sha256`, `byte_size`, `template`, `created_by` | صيغة الملف، رقم النسخة | **إضافة عمودين** |
| `passport_document_records` | `citizen_document_id`, `verification_code`, `pdf_path` | لا شيء (توافق خلفي) | **صفر تعديل** |
| `government_services` | `code`, `document_type`, `issuance_rules` | لا شيء | **صفر تعديل** |

### 5.2 الأعمدة التي لن تُضاف (وأسبابها)

| العمود المقترح سابقًا | السبب في رفضه |
|------------------------|----------------|
| `birth_certificates.citizen_service_request_id` | موجود بالفعل، وفريد |
| `birth_certificates.government_service_id` | يُقرأ عبر `citizen_document.government_service_id` |
| `birth_certificates.holder_snapshot` | `certificate_data` يقوم بالمهمة |
| `birth_certificates.security_hash` | `pdf_sha256` موجود |
| `birth_certificates.workflow_version` | غير مستخدم في دورة الشهادة |
| `birth_certificates.status` | `citizen_documents.status` هو المصدر |
| `birth_certificates.issuance_operation_token` | Idempotency مضمونة عبر `LockedRequest` + القيود الفريدة الحالية |
| `citizen_documents.security_hash` | مكرر مع `document_copies.sha256` |
| `document_copies.status` | يتعارض مع منع التحديث في `DocumentCopy` |
| `document_copies.signature_data` | ميزة غير منفذة؛ لا نضيف عمودًا بلا استخدام |
| `document_copies.revoked_at` | الإلغاء على مستوى الوثيقة، لا النسخة |

### 5.3 الميجريشن الأول: رمز التحقق

**الملف المقترح:** `database/migrations/2026_12_15_000001_add_verification_token_to_citizen_documents.php`

```php
Schema::table('citizen_documents', function (Blueprint $table) {
    if (! Schema::hasColumn('citizen_documents', 'verification_token')) {
        $table->text('verification_token')->nullable()->after('holder_snapshot');
    }
    if (! Schema::hasColumn('citizen_documents', 'verification_token_hash')) {
        $table->string('verification_token_hash', 64)->nullable()->unique()->after('verification_token');
    }
    if (! Schema::hasColumn('citizen_documents', 'verification_revoked_at')) {
        $table->timestamp('verification_revoked_at')->nullable()->after('verification_token_hash');
    }
});
```

**ملاحظات:**

- `verification_token` يُستخدم مع cast `encrypted`؛ لا يُستعلم عنه نصيًا.
- `verification_token_hash` فريد؛ القيم `NULL` المتعددة مسموحة في MySQL وSQLite.
- `verification_revoked_at` يمثل إلغاء رمز الوثيقة دون تغيير حالتها التشغيلية.
- `down()` لا يحذف الأعمدة (حفاظًا على السجلات)، أو يحذفها فقط في بيئة اختبار معزولة.

### 5.4 الميجريشن الثاني: صيغة ونسخة النسخة الإلكترونية

**الملف المقترح:** `database/migrations/2026_12_15_000002_add_format_and_version_to_document_copies.php`

```php
Schema::table('document_copies', function (Blueprint $table) {
    if (! Schema::hasColumn('document_copies', 'format')) {
        $table->string('format', 10)->default('html')->after('template');
    }
    if (! Schema::hasColumn('document_copies', 'version')) {
        $table->unsignedInteger('version')->default(1)->after('format');
    }
    $table->index(['citizen_document_id', 'format', 'id'], 'document_copy_format_history');
});
```

**ملاحظات:**

- الصفوف القديمة تأخذ `format='html'` و`version=1` تلقائيًا.
- **لا Backfill** ولا تحديث لصفوف تاريخية.
- رقم النسخة يُحسب داخل معاملة مقفلة: `max(version) + 1` لنفس `(document, format)`.
- لا قيد `unique` على `(document, format, version)` لتجنب فشل البيانات التاريخية.

### 5.5 مخطط العلاقات (ERD مختصر)

```text
users
  │ 1
  │
  │ N
citizen_documents ──────────────── N document_copies
  │   │   │                          (format: html|pdf, version)
  │   │   └── N document_events
  │   │
  │   └──── 1 document_deliveries
  │
  ├── 1 birth_certificates        (citizen_document_id unique)
  │
  └── 1 passport_document_records (citizen_document_id nullable)

government_services
  │ 1
  │ N
citizen_service_requests
  │ 1
  │ 1 (unique)
citizen_documents
```

**قواعد العلاقات:**

- `CitizenDocument::birthCertificate()` = `hasOne(BirthCertificate::class, 'citizen_document_id')`.
- `BirthCertificate::document()` = `belongsTo(CitizenDocument::class, 'citizen_document_id')`.
- `CitizenDocument::copies()` = `hasMany(DocumentCopy::class)`.
- الجواز: `PassportDocumentRecord::citizenDocument()`.

### 5.6 التوافق مع البيانات الحالية

- الوثائق القديمة بلا `verification_token_hash` تظل قابلة للتحقق **برقم الوثيقة**.
- شهادات الميلاد القديمة تُتحقق عبر `birth_certificates.verification_token_hash` (توافق خلفي).
- الجوازات القديمة تُتحقق عبر `passport_document_records.verification_code` (توافق خلفي).
- لا تُعاد توليد رموز للقديم، ولا تُعدَّل نسخه.

---

## 6. رمز التحقق والتحقق الإلكتروني

### 6.1 سياسة التخزين (قرار واحد لا تناقض فيه)

| القيمة | مكانها | الغرض |
|--------|--------|-------|
| الرمز الأصلي (64 hex) | `citizen_documents.verification_token` مع cast `encrypted` | إعادة توليد QR/PDF عند الحاجة فقط |
| Hash SHA-256 | `citizen_documents.verification_token_hash` | البحث والتحقق |
| وقت الإلغاء | `citizen_documents.verification_revoked_at` | التمييز بين «ملغى» و«غير موجود» عند التحقق برقم الوثيقة |
| نسخة توافقية | `birth_certificates.verification_token/hash` | المسار القديم للشهادة |
| نسخة توافقية | `passport_document_records.verification_code` | المسار القديم للجواز |

**لماذا لا Hash فقط؟** لأن إعادة توليد PDF أو QR لاحقًا تتطلب الرمز الأصلي. تخزينه مشفرًا بمفتاح `APP_KEY` هو الحل المتوافق مع البنية الحالية (`BirthCertificate` يفعل ذلك بالفعل). **لا يُعرض الرمز الأصلي في أي صفحة.**

### 6.2 التوليد

```php
final class VerificationService
{
    /** @return array{token:string, hash:string} */
    public function issueToken(): array
    {
        $token = bin2hex(random_bytes(32)); // 256-bit

        return ['token' => $token, 'hash' => hash('sha256', $token)];
    }
}
```

- يُستدعى **مرة واحدة** في `IssueDocuments` أو في مسار إصدار الجواز.
- لا يُستدعى في `BirthCertificateIssuance` ولا في `DocumentDataPreparer` ولا في `PdfGenerator`.

### 6.3 البحث والتحقق

```php
public function verify(string $input): VerificationResult
{
    $input = trim($input);

    if (preg_match('/^[a-f0-9]{64}$/i', $input)) {
        $hash = hash('sha256', strtolower($input));
        $document = CitizenDocument::where('verification_token_hash', $hash)
            ->with(['service', 'issuer'])
            ->first();

        if (! $document) {
            $certificate = BirthCertificate::where('verification_token_hash', $hash)
                ->with('document.service')
                ->first();
            $document = $certificate?->document;
        }

        if (! $document) {
            $record = PassportDocumentRecord::where('verification_code', strtolower($input))
                ->with('citizenDocument.service')
                ->first();
            $document = $record?->citizenDocument;
        }

        return $document
            ? $this->stateFor($document, $certificate ?? null)
            : VerificationResult::notFound();
    }

    return $this->verifyByNumber($input);
}
```

**قواعد:**

- لا بحث نصي عن `verification_token` (لأنه مشفر).
- البحث برقم الوثيقة يبقى متاحًا للتوافق.
- `verification_token_hash` هو الفهرس الرئيسي.

### 6.4 الحالات الأربع

| الحالة | الشرط | رسالة الصفحة |
|--------|--------|---------------|
| `valid` | `status = active` ولا يوجد انتهاء أو لم ينتهِ، ولا `verification_revoked_at` | «الوثيقة سارية في سجل المنصة التجريبي» |
| `expired` | `expires_at < today` | «الوثيقة منتهية الصلاحية» |
| `revoked` | `verification_revoked_at` موجود، أو الحالة `revoked/cancelled/lost/superseded` | «الوثيقة أو رمز التحقق ملغى/غير سارٍ» |
| `not_found` | لا تطابق | «لا توجد وثيقة مطابقة» |

- `lost` و`superseded` تُعرضان ضمن `revoked` مع سبب مختصر، حفاظًا على توحيد الحالات.
- **الرمز القديم بعد التجديد يعيد `not_found`** عمدًا: لا نكشف أن الرمز كان صالحًا سابقًا. الإلغاء الإداري يعيد `revoked` عند التحقق برقم الوثيقة.
- الصفحة تعرض **نفس الشكل** في كل الحالات لمنع الاستدلال.

### 6.5 الإلغاء والتجديد (Transactions)

```php
public function revoke(CitizenDocument $document, User $actor, string $reason): void
{
    DB::transaction(function () use ($document, $actor, $reason) {
        $document = CitizenDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
        $document->forceFill([
            'verification_token' => null,
            'verification_token_hash' => null,
            'verification_revoked_at' => now(),
        ])->save();

        app(DocumentAudit::class)->record(
            $document, $actor, 'verification_revoked', [], $document->status, $document->status,
            details: ['reason' => $reason]
        );
    });
}

public function renew(CitizenDocument $document, User $actor): string
{
    return DB::transaction(function () use ($document, $actor) {
        $document = CitizenDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
        $new = $this->issueToken();

        $document->forceFill([
            'verification_token' => $new['token'],
            'verification_token_hash' => $new['hash'],
            'verification_revoked_at' => null,
        ])->save();

        // مزامنة السجل التفصيلي إن وجد
        $document->birthCertificate?->forceFill([
            'verification_token' => $new['token'],
            'verification_token_hash' => $new['hash'],
        ])->save();

        $document->application?->passportApplication?->documentRecord?->forceFill([
            'verification_code' => $new['token'],
        ])->save();

        return $new['token'];
    });
}
```

**قواعد إلزامية:**

1. التجديد **لا يُستخدم وحده**؛ يجب أن يُعيد توليد PDF بنفس المعاملة أو بعدها مباشرة، وإلا أصبح QR داخل PDF قديمًا.
2. `ManageDocuments::regenerate()` هي نقطة التجديد: `rotate_token` اختياري، ثم `PdfGenerator`، ثم `DocumentCopy` جديدة.
3. عند فشل توليد PDF بعد تدوير الرمز:rollback يعيد الرمز القديم، ويُحذف الملف الجديد.
4. الإلغاء لا يمس `birth_certificates`/`passport_document_records` (أعمدتها غير قابلة للـ NULL في الشهادة)، لكن **كل مسارات التحقق القديمة يجب أن تفحص حالة `CitizenDocument`**.
5. تحديث `birth_certificates.verification_token_hash` ممكن لأن العمود `unique` لكن القيمة عشوائية 256-bit.

### 6.6 صفحة التحقق العامة

**المسار:** `GET /verify/{token}` (64 hex) — **خارج `auth`**، `throttle:60,1`.

**المعروض فقط:**

| الحقل | مثال |
|-------|------|
| نوع الوثيقة | بطاقة شخصية |
| رقم الوثيقة | `INT-2026-...` |
| الحالة | سارية / منتهية / ملغاة / غير موجودة |
| تاريخ الإصدار | 2026-12-14 |
| تاريخ الانتهاء | 2031-12-14 أو «بدون» |
| الجهة المصدرة | الأحوال المدنية |
| وقت التحقق | 2026-12-14 10:30 |

**ممنوع عرضه:** اسم صاحب الوثيقة، الرقم الوطني، تاريخ الميلاد، مكان الميلاد، العنوان، رقم الطلب، بيانات الموظف، أو أي معرف داخلي.

**الهيدرز:**

```text
Cache-Control: no-store, private
Referrer-Policy: no-referrer
X-Robots-Tag: noindex, nofollow
X-Content-Type-Options: nosniff
```

### 6.7 تحديث المسارات القديمة

- `BirthCertificateController::showPublic`: بعد إيجاد الشهادة، يفحص `document.status`, `expires_at`, `verification_revoked_at`؛ إن كانت غير سارية يعيد 404 أو صفحة «ملغاة» دون كشف بيانات.
- `PassportApplicationController::verifyDocument`: يبقى محميًا بـ `auth`، ويُضاف فحص الحالة.
- `UnifiedVerificationController`: يُعاد كتابته ليعتمد `VerificationService`، وتُحذف `holder_name` من الاستعلام والعرض.

---

## 7. تدفق إصدار كل وثيقة

### 7.1 البطاقة الشخصية

1. `DocumentIssuanceController@issue` → `IssueDocuments::issue`.
2. `LockedRequest` يفتح معاملة ويقفل: المواطن، الخدمة، الطلب.
3. التحقق من المراجعة والاستحقاق (الحالي).
4. `VerificationService::issueToken()`.
5. إنشاء `CitizenDocument` مع `verification_token`, `verification_token_hash`, `holder_snapshot` (بما فيه `identity_card_photo` عند الحاجة).
6. إنشاء `DocumentDelivery` (ما لم يكن تجديدًا إلكترونيًا).
7. `ElectronicCopies::generate()` → نسخة HTML (`format='html'`) — يبقى كما هو.
8. `PdfGenerator::generate($document, 'identity', $actor)` → ملف PDF + `DocumentCopy(format='pdf')`.
9. `DocumentAudit` + انتقال الطلب + استبدال الوثيقة السابقة إن وجدت.
10. Commit. عند أي فشل: حذف ملف HTML وPDF، وrollback.

**حقول القالب:** الاسم، رقم الوثيقة، الرقم الوطني، تاريخ/مكان الميلاد، تاريخ الإصدار/الانتهاء، الصورة.

### 7.2 رخصة القيادة

نفس تدفق البطاقة، مع:

- `holder_snapshot.license_class`.
- `medical_exam_id` و`theory_attempt_id` و`practical_attempt_id` (مراجع اختيارية للعرض، وليست مطلوبة في القالب).
- القالب: الاسم، رقم الرخصة، الفئة، تاريخ الإصدار/الانتهاء، الجهة (المرور).

### 7.3 جواز السفر

**المسار الحالي:** `PassportApplicationController@action` بحالة `issue`، داخل `DB::transaction` و`lockForUpdate`.

**التعديل:**

1. توليد `token/hash` مرة واحدة.
2. `CitizenDocument` مع `verification_token/hash`.
3. `ElectronicCopies::generate()` (HTML) — كما هو.
4. `PdfGenerator::generate($document, 'passport', $actor)`.
5. `PassportDocumentRecord::create` مع:
   - `citizen_document_id` = الوثيقة،
   - `passport_number` = `document_number`،
   - `verification_code` = **نفس الرمز** (توافق خلفي)،
   - `pdf_path` = مسار PDF الجديد.
6. انتقال الحالة إلى `Issued`.
7. عند الفشل: حذف HTML وPDF، وrollback.

**ملاحظة:** `verification_code` عمود نصي صريح قديم؛ لا يُستخدم في التحقق الموحد الجديد، لكنه يبقى متزامنًا حتى لا تتعطل المسارات القديمة. هذا هو **الاستثناء الوحيد** لسياسة «Hash فقط»، وهو موثق ومقيد بالتوافق الخلفي.

### 7.4 شهادة الميلاد (المسار المصحح)

**الخطأ السابق:** `BirthCertificateIssuance` كانت تولد رمزًا ورقمًا وPDF مستقلًا، وتُستدعى بثلاث وسائط فقط.

**التدفق الجديد:**

1. `IssueDocuments` ينشئ `$document` (CitizenDocument) مع الرمز/الهاش ورقم الوثيقة `INT-...`.
2. `ElectronicCopies::generate($document, $actor)` — HTML للشهادة (كما هو).
3. يستدعي:

```php
$certificate = app(BirthCertificateIssuance::class)
    ->issue($document, $request, $actor, $token);
```

4. داخل `BirthCertificateIssuance::issue()`:

```php
public function issue(
    CitizenDocument $citizenDocument,
    CitizenServiceRequest $request,
    User $actor,
    string $verificationToken
): BirthCertificate {
    $existing = BirthCertificate::where('citizen_service_request_id', $request->id)->first();

    if ($existing) {
        if ((int) $existing->citizen_document_id !== (int) $citizenDocument->id) {
            throw new \LogicException('Birth certificate is already linked to another document.');
        }

        return $existing;
    }

    // 1) تجهيز البيانات من الطلب (وليس من نموذج غير موجود بعد)
    $payload = $this->dataPreparer->prepare($citizenDocument);

    // 2) توليد PDF عبر المحرك الموحد (render فقط، بلا حفظ سجل)
    $pdf = $this->pdfGenerator->render($citizenDocument, 'birth_certificate', null);

    try {
        return DB::transaction(function () use ($citizenDocument, $request, $actor, $verificationToken, $payload, $pdf) {
            $certificate = (new BirthCertificate)->forceFill([
                'citizen_document_id'      => $citizenDocument->id,
                'citizen_service_request_id' => $request->id,
                'certificate_number'       => $citizenDocument->document_number, // رقم واحد
                'verification_token'       => $verificationToken,               // نفس الرمز
                'verification_token_hash'  => hash('sha256', $verificationToken),
                'certificate_data'         => $request->request_data,
                'pdf_path'                 => $pdf->path,
                'pdf_sha256'               => $pdf->sha256,
                'pdf_byte_size'            => $pdf->byteSize,
                'issued_by'                => $actor->id,
                'issued_at'                => now(),
            ]);
            $certificate->save();

            $this->pdfGenerator->record($citizenDocument, $pdf, $actor);

            return $certificate;
        });
    } catch (\Throwable $error) {
        Storage::disk('documents')->delete($pdf->path);
        throw $error;
    }
}
```

5. في `IssueDocuments`:

```php
$document = ...; // CitizenDocument

if ($service->code === 'birth-certificate-first-issue') {
    $certificate = app(BirthCertificateIssuance::class)
        ->issue($document, $request, $actor, $token);
}
```

6. **لا** تُعاد `BirthCertificate` كأنها `CitizenDocument`، ولا تُستخدم بدلًا منها في الإرجاع.
7. عند فشل أي خطوة لاحقة في `IssueDocuments`، يُحذف `pdf_path` (مثل `$birthPdfPath` الحالي).

**حقول الشهادة:** اسم المولود، الجنس، تاريخ/مكان الميلاد، الأب، الأم، رقم واقعة الميلاد، المستشفى (اختياري)، تاريخ الواقعة (اختياري)، رقم الوثيقة، تاريخ الإصدار، QR.

**التوافق:** `birth_certificates.pdf_*` تبقى المصدر لتنزيل الشهادة، و`BirthCertificate::pdfContents()` تُوسَّع لتقبل مسار `pdfs/*.pdf` الجديد إضافة إلى `birth-certificates/*.pdf` القديم.

---

## 8. محرك PDF والبيانات

### 8.1 المسؤوليات

| المكوّن | المسؤولية | لا يفعل |
|---------|-----------|---------|
| `VerificationService` | توليد الرمز/Hash، التحقق، الإلغاء، التجديد | لا يولّد PDF |
| `DocumentDataPreparer` | تحويل الوثيقة إلى مصفوفة عرض آمنة | لا يقرأ Models داخل القالب، لا يولّد QR |
| `PdfTemplateInterface` + 4 قوالب | تعريف العرض والحجم والهوامش والحقول المطلوبة | لا تصل إلى Models |
| `QrCodeService` | PNG Data URI فقط | لا يختار الرمز |
| `PdfRenderer` / `DompdfRenderer` | HTML → PDF | لا يحفظ |
| `PdfGenerator` | تنسيق: قالب + بيانات + QR + حفظ + تسجيل نسخة | لا ينشئ الرمز |
| `BirthCertificateIssuance` | تنسيق الشهادة وسجلها فقط | لا تولّد رمزًا أو رقمًا |

### 8.2 واجهة القالب

**المسار الموحد:** `app/Services/Pdf/Contracts/PdfTemplateInterface.php`

```php
namespace App\Services\Pdf\Contracts;

interface PdfTemplateInterface
{
    public function view(): string;                 // documents.pdf.identity-card
    public function paperSize(): array|string;      // points أو 'a4'/'a5'
    public function orientation(): string;          // portrait|landscape
    public function marginsMm(): array;             // ['top'=>..,'right'=>..,'bottom'=>..,'left'=>..]
    public function requiredFields(): array;        // مفاتيح من مصفوفة DataPreparer
    public function watermark(): string;
}
```

**التنفيذات:**

| الكود | الصنف | الورق | الاتجاه | الهوامش |
|-------|-------|-------|---------|---------|
| `identity` | `IdentityCardPdf` | `[0,0,242.65,153.07]` pt (85.6×54 mm) | landscape | 3 مم |
| `driving_license` | `DrivingLicensePdf` | نفس البطاقة | landscape | 3 مم |
| `passport` | `PassportPdf` | `a5` | portrait | 12 مم |
| `birth_certificate` | `BirthCertificatePdf` | `a4` | portrait | 18/15 مم |

**تحويل mm إلى pt:**

```php
public static function mmToPoints(float $mm): float
{
    return $mm * 72 / 25.4;
}

// 85.6mm = 242.65pt، 54mm = 153.07pt
```

> `setPaper([0, 0, 242.65, 153.07])` صحيح لأن dompdf يتعامل مع المصفوفة بوحدة **points**. المصفوفة القديمة `[0,0,280,190]` كانت تُعطي مقاسًا أكبر من ISO ID-1.

### 8.3 عقد البيانات (مفتاح واحد لكل شيء)

`DocumentDataPreparer::prepare(CitizenDocument $document, ?BirthCertificate $certificate = null): array`

| المفتاح | النوع | المصدر | الاستخدام |
|---------|------|--------|-----------|
| `document_type` | string | `GovernmentService::DOCUMENT_TYPES` | العنوان |
| `document_type_code` | string | `document_type_code` | اختيار القالب |
| `document_number` | string | `document_number` | العرض |
| `holder_name` | string | `holder_snapshot['name']` أو بيانات الشهادة | القالب فقط |
| `issued_at` | string | `issued_at` | العرض |
| `expires_at` | ?string | `expires_at` | العرض |
| `issued_by` | string | `service->name` | الجهة |
| `status_label` | string | `status`/`expires_at` | العرض |
| `rows` | array | مُجمَّعة | جدول الحقول |
| `photo_data_uri` | ?string | مرفق موثّق | الصورة |
| `verification_url` | ?string | `route('documents.verify', token)` | QR |
| `notice` | string | ثابت | العبارة الرسمية |
| `watermark` | string | القالب | العلامة |

**شكل `rows`:**

```php
[
    ['label' => 'الاسم الكامل', 'value' => '...', 'ltr' => false],
    ['label' => 'الرقم الوطني', 'value' => '...', 'ltr' => true],
]
```

- القوالب تعرض `$rows` فقط، ولا تصل إلى `$document`.
- القيم الفارغة تُحذف من `rows` (ما عدا الحقول الأساسية).
- التواريخ تُنسّق `Y-m-d`، و`null` يظهر «—» أو يُحذف الصف.
- `verification_url` يُبنى من `verification_token` المخزّن؛ إن كان `null` لا يُعرض QR.

### 8.4 `PdfGenerator`

```php
final class PdfGenerator
{
    /** @param array<string, PdfTemplateInterface> $templates */
    public function __construct(
        private array $templates,
        private QrCodeService $qr,
        private DocumentDataPreparer $data,
        private PdfRenderer $renderer,
    ) {}

    public function render(
        CitizenDocument $document,
        string $type,
        ?BirthCertificate $certificate = null
    ): RenderedPdf;

    public function record(
        CitizenDocument $document,
        RenderedPdf $pdf,
        User $actor
    ): DocumentCopy;

    public function generate(
        CitizenDocument $document,
        string $type,
        User $actor
    ): DocumentCopy;
}
```

**`render()` بالترتيب:**

1. جلب القالب أو رمي `InvalidArgumentException`.
2. `$data = $this->data->prepare($document, $certificate)`.
3. التحقق من `requiredFields()` عبر `filled()`؛ أي نقص → استثناء واضح.
4. إن وُجد `verification_url`: `$data['qr_code'] = $this->qr->dataUri($url)` — **مرة واحدة**.
5. `$html = view($template->view(), $data)->render()`.
6. `$bytes = $this->renderer->render($html, $template)`.
7. `$path = 'pdfs/'.Str::uuid().'.pdf'`؛ حفظ خاص؛ التحقق من الحجم > 0.
8. إرجاع DTO: `path`, `sha256`, `byteSize`, `template`, `format='pdf'`.
9. عند أي فشل بعد الحفظ: حذف الملف ثم رمي الاستثناء.

**`record()`:**

```php
$version = (int) $document->copies()
    ->where('format', 'pdf')
    ->max('version') + 1;

return DocumentCopy::forceCreate([
    'citizen_document_id' => $document->id,
    'storage_path'        => $pdf->path,
    'sha256'              => $pdf->sha256,
    'byte_size'           => $pdf->byteSize,
    'template'            => $pdf->template,
    'format'              => 'pdf',
    'version'             => $version,
    'created_by'          => $actor->id,
]);
```

**`generate()`:** `render()` ثم `DB::transaction(fn () => record())`.

### 8.5 الحفظ والمعاملات والملفات اليتيمة

| السيناريو | السلوك |
|-----------|--------|
| فشل الحفظ على القرص | استثناء، لا سجل DB |
| نجاح الملف وفشل `DocumentCopy` | حذف الملف، rollback |
| نجاح PDF وفشل خطوة لاحقة في `IssueDocuments` | حذف الملف عبر متغير خارجي في `catch`، rollback |
| فشل شهادة الميلاد بعد PDF | حذف الملف، rollback لسجل الشهادة والنسخة |
| فشل حذف الملف | `Log::warning`، لا يكسر العملية |

**قاعدة:** لا `DocumentCopy` بلا ملف، ولا ملف بلا سجل. أي استثناء يمر عبر `try/catch` يحذف المسار.

### 8.6 `PdfRenderer`

```php
interface PdfRenderer
{
    public function render(string $html, PdfTemplateInterface $template): string;
}
```

**`DompdfRenderer`:**

```php
$pdf = app('dompdf.wrapper')
    ->setOption([
        'isRemoteEnabled' => false,
        'defaultFont'     => 'DejaVu Sans',
        'isHtml5ParserEnabled' => true,
    ])
    ->loadHTML($html)
    ->setPaper($template->paperSize(), $template->orientation())
    ->output();
```

- الهوامش تُطبَّق داخل القالب: `@page { margin: {{ top }}mm {{ right }}mm {{ bottom }}mm {{ left }}mm; }`.
- لا يُستخدم `setPaper` للهوامش.
- `PdfRenderer` يجعل استبدال المحرك (إن فشل اختبار العربية) تغييرًا في صنف واحد.

### 8.7 ما لا يفعله المحرك

- لا يزيد `workflow_version` (لأنه يخص دورة العمل، وليس توليد الملف).
- لا يغيّر `status`.
- لا ينشئ رمز تحقق.
- لا يلمس `birth_certificates` إلا في مسار الشهادة.

---

## 9. القوالب وتوافق dompdf

### 9.1 قيود إلزامية

| ميزة | القرار |
|------|--------|
| CSS Grid | **ممنوع** — استخدم `<table>` |
| `transform: rotate` | **ممنوع** — غير مدعوم |
| CSS Variables (`var(--x)`) | **ممنوع** داخل PDF |
| `font-feature-settings` | **ممنوع** — غير مدعوم |
| `object-fit` | **ممنوع** — استخدم أبعادًا ثابتة |
| `bdi` | لا يُعتمد — استخدم `<span dir="ltr">` |
| Flexbox | يُسمح بشكل بسيط جدًا، وليس للبنية الأساسية |
| الخطوط | `DejaVu Sans` المدمج في dompdf |
| الألوان | قيم صريحة (`#172e35`) |

### 9.2 بنية القالب

```text
documents/pdf/layout.blade.php      ← الهيكل + @page + الإشعار
documents/pdf/identity-card.blade.php
documents/pdf/passport.blade.php
documents/pdf/driving-license.blade.php
documents/pdf/birth-certificate.blade.php
```

كل قالب:

```blade
@extends('documents.pdf.layout')

@section('content')
<table class="doc-table">
    @foreach($rows as $row)
        <tr>
            <th>{{ $row['label'] }}</th>
            <td @if($row['ltr'] ?? false) dir="ltr" @endif>{{ $row['value'] }}</td>
        </tr>
    @endforeach
</table>
@endsection
```

**لا** `$document->...` داخل القوالب.

### 9.3 الإشعار والعلامة المائية

- شريط إشعار أعلى الصفحة:
  **«وثيقة تجريبية صادرة عن منصة محاكاة تعليمية — غير صالحة للاستخدام الرسمي»**
- تذييل مثبت بنفس العبارة.
- علامة مائية اختيارية: نص كبير رمادي فاتح **بدون دوران** (`position:absolute` + `opacity` إن دعمها dompdf)، أو تُترك للمرحلة البصرية بعد الصور المرجعية.
- لا `transform`.

### 9.4 QR داخل PDF

- `QrCodeService::dataUri()` يستخدم `PngWriter` (GD متاح) وليس SVG.
- الحجم 240px والهامش 8.
- `<img src="{{ $qr_code }}">` داخل جدول التذييل.
- اختبار فعلي: ملف PDF الناتج يُفتح ويُمسح QR بهاتف؛ يجب أن يفتح `/verify/{token}`.

### 9.5 أحجام الورق

| الوثيقة | mm | points |
|---------|----|--------|
| بطاقة / رخصة | 85.6 × 54 | 242.65 × 153.07 |
| جواز | A5 | `'a5'` |
| شهادة ميلاد | A4 | `'a4'` |

### 9.6 بوابة اختبار العربية (إلزامية قبل القوالب)

**المشكلة:** dompdf لا يطبّق تشكيل الحروف العربية (GSUB/Contextual Forms) بشكل موثوق، ولا يدعم RTL بالكامل. لا يجوز الادعاء بأن العربية «تعمل» دون اختبار.

**اختبار الجدوى (Timebox: يومان):**

1. توليد PDF تجريبي يحتوي:
   - «محمد عبد الرحمن»
   - «لا إله إلا الله»
   - «سارة أحمد»
   - أرقامًا لاتينية وعربية.
2. فتح الملف بصريًا والتحقق من:
   - اتصال الحروف،
   - الترتيب من اليمين لليسار،
   - عدم ظهور مربعات فارغة (Tofu).
3. إن نجح: تُعتمد القوالب.
4. إن فشل: يُعرض على العميل قرار واحد:
   - **أ)** إضافة طبقة تشكيل نص عربي قبل dompdf (مكتبة shaping)، أو
   - **ب)** تبديل المحرك إلى mPDF خلف `PdfRenderer` مع الحفاظ على كل القوالب والبيانات.
5. **لا تنفيذ لأي بديل قبل الموافقة.**

---

## 10. المسارات والتحكم والصلاحيات

### 10.1 المسار العام (خارج auth)

```php
Route::get('/verify/{token}', [UnifiedVerificationController::class, 'showToken'])
    ->where('token', '[a-f0-9]{64}')
    ->middleware('throttle:60,1')
    ->name('documents.verify');
```

- يبقى `GET/POST /verify` للنموذج برقم الوثيقة أو الرمز.
- `birth-certificates.verify` يبقى للتوافق.

### 10.2 مسارات التحميل والمعاينة (داخل auth)

لا تُضاف مسارات مكررة. تُوسَّع المسارات القائمة:

| المسار | الاسم | الحماية |
|--------|-------|---------|
| `GET /{role}/documents/{id}/download` | `{role}.documents.download` | `auth` + `Gate::authorize('download')` |
| `GET /{role}/documents/{id}/preview` | `{role}.documents.preview` | `auth` + `Gate::authorize('view')` |
| `POST /{role}/documents/{id}/regenerate` | `{role}.documents.regenerate` | `auth` + `Gate::authorize('regenerate')` (موجود للموظف) |

**تنزيل:**

1. Policy `download`.
2. أحدث `DocumentCopy`:
   - `format='pdf'` → `application/pdf` + `Content-Disposition: attachment`.
   - `format='html'` → HTML كما هو حاليًا.
3. شهادة الميلاد: تُفضَّل `birthCertificate->pdfContents()` إن وُجدت، وإلا النسخة.
4. التحقق من `sha256` و`byte_size` قبل الإرسال.
5. عند الفشل: 409 مع رسالة عربية واضحة.

**معاينة:** نفس المنطق مع `Content-Disposition: inline`.

### 10.3 Route Model Binding

- `{document}` يمكن ربطه بـ `CitizenDocument`، لكن المسارات الحالية تستخدم `{id}`.
- **لا تغيير إلزامي**؛ نُبقي `{id}` ونستخدم `findOrFail` + Policy لتقليل المخاطر.
- شهادة الميلاد تُحمَّل عبر `document->birthCertificate`، وليس binding منفصل.

### 10.4 مصفوفة الصلاحيات

| العملية | مواطن (مالك) | موظف (`can_issue`) | مدير | زائر |
|---------|---------------|---------------------|------|------|
| عرض صفحة الوثيقة | ✅ | ✅ | ✅ | ❌ |
| تنزيل PDF | ✅ إذا `citizen_download` | ✅ | ✅ | ❌ |
| معاينة PDF | ✅ | ✅ | ✅ | ❌ |
| إعادة توليد | ❌ | ✅ | ✅ | ❌ |
| تجديد رمز | ❌ | ✅ | ✅ | ❌ |
| تحقق عام | ✅ | ✅ | ✅ | ✅ |

### 10.5 التخزين والاستجابة

- القرص: `documents` (private، `serve=false`).
- PDF: `pdfs/{uuid}.pdf`.
- HTML: `copies/{uuid}.html`.
- لا روابط `storage:` عامة.
- الهيدرز:

```text
Content-Type: application/pdf
Content-Disposition: attachment; filename="identity-{number}.pdf"
Cache-Control: no-store, private
X-Content-Type-Options: nosniff
Content-Security-Policy: sandbox
Referrer-Policy: no-referrer
```

---

## 11. الأمان والخصوصية

| المتطلب | التنفيذ |
|----------|---------|
| قوة الرمز | 256-bit من `random_bytes(32)` |
| عدم كشف الرمز | لا يُعرض في الصفحات أو السجلات؛ فقط داخل QR |
| تخزين الأصل | مشفر بـ `APP_KEY` |
| البحث | Hash فقط |
| منع التعداد | نفس استجابة `not_found`، وrate limit 60/دقيقة |
| البيانات الشخصية | لا اسم/رقم وطني/عنوان في التحقق العام |
| ملفات PDF | private + Controller + Policy |
| سلامة الملف | SHA-256 + حجم بالبايت |
| التوقيع الرقمي | **غير منفذ**؛ SHA-256 ليست توقيعًا |
| سجل التدقيق | `DocumentEvent` لكل إلغاء/تجديد |
| ثبات المفتاح | `APP_KEY` يجب ألا يتغير بعد الإصدار، وإلا تعذر فك الرمز |

**ملاحظة تشغيلية:** فقدان `APP_KEY` يعني فقدان القدرة على إعادة توليد QR من الرمز المخزّن، وليس فقدان الوثيقة. تُحفظ النسخ الاحتياطية للمفتاح مع قاعدة البيانات.

---

## 12. الاختبارات

### 12.1 قائمة الاختبارات (بلا تكرار)

| # | الاختبار | التغطية |
|---|----------|---------|
| 1 | `IdentityPdfIssuanceTest` | إصدار بطاقة: token/hash، PDF، DocumentCopy، SHA، حجم |
| 2 | `DrivingLicensePdfIssuanceTest` | إصدار رخصة: فئة، PDF، نسخة |
| 3 | `PassportPdfIssuanceTest` | إصدار جواز: توحيد الرمز، `PassportDocumentRecord`، PDF |
| 4 | `BirthCertificatePdfIssuanceTest` | شهادة: رقم موحد، نفس الرمز، `pdf_*`، `DocumentCopy`، عدم إرجاع الشهادة كوثيقة |
| 5 | `DocumentDuplicatePreventionTest` | منع إصدار مكرر لنفس الطلب/العملية، ورفض ربط شهادة قديمة بوثيقة جديدة |
| 6 | `VerificationTokenTest` | token==hash، QR payload==رابط التحقق، التحقق صالح/منتهي/ملغى/غير موجود |
| 7 | `VerificationRotationTest` | تجديد الرمز: القديم `not_found`، الجديد صالح، مزامنة الشهادة/الجواز |
| 8 | `VerificationRevocationTest` | إلغاء: `revoked_at`، فشل المسار القديم، عدم عرض الاسم |
| 9 | `DocumentDownloadPermissionTest` | زائر 302، مالك 200، مواطن آخر 403، موظف بلا صلاحية 403 |
| 10 | `PdfTransactionRollbackTest` | فشل السجل → لا ملف ولا DocumentCopy ولا شهادة |
| 11 | `ArabicRtlRenderTest` | `dir="rtl"`، الخط، توليد PDF بلا استثناء، فحص بصري موثق |
| 12 | `VerificationPrivacyTest` | صفحة التحقق لا تحتوي اسم/رقم وطني/عنوان |

### 12.2 بيئات الاختبار

- **SQLite:** `:memory:` — افتراضي لكل الاختبارات.
- **MySQL:** قاعدة `e_issuance_testing` — تُشغَّل يدويًا أو في CI:
  ```bash
  DB_CONNECTION=mysql DB_DATABASE=e_issuance_testing php artisan test
  ```
- اختبارات الميجريشن تُشغَّل على الاثنين (خصوصًا `unique` مع `NULL` و`after`).

### 12.3 اختبار QR داخل PDF

لا نعتمد على قراءة QR آليًا (لا مكتبة decoder مثبتة). البديل:

- Fake لـ `QrCodeService` يلتقط `payload`.
- التأكيد أن `payload === route('documents.verify', ['token' => $document->verification_token])`.
- اختبار يدوي موثق: مسح QR من PDF مطبوع/معروض.

---

## 13. الملفات المتأثرة (قائمة واحدة)

### 13.1 جديدة

```text
app/Enums/DocumentVerificationState.php
app/Services/Pdf/VerificationService.php
app/Services/Pdf/DocumentDataPreparer.php
app/Services/Pdf/QrCodeService.php
app/Services/Pdf/PdfGenerator.php
app/Services/Pdf/RenderedPdf.php
app/Services/Pdf/Contracts/PdfTemplateInterface.php
app/Services/Pdf/Contracts/PdfRenderer.php
app/Services/Pdf/Renderers/DompdfRenderer.php
app/Services/Pdf/Templates/IdentityCardPdf.php
app/Services/Pdf/Templates/DrivingLicensePdf.php
app/Services/Pdf/Templates/PassportPdf.php
app/Services/Pdf/Templates/BirthCertificatePdf.php
app/Providers/PdfServiceProvider.php

resources/views/documents/pdf/layout.blade.php
resources/views/documents/pdf/identity-card.blade.php
resources/views/documents/pdf/driving-license.blade.php
resources/views/documents/pdf/passport.blade.php
resources/views/documents/pdf/birth-certificate.blade.php

database/migrations/2026_12_15_000001_add_verification_token_to_citizen_documents.php
database/migrations/2026_12_15_000002_add_format_and_version_to_document_copies.php

tests/Feature/Pdf/IdentityPdfIssuanceTest.php
tests/Feature/Pdf/DrivingLicensePdfIssuanceTest.php
tests/Feature/Pdf/PassportPdfIssuanceTest.php
tests/Feature/Pdf/BirthCertificatePdfIssuanceTest.php
tests/Feature/Pdf/DocumentDuplicatePreventionTest.php
tests/Feature/Pdf/VerificationTokenTest.php
tests/Feature/Pdf/VerificationRotationTest.php
tests/Feature/Pdf/VerificationRevocationTest.php
tests/Feature/Pdf/DocumentDownloadPermissionTest.php
tests/Feature/Pdf/PdfTransactionRollbackTest.php
tests/Feature/Pdf/ArabicRtlRenderTest.php
tests/Feature/Pdf/VerificationPrivacyTest.php
```

### 13.2 معدّلة

```text
app/Models/CitizenDocument.php       (casts, hidden, علاقة موجودة)
app/Models/DocumentCopy.php          (format/version, contents)
app/Models/BirthCertificate.php      (pdfContents يقبل pdfs/)
app/Http/Controllers/UnifiedVerificationController.php
app/Http/Controllers/DocumentIssuanceController.php (download/preview)
app/Http/Controllers/BirthCertificateController.php (فحص الحالة)
app/Services/Issuance/IssueDocuments.php
app/Services/Issuance/BirthCertificateIssuance.php
app/Services/Issuance/ElectronicCopies.php (format='html')
app/Services/Issuance/ManageDocuments.php (regenerate/rotate)
app/Http/Controllers/PassportApplicationController.php
resources/views/public/verify.blade.php (حذف الاسم)
resources/views/documents/show.blade.php (روابط PDF)
routes/web.php
bootstrap/providers.php
```

### 13.3 لا تُحذف

- `resources/views/documents/birth-certificate.blade.php` (قديم، يبقى للتوافق).
- `documents/copies/*` (HTML).
- `BirthCertificateController@download`.
- أي جدول أو عمود أو سجل.

---

## 14. مراحل التنفيذ والجدول الزمني

| المرحلة | المدة | التسليم | شرط البدء |
|----------|------|---------|------------|
| 1. تدقيق نهائي + اختبار العربية/QR | أسبوع 1 | تقرير جدوى، قرار المحرك | موافقة على 4.2 |
| 2. الميجريشنان + Models | 3 أيام | مخطط مطابق، اختبارات SQLite/MySQL | المرحلة 1 |
| 3. `VerificationService` + الصفحة العامة | أسبوع 1 | تحقق/إلغاء/تجديد + اختبارات | المرحلة 2 |
| 4. `PdfGenerator` + القوالب الأربعة | أسبوعان | PDF للوثائق الأربع | المرحلة 3 + الصور المرجعية |
| 5. دمج الإصدار (4 مسارات) | أسبوع 1 | IssueDocuments + الجواز + الشهادة | المرحلة 4 |
| 6. التحميل/المعاينة/الصلاحيات | 3 أيام | مسارات آمنة | المرحلة 5 |
| 7. الاختبارات + MySQL + فحص بصري | أسبوع 1 | 12 اختبارًا + تقرير | المرحلة 6 |
| 8. توثيق/ERD/Flowcharts/عرض | 3 أيام | حزمة أكاديمية | المرحلة 7 |
| **الإجمالي** | **8 أسابيع** | نظام قابل للاختبار والعرض | |

**قاعدة:** لا تبدأ مرحلة قبل اعتماد مخرجات سابقتها. لا تعديل DB قبل المرحلة 2.

---

## 15. المخاطر والحلول

| الخطر | الاحتمال | التأثير | الحل |
|--------|---------|---------|------|
| فشل تشكيل العربية في dompdf | مرتفع | مرتفع | بوابة اختبار مبكرة + `PdfRenderer` قابل للاستبدال |
| عدم دعم `transform`/Grid | مؤكد | متوسط | جداول + إشعار نصي |
| فشل QR SVG داخل PDF | متوسط | متوسط | `PngWriter` افتراضيًا |
| اختلاف mm/pt | مؤكد إن أُهمل | متوسط | دالة تحويل + اختبار أبعاد |
| ملفات يتيمة | متوسط | متوسط | Try/catch + حذف + rollback |
| تعارض `unique` للـ Hash | منخفض جدًا | منخفض | 256-bit + معالجة استثناء |
| تغيّر `APP_KEY` | منخفض | مرتفع | توثيق تشغيلي + نسخ احتياطي |
| كسر التوافق القديم | متوسط | مرتفع | مسارات fallback + عدم حذف أي شيء |
| بطء dompdf | متوسط | منخفض | توليد عند الإصدار فقط، لا عند كل عرض |

---

## 16. معايير القبول (Definition of Done)

1. الوثائق الأربع تُصدر PDF واحدًا لكل إصدار، محفوظًا private.
2. كل وثيقة جديدة لها `verification_token_hash` واحد، وQR يطابقه.
3. شهادة الميلاد: رقم واحد، رمز واحد، سجل واحد، ولا ازدواج.
4. لا يمكن إصدار وثيقة مرتين لنفس الطلب.
5. صفحة التحقق تعمل للرمز ورقم الوثيقة، بلا اسم أو بيانات حساسة.
6. الحالات الأربع تعمل: valid / expired / revoked / not_found.
7. تجديد الرمز يُبطل القديم ويعيد توليد PDF.
8. التحميل والمعاينة محميان بـ Policy، والزائر لا يصل.
9. لا ملف يتيم ولا سجل يتيم عند الفشل.
10. اختبارات SQLite وMySQL تمر.
11. العربية/RTL مُختبرة بصريًا على PDF حقيقي.
12. كل وثيقة تحمل عبارة «وثيقة تجريبية صادرة عن منصة محاكاة تعليمية — غير صالحة للاستخدام الرسمي».

---

## 17. الموافقة

**المطلوب الآن:** مراجعة الإصدار 4.2 والموافقة الصريحة أو طلب تعديل محدد.

| البند | الحالة |
|-------|--------|
| فصل `CitizenDocument` عن `BirthCertificate` | ✅ |
| رمز واحد + سياسة تخزين واضحة | ✅ |
| ميجريشنان فقط + جدول قرار الأعمدة | ✅ |
| `PdfGenerator` + `DocumentDataPreparer` + القوالب | ✅ |
| مسارات عامة/محمية | ✅ |
| الخصوصية والحالات الأربع | ✅ |
| اختبارات بلا تكرار | ✅ |
| جدول زمني متسق | ✅ |
| تنفيذ الكود | ❌ **ممنوع حتى الموافقة** |
| تعديل قاعدة البيانات | ❌ **ممنوع حتى الموافقة** |
| تصاميم القوالب النهائية | ⏳ بانتظار الصور الأربع |

---

*إصدار 4.2 — مسودة مراجعة تقنية. لا تنفيذ قبل الموافقة الصريحة.*
