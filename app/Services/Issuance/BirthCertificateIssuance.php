<?php

namespace App\Services\Issuance;

use App\Models\BirthCertificate;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\User;
use App\Services\Pdf\DocumentStorageService;
use App\Services\Pdf\PdfGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class BirthCertificateIssuance
{
    public function issue(CitizenDocument $document, CitizenServiceRequest $request, User $actor, ?string $verificationToken = null): BirthCertificate
    {
        $existing = BirthCertificate::where('citizen_service_request_id', $request->id)->first();
        if ($existing) {
            return $existing;
        }

        $token = $verificationToken ?? $document->verification_token ?? bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        if (! $document->verification_token_hash) {
            $document->forceFill([
                'verification_token' => $token,
                'verification_token_hash' => $tokenHash,
            ])->save();
        }

        $number = 'BC-'.now()->format('Y').'-'.Str::ulid();
        $issuedAt = now();
        $data = $request->request_data;

        $previewCert = (new BirthCertificate)->forceFill([
            'citizen_document_id' => $document->id,
            'citizen_service_request_id' => $request->id,
            'certificate_number' => $number,
            'verification_token' => $token,
            'verification_token_hash' => $tokenHash,
            'certificate_data' => $data,
            'issued_by' => $actor->id,
            'issued_at' => $issuedAt,
        ]);

        $pdfGenerator = app(PdfGenerator::class);
        $rendered = $pdfGenerator->render($document, 'birth_certificate', $previewCert);

        try {
            return DB::transaction(function () use ($document, $request, $actor, $number, $token, $tokenHash, $data, $issuedAt, $rendered, $pdfGenerator) {
                $certificate = (new BirthCertificate)->forceFill([
                    'citizen_document_id' => $document->id,
                    'citizen_service_request_id' => $request->id,
                    'certificate_number' => $number,
                    'verification_token' => $token,
                    'verification_token_hash' => $tokenHash,
                    'certificate_data' => $data,
                    'pdf_path' => $rendered->path,
                    'pdf_sha256' => $rendered->sha256,
                    'pdf_byte_size' => $rendered->byteSize,
                    'issued_by' => $actor->id,
                    'issued_at' => $issuedAt,
                ]);
                $certificate->save();

                $pdfGenerator->record($document, $rendered, $actor);

                return $certificate;
            });
        } catch (\Throwable $error) {
            app(DocumentStorageService::class)->discard($rendered->path);
            throw $error;
        }
    }
}
