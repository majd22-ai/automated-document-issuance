<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class BirthCertificateWitness extends Model
{
    protected $guarded = ['*'];

    protected $hidden = ['selfie_path', 'selfie_sha256'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date',
            'verified_at' => 'datetime',
            'position' => 'integer',
            'person_id' => 'integer',
            'selfie_size' => 'integer',
        ];
    }

    public function selfieIntact(): bool
    {
        if (! preg_match('~^birth-witness-selfies/[a-f0-9-]{36}\.(jpg|png)$~D', $this->selfie_path ?? '') || ! $this->selfie_sha256) {
            return false;
        }

        try {
            $disk = Storage::disk('attachments');
            if (! $disk->exists($this->selfie_path) || $disk->size($this->selfie_path) !== $this->selfie_size) {
                return false;
            }
            $hash = hash_file('sha256', $disk->path($this->selfie_path));

            return is_string($hash) && hash_equals($this->selfie_sha256, $hash);
        } catch (\Throwable) {
            return false;
        }
    }

    public function draft(): BelongsTo
    {
        return $this->belongsTo(BirthCertificateDraft::class, 'birth_certificate_draft_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(CitizenServiceRequest::class, 'citizen_service_request_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
