# 09 — نتائج الاختبارات الفعلية (Test Results)

توثّق هذه الصفحة جميع الاختبارات التي شُغّلت فعليًا بعد التعديلات النهائية على الشيفرة والقوالب، دون إخفاء أي إخفاقات قائمة مسبقًا أو قيود.

---

## 1. ملخص نتائج التشغيل الأخيرة (PHPUnit 11.5.56 / PHP 8.2.12)

| المجموعة / الاختبار | البيئة | النتيجة الفعلية | التفاصيل |
|---|---|---|---|
| `tests/Feature/Pdf/VerificationSystemTest.php` + `tests/Feature/Pdf/DocumentRebuildTest.php` | SQLite `:memory:` | **9 / 9 نجاح (90 assertions)** | تغطية شاملة لإصدار البطاقة، الميلاد، الجواز، الرخصة، التحقق العام، الإلغاء والتدوير، الصلاحيات، وحجب البيانات الناقصة |
| نفس المجموعة (`tests/Feature/Pdf`) + اختبار `migrate:rollback` و`migrate` | **MySQL** (`127.0.0.1:3306` / `e_issuance_pdf_testing`) | **9 / 9 نجاح (90 assertions)** | التحقق الكامل من توافق الترحيلات والفهارس والتشفير وmPDF على MySQL |
| حزمة الانحدار المجمعة: `DocumentRebuildTest` (4/4، 47 assertions) + `VerificationSystemTest` و6 حزم (`BirthCertificateServiceTest`, `PassportFirstIssueTest`, `IdentityDocumentPreviewTest`, `CitizenAbsherFeaturesTest`, `EServicesAndInquiriesE2ETest`, `IdentityRenewalTest`: 35/35، 590 assertions) | SQLite `:memory:` | **39 / 39 نجاح (637 assertions)** | نجاح 100% لجميع اختبارات شهادة الميلاد، الجواز، معاينة الموظف، تجديد الهوية، البوابة، وبناء PDF الجديد |
| `IdentityRenewalTest` + `IdentityJourneyTest` + `DocumentIssuanceTest` | SQLite `:memory:` | **59 / 64 نجاح (643 assertions)** — 4 أخطاء + 1 فشل | جميع الاختبارات التي تخص مسارات الإصدار والتنزيل والتراجع واللقطات والمحاكاة المرتبطة بالنظام الجديد نجحت؛ الباقي أخطاء قديمة قائمة مسبقًا (تفصيلها أدناه) |
| `tests/Feature/DocumentRenewalTest.php` | SQLite `:memory:` | **0 / 2 نجاح (فشل في الحالتين)** | فشل قديم قائم مسبقًا عند خطوة رفع المرفق بالسطر 47 (`"نوع المستند غير معرف أو لم تعتمد قواعده لهذه الخدمة."`) قبل الوصول إلى مرحلة الإصدار |

---

## 2. الفحص البصري الفعلي لملفات PDF الناتجة عبر mPDF

تم توليد ملفات PDF تجريبية حقيقية بـ `MpdfRenderer` و`QrCodeService` لبيانات عربية مع تشكيل وصورة شخصية وQR وفحصها بصريًا صفحةً بصفحة:

1. **بطاقة الهوية الشخصية (`identity`):**
   - الصفحات: `2` (وجه أمامي + وجه خلفي)، بدون صفحات فارغة إضافية.
   - المقاس الفعلي في PDF (`MediaBox`): `242.646 × 153.071 pt` (`85.6 mm × 54.0 mm` CR80 أفقي).
   - النتائج المرصودة: اتصال الحروف العربية وتشكيلها سليم (`xbriyaz`)، القيم الرقمية والتواريخ (`YYYY/MM/DD`) مضبوطة `LTR`، فصيلة الدم `A+` باللون الأحمر، حدود إطار الصورة وإطار الشارة مكتملة، رمز QR واضح على الوجه الخلفي، والعلامة المائية وشريط التنبيه التجريبي ظاهران بوضوح.
2. **شهادة الميلاد (`birth_certificate`):**
   - الصفحات: `2` (الغلاف والترويسة والتعليمات، ثم جدول بيانات المولود وQR).
   - المقاس: `595.280 × 841.890 pt` (`A4` عمودي).
3. **جواز السفر (`passport`):**
   - الصفحات: `2` (صفحة البيانات الشخصية ثنائية اللغة بباركود `Code 128` وQR دون MRZ رسمي، تليها صفحة التأشيرات `التأشيرات | Visas` المستلهمة من المرجع المرفق رقم 35 / ٣٥).
   - المقاس: `354.331 × 249.449 pt` (`125.0 mm × 88.0 mm` ISO/IEC 7810 ID-3 / ICAO 9303 أفقي)، بإطارات مكتملة على الحواف الأربع ودون قص أو صفحات فارغة إضافية.
4. **رخصة القيادة (`driving_license`):**
   - الصفحات: `2` (وجه أمامي ثنائي اللغة مطابق للتنظيم المرجعي + وجه خلفي يضم باركود `Code 128` وصندوق «الفحص الفني لقيادة المركبة» وQR التحقق).
   - المقاس: `242.646 × 153.071 pt` (`85.6 mm × 54.0 mm` CR80 أفقي)، مع وضوح التسميات العربية والإنجليزية على سطر واحد دون قص أو صفحات فارغة إضافية.

---

## 3. تفاصيل الإخفاقات والأخطاء القائمة مسبقًا (لم يتم إخفاؤها)

في التشغيل المشترك لـ `IdentityRenewalTest` + `IdentityJourneyTest` + `DocumentIssuanceTest` ظهرت **5 حالات غير ناجحة (من أصل 64)** وجميعها مرتبطة بشروط قائمة مسبقًا في المنصة خارج نطاق توليد PDF:
1. `IdentityJourneyTest::test_visit_evidence_fingerprint_retry_final_approval_issuance_and_delivery_cycle` (السطر 392): يتطلب `ManageDocuments::status()` مطابقة `proof_reference` لـ `$request->reference` بينما يمرر الاختبار `'SYNTHETIC-RECEIPT'`.
2. `IdentityJourneyTest::test_renewal_completes_payment_visit_fingerprint_issuance_and_delivery_without_witnesses` (السطر 402): يفشل في `AppointmentBookings` أثناء الانتقال إلى `Accepted` لأن الاختبار يستدعي `visit(true)` دون `visit_starts_at`.
3. `DocumentIssuanceTest::test_new_mandatory_medical_and_attachment_rules_are_rechecked` (السطر 331): يفشل في `CitizenServiceRequest::transitionTo` بسبب نقص `application_fields` الإلزامية لنوع الخدمة في `fixtures()`.
4. `DocumentIssuanceTest::test_document_templates_support_all_existing_types_and_explicit_no_expiry` (السطر 464): ينجح الجزء الخاص بـ `identity-first-issue` ويفشل عند حلقة `passport-first-issue` في `fixtures()` بسبب قاعدة `application_fields` في `CitizenServiceRequest`.
5. `DocumentIssuanceTest::test_issuance_delivery_grants_are_admin_only_and_queue_is_scoped` (السطر 483): فشل في تأكيد صلاحية `canReviewService($service->id, 'can_issue')`.
6. `DocumentRenewalTest::test_renewal_uses_postal_payment_and_ends_at_pickup` (الحالتان `#0` و`#1` عند السطر 47): يفشل في رفع مرفق `renewal_photo` / `renewal_medical` قبل الوصول لمرحلة الإصدار.

---

## 4. الاختبارات القديمة التي جرى تحديثها لتتوافق مع نظام PDF

- `tests/Feature/Pdf/VerificationSystemTest.php`: تحديث توقع `DocumentCopy::format` من `'html'` إلى `'pdf'` عند إصدار `identity-first-issue`.
- `tests/Feature/DocumentIssuanceTest.php`: تحديث تأكيدات تنزيل الوثيقة في 3 اختبارات لاختبار استجابة `application/pdf` ومحتوى `%PDF-` بدل البحث النصي في HTML، وتبديل محاكاة فشل التوليد في اختباري التراجع (`164`, `224`) إلى ربط `PdfRenderer` برمي استثناء لاختبار تراجع المعاملة الحقيقية لـ `PdfGenerator`.
- `tests/Feature/IdentityJourneyTest.php`: تحديث تأكيد نسخة `identity` في السطر `373` لـ `format === 'pdf'` و`%PDF-`، وتبديل محاكاة فشل التوليد في السطر `627` إلى `PdfRenderer`.
- كما أُصلحت دالة `IdentityWorkflowController::simulatedCard()` (السطر 257) التي كانت تقرأ آخر سجل من `document_copies` وتعيد بايتات `%PDF-` بترويسة `text/html`؛ لتعود بقراءة نسخة `html` أو توليد HTML البطاقة التفاعلية عبر `DocumentDataPreparer` مع فحص سلامة نسخة `pdf`.
