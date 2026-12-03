<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PassportOffice extends Model
{
    protected $fillable = [
        'name',
        'code',
        'governorate_id',
        'address',
        'phone',
        'is_active',
        'accepts_new_issuance',
        'is_demo',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'accepts_new_issuance' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    public function governorate(): BelongsTo
    {
        return $this->belongsTo(ResidenceGovernorate::class, 'governorate_id');
    }

    public function employees(): HasMany
    {
        return $this->hasMany(PassportOfficeEmployee::class, 'office_id');
    }

    public function schedules(): HasMany
    {
        return $this->hasMany(PassportOfficeSchedule::class, 'office_id');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(PassportApplication::class, 'office_id');
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(PassportAppointment::class, 'office_id');
    }

    public function scopeAcceptingNewIssuance($query)
    {
        return $query->where('is_active', true)->where('accepts_new_issuance', true);
    }
}
