# 07 — تنظيف النظام القديم وإدارة التكرارات (Legacy Cleanup)

## 1. الأنظمة المكررة والمتعارضة التي تم توحيدها
1. **توليد PDF المتفرق عبر Dompdf في 4 متحكمات مختلفة**:
   - استُبدل Dompdf في `DocumentIssuanceController::download()` و`identityCardPdf()`، و`BirthCertificateIssuance::issue()`، و`PassportApplicationController::preview(?pdf=1)`، و`IdentityDocumentPreviewController::downloadPdf()` عبر تمرير الجميع نحو `PdfGenerator` / `MpdfRenderer`.
2. **ازدواج نسخ شهادة الميلاد (`copies/*.html` + `birth-certificates/*.pdf`)**:
   - عند إصدار أي وثيقة من الوثائق الأربع عبر `IssueDocuments` أو `PassportApplicationController@action('issue')`، أصبح النظام يولّد نسخة PDF واحدة فقط في `document_copies (format='pdf')` ويربط `birth_certificates.pdf_path` و`passport_document_records.pdf_path` بها مباشرةً دون إنشاء نسخة HTML مكررة.
3. **انفصال `IdentityDocumentPreviewController` عن بوابة الإصدار**:
   - تم توحيد استخراج بيانات المعاينة من `DocumentDataPreparer::prepareIdentityPreviewFromRequest()`، وربط `IssueDocuments::issue()` بفحص `IdentityDocumentReview` بحيث إذا فُتحت المعاينة للطلب لا يُسمح بالإصدار قبل بلوغ `review_completed`.
4. **استعلام `UnifiedVerificationController` المكسور**:
   - أُلغي الاستعلام النصي عن `verification_token` المشفر، وحُوّل بالكامل إلى `VerificationService` عبر `verification_token_hash`، مع إزالة `holder_name` من صفحة التحقق العامة.

## 2. الملفات التي تم الاحتفاظ بها (عدم الحذف حفاظًا على التوافق)
- `app/Services/Issuance/ElectronicCopies.php` و`resources/views/documents/copies/*`: أُبقيت للوثائق السبع الأخرى غير المستهدفة في هذه المرحلة (مثل السجل العائلي والمركبات) ولقراءة السجلات التاريخية القديمة (`format='html'`).
- `resources/views/documents/electronic-identity-card.blade.php`: أُبقي لعرض البطاقة داخل المتصفح في مسار تجديد الهوية (`documents.electronic-card`).
- `resources/views/documents/birth-certificate.blade.php` و`resources/views/passport/preview.blade.php`: أُبقيت ملفات العرض القديمة دون حذف حتى لا تنكسر أي مراجع قديمة في المتصفح لغير PDF.
- **ملاحظة حزمة Dompdf (`barryvdh/laravel-dompdf`)**: ما زالت مستخدمة حاليًا في الوثائق التشغيلية المساندة غير المشمولة بإعادة البناء (`DrivingLicenseFormController`, `PaymentReceiptController`, `IdentityRenewalController@pickupForm`)؛ لذا لم تُزل من `composer.json` لتجنب كسر تلك المسارات.
- **تعديل اختبارات قديمة كانت تختبر الصيغة HTML القديمة**: تم توثيق أي تحديث في اختبارات `DocumentIssuanceTest` / `IdentityJourneyTest` داخل `09-test-results.md`.
