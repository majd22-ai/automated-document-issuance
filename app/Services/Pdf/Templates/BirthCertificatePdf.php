<?php

namespace App\Services\Pdf\Templates;

use App\Services\Pdf\Contracts\PdfTemplateInterface;

final class BirthCertificatePdf implements PdfTemplateInterface
{
    public function code(): string
    {
        return 'birth_certificate';
    }

    public function view(): string
    {
        return 'documents.pdf.birth-certificate';
    }

    public function paperSize(): array|string
    {
        return 'A4';
    }

    public function orientation(): string
    {
        return 'P';
    }

    public function marginsMm(): array
    {
        return ['top' => 14.0, 'right' => 14.0, 'bottom' => 14.0, 'left' => 14.0];
    }

    public function requiredFields(): array
    {
        return ['document_number', 'child_name', 'child_gender', 'birth_date', 'birth_place', 'father_name', 'mother_name', 'birth_record_number', 'issued_at'];
    }

    public function watermark(): string
    {
        return 'نموذج تجريبي — غير صالح للاستخدام الرسمي';
    }
}
