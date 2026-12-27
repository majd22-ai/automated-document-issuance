<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MockWalletPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'citizen_service_request_id',
        'request_charge_id',
        'active_success_charge_id',
        'user_id',
        'mock_wallet_account_id',
        'wallet_type',
        'transaction_reference',
        'payment_code',
        'otp_hash',
        'otp_attempts',
        'phone_number',
        'amount',
        'currency',
        'status',
        'failure_reason',
        'idempotency_key',
        'verification_token',
        'verification_token_hash',
        'code_expires_at',
        'paid_at',
        'cancelled_at',
        'refunded_at',
        'refund_reference',
        'refund_reason',
        'refunded_by',
        'gateway_response',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'otp_attempts' => 'integer',
        'code_expires_at' => 'datetime',
        'paid_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'refunded_at' => 'datetime',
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

    public function account(): BelongsTo
    {
        return $this->belongsTo(MockWalletAccount::class, 'mock_wallet_account_id');
    }

    public function refunder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'refunded_by');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(MockWalletTransaction::class, 'mock_wallet_payment_id');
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
            'CANCELLED' => 'ملغاة',
            'REFUNDED' => 'مستردة',
            default => $this->status,
        };
    }
}
