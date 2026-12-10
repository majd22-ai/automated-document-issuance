<?php

namespace App\Http\Controllers;

use App\Services\Integrations\LocalCivilRegistryProvider;
use App\Services\MockCivilRegistry;
use App\Services\Oversight\AuditTrail;
use App\Services\Registration\MockCivilSystems;
use App\Services\Registration\MockPortraits;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MockCivilRegistryController extends Controller
{
    public function index(Request $request, MockCivilRegistry $registry, AuditTrail $audit): Response|JsonResponse
    {
        $this->authorizeAccess($request);

        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'account' => ['nullable', 'in:linked,unlinked'],
            'record' => ['nullable', 'in:complete,incomplete'],
            'service' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(MockCivilRegistry::SERVICE_FILTERS))],
            'page' => ['sometimes', 'integer', 'min:1'],
        ]);
        unset($filters['page']);
        if ($request->header('X-Operations-Tools') === 'registry-suggestions') {
            $matches = $registry->nameSuggestions($filters);
            $audit->record('mock_civil_registry.list', 'mock_civil_person', null, $request->user());

            return response()->json($matches)
                ->header('Cache-Control', 'no-store, private')
                ->header('Vary', 'X-Operations-Tools');
        }
        $people = $registry->people($filters);
        $totalBeforeRecordFilter = isset($filters['record']) && isset($filters['service'])
            ? $registry->directoryCount(\Illuminate\Support\Arr::except($filters, ['record']))
            : null;
        $audit->record('mock_civil_registry.list', 'mock_civil_person', null, $request->user());

        return $this->page($request, 'admin.mock-civil-registry.index', compact('people', 'filters', 'totalBeforeRecordFilter'));
    }

    public function show(Request $request, int $person, MockCivilRegistry $registry, AuditTrail $audit, MockPortraits $portraits): Response
    {
        $this->authorizeAccess($request);

        $profile = $registry->profile($person, $request->user());
        $record = DB::table('mock_civil_persons')->where('id', $person)->first(['fixture_key', 'reference_photo']);
        $profile['portraitAvailable'] = $record && $portraits->viewableImage($record) !== null;
        if ($request->header('X-Operations-Tools') === 'registry') {
            $profile['civilSummary'] = array_intersect_key($profile, array_flip(['person', 'members', 'card', 'birth', 'civilDocuments']));
            $profile['civilSummary']['portrait_url'] = $profile['portraitAvailable']
                ? route('admin.mock-systems.portrait', $person, false) : null;
            if (LocalCivilRegistryProvider::canSimulate($request->user())) {
                $profile['civilSummary']['export_url'] = route('integrations.civil-registry-demo.export', $person, false);
                if ($profile['portraitAvailable']) {
                    $profile['civilSummary']['portrait_url'] = route('integrations.civil-registry-demo.portrait', $person, false);
                }
            }
        }
        $audit->record('mock_civil_registry.view', 'mock_civil_person', $person, $request->user());

        if ($this->canManageAccounts($request)) {
            $profile['reusableAccounts'] = $this->reusableAccounts()->where('mock_person_id', '!=', $person)
                ->orderBy('id')->get(['id', 'username', 'name']);
        }

        return $this->page($request, 'admin.mock-civil-registry.show', $profile);
    }

    public function updatePassword(Request $request, int $person, AuditTrail $audit): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeAccess($request);
        abort_unless($request->user()->role === 'admin' && app()->environment(['local', 'testing']), 403);
        $data = $request->validate([
            'password' => ['required', 'string', 'min:12', 'max:72', 'confirmed', function ($attribute, $value, $fail) {
                if (strlen($value) > 72 || str_contains($value, "\0")) {
                    $fail('كلمة المرور غير صالحة. الحد الأقصى ٧٢ بايت.');
                }
            }],
        ]);

        DB::transaction(function () use ($request, $person, $data, $audit) {
            $citizen = \App\Models\User::where('mock_person_id', $person)->where('role', 'citizen')->lockForUpdate()->firstOrFail();
            $citizen->forceFill([
                'password' => $data['password'],
                'remember_token' => null,
                'auth_version' => $citizen->auth_version + 1,
            ])->save();
            $audit->record('mock_civil_registry.password_updated', 'mock_civil_person', $person, $request->user());
        });

        return redirect()->route('admin.mock-civil-registry.show', $person)->with('status', 'تم تعيين كلمة مرور حساب المحاكاة.');
    }

    public function reassignAccount(Request $request, int $person, AuditTrail $audit): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeAccess($request);
        abort_unless($this->canManageAccounts($request), 403);
        $data = $request->validate(['account_id' => ['required', 'integer', 'min:1']]);

        DB::transaction(function () use ($request, $person, $data, $audit) {
            $account = \App\Models\User::whereKey($data['account_id'])->lockForUpdate()->firstOrFail();
            $target = DB::table('mock_civil_persons')->where('id', $person)->lockForUpdate()->first();
            abort_unless($target, 404);
            $error = static fn (string $message) => \Illuminate\Validation\ValidationException::withMessages(['account_id' => $message]);
            if (! $this->reusableAccounts()->whereKey($account->id)->exists()) {
                throw $error('الحساب غير متاح لإعادة الربط. اختر حساب محاكاة بلا طلبات أو وثائق أو مرفقات.');
            }
            if (\App\Models\User::where('mock_person_id', $person)->exists()) {
                throw $error('يوجد حساب مرتبط بهذا السجل بالفعل.');
            }
            if ($target->national_id && \App\Models\User::where('id', '!=', $account->id)
                ->where(fn ($query) => $query->where('national_id', $target->national_id)->orWhere('username', $target->national_id))->exists()) {
                throw $error('الرقم الوطني مرتبط بحساب آخر.');
            }

            $previousPerson = $account->mock_person_id;
            $hasIdentity = filled($target->national_id) && DB::table('mock_identity_cards')->where('person_id', $person)
                ->where('number', $target->national_id)->whereIn('status', ['active', 'expired', 'lost'])->exists();
            $account->forceFill([
                'mock_person_id' => $person,
                'name' => $target->name,
                'national_id' => $hasIdentity ? $target->national_id : null,
                'registration_status' => $hasIdentity ? 'active' : 'initial_account',
                'identity_path' => $hasIdentity ? 'has_identity' : 'birth_certificate',
                'birth_certificate_number' => DB::table('mock_birth_records')->where('person_id', $person)->value('number'),
                'account_activated_at' => $hasIdentity ? now() : null,
                'identity_verified_at' => $hasIdentity ? now() : null,
                'activation_source' => 'linked_local_mock',
                'remember_token' => null,
                'auth_version' => $account->auth_version + 1,
            ])->save();
            $audit->record('mock_civil_registry.account_reassigned', 'mock_civil_person', $person, $request->user(),
                changes: ['previous_person_id' => $previousPerson, 'account_id' => $account->id]);
        }, 3);

        return redirect()->route('admin.mock-civil-registry.show', $person)->with('status', 'تم ربط حساب المحاكاة بالسجل المختار.');
    }

    private function canManageAccounts(Request $request): bool
    {
        return $request->user()->role === 'admin' && app()->environment(['local', 'testing']);
    }

    private function reusableAccounts(): \Illuminate\Database\Eloquent\Builder
    {
        return \App\Models\User::where('role', 'citizen')->where('is_active', true)->whereNotNull('mock_person_id')
            ->whereDoesntHave('serviceRequests')->whereDoesntHave('documents')->whereDoesntHave('attachments')
            ->whereDoesntHave('identityCardForms')->whereDoesntHave('passportApplications')
            ->whereDoesntHave('activationRequest')->whereDoesntHave('accountConfirmations');
    }

    private function authorizeAccess(Request $request): void
    {
        abort_unless($request->user()->is_active && MockCivilSystems::enabled(), 403);
        foreach (MockCivilRegistry::TABLES as $table) {
            abort_unless(Schema::hasTable($table), 503, 'لم تكتمل تهيئة السجل المدني التجريبي.');
        }
    }

    private function page(Request $request, string $view, array $data): Response
    {
        $toolsFragment = $request->header('X-Operations-Tools') === 'registry';

        return response()->view($view, $data + compact('toolsFragment'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Vary', 'X-Operations-Tools')
            ->header('Referrer-Policy', 'no-referrer');
    }
}
