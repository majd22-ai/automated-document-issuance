<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MockWalletAccount extends Model
{
    use HasFactory;

    public const TYPE_JAIB = 'jaib';

    public const TYPE_JAWALI = 'jawali';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_FROZEN = 'frozen';

    public const STATUS_SUSPENDED = 'suspended';

    protected $fillable = [
        'user_id',
        'wallet_type',
        'account_number',
        'phone_number',
        'holder_name',
        'balance',
        'currency',
        'status',
        'is_demo_preset',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
            'is_demo_preset' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(MockWalletPayment::class, 'mock_wallet_account_id');
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(MockWalletTransaction::class, 'mock_wallet_account_id');
    }

    public function walletLabel(): string
    {
        return match ($this->wallet_type) {
            self::TYPE_JAIB => 'محفظة جيب (Jaib)',
            self::TYPE_JAWALI => 'محفظة جوالي (Jawali)',
            default => $this->wallet_type,
        };
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'نشط',
            self::STATUS_FROZEN => 'مجمّد',
            self::STATUS_SUSPENDED => 'موقوف',
            default => $this->status,
        };
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasSufficientBalance(string|float $amount): bool
    {
        return bccomp((string) $this->balance, number_format((float) $amount, 2, '.', ''), 2) >= 0;
    }
}
