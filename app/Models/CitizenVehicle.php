<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CitizenVehicle extends Model
{
    protected $fillable = [
        'user_id',
        'plate_number',
        'vehicle_type',
        'make_model',
        'year',
        'color',
        'chassis_number',
        'registration_expiry',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'registration_expiry' => 'date',
            'year' => 'integer',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function violations(): HasMany
    {
        return $this->hasMany(TrafficViolation::class);
    }
}
