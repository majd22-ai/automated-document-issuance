<?php

namespace App\Services\Pdf\Templates;

use App\Services\Pdf\Contracts\PdfTemplateInterface;

final class PassportPdf implements PdfTemplateInterface
{
    public function code(): string
    {
        return 'passport';
    }

    public function view(): string
    {
        return 'documents.pdf.passport';
    }

    public function paperSize(): array|string
    {
        // ISO/IEC 7810 ID-3 / ICAO 9303 Passport Page: 125.0mm x 88.0mm
        return [125.0, 88.0];
    }

    public function orientation(): string
    {
        return 'L';
    }

    public function marginsMm(): array
    {
        return ['top' => 2.5, 'right' => 3.0, 'bottom' => 2.5, 'left' => 3.0];
    }

    public function requiredFields(): array
    {
        return ['document_number', 'holder_name', 'issued_at'];
    }

    public function watermark(): string
    {
        return 'نموذج تجريبي — غير صالح للسفر أو الاستخدام الرسمي';
    }
}
