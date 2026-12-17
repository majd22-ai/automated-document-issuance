# 06 — تغييرات قاعدة البيانات والـ Migrations

## 1. ملخص الفحص
- الجدول المرجعي الرئيسي للوثائق هو `citizen_documents`، وجدول النسخ هو `document_copies`.
- جدول `birth_certificates` يرتبط `1:1` بـ `citizen_documents` ويحتوي بالفعل على `citizen_document_id`, `citizen_service_request_id`, `verification_token`, `verification_token_hash`, `pdf_path`, `pdf_sha256`, `pdf_byte_size`.
- لم يُحذف أو يُعاد تسمية أي عمود أو جدول قائم، ولم يُنفّذ أي Backfill على السجلات التاريخية.

## 2. الـ Migrations المنشأة

### 1) `database/migrations/2026_12_15_000001_add_verification_token_to_citizen_documents.php`
- يضيف إلى `citizen_documents`:
  - `verification_token` (`text`, `nullable`, `after('holder_snapshot')`) — محفوظ بصيغة مشفرة عبر Cast `'encrypted'`.
  - `verification_token_hash` (`string(64)`, `nullable`, `unique`, `after('verification_token')`) — للبحث السريع والآمن.
  - `verification_revoked_at` (`timestamp`, `nullable`, `after('verification_token_hash')`) — لتوثيق إلغاء رمز التحقق.

### 2) `database/migrations/2026_12_15_000002_add_format_and_version_to_document_copies.php`
- يضيف إلى `document_copies`:
  - `format` (`string(10)`, `default('html')`, `after('template')`).
  - `version` (`unsignedInteger`, `default(1)`, `after('format')`).
  - الفهرس `document_copy_format_history` على `['citizen_document_id', 'format', 'id']`.

## 3. التغييرات التي لم تُنفّذ على الجداول وحالة التشغيل
- لم تُمس أعمدة `birth_certificates` أو `passport_document_records`؛ بقي التزامن معها عبر الكود للحفاظ على التوافق الخلفي.
- **بيئة SQLite (`:memory:` عبر PHPUnit):** نُفّذت كل الترحيلات بنجاح متكرر عبر `RefreshDatabase` في جميع اختبارات النظام الجديد.
- **بيئة MySQL (XAMPP `127.0.0.1:3306`):**
  - تم إنشاء قاعدة اختبار معزولة (`e_issuance_pdf_testing`) وتنفيذ جميع الترحيلات بما فيها الميجريشنين الجديدين، مع اختبار `migrate:rollback --step=2` ثم إعادة التشغيل `migrate` بنجاح كامل (`18.23ms` و`11.07ms`) دون أي أخطاء فهارس أو قيود.
  - تم فحص قاعدة البيانات الفعلية `e_issuance` عبر `SHOW COLUMNS` (تقف عند الدفعة `batch 45`: `2026_12_11_000001_remove_public_security_services`، وتحتوي `2` صف في `citizen_documents` و`1` صف في `document_copies`)؛ ولم تُطبّق الترحيلتان على `e_issuance` مباشرة حفاظًا على مبدأ عدم تعديل قاعدة البيانات الحية قبل مراجعة المستخدم، ويمكن تطبيقهما بأمان بأمر `php artisan migrate` (إضافة أعمدة Nullable/Default فقط دون أي Backfill أو حذف).
