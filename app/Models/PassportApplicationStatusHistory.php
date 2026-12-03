<?php

namespace App\Models;

use App\Enums\PassportApplicationStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PassportApplicationStatusHistory extends Model
{
    protected $table = 'passport_application_status_history';

    protected $fillable = [
        'passport_application_id',
        'from_status',
        'to_status',
        'actor_id',
        'actor_role',
        'note',
        'metadata',
        'occurred_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(PassportApplication::class, 'passport_application_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function toStatusLabel(): string
    {
        return PassportApplicationStatus::tryFrom($this->to_status)?->label() ?? $this->to_status;
    }

    public function fromStatusLabel(): ?string
    {
        if (! $this->from_status) {
            return null;
        }

        return PassportApplicationStatus::tryFrom($this->from_status)?->label() ?? $this->from_status;
    }
}
