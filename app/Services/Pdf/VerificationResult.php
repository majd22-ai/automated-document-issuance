<?php

namespace App\Services\Pdf;

use App\Enums\DocumentVerificationState;

final readonly class VerificationResult
{
    public function __construct(
        public DocumentVerificationState $state,
        public bool $found,
        public bool $isValid,
        public ?string $documentType,
        public ?string $documentNumber,
        public ?string $statusLabel,
        public ?string $issuedBy,
        public ?string $issuedAt,
        public ?string $expiresAt,
        public string $checkedAt,
    ) {}

    public static function notFound(): self
    {
        return new self(
            state: DocumentVerificationState::NotFound,
            found: false,
            isValid: false,
            documentType: null,
            documentNumber: null,
            statusLabel: DocumentVerificationState::NotFound->label(),
            issuedBy: null,
            issuedAt: null,
            expiresAt: null,
            checkedAt: now()->format('Y-m-d H:i'),
        );
    }

    public function toArray(): array
    {
        return [
            'state' => $this->state->value,
            'found' => $this->found,
            'is_valid' => $this->isValid,
            'message' => $this->state->message(),
            'document_type' => $this->documentType,
            'document_number' => $this->documentNumber,
            'status_label' => $this->statusLabel,
            'issued_by' => $this->issuedBy,
            'issued_at' => $this->issuedAt,
            'expires_at' => $this->expiresAt,
            'checked_at' => $this->checkedAt,
        ];
    }
}
