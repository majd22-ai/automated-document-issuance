<?php

namespace App\Services\Issuance;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\FirearmLicense;
use App\Models\User;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FirearmLicenseIssuance
{
    public function issue(CitizenDocument $document, CitizenServiceRequest $request, User $actor): FirearmLicense
    {
        $existing = FirearmLicense::where('citizen_service_request_id', $request->id)->first();
        if ($existing) {
            return $existing;
        }

        $token = bin2hex(random_bytes(32));
        $number = 'SEC-ARM-'.now()->format('Y').'-'.Str::ulid();
        $issuedAt = now();
        $expiresAt = $document->expires_at?->endOfDay() ?? $issuedAt->copy()->addDays(365);
        $data = $request->request_data ?? [];
        $verificationUrl = route('firearm-licenses.verify', ['token' => $token]);
        $qrCode = Builder::create()
            ->writer(new SvgWriter)
            ->data($verificationUrl)
            ->size(180)
            ->margin(4)
            ->build()
            ->getDataUri();

        $pdf = app('dompdf.wrapper')->loadView('documents.firearm-license', [
            'data' => $data,
            'number' => $number,
            'issuedAt' => $issuedAt,
            'expiresAt' => $expiresAt,
            'qrCode' => $qrCode,
            'citizenName' => $document->holder_snapshot['name'] ?? ($data['full_name'] ?? ''),
        ])->setPaper('a4')->setOptions(['isRemoteEnabled' => false])->output();

        $path = 'firearm-licenses/'.Str::uuid().'.pdf';
        if (! Storage::disk('documents')->put($path, $pdf, ['visibility' => 'private'])) {
            throw new \RuntimeException('Firearm license PDF storage unavailable');
        }

        try {
            $license = (new FirearmLicense)->forceFill([
                'citizen_document_id' => $document->id,
                'citizen_service_request_id' => $request->id,
                'license_number' => $number,
                'verification_token' => $token,
                'verification_token_hash' => hash('sha256', $token),
                'license_data' => $data,
                'pdf_path' => $path,
                'pdf_sha256' => hash('sha256', $pdf),
                'pdf_byte_size' => strlen($pdf),
                'issued_by' => $actor->id,
                'issued_at' => $issuedAt,
                'expires_at' => $expiresAt,
            ]);
            $license->save();
        } catch (\Throwable $error) {
            try {
                Storage::disk('documents')->delete($path);
            } catch (\Throwable $cleanupError) {
                Log::warning('firearm_license_file_cleanup_failed', ['exception_type' => get_class($cleanupError)]);
            }
            throw $error;
        }

        return $license;
    }
}
