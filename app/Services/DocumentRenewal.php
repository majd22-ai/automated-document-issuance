<?php

namespace App\Services;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\User;
use App\Services\Registration\MockCivilSystems;
use App\Services\Requirements\PriorDocumentRequirements;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DocumentRenewal
{
    public const CODES = ['passport-renewal', 'license-renewal'];

    public static function applies(CitizenServiceRequest|GovernmentService $subject): bool
    {
        $code = $subject instanceof GovernmentService ? $subject->code : $subject->service_code;

        return MockCivilSystems::enabled() && in_array($code, self::CODES, true);
    }

    public static function licenseClass(CitizenDocument $document): ?string
    {
        $value = $document->holder_snapshot['license_class'] ?? $document->application?->request_data['license_class'] ?? null;

        return is_string($value) && filled($value) ? $value : null;
    }

    public function selected(User $citizen, GovernmentService $service, mixed $id): CitizenDocument
    {
        $document = $citizen->documents()->whereKey((int) $id)->first();
        if (! $document || $document->successor()->exists()
            || ! app(PriorDocumentRequirements::class)->evaluate($citizen, $service, $document)[1]
            || ($service->code === 'license-renewal' && ! self::licenseClass($document))) {
            throw ValidationException::withMessages(['data.previous_document_id' => 'اختر وثيقة تملكها، مستوفية لشروط التجديد ولم يسبق استبدالها. يجب أن تكون فئة الرخصة مسجلة.']);
        }

        return $document;
    }

    public static function matchesRegistry(User $citizen): bool
    {
        return filled($citizen->nationalIdentity()) && DB::table('mock_civil_persons')
            ->when($citizen->mock_person_id, fn ($query) => $query->where('id', $citizen->mock_person_id))
            ->where('national_id', $citizen->nationalIdentity())->where('complete', true)->get(['name'])
            ->contains(fn ($record) => Str::squish($record->name) === Str::squish($citizen->name));
    }
}
