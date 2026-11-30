<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrivingLicenseTestAttempt extends Model
{
    protected $guarded = ['*'];

    protected function casts(): array
    {
        return ['tested_at' => 'immutable_date', 'scores' => 'array', 'vehicle_details' => 'array'];
    }

    public function application()
    {
        return $this->belongsTo(CitizenServiceRequest::class, 'citizen_service_request_id');
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Driving test history is append-only'));
        static::deleting(fn () => throw new \LogicException('Driving test history is retained'));
    }
}
