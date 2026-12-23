<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SimulatedPublicationRequest extends Model
{
    public const STATUS_PUBLISHED = 'published';

    public const GOVERNORATES = [
        'أمانة العاصمة (صنعاء)',
        'صنعاء',
        'عدن',
        'تعز',
        'الحديدة',
        'إب',
        'ذمار',
        'حضرموت',
        'مأرب',
        'حجة',
        'عمران',
        'البيضاء',
        'صعدة',
        'لحج',
        'أبين',
        'شبوة',
        'الضالع',
        'المحويت',
        'ريمة',
        'الجوف',
        'المهرة',
        'سقطرى',
    ];

    protected $fillable = [
        'request_number',
        'police_report_id',
        'citizen_id',
        'citizen_name',
        'card_number',
        'card_issue_date',
        'card_issue_governorate',
        'loss_date',
        'loss_location',
        'police_report_number',
        'police_station_name',
        'phone_number',
        'publication_register_number',
        'submission_date',
        'simulated_publication_date',
        'request_status',
        'newspaper_pdf_path',
        'publication_certificate_pdf_path',
        'idempotency_key',
    ];

    protected function casts(): array
    {
        return [
            'card_issue_date' => 'date',
            'loss_date' => 'date',
            'submission_date' => 'datetime',
            'simulated_publication_date' => 'date',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'citizen_id');
    }

    public function policeReport(): BelongsTo
    {
        return $this->belongsTo(SimulatedPoliceReport::class, 'police_report_id');
    }

    public function bundle(): HasOne
    {
        return $this->hasOne(SimulatedDocumentBundle::class, 'publication_request_id');
    }

    public function statusLabel(): string
    {
        return match ($this->request_status) {
            self::STATUS_PUBLISHED => 'تمت محاكاة النشر',
            default => $this->request_status,
        };
    }
}
