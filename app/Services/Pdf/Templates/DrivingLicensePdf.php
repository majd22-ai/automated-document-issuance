<?php

namespace App\Services\Pdf\Templates;

use App\Services\Pdf\Contracts\PdfTemplateInterface;

final class DrivingLicensePdf implements PdfTemplateInterface
{
    public function code(): string
    {
        return 'driving_license';
    }

    public function view(): string
    {
        return 'documents.pdf.driving-license';
    }

    public function paperSize(): array|string
    {
        // ISO/IEC 7810 ID-1 (CR80): 85.60mm x 53.98mm
        return [85.60, 53.98];
    }

    public function orientation(): string
    {
        return 'L';
    }

    public function marginsMm(): array
    {
        return ['top' => 1.0, 'right' => 1.0, 'bottom' => 1.0, 'left' => 1.0];
    }

    public function requiredFields(): array
    {
        return ['document_number', 'holder_name', 'issued_at'];
    }

    public function watermark(): string
    {
        return 'نموذج أكاديمي تجريبي – غير صالح للاستخدام الرسمي';
    }
}
