<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TrafficViolation extends Model
{
    protected $fillable = [
        'user_id',
        'citizen_vehicle_id',
        'violation_number',
        'description',
        'amount',
        'currency',
        'violation_date',
        'location',
        'status',
        'paid_at',
        'receipt_reference',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'violation_date' => 'date',
            'paid_at' => 'datetime',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(CitizenVehicle::class, 'citizen_vehicle_id');
    }
}
