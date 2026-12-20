<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Integrations\LocalCivilRegistryProvider;
use App\Services\MockCivilRegistry;
use App\Services\Oversight\AuditTrail;
use App\Services\Registration\CivilRecordWordExport;
use App\Services\Registration\MockCivilSystems;
use App\Services\Registration\MockPortraits;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class CivilRegistrySimulationController extends Controller
{
    public function preview(Request $request, LocalCivilRegistryProvider $provider, MockCivilRegistry $registry)
    {
        abort_unless(LocalCivilRegistryProvider::enabled(), 404);
        abort_unless(LocalCivilRegistryProvider::canSimulate($request->user()), 403);
        $result = ['outcome' => null];
        if ($request->isMethod('post')) {
            $filterFields = ['service', 'account', 'record'];
            if ($request->has('query') || $request->has('suggest') || $request->anyFilled($filterFields)) {
                abort_if($request->anyFilled($filterFields) && $request->user()->role !== 'admin', 403);
                $input = $request->validate([
                    'query' => [$request->anyFilled($filterFields) ? 'nullable' : 'required', 'string', 'min:2', 'max:150'],
                    'suggest' => ['sometimes', 'boolean'],
                    'service' => ['nullable', Rule::in(array_keys(MockCivilRegistry::SERVICE_FILTERS))],
                    'account' => ['nullable', 'in:linked,unlinked'],
                    'record' => ['nullable', 'in:complete,incomplete'],
                ]);
                $filters = array_filter(array_intersect_key($input, array_flip($filterFields)));
                $result = $this->findRecord($input['query'] ?? '', $request->boolean('suggest'), $registry, $provider, $filters);
                if (! $request->boolean('suggest')) {
                    app(AuditTrail::class)->record('mock_civil_registry.simulate_lookup', 'mock_civil_person', null, $request->user(), changes: ['status' => $result['outcome']]);
                }
            } else {
                $input = $request->validate([
                    'national_id' => ['required', 'string', 'regex:/^[0-9]{11}$/'],
                    'name' => ['required', 'string', 'max:150'],
                ], [
                    'national_id.regex' => 'أدخل رقم الاختبار المكوّن من 11 رقمًا.',
                    'national_id.required' => 'أدخل الرقم الوطني التجريبي.',
                    'name.required' => 'أدخل الاسم التجريبي.',
                ]);
                $result['outcome'] = $provider->simulate($input['national_id'], $input['name']);
            }
        }

        if ($request->expectsJson()) {
            return response()->json($result)->header('Cache-Control', 'no-store, private');
        }

        return redirect()->route($request->user()->role.'.dashboard', ['tools' => 'civil-check'])
            ->with('registrySimulationOutcome', $result['outcome'] ?? null)
            ->header('Cache-Control', 'no-store, private');
    }

    public function portrait(Request $request, int $person, MockPortraits $portraits)
    {
        abort_unless(LocalCivilRegistryProvider::enabled() && MockCivilSystems::enabled(), 404);
        abort_unless(LocalCivilRegistryProvider::canSimulate($request->user()), 403);
        $record = DB::table('mock_civil_persons')->find($person);
        $image = $record ? $portraits->viewableImage($record) : null;
        abort_unless($image, 404);

        app(AuditTrail::class)->record('mock_civil_registry.simulate_portrait', 'mock_civil_person', $person, $request->user());

        $response = response()->file($image['path'], [
            'Content-Type' => $image['mime'], 'Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff',
        ]);
        if ($request->boolean('download')) {
            $extension = $image['mime'] === 'image/png' ? 'png' : 'jpg';
            $response->setContentDisposition('attachment', "citizen-{$person}.{$extension}");
        }

        return $response->setPrivate();
    }

    public function export(Request $request, int $person, MockCivilRegistry $registry, MockPortraits $portraits, CivilRecordWordExport $word)
    {
        abort_unless(LocalCivilRegistryProvider::enabled() && MockCivilSystems::enabled(), 404);
        abort_unless(LocalCivilRegistryProvider::canSimulate($request->user()), 403);
        $record = $registry->simulationRecord($person);
        abort_unless($record, 404);
        $accountFields = $request->user()->role === 'admin';
        $account = $accountFields ? User::where('mock_person_id', $person)->where('role', 'citizen')
            ->first(['mock_person_id', 'role', 'name', 'national_id', 'username', 'email', 'phone']) : null;
        if ($account && ! $account->matchesSimulationRecord($record['person'])) {
            $account = null;
        }
        $portraitRecord = DB::table('mock_civil_persons')->find($person);
        abort_unless($portraitRecord, 404);
        $image = $portraits->viewableImage($portraitRecord);
        $bytes = $word->build($record, $image, $accountFields, $account);
        app(AuditTrail::class)->record('mock_civil_registry.export_docx', 'mock_civil_person', $person, $request->user());

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'Content-Disposition' => 'attachment; filename="citizen-'.$person.'.docx"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function findRecord(string $input, bool $suggest, MockCivilRegistry $registry, LocalCivilRegistryProvider $provider, array $filters): array
    {
        $term = preg_replace('/\s+/u', ' ', trim($input));
        $term = strtr($term, array_combine(preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY), str_split('01234567890123456789')));
        $byNumber = ctype_digit($term);
        $available = MockCivilSystems::enabled() && ! array_diff(MockCivilRegistry::CIVIL_TABLES, Schema::getTableListing(null, false));
        $fixtures = config('civil_registry_demo.records', []);
        if ($suggest) {
            if ($byNumber) {
                return ['suggestions' => []];
            }
            $names = $available ? $registry->simulationNames($term, $filters) : collect();
            if ($filters) {
                return ['suggestions' => $names];
            }
            $testNames = collect($fixtures)->pluck('name')->filter(fn ($name) => mb_stripos($name, $term) !== false);

            return ['suggestions' => $names->merge($testNames)->unique()->values()];
        }
        if (! $available && $filters) {
            return ['outcome' => 'unavailable'];
        }
        $records = $available ? $registry->simulationRecords($term, $byNumber, $filters) : collect();
        if ($records->isNotEmpty()) {
            return ['outcome' => $filters ? 'filtered' : 'match', 'civil_records' => $records->map(fn ($record) => $record + [
                'portrait_url' => route('integrations.civil-registry-demo.portrait', $record['person']->id, false),
                'export_url' => route('integrations.civil-registry-demo.export', $record['person']->id, false),
            ])];
        }
        if ($filters) {
            return ['outcome' => 'filtered', 'civil_records' => []];
        }

        foreach ($fixtures as $number => $record) {
            if ((string) $number === $term || $record['name'] === $term) {
                return ['outcome' => $provider->simulate((string) $number, $record['name']),
                    'fixture' => ['national_id' => (string) $number, 'name' => $record['name']]];
            }
        }

        return ['outcome' => 'not_found'];
    }
}
