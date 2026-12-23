<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DrivingLicense extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['issued_at' => 'date', 'expires_at' => 'date'];
    }

    public function application()
    {
        return $this->belongsTo(LicenseApplication::class, 'license_application_id');
    }

    public function holder()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function citizenDocument()
    {
        return $this->belongsTo(CitizenDocument::class, 'citizen_document_id');
    }

    public function previousLicense()
    {
        return $this->belongsTo(self::class, 'previous_license_id');
    }
}
