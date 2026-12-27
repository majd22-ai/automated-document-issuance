<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class BirthCertificateDraft extends Model
{
    protected $guarded = ['*'];

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['payload' => 'encrypted:array'];
    }

    public function witnesses(): HasMany
    {
        return $this->hasMany(BirthCertificateWitness::class, 'birth_certificate_draft_id');
    }

    protected static function booted(): void
    {
        static::deleting(function (self $draft) {
            // Only remove unlinked witness rows & selfies; never delete any file attached to a submitted request.
            $unlinked = BirthCertificateWitness::where('birth_certificate_draft_id', $draft->id)
                ->whereNull('citizen_service_request_id')
                ->get();

            foreach ($unlinked as $witness) {
                $path = $witness->selfie_path;
                $witness->delete();
                if ($path && preg_match('~^birth-witness-selfies/[a-f0-9-]{36}\.(jpg|png)$~D', $path)) {
                    Storage::disk('attachments')->delete($path);
                }
            }
        });
    }
}
