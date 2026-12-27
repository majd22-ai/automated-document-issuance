<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MockWalletTransaction extends Model
{
    public const UPDATED_AT = null;

    public const TYPE_TOPUP = 'credit_topup';

    public const TYPE_DEBIT = 'debit_payment';

    public const TYPE_REFUND = 'credit_refund';

    protected $fillable = [
        'mock_wallet_account_id',
        'mock_wallet_payment_id',
        'type',
        'amount',
        'balance_before',
        'balance_after',
        'currency',
        'reference',
        'description',
        'actor_id',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_before' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'created_at' => 'immutable_datetime',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(MockWalletAccount::class, 'mock_wallet_account_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(MockWalletPayment::class, 'mock_wallet_payment_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            self::TYPE_TOPUP => 'شحن رصيد تجريبي',
            self::TYPE_DEBIT => 'خصم رسوم خدمة',
            self::TYPE_REFUND => 'استرداد مبلغ',
            default => $this->type,
        };
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Wallet ledger entries are immutable'));
        static::deleting(fn () => throw new \LogicException('Wallet ledger entries are retained'));
    }
}
