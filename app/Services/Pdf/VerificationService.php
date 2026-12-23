<?php

namespace App\Services\Pdf;

use App\Enums\DocumentVerificationState;
use App\Models\BirthCertificate;
use App\Models\CitizenDocument;
use App\Models\GovernmentService;
use App\Models\MockWalletPayment;
use App\Models\PassportDocumentRecord;
use App\Models\User;
use App\Services\Issuance\DocumentAudit;
use App\Services\Payment\MockPaymentGateway;
use Illuminate\Support\Facades\DB;

final class VerificationService
{
    /** @return array{token:string, hash:string} */
    public function issueToken(): array
    {
        $token = bin2hex(random_bytes(32));

        return ['token' => $token, 'hash' => hash('sha256', $token)];
    }

    public function verify(string $input): VerificationResult
    {
        $input = trim($input);
        if ($input === '') {
            return VerificationResult::notFound();
        }

        if (preg_match('/^[a-f0-9]{64}$/i', $input)) {
            $normalized = strtolower($input);
            $hash = hash('sha256', $normalized);

            $document = CitizenDocument::query()
                ->where('verification_token_hash', $hash)
                ->where(fn ($query) => $query->whereNull('document_type_code')
                    ->orWhereNotIn('document_type_code', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES))
                ->with('service')
                ->first();

            $certificate = null;
            if (! $document) {
                $certificate = BirthCertificate::query()
                    ->where('verification_token_hash', $hash)
                    ->with('document.service')
                    ->first();
                if ($certificate && hash_equals((string) $certificate->verification_token, $normalized)) {
                    $document = $certificate->document;
                }
            }

            if (! $document) {
                $record = PassportDocumentRecord::query()
                    ->where('verification_code', $normalized)
                    ->with('citizenDocument.service')
                    ->first();
                $document = $record?->citizenDocument;
            }

            if (! $document) {
                $walletPayment = MockWalletPayment::query()
                    ->where('verification_token_hash', $hash)
                    ->with(['application.service', 'charge'])
                    ->first();
                if ($walletPayment) {
                    return $this->resultForWalletPayment($walletPayment);
                }
            }

            if (! $document || in_array($document->document_type_code, GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES, true)) {
                return VerificationResult::notFound();
            }

            return $this->resultFor($document, $certificate);
        }

        return $this->verifyByNumber($input);
    }

    public function stateFor(CitizenDocument $document): DocumentVerificationState
    {
        if ($document->verification_revoked_at !== null
            || in_array($document->status, ['revoked', 'cancelled', 'lost', 'superseded'], true)) {
            return DocumentVerificationState::Revoked;
        }

        if ($document->expires_at?->lt(today())) {
            return DocumentVerificationState::Expired;
        }

        if ($document->status === 'active') {
            return DocumentVerificationState::Valid;
        }

        return DocumentVerificationState::Revoked;
    }

    public function revoke(CitizenDocument $document, User $actor, string $reason): void
    {
        DB::transaction(function () use ($document, $actor, $reason) {
            $document = CitizenDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $document->forceFill([
                'verification_token' => null,
                'verification_token_hash' => null,
                'verification_revoked_at' => now(),
            ])->save();

            app(DocumentAudit::class)->record(
                $document,
                $actor,
                'verification_revoked',
                ['reason' => $reason],
                from: $document->status,
                to: $document->status,
                details: ['reason' => $reason],
            );
        });
    }

    public function renew(CitizenDocument $document, User $actor): string
    {
        return DB::transaction(function () use ($document, $actor) {
            $document = CitizenDocument::whereKey($document->id)->lockForUpdate()->firstOrFail();
            $new = $this->issueToken();

            $document->forceFill([
                'verification_token' => $new['token'],
                'verification_token_hash' => $new['hash'],
                'verification_revoked_at' => null,
            ])->save();

            if ($certificate = $document->birthCertificate()->first()) {
                $certificate->forceFill([
                    'verification_token' => $new['token'],
                    'verification_token_hash' => $new['hash'],
                ])->save();
            }

            if ($record = $document->passportRecord()->first()) {
                $record->forceFill([
                    'verification_code' => $new['token'],
                ])->save();
            }

            app(DocumentAudit::class)->record(
                $document,
                $actor,
                'verification_rotated',
                [],
                from: $document->status,
                to: $document->status,
            );

            return $new['token'];
        });
    }

    private function verifyByNumber(string $number): VerificationResult
    {
        $document = CitizenDocument::query()
            ->where('document_number', $number)
            ->where(fn ($query) => $query->whereNull('document_type_code')
                ->orWhereNotIn('document_type_code', GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES))
            ->with('service')
            ->first();

        $certificate = null;
        if (! $document) {
            $certificate = BirthCertificate::query()
                ->where('certificate_number', $number)
                ->with('document.service')
                ->first();
            $document = $certificate?->document;
        }

        if (! $document) {
            $record = PassportDocumentRecord::query()
                ->where('passport_number', $number)
                ->with('citizenDocument.service')
                ->first();
            $document = $record?->citizenDocument;
        }

        if (! $document) {
            $walletPayment = MockWalletPayment::query()
                ->where('transaction_reference', $number)
                ->with(['application.service', 'charge'])
                ->first();
            if ($walletPayment) {
                return $this->resultForWalletPayment($walletPayment);
            }
        }

        if (! $document || in_array($document->document_type_code, GovernmentService::RETIRED_PUBLIC_DOCUMENT_TYPES, true)) {
            return VerificationResult::notFound();
        }

        return $this->resultFor($document, $certificate);
    }

    private function resultForWalletPayment(MockWalletPayment $payment): VerificationResult
    {
        $isValid = $payment->status === MockPaymentGateway::STATUS_SUCCESS
            && $payment->charge?->status === 'paid'
            && ($payment->gateway_response['verified'] ?? false) === true;

        $state = $isValid ? DocumentVerificationState::Valid : DocumentVerificationState::Revoked;
        $statusLabel = match ($payment->status) {
            MockPaymentGateway::STATUS_SUCCESS => $isValid ? 'إيصال دفع إلكتروني تجريبي صالح' : 'إيصال غير مؤكد',
            MockPaymentGateway::STATUS_REFUNDED => 'إيصال مسترد (ملغى ماليًا)',
            default => 'غير صالح ('.$payment->statusLabel().')',
        };

        return new VerificationResult(
            state: $state,
            found: true,
            isValid: $isValid,
            documentType: 'إيصال دفع إلكتروني تجريبي — '.($payment->application?->service?->name ?? $payment->walletLabel()),
            documentNumber: $payment->transaction_reference,
            statusLabel: $statusLabel,
            issuedBy: $payment->walletLabel().' — منظومة الدفع التجريبي',
            issuedAt: $payment->paid_at?->format('Y-m-d') ?? $payment->created_at->format('Y-m-d'),
            expiresAt: 'لا ينطبق (إيصال سداد)',
            checkedAt: now()->format('Y-m-d H:i'),
        );
    }

    private function resultFor(CitizenDocument $document, ?BirthCertificate $certificate = null): VerificationResult
    {
        $state = $this->stateFor($document);

        $statusLabel = match ($state) {
            DocumentVerificationState::Valid => $document->validityLabel(),
            DocumentVerificationState::Expired => 'منتهية الصلاحية',
            DocumentVerificationState::Revoked => $document->verification_revoked_at !== null
                ? 'رمز التحقق ملغى'
                : $document->validityLabel(),
            DocumentVerificationState::NotFound => DocumentVerificationState::NotFound->label(),
        };

        $issuedBy = match ($document->document_type_code) {
            'identity', 'birth_certificate', 'death_certificate', 'family_record', 'civil_correction' => 'مصلحة الأحوال المدنية والسجل المدني (بيئة محاكاة)',
            'passport' => 'مصلحة الهجرة والجوازات والجنسية (بيئة محاكاة)',
            'driving_license', 'vehicle_registration', 'vehicle_transfer', 'traffic_violation' => 'الإدارة العامة للمرور (بيئة محاكاة)',
            default => $document->service?->name ?? 'منصة الإصدار الآلي للوثائق (بيئة محاكاة)',
        };

        return new VerificationResult(
            state: $state,
            found: true,
            isValid: $state === DocumentVerificationState::Valid,
            documentType: $document->document_type ?: ($document->service?->name ?? 'وثيقة منصة'),
            documentNumber: $certificate?->certificate_number ?? $document->document_number,
            statusLabel: $statusLabel,
            issuedBy: $issuedBy,
            issuedAt: $document->issued_at?->format('Y-m-d') ?? 'غير مسجل',
            expiresAt: $document->expires_at?->format('Y-m-d') ?? 'بدون تاريخ انتهاء',
            checkedAt: now()->format('Y-m-d H:i'),
        );
    }
}
