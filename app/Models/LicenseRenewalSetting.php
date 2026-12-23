<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LicenseRenewalSetting extends Model
{
    protected $fillable = [
        'years',
        'label',
        'fee',
        'currency',
        'is_active',
        'requires_theory_test',
        'requires_practical_test',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'years' => 'integer',
            'fee' => 'decimal:2',
            'is_active' => 'boolean',
            'requires_theory_test' => 'boolean',
            'requires_practical_test' => 'boolean',
        ];
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function activeOptions()
    {
        return static::where('is_active', true)->orderBy('years')->get();
    }
}
