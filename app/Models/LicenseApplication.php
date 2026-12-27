<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LicenseApplication extends Model
{
    public const STATUS_LABELS = [
        'draft' => 'مسودة', 'submitted' => 'قيد مراجعة موظف المرور', 'returned' => 'معادة للاستكمال',
        'rejected' => 'مرفوضة', 'referred' => 'بانتظار الاعتماد النهائي', 'issued' => 'صدرت الرخصة',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'personal_data' => 'encrypted:array', 'extra_data' => 'array',
            'declared_at' => 'datetime', 'submitted_at' => 'datetime', 'referred_at' => 'datetime', 'decided_at' => 'datetime',
        ];
    }

    public function citizen()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function officer()
    {
        return $this->belongsTo(User::class, 'officer_id');
    }

    public function head()
    {
        return $this->belongsTo(User::class, 'head_id');
    }

    public function license()
    {
        return $this->hasOne(DrivingLicense::class);
    }

    public function codes()
    {
        return $this->hasMany(VerificationCode::class);
    }

    public function codeFor(string $type): ?VerificationCode
    {
        $id = $this->{$type.'_code_id'};

        return $id ? VerificationCode::find($id) : null;
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    public function isEditableByCitizen(): bool
    {
        return in_array($this->status, ['draft', 'returned'], true);
    }
}
