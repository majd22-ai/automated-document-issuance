<?php

namespace App\Services\Pdf\Templates;

use App\Services\Pdf\Contracts\PdfTemplateInterface;

final class IdentityCardPdf implements PdfTemplateInterface
{
    public function code(): string
    {
        return 'identity';
    }

    public function view(): string
    {
        return 'documents.pdf.identity-card';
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
        return ['top' => 0.0, 'right' => 0.0, 'bottom' => 0.0, 'left' => 0.0];
    }

    public function requiredFields(): array
    {
        return ['document_number', 'holder_name', 'issued_at'];
    }

    public function watermark(): string
    {
        return 'نموذج تجريبي — غير صالح للاستخدام الرسمي';
    }
}
