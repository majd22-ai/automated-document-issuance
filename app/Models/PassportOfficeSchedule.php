<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PassportOfficeSchedule extends Model
{
    protected $fillable = [
        'office_id',
        'schedule_date',
        'start_time',
        'end_time',
        'capacity',
        'booked_count',
        'is_active',
        'is_day_blocked',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'capacity' => 'integer',
            'booked_count' => 'integer',
            'is_active' => 'boolean',
            'is_day_blocked' => 'boolean',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(PassportOffice::class, 'office_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(PassportAppointment::class, 'schedule_id');
    }

    public function remainingCapacity(): int
    {
        return max(0, $this->capacity - $this->booked_count);
    }

    public function isAvailable(): bool
    {
        return $this->is_active
            && ! $this->is_day_blocked
            && $this->schedule_date->greaterThanOrEqualTo(today())
            && $this->remainingCapacity() > 0;
    }
}
