<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

abstract class LicenseExam extends Model
{
    protected $guarded = [];

    abstract public static function examType(): string;

    abstract public function isPositive(): bool;

    protected function casts(): array
    {
        return ['approved_at' => 'datetime', 'examined_at' => 'date', 'tested_at' => 'date'];
    }

    public function institution()
    {
        return $this->belongsTo(Institution::class);
    }

    public function examiner()
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function person(): ?object
    {
        return DB::table('mock_civil_persons')->where('id', $this->person_id)->first();
    }

    public function code()
    {
        return VerificationCode::where('exam_type', static::examType())->where('exam_id', $this->id)->first();
    }

    public function examDate()
    {
        return $this->examined_at ?? $this->tested_at;
    }
}
