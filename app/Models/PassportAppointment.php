<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportAppointment extends Model
{
    protected $fillable = [
        'passport_application_id',
        'office_id',
        'schedule_id',
        'status',
        'appointment_date',
        'start_time',
        'end_time',
        'instructions',
        'booked_by',
        'confirmed_at',
        'no_show_marked_at',
        'no_show_marked_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'appointment_date' => 'date',
            'confirmed_at' => 'datetime',
            'no_show_marked_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PassportApplication::class, 'passport_application_id');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(PassportOffice::class, 'office_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(PassportOfficeSchedule::class, 'schedule_id');
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'Pending Payment' => 'محجوز مبدئياً (بانتظار الدفع)',
            'Appointment Confirmed' => 'موعد مؤكد',
            'Completed' => 'مكتمل (حضر واستلم)',
            'No Show' => 'لم يحضر المواطن',
            'Cancelled' => 'ملغي',
            'Rescheduled' => 'أعيد جدولته',
            default => $this->status,
        };
    }
}
