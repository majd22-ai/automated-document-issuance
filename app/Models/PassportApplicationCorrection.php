<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportApplicationCorrection extends Model
{
    protected $fillable = [
        'passport_application_id',
        'actor_id',
        'actor_type',
        'field_name',
        'field_label',
        'old_value',
        'new_value',
        'reason',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(PassportApplication::class, 'passport_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
