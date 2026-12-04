<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CitizenDependent extends Model
{
    protected $fillable = [
        'user_id',
        'full_name',
        'relation',
        'identity_number',
        'birth_date',
        'nationality',
        'document_type',
        'document_expiry',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'document_expiry' => 'date',
        ];
    }

    public function citizen(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
