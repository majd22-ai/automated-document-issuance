<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

class VerificationCode extends Model
{
    protected $guarded = [];

    protected $hidden = ['code_hash', 'code_encrypted'];

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'expires_at' => 'datetime', 'used_at' => 'datetime', 'revoked_at' => 'datetime'];
    }

    public function plain(): string
    {
        return Crypt::decryptString($this->code_encrypted);
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function label(): string
    {
        return config('licensing.types.'.$this->exam_type.'.label', $this->exam_type);
    }

    public function exam(): ?LicenseExam
    {
        return match ($this->exam_type) {
            'medical' => MedicalExam::find($this->exam_id),
            'theory' => TheoryExam::find($this->exam_id),
            'practical' => PracticalExam::find($this->exam_id),
            default => null,
        };
    }
}
