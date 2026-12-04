<?php

namespace App\Services\Issuance;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\CriminalClearance;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CriminalClearanceIssuance
{
    public function issue(CitizenDocument $document, CitizenServiceRequest $request, User $actor): CriminalClearance
    {
        $existing = CriminalClearance::where('citizen_service_request_id', $request->id)->first();
        if ($existing) {
            return $existing;
        }

        $token = bin2hex(random_bytes(32));
        $number = 'SEC-CLR-'.now()->format('Y').'-'.Str::ulid();
        $issuedAt = now();
        $expiresAt = $document->expires_at?->endOfDay() ?? $issuedAt->copy()->addDays(90);
        $data = $request->request_data ?? [];
        $verificationUrl = route('criminal-clearances.verify', ['token' => $token]);
        $qrCode = Builder::create()
            ->writer(new SvgWriter)
            ->data($verificationUrl)
            ->size(180)
            ->margin(4)
            ->build()
            ->getDataUri();

        $pdf = app('dompdf.wrapper')->loadView('documents.criminal-clearance', [
            'data' => $data,
            'number' => $number,
            'issuedAt' => $issuedAt,
            'expiresAt' => $expiresAt,
            'qrCode' => $qrCode,
            'citizenName' => $document->holder_snapshot['name'] ?? ($data['full_name'] ?? ''),
        ])->setPaper('a4')->setOptions(['isRemoteEnabled' => false])->output();

        $path = 'criminal-clearances/'.Str::uuid().'.pdf';
        if (! Storage::disk('documents')->put($path, $pdf, ['visibility' => 'private'])) {
            throw new \RuntimeException('Criminal clearance PDF storage unavailable');
        }

        try {
            $clearance = (new CriminalClearance)->forceFill([
                'citizen_document_id' => $document->id,
                'citizen_service_request_id' => $request->id,
                'certificate_number' => $number,
                'verification_token' => $token,
                'verification_token_hash' => hash('sha256', $token),
                'certificate_data' => $data,
                'pdf_path' => $path,
                'pdf_sha256' => hash('sha256', $pdf),
                'pdf_byte_size' => strlen($pdf),
                'issued_by' => $actor->id,
                'issued_at' => $issuedAt,
                'expires_at' => $expiresAt,
            ]);
            $clearance->save();
        } catch (\Throwable $error) {
            try {
                Storage::disk('documents')->delete($path);
            } catch (\Throwable $cleanupError) {
                Log::warning('criminal_clearance_file_cleanup_failed', ['exception_type' => get_class($cleanupError)]);
            }
            throw $error;
        }

        return $clearance;
    }
}
