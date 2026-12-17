# 01 — فحص المشروع قبل التنفيذ (Project Audit)

## 1. نظرة عامة على النظام قبل إعادة البناء
تم فحص مشروع **e-issuance** (Laravel 12 / PHP 8.2+) بالكامل عبر تتبع المسارات (`routes/web.php`)، المتحكمات، الخدمات، النماذج، السياسات، الترحيلات (`database/migrations/`)، القوالب (`resources/views/`)، والحزم (`composer.json`).

### المكتبات والاعتماديات عند الفحص المبدئي
- `laravel/framework` `^12.0`
- `barryvdh/laravel-dompdf` `^3.1.2` (تثبت أثناء الاختبار المعزول أنه يعرض العربية بحروف مقطعة ومعكوسة دون تشكيل مع `DejaVu Sans`)
- `endroid/qr-code` `^5.1`
- الأقراص الخاصة في `config/filesystems.php`: `documents` (`storage/app/issued-documents`، خاص)، `attachments` (`storage/app/citizen-attachments`، خاص)، `demo-civil-registry` (`storage/app/demo-civil-registry`، خاص).

## 2. جرد المكونات والقرارات

| المكون | الوظيفة السابقة | القرار |
|---|---|---|
| `app/Models/CitizenDocument.php` | السجل المركزي للوثيقة الصادرة مع Boot Guards | **الاحتفاظ + توسيع** (أعمدة التحقق + `passportRecord`) |
| `app/Models/DocumentCopy.php` | سجل النسخ الإلكترونية غير القابل للتعديل | **الاحتفاظ + توسيع** (`format`, `version`, قبول `pdfs/{uuid}.pdf`) |
| `app/Models/DocumentDelivery.php`, `DocumentEvent.php` | التسليم والتدقيق | **الاحتفاظ** |
| `app/Models/BirthCertificate.php` | السجل التفصيلي لشهادة الميلاد | **الاحتفاظ + توسيع** (`pdfContents()` يقبل `pdfs/`) |
| `app/Services/Issuance/IssueDocuments.php` | إصدار البطاقة/الرخصة/الميلاد/التجديدات | **الاحتفاظ + دمج** مع `PdfGenerator` و`VerificationService` وملء `holder_snapshot` للبطاقة لأول مرة |
| `app/Services/Issuance/BirthCertificateIssuance.php` | توليد شهادة الميلاد بشكل مستقل بـ Dompdf | **توحيد** ليعتمد على `PdfGenerator` ورمز التحقق الموحد |
| `app/Http/Controllers/PassportApplicationController.php` | مسار الجواز المستقل + معاينة Dompdf لحظية | **معالجة وتوحيد** ليمر الإصدار والـ PDF عبر `PdfGenerator` و`VerificationService` |
| `app/Http/Controllers/DocumentIssuanceController.php` | عرض وتنزيل الوثائق + `identityCardPdf` عبر Dompdf | **توحيد** بإضافة `preview()` وتوحيد `download()` و`identityCardPdf()` |
| `app/Http/Controllers/IdentityDocumentPreviewController.php` | معاينة إدارية قبل الطباعة + تقرير Dompdf بدون صورة | **الاحتفاظ + ربط وتوحيد** بمصدر `DocumentDataPreparer` و`PdfRenderer` وبوابة `IssueDocuments` |
| `app/Http/Controllers/UnifiedVerificationController.php` | التحقق العام (كان مكسورًا مع `verification_token` المشفر ويكشف `holder_name`) | **إعادة بناء** فوق `VerificationService` دون كشف بيانات شخصية |
| `app/Services/Issuance/ElectronicCopies.php` + `resources/views/documents/copies/*` | توليد نسخ HTML داخلية (`copies/*.html`) | **الاحتفاظ للتوافق الخلفي** للسجلات التاريخية والخدمات خارج الوثائق الأربع، واستبدالها في الوثائق الأربع بـ `PdfGenerator` |
| `resources/views/documents/electronic-identity-card.blade.php` | عرض بطاقة إلكترونية لخدمة `identity-renewal` فقط | **الاحتفاظ للمتصفح** لعدم كسر مسار التجديد، مع إتاحة PDF الموحد |
| `resources/views/passport/preview.blade.php` | معاينة الجواز للمتصفح + Dompdf مع CSS Variables | **استبدال جانب الـ PDF** بـ `documents/pdf/passport.blade.php` مع بقاء المعاينة النصية للمتصفح |
| `resources/views/driving-license/form-pdf.blade.php` | PDF لاستمارة طلب الرخصة (وليس الوثيقة) | **الاحتفاظ** كاستمارة طلب مستقلة |
| `resources/views/documents/copies/birth_certificate.blade.php` | نسخة HTML مهملة لشهادة الميلاد | **توثيق الاستغناء عنها** للوثائق الجديدة (يُنتج PDF مباشر بدلها) |

## 3. دورة حياة الوثيقة قبل إعادة البناء
كانت الوثائق الأربع تتبع 4 آليات متباينة:
- **البطاقة الشخصية (`identity-first-issue`, `identity-renewal`, `identity-lost`)**: تخزن HTML فقط عبر `ElectronicCopies`، مع غياب `national_id` و`birth_date` و`birth_place` في `holder_snapshot` عند الإصدار لأول مرة، وتحويل لحظي مكسور بـ Dompdf على CSS Grid في `identityCardPdf`.
- **شهادة الميلاد**: تولد نسختين (`copies/*.html` غير مستخدمة + `birth-certificates/*.pdf`)، ورقمًا ثانيًا مستقلًا (`BC-...`)، وتعطل بحث الرمز في `/verify` بسبب الاستعلام النصي عن عمود `encrypted`.
- **جواز السفر**: مسار أول مرة منفصل (`PassportApplicationController`) يلتف حول `IssueDocuments` وينشئ HTML فقط، مقابل مسار تجديد يمر عبر `IssueDocuments` ويحوّل HTML لحظيًا بـ Dompdf عند التنزيل.
- **رخصة القيادة**: تصدر HTML سطريًا بدائيًا عند الإصدار لأول مرة، وتحويل Dompdf لحظيًا عند التجديد.
