<?php

namespace App\Services\Pdf\Contracts;

interface PdfTemplateInterface
{
    public function code(): string;

    public function view(): string;

    /** @return array{0: float, 1: float}|string */
    public function paperSize(): array|string;

    /** 'P' (portrait) or 'L' (landscape) */
    public function orientation(): string;

    /** @return array{top: float, right: float, bottom: float, left: float} */
    public function marginsMm(): array;

    /** @return list<string> */
    public function requiredFields(): array;

    public function watermark(): string;
}
