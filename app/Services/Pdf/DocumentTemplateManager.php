<?php

namespace App\Services\Pdf;

use App\Services\Pdf\Contracts\PdfTemplateInterface;
use InvalidArgumentException;

final class DocumentTemplateManager
{
    /** @param array<string, PdfTemplateInterface> $templates */
    public function __construct(private array $templates) {}

    public function resolve(string $typeCode): PdfTemplateInterface
    {
        if (! isset($this->templates[$typeCode])) {
            throw new InvalidArgumentException("Unsupported PDF document template type [{$typeCode}].");
        }

        return $this->templates[$typeCode];
    }

    public function supports(string $typeCode): bool
    {
        return isset($this->templates[$typeCode]);
    }
}
