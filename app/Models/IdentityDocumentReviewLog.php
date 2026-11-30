<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IdentityDocumentReviewLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = [
        'identity_document_review_id',
        'citizen_service_request_id',
        'user_id',
        'previous_status',
        'new_status',
        'notes',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function review(): BelongsTo
    {
        return $this->belongsTo(IdentityDocumentReview::class, 'identity_document_review_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getPreviousStatusLabelAttribute(): ?string
    {
        if (! $this->previous_status) {
            return null;
        }

        return IdentityDocumentReview::statusLabels()[$this->previous_status] ?? $this->previous_status;
    }

    public function getNewStatusLabelAttribute(): string
    {
        return IdentityDocumentReview::statusLabels()[$this->new_status] ?? $this->new_status;
    }
}
