<?php

namespace App\Services\Pdf;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class DocumentStorageService
{
    public function storePdf(string $bytes): array
    {
        $byteSize = strlen($bytes);
        if ($byteSize === 0) {
            throw new \RuntimeException('Generated PDF output is empty.');
        }

        $path = 'pdfs/'.Str::uuid().'.pdf';
        if (! Storage::disk('documents')->put($path, $bytes, ['visibility' => 'private'])) {
            throw new \RuntimeException('Private document storage is unavailable.');
        }

        return [
            'path' => $path,
            'sha256' => hash('sha256', $bytes),
            'byte_size' => $byteSize,
        ];
    }

    public function discard(?string $path): void
    {
        if (! $path || ! preg_match('~^(pdfs|birth-certificates)/[a-f0-9-]{36}\.pdf$~D', $path)) {
            return;
        }

        try {
            Storage::disk('documents')->delete($path);
        } catch (\Throwable $error) {
            Log::warning('document_pdf_cleanup_failed', [
                'exception_type' => get_class($error),
            ]);
        }
    }
}
