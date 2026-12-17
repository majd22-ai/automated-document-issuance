# 10 — التقرير النهائي لإعادة بناء نظام الوثائق (Final Report)

## 1. ملخص ما تم إنجازه بالتفصيل
تمت إعادة بناء نظام إصدار وعرض وتوليد والتحقق من الوثائق الأربع (**بطاقة الهوية الشخصية، شهادة الميلاد، جواز السفر، ورخصة القيادة**) في مشروع **e-issuance (Laravel 12 / PHP 8.2.12)** ضمن معمارية موحدة تعتمد على **mPDF (`v8.3.2`)** و**`endroid/qr-code`** مع عزل كامل للنسخ المخزنة وحماية الخصوصية.

أبرز النتائج المنفذة:
1. **توحيد توليد PDF عبر mPDF:** الاستغناء عن تشتت Dompdf في المسارات الأربع لعدم دعمه اتصال العربية/RTL، واعتماد خطي `xbriyaz` و`dejavusans` مضمنين داخل ملف PDF (`FontFile2`) مع اتجاه `RTL` ومعالجة القيم الرقمية والتواريخ بـ `LTR`.
2. **القوالب الأربعة المستقلة:**
   - **بطاقة الهوية الشخصية (`identity`):** وجهان بمقاس CR80 (`85.6mm × 54.0mm`) وفق التنظيم البصري للمرجع المرفق دون أي شعارات أو أختام رسمية، مع علامة مائية وتنبيه «نموذج تجريبي — غير صالح للاستخدام الرسمي».
   - **شهادة الميلاد (`birth_certificate`):** صفحتان `A4` (غلاف وتعليمات هامة في الصفحة 1، وبيانات المولود وQR في الصفحة 2).
   - **رخصة القيادة (`driving_license`):** وجهان بمقاس CR80 (`85.6mm × 54.0mm`) وفق المرجعين المرفقين (واجهة ثنائية اللغة عربي/إنجليزي في الأمام، وباركود `C128A` + صندوق «الفحص الفني لقيادة المركبة» + QR في الخلف) بهوية تجريبية غير رسمية.
   - **جواز السفر (`passport`):** صفحتان بمقاس **ISO ID-3 / ICAO 9303 (`125.0mm × 88.0mm` أفقي)** — الصفحة 1 لبيانات الجواز والصورة والباركود `C128A` وQR دون MRZ رسمي، والصفحة 2 لنسق صفحة التأشيرات (`التأشيرات | Visas`) المستلهمة من الصورة المرفقة مع هوية تجريبية غير رسمية.
3. **ربط مصادر البيانات المعتمدة (`DocumentDataPreparer`):** سحب ديناميكي لبيانات المواطن واللقطات المعتمدة والصور الشخصية (مع التحقق من SHA-256)، وإكمال ملء `holder_snapshot` عند إصدار `identity-first-issue` في `IssueDocuments`، وربط `IdentityDocumentPreviewController` بنفس مصدر البيانات وبوابة التحقق قبل الإصدار.
4. **نظام QR والتحقق والتدوير (`VerificationService`):** توليد رمز 256-bit مشفر مع بصمة بحث `SHA-256` فريدة لكل وثيقة، مسار تحقق عام `GET /verify/{token}` بـ 4 حالات واضحة (`valid`, `expired`, `revoked`, `not_found`) دون كشف الاسم أو الرقم الوطني، مع دعم الإلغاء وتدوير الرمز عند إعادة الإصدار.
5. **المعاينة والتنزيل الموحد:** إضافة مساري `citizen.documents.preview` و`employee.documents.preview` لعرض PDF داخل المتصفح (`inline`) إلى جانب التنزيل المحمي بسياسة `CitizenDocumentPolicy` وترويسات `no-store, private`.

---

## 2. جرد الملفات الجديدة والمعدلة والمحتفظ بها

### أ) الملفات الجديدة الخاصة بإعادة البناء
- `app/Enums/DocumentVerificationState.php`
- `app/Providers/PdfServiceProvider.php`
- `app/Services/Pdf/Contracts/PdfRenderer.php`
- `app/Services/Pdf/Contracts/PdfTemplateInterface.php`
- `app/Services/Pdf/Renderers/MpdfRenderer.php`
- `app/Services/Pdf/Templates/IdentityCardPdf.php`
- `app/Services/Pdf/Templates/BirthCertificatePdf.php`
- `app/Services/Pdf/Templates/PassportPdf.php`
- `app/Services/Pdf/Templates/DrivingLicensePdf.php`
- `app/Services/Pdf/DocumentDataPreparer.php`
- `app/Services/Pdf/DocumentTemplateManager.php`
- `app/Services/Pdf/DocumentStorageService.php`
- `app/Services/Pdf/DocumentVersionService.php`
- `app/Services/Pdf/PdfGenerator.php`
- `app/Services/Pdf/QrCodeService.php`
- `app/Services/Pdf/RenderedPdf.php`
- `app/Services/Pdf/VerificationResult.php`
- `app/Services/Pdf/VerificationService.php`
- `resources/views/documents/pdf/layout.blade.php`
- `resources/views/documents/pdf/identity-card.blade.php`
- `resources/views/documents/pdf/birth-certificate.blade.php`
- `resources/views/documents/pdf/passport.blade.php`
- `resources/views/documents/pdf/driving-license.blade.php`
- `database/migrations/2026_12_15_000001_add_verification_token_to_citizen_documents.php`
- `database/migrations/2026_12_15_000002_add_format_and_version_to_document_copies.php`
- `tests/Feature/Pdf/VerificationSystemTest.php`
- `tests/Feature/Pdf/DocumentRebuildTest.php`
- مجلد التقرير الكامل `docs/document-system-rebuild-report/01-project-audit.md` حتى `10-final-report.md`

### ب) الملفات المعدلة ضمن نطاق نظام الوثائق
- `composer.json` و`composer.lock` (إضافة حزمة `mpdf/mpdf` `v8.3.2` ومتطلباتها داخل `vendor/`)
- `bootstrap/providers.php`
- `routes/web.php`
- `app/Models/CitizenDocument.php`، `DocumentCopy.php`، `BirthCertificate.php`، `DocumentEvent.php`
- `app/Services/Issuance/IssueDocuments.php`، `BirthCertificateIssuance.php`، `ManageDocuments.php`، `ElectronicCopies.php`
- `app/Http/Controllers/DocumentIssuanceController.php`، `IdentityDocumentPreviewController.php`، `IdentityWorkflowController.php`، `PassportApplicationController.php`، `BirthCertificateController.php`، `UnifiedVerificationController.php`، `CitizenPortalFeaturesController.php`
- `resources/views/documents/show.blade.php`، `resources/views/citizen/digital-documents.blade.php`، `resources/views/employee/issuance/review.blade.php`، `resources/views/employee/identity-document-preview/pdf.blade.php`، `resources/views/public/verify.blade.php`
- `tests/Feature/DocumentIssuanceTest.php`، `tests/Feature/IdentityJourneyTest.php`

*(ملاحظة: توجد تعديلات أخرى في مستودع العمل سابقة لهذه المهمة مثل `AdminRequestController` و`ApplicationReviewController` و`ApplicationTrackingController` وبعض واجهات الإدارة والتتبع؛ لم يتم المساس بها أو التراجع عنها.)*

### ج) الملفات المحذوفة
- **لم يُحذف أي ملف من النظام القائم** لتفادي كسر الوثائق السبع الأخرى خارج الوثائق الأربع أو السجلات التاريخية التي تستخدم `ElectronicCopies` و`Dompdf` في الوثائق التشغيلية المساندة (`DrivingLicenseFormController`, `PaymentReceiptController`).

---

## 3. أوامر التنفيذ والتحقق المستخدمة

```powershell
# 1. تشغيل حزمة اختبارات النظام الجديد وملفات الانحدار النظيفة على SQLite
php vendor/bin/phpunit tests/Feature/Pdf tests/Feature/BirthCertificateServiceTest.php tests/Feature/PassportFirstIssueTest.php tests/Feature/IdentityDocumentPreviewTest.php tests/Feature/CitizenAbsherFeaturesTest.php tests/Feature/EServicesAndInquiriesE2ETest.php tests/Feature/IdentityRenewalTest.php

# 2. تشغيل اختبارات النظام الجديد والترحيلات (مع rollback وإعادة التطبيق) على MySQL المعزولة
php vendor/bin/phpunit -c "C:\Users\w3h333\.gemini\antigravity\brain\372f5749-cdcd-4a9d-a482-cfe09d4da67d\scratch\phpunit_mysql.xml"
```

---

## 4. المشكلات المتبقية ونقاط الانتباه
1. **تطبيق الـ Migrations على قاعدة البيانات الحية (`e_issuance`):** تم التحقق من الميجريشنين على SQLite وعلى قاعدة MySQL اختبارية معزولة (`e_issuance_pdf_testing`)؛ القاعدة الحية `e_issuance` (batch 45) لم تُعدّل مباشرة بانتظار تشغيل `php artisan migrate` بموافقة صاحب المشروع.
2. **نواقص المراجع البصرية:**
   - شهادة الميلاد تفتقر لمرجع الصفحة الداخلية لبيانات المولود (اعتمد تصميم جدولي منظّم من حقول القاعدة).
   - جواز السفر أُرفقت له صورة مرجعية لصفحة التأشيرات الداخلية (رقم 35) فقط دون صفحة البيانات الشخصية (Bio-Data Page)، لذا صُممت صفحة البيانات بمقاس ICAO ID-3 استنادًا لحقول القاعدة المؤكدة فقط مع إبقاء المرجع البصري لصفحة التأشيرات.
   - رخصة القيادة تضم في المرجع حقل الاسم باللغة الإنجليزية ولم يُولّد تلقائيًا لعدم وجود عمود `name_en` في جدول `users`.
3. **الوثائق التشغيلية غير المشمولة (`ElectronicCopies` / `Dompdf`):** ما زالت 7 خدمات أخرى (السجل العائلي والمركبات وغيرها) وإيصال الدفع ونموذج طلب الرخصة تستخدم `ElectronicCopies` / `Dompdf` دون تغيير.
4. **إخفاقات الاختبارات القديمة القائمة مسبقًا:** 5 حالات متفرقة في `IdentityJourneyTest` و`DocumentIssuanceTest` وحالتان في `DocumentRenewalTest` لأسباب سابقة لهذا التعديل (مفصّلة في `09-test-results.md`).

---

## 5. طريقة تشغيل النظام وخطوات المراجعة اليدوية
1. إذا كانت قاعدة البيانات في `.env` هي MySQL الحية `e_issuance`، نفّذ بعد أخذ نسخة احتياطية سريعة:
   ```powershell
   php artisan migrate
   ```
2. شغّل الخادم المحلي:
   ```powershell
   php artisan serve
   ```
3. **خطوات المراجعة اليدوية المقترحة:**
   - قدّم طلب إصدار لبطاقة الهوية أو شهادة الميلاد أو الجواز أو الرخصة، ثم أكمل المراجعة والاعتماد من حساب الموظف.
   - بالنسبة لبطاقة الهوية، افتح شاشة معاينة الموظف (`employee.applications.document-preview`)، تأكد من ظهور البيانات والصورة، اعتمد المعاينة (`review_completed`)، ثم نفّذ الإصدار (`IssueDocuments`).
   - افتح الوثيقة من حساب المواطن أو الموظف عبر زر **معاينة PDF** (`citizen.documents.preview` / `employee.documents.preview`) و**تنزيل PDF** (`download`)، وتأكد من الأبعاد والخط العربي والصورة والـ QR والعلامة المائية.
   - امسح رمز QR أو افتح `/verify/{token}` وتأكد من ظهور حالة `سارية المفعول` ونوع الوثيقة ورقمها وتواريخها دون عرض الاسم الكامل أو الرقم الوطني، ثم جرّب إعادة الإصدار مع تدوير الرمز (`rotate_token`) وتحقق من سقوط صلاحية الرمز القديم.
