# 08 — الأمان والتحقق والتخزين (Security & Verification)

## 1. رمز التحقق الإلكتروني (`VerificationService`)
- **التوليد:** `random_bytes(32)` (256-bit) بصيغة 64 محرفًا سداسي عشريًا عند الإصدار فقط.
- **التخزين:**
  - `citizen_documents.verification_token`: مشفر عبر Cast `encrypted` ومخفي في `$hidden` (يُستخدم فقط لإعادة توليد QR عند إعادة الإصدار).
  - `citizen_documents.verification_token_hash`: بصمة `SHA-256` فريدة للبحث والاستعلام؛ لا يُستعلم عن الرمز الخام نصيًا أبدًا.
  - مزامنة الرمز مع `birth_certificates.verification_token(_hash)` ومع `passport_document_records.verification_code` عند الإصدار أو التدوير.
- **البيانات المضمنة في QR:** رابط عام نظيف `GET /verify/{token}` (`documents.verify`) لا يحتوي الرقم الوطني أو اسم المواطن أو أي معرف داخلي.

## 2. الحالات الأربع والإلغاء والتجديد
- الحالات المعتمدة في `DocumentVerificationState`: `valid`, `expired`, `revoked`, `not_found`.
- **الإلغاء (`revoke`)**: داخل `DB::transaction` + `lockForUpdate()`, يمسح `verification_token` و`verification_token_hash`، ويضبط `verification_revoked_at = now()`، ويسجل حدث `verification_revoked` في `document_events`.
- **التجديد/التدوير (`renew`)**: يولّد رمزًا جديدًا ويمرر التحقق إلى الرمز الجديد فورًا (الرمز القديم يعود `not_found`)، ويُستدعى داخل `ManageDocuments::regenerate()` لإعادة توليد PDF متزامنًا مع الرمز الجديد.

## 3. خصوصية صفحة التحقق العامة
- مسار `GET /verify/{token}` و`GET/POST /verify` و`GET /verify/birth-certificate/{token}` تعرض الحد الأدنى فقط:
  - حالة التحقق، نوع الوثيقة، رقم الوثيقة، الجهة المصدرة التجريبية، تاريخ الإصدار، تاريخ الانتهاء، وقت التحقق.
- ممنوع تمامًا عرض الاسم الكامل أو الرقم الوطني أو العنوان أو بيانات الطلب.
- ترويسات الاستجابة: `Cache-Control: no-store, private`, `Referrer-Policy: no-referrer`, `X-Robots-Tag: noindex, nofollow`, `X-Content-Type-Options: nosniff`.

## 4. حماية الملفات والصلاحيات
- جميع ملفات PDF تُخزن على القرص الخاص `documents` (`storage/app/issued-documents`, `visibility => private`, `serve => false`).
- الوصول إلى `{role}.documents.preview` و`{role}.documents.download` محمي بـ `auth` + `CitizenDocumentPolicy::view` / `download`.
- عند القراءة، يتحقق `DocumentCopy::contents()` من مطابقة المسار للتعبير النظامي `pdfs/{uuid}.pdf` ومطابقة `byte_size` و`sha256` عبر `hash_equals`، ويرجع HTTP `409` عند أي تلف أو تلاعب.
