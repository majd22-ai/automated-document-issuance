# 04 — المعمارية الجديدة الموحدة (New Architecture)

## 1. الخدمات والمسؤوليات (`app/Services/Pdf/`)

| المكوّن | المسار | المسؤولية الحصرية |
|---|---|---|
| `DocumentDataPreparer` | `app/Services/Pdf/DocumentDataPreparer.php` | استخراج وتجهيز بيانات الوثائق الأربع من مصادرها المعتمدة والتحقق من سلامة الصور والبيانات، إضافةً إلى تغذية معاينة الموظف قبل الإصدار |
| `DocumentTemplateManager` | `app/Services/Pdf/DocumentTemplateManager.php` | اختيار صنف القالب المطابق لكود الوثيقة (`identity`, `birth_certificate`, `passport`, `driving_license`) |
| `PdfTemplateInterface` و4 قوالب | `app/Services/Pdf/Contracts/PdfTemplateInterface.php` + `Templates/*.php` | تعريف عرض Blade، المقاس الفعلي، الاتجاه، الهوامش، الحقول الإلزامية، ونص العلامة المائية |
| `PdfRenderer` / `MpdfRenderer` | `app/Services/Pdf/Contracts/PdfRenderer.php` + `Renderers/MpdfRenderer.php` | تحويل HTML إلى بايتات PDF عبر **mPDF** بخطوط `xbriyaz` و`dejavusans` واتجاه RTL مدمج |
| `QrCodeService` | `app/Services/Pdf/QrCodeService.php` | توليد رمز QR بصيغة PNG Data URI موحدة (`Endroid\QrCode` + `PngWriter`) |
| `DocumentStorageService` | `app/Services/Pdf/DocumentStorageService.php` | حفظ ملفات PDF في القرص الخاص `documents` (`pdfs/{uuid}.pdf`)، وحساب SHA-256 والحجم، والتنظيف الذري عند الفشل |
| `DocumentVersionService` | `app/Services/Pdf/DocumentVersionService.php` | إدارة أرقام النسخ داخل `document_copies` (`format='pdf'`, `version++`) والتحقق من تطابق البصمة عند القراءة |
| `VerificationService` | `app/Services/Pdf/VerificationService.php` | إصدار الرمز 256-bit والـ Hash، والتحقق العام عبر `/verify/{token}` و`/verify`، والإلغاء والتجديد داخل معاملات مقفلة |
| `PdfGenerator` | `app/Services/Pdf/PdfGenerator.php` | المنسّق الأعلى الذي يجمع القالب + البيانات + QR + mPDF + التخزين + تسجيل النسخة مع Rollback آمن |

## 2. دورة حياة الوثيقة الموحدة

```text
تقديم الطلب ← مراجعة الموظف ← (معاينة ما قبل الطباعة للبطاقة عند فتحها) ← الاعتماد النهائي
   ↓
IssueDocuments::issue() أو PassportApplicationController@action('issue')
   ↓
VerificationService::issueToken() (رمز 64-hex مشفر + SHA-256 hash في citizen_documents)
   ↓
DocumentDataPreparer::prepare() (التحقق من اكتمال البيانات + فحص SHA-256 للصورة)
   ↓
QrCodeService::dataUri(route('documents.verify', token))
   ↓
MpdfRenderer::render() (توليد PDF بـ mPDF + XB Riyaz + RTL + علامة مائية تجريبية)
   ↓
DocumentStorageService::storePdf() -> storage/app/issued-documents/pdfs/{uuid}.pdf
   ↓
DocumentVersionService::recordPdf() -> document_copies (format='pdf', version=N, sha256)
   ↓
المعاينة ({role}.documents.preview) / التنزيل ({role}.documents.download) / التحقق (GET /verify/{token})
```
