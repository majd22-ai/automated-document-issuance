<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportDocumentRecord extends Model
{
    protected $fillable = [
        'passport_application_id',
        'citizen_document_id',
        'passport_number',
        'verification_code',
        'holder_name',
        'holder_snapshot',
        'office_id',
        'status',
        'issued_by',
        'issued_at',
        'delivered_by',
        'delivered_at',
        'pdf_path',
    ];

    protected function casts(): array
    {
        return [
            'holder_snapshot' => 'array',
            'issued_at' => 'datetime',
            'delivered_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PassportApplication::class, 'passport_application_id');
    }

    public function citizenDocument(): BelongsTo
    {
        return $this->belongsTo(CitizenDocument::class, 'citizen_document_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(PassportOffice::class, 'office_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function deliverer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivered_by');
    }
}
