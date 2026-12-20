<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class IdentityDocumentReview extends Model
{
    use HasFactory;

    protected $fillable = [
        'citizen_service_request_id',
        'identity_card_form_id',
        'reviewer_id',
        'status',
        'deficiencies',
        'notes',
        'reviewed_at',
        'completed_at',
    ];

    protected $casts = [
        'deficiencies' => 'array',
        'reviewed_at' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_DATA_REVIEWED = 'data_reviewed';

    public const STATUS_NEEDS_CORRECTION = 'needs_correction';

    public const STATUS_RETURNED_FOR_CORRECTION = 'returned_for_correction';

    public const STATUS_REVIEW_COMPLETED = 'review_completed';

    public static function statusLabels(): array
    {
        return [
            self::STATUS_PENDING_REVIEW => 'بانتظار مراجعة الوثيقة',
            self::STATUS_DATA_REVIEWED => 'تمت مراجعة البيانات',
            self::STATUS_NEEDS_CORRECTION => 'توجد بيانات تحتاج إلى تصحيح',
            self::STATUS_RETURNED_FOR_CORRECTION => 'أعيد الطلب للتصحيح',
            self::STATUS_REVIEW_COMPLETED => 'اكتملت المراجعة',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusLabels()[$this->status] ?? $this->status;
    }

    public function citizenServiceRequest(): BelongsTo
    {
        return $this->belongsTo(CitizenServiceRequest::class);
    }

    public function identityCardForm(): BelongsTo
    {
        return $this->belongsTo(IdentityCardForm::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(IdentityDocumentReviewLog::class)->orderByDesc('id');
    }
}
