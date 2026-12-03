<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportApplicationAttachment extends Model
{
    protected $fillable = [
        'passport_application_id',
        'citizen_attachment_id',
        'document_kind',
        'document_label',
        'version_number',
        'is_current',
        'review_status',
        'review_note',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'is_current' => 'boolean',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PassportApplication::class, 'passport_application_id');
    }

    public function attachment(): BelongsTo
    {
        return $this->belongsTo(CitizenAttachment::class, 'citizen_attachment_id');
    }
}
