<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportOfficeEmployee extends Model
{
    protected $fillable = [
        'office_id',
        'user_id',
        'can_review',
        'can_approve',
        'can_issue',
        'can_deliver',
        'can_view_reports',
        'is_active',
        'granted_by',
    ];

    protected function casts(): array
    {
        return [
            'can_review' => 'boolean',
            'can_approve' => 'boolean',
            'can_issue' => 'boolean',
            'can_deliver' => 'boolean',
            'can_view_reports' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(PassportOffice::class, 'office_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function grantor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
