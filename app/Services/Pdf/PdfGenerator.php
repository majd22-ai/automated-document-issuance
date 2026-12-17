<?php

namespace App\Services\Pdf;

use App\Models\BirthCertificate;
use App\Models\CitizenDocument;
use App\Models\DocumentCopy;
use App\Models\User;
use App\Services\Pdf\Contracts\PdfRenderer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PdfGenerator
{
    public function __construct(
        private DocumentTemplateManager $templates,
        private QrCodeService $qr,
        private DocumentDataPreparer $data,
        private PdfRenderer $renderer,
        private DocumentStorageService $storage,
        private DocumentVersionService $versions,
    ) {}

    public function render(CitizenDocument $document, string $type, ?BirthCertificate $certificate = null): RenderedPdf
    {
        $template = $this->templates->resolve($type);
        $prepared = $this->data->prepare($document, $certificate);

        $missing = [];
        foreach ($template->requiredFields() as $field) {
            if (! filled($prepared[$field] ?? null)) {
                $missing[$field] = "الحقل المطلوب [{$field}] غير مكتمل لتوليد الوثيقة.";
            }
        }
        if ($missing !== []) {
            throw ValidationException::withMessages($missing);
        }

        if (filled($prepared['verification_url'] ?? null)) {
            $prepared['qr_code'] = $this->qr->dataUri($prepared['verification_url'], 220, 6);
        }

        $html = view($template->view(), $prepared)->render();
        $bytes = $this->renderer->render($html, $template);
        $stored = $this->storage->storePdf($bytes);

        return new RenderedPdf(
            path: $stored['path'],
            sha256: $stored['sha256'],
            byteSize: $stored['byte_size'],
            template: $template->code().'-mpdf-v1',
            format: 'pdf',
        );
    }

    public function record(CitizenDocument $document, RenderedPdf $pdf, User $actor): DocumentCopy
    {
        return $this->versions->recordPdf($document, $pdf, $actor);
    }

    public function generate(CitizenDocument $document, string $type, User $actor, ?BirthCertificate $certificate = null): DocumentCopy
    {
        $pdf = $this->render($document, $type, $certificate);

        try {
            return DB::transaction(fn () => $this->record($document, $pdf, $actor));
        } catch (\Throwable $error) {
            $this->storage->discard($pdf->path);
            throw $error;
        }
    }
}
