<?php

namespace App\Services\Pdf\Contracts;

interface PdfRenderer
{
    public function render(string $html, PdfTemplateInterface $template): string;
}
