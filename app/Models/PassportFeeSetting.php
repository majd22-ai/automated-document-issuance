<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportFeeSetting extends Model
{
    protected $fillable = [
        'amount',
        'currency',
        'effective_from',
        'is_active',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'effective_from' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function activeFee(): ?self
    {
        return static::where('is_active', true)
            ->whereDate('effective_from', '<=', today())
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->first()
            ?? static::where('is_active', true)->latest('id')->first();
    }
}
