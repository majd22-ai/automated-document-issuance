<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MockWalletPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'citizen_service_request_id',
        'request_charge_id',
        'user_id',
        'wallet_type',
        'transaction_reference',
        'payment_code',
        'phone_number',
        'amount',
        'currency',
        'status',
        'failure_reason',
        'idempotency_key',
        'code_expires_at',
        'paid_at',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'code_expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'gateway_response' => 'array',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(CitizenServiceRequest::class, 'citizen_service_request_id');
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(RequestCharge::class, 'request_charge_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function walletLabel(): string
    {
        return match ($this->wallet_type) {
            'jaib' => 'محفظة جيب (Jaib)',
            'jawali' => 'محفظة جوالي (Jawali)',
            default => $this->wallet_type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            'SUCCESS' => 'ناجحة',
            'FAILED' => 'فاشلة',
            'PENDING' => 'قيد المعالجة',
            'EXPIRED' => 'منتهية الصلاحية',
            'ALREADY_USED' => 'مستخدمة مسبقاً',
            default => $this->status,
        };
    }
}
