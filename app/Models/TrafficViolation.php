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
        'wallet_type',
        'mock_wallet_account_id',
        'payment_otp_hash',
        'payment_otp_code',
        'payment_otp_expires_at',
        'payment_otp_attempts',
        'verification_token',
        'verification_token_hash',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'violation_date' => 'date',
            'paid_at' => 'datetime',
            'payment_otp_expires_at' => 'datetime',
            'payment_otp_attempts' => 'integer',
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
