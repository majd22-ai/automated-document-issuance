<?php

namespace App\Services\Pdf;

use App\Models\CitizenDocument;
use App\Models\DocumentCopy;
use App\Models\User;

final class DocumentVersionService
{
    public function recordPdf(CitizenDocument $document, RenderedPdf $pdf, User $actor): DocumentCopy
    {
        $version = (int) $document->copies()
            ->where('format', 'pdf')
            ->max('version') + 1;

        $copy = (new DocumentCopy)->forceFill([
            'citizen_document_id' => $document->id,
            'storage_path' => $pdf->path,
            'sha256' => $pdf->sha256,
            'byte_size' => $pdf->byteSize,
            'template' => $pdf->template,
            'format' => 'pdf',
            'version' => $version,
            'created_by' => $actor->id,
        ]);
        $copy->save();

        if ($copy->contents() === null) {
            throw new \RuntimeException('Stored PDF copy integrity check failed.');
        }

        return $copy;
    }

    public function latestPdf(CitizenDocument $document): ?DocumentCopy
    {
        return $document->copies()
            ->where('format', 'pdf')
            ->latest('version')
            ->latest('id')
            ->first();
    }

    public function latestHtml(CitizenDocument $document): ?DocumentCopy
    {
        return $document->copies()
            ->where('format', 'html')
            ->latest('version')
            ->latest('id')
            ->first();
    }
}
