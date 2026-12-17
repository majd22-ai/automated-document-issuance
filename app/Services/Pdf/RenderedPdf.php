<?php

namespace App\Services\Pdf;

final readonly class RenderedPdf
{
    public function __construct(
        public string $path,
        public string $sha256,
        public int $byteSize,
        public string $template,
        public string $format = 'pdf',
    ) {}
}
