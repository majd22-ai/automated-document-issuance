<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SimulatedPoliceReport extends Model
{
    public const STATUS_REGISTERED = 'registered';

    public const CIRCUMSTANCES = [
        'street' => 'فقدتها في الشارع',
        'transport' => 'فقدتها في المواصلات',
        'public_place' => 'فقدتها في مكان عام',
        'workplace' => 'فقدتها في مكان العمل',
        'unknown' => 'لا أعرف أين فقدتها',
        'other' => 'أخرى',
    ];

    protected $fillable = [
        'report_number',
        'citizen_id',
        'citizen_name',
        'national_number',
        'residence',
        'loss_date',
        'loss_location',
        'loss_circumstances',
        'additional_details',
        'police_station_name',
        'report_date',
        'report_status',
        'report_pdf_path',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'loss_date' => 'date',
            'report_date' => 'datetime',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function publicationRequests(): HasMany
    {
        return $this->hasMany(SimulatedPublicationRequest::class, 'police_report_id');
    }

    public function latestPublication(): HasOne
    {
        return $this->hasOne(SimulatedPublicationRequest::class, 'police_report_id')->latestOfMany();
    }

    public function bundles(): HasMany
    {
        return $this->hasMany(SimulatedDocumentBundle::class, 'police_report_id');
    }

    public function statusLabel(): string
    {
        return match ($this->report_status) {
            self::STATUS_REGISTERED => 'تم تسجيل البلاغ – محاكاة',
            default => $this->report_status,
        };
    }

    public function circumstancesLabel(): string
    {
        return self::CIRCUMSTANCES[$this->loss_circumstances] ?? ($this->loss_circumstances ?: 'غير محدد');
    }
}
