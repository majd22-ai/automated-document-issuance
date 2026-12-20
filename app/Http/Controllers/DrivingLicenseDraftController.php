<?php

namespace App\Http\Controllers;

use App\Models\DrivingLicenseDraft;
use App\Models\GovernmentService;
use App\Services\Oversight\AuditTrail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class DrivingLicenseDraftController extends Controller
{
    public function save(Request $request, GovernmentService $service, AuditTrail $audit)
    {
        abort_unless($service->code === 'license-first-issue' && $service->is_active && $service->rules_approved, 404);
        $fields = $service->application_fields ?? [];
        $configuredKeys = array_column($fields, 'key');
        $allowed = array_values(array_unique(['license_class', 'city', 'residence_address', 'street', 'building_number', 'alternate_phone', 'social_status', 'education_level', 'blood_type',
            'relative_one_name', 'relative_one_relation', 'relative_one_phone', 'relative_two_name', 'relative_two_relation', 'relative_two_phone', ...$configuredKeys]));
        $dataRules = ['data' => ['sometimes', 'array:'.implode(',', $allowed)], 'notes' => ['nullable', 'string', 'max:2000']];
        foreach ($allowed as $key) {
            $field = collect($fields)->firstWhere('key', $key);
            $type = $field['type'] ?? 'text';
            $dataRules['data.'.$key] = ['nullable', ...match ($type) {
                'date' => ['date_format:Y-m-d'], 'integer' => ['integer'], default => ['string', 'max:'.($key === 'license_class' ? 80 : ($field['max_length'] ?? 200))],
            }];
        }
        if (count($service->workflow_rules['license_classes'] ?? []) > 0) {
            $dataRules['data.license_class'][] = Rule::in($service->workflow_rules['license_classes']);
        }
        $validated = $request->validate($dataRules);

        $draft = DB::transaction(function () use ($request, $service, $validated) {
            $citizen = $request->user()->newQuery()->lockForUpdate()->findOrFail($request->user()->id);
            $draft = DrivingLicenseDraft::where('user_id', $citizen->id)->where('government_service_id', $service->id)->lockForUpdate()->first();
            if (! $draft) {
                $draft = new DrivingLicenseDraft;
                $draft->id = (string) Str::uuid();
            }
            $draft->forceFill(['user_id' => $citizen->id, 'government_service_id' => $service->id,
                'payload' => ['data' => $validated['data'] ?? [], 'notes' => $validated['notes'] ?? null]])->save();

            return $draft;
        }, 3);

        $audit->record('driving_license.draft_saved', 'driving_license_draft', $draft->id, $request->user(), changes: ['changed_fields' => array_keys($validated['data'] ?? [])]);

        return redirect()->route('citizen.services.start', $service)->with('status', 'حُفظت المسودة مشفّرة، ويمكنك تعديلها قبل الإرسال.');
    }
}
