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
        // ISO/IEC 7810 ID-1 (CR80): 85.6mm x 54.0mm
        return [85.6, 54.0];
    }

    public function orientation(): string
    {
        return 'L';
    }

    public function marginsMm(): array
    {
        return ['top' => 1.5, 'right' => 2.0, 'bottom' => 1.5, 'left' => 2.0];
    }

    public function requiredFields(): array
    {
        return ['document_number', 'holder_name', 'issued_at'];
    }

    public function watermark(): string
    {
        return 'نموذج تجريبي — لا يمنح تصريحًا بالقيادة';
    }
}
