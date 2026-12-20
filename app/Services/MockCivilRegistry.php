<?php

namespace App\Services;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\User;
use App\Support\ArabicNameNormalizer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class MockCivilRegistry
{
    public const SERVICE_FILTERS = [
        'identity-first-issue' => 'إصدار بطاقة لأول مرة',
        'identity-renewal' => 'تجديد بطاقة',
        'identity-lost' => 'بطاقة بدل فاقد',
        'birth-certificate-first-issue' => 'إصدار شهادة ميلاد',
        'license-first-issue' => 'إصدار رخصة قيادة',
        'license-renewal' => 'تجديد رخصة قيادة',
        'passport-first-issue' => 'إصدار جواز سفر',
        'passport-renewal' => 'تجديد جواز سفر',
    ];

    public const TABLES = [
        ...self::CIVIL_TABLES, 'users',
        'citizen_service_requests', 'citizen_documents', 'mock_face_attempts',
    ];

    public const CIVIL_TABLES = [
        'mock_civil_persons', 'mock_civil_families', 'mock_identity_cards', 'mock_birth_records', 'mock_civil_documents',
    ];

    private const NAME_REPLACEMENTS = [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا', 'ى' => 'ي',
        'َ' => '', 'ً' => '', 'ُ' => '', 'ٌ' => '', 'ِ' => '', 'ٍ' => '', 'ّ' => '', 'ْ' => '', 'ـ' => '',
        'ٔ' => '', 'ٕ' => '',
    ];

    public function people(array $filters): LengthAwarePaginator
    {
        return $this->directoryQuery($filters)->orderBy('person.id')->paginate(20)->appends($filters);
    }

    public function directoryCount(array $filters): int
    {
        return $this->directoryQuery($filters)->count();
    }

    private function directoryQuery(array $filters): Builder
    {
        $query = $this->filteredPeople($filters);
        if (isset($filters['q'])) {
            $query->where(function (Builder $query) use ($filters) {
                $this->matchName($query, $filters['q'])
                    ->orWhere('person.national_id', $filters['q'])
                    ->orWhere('family.reference', $filters['q']);
            });
        }

        return $query;
    }

    public function nameSuggestions(array $filters): Collection
    {
        $name = strtr($filters['q'] ?? '', self::NAME_REPLACEMENTS);
        if (mb_strlen($name) < 2) {
            return collect();
        }

        return $this->matchName($this->filteredPeople($filters), $name)
            ->select('person.id', 'person.name')
            ->orderBy('person.name')->orderBy('person.id')->get();
    }

    public function simulationRecords(string $term, bool $byNumber, array $filters = []): Collection
    {
        $query = $filters ? $this->filteredPeople($filters) : $this->civilPeopleQuery();
        if ($byNumber) {
            $query->where('person.national_id', $term);
        } elseif ($term !== '') {
            $this->matchName($query, $term, exact: ! $filters);
        }

        return $query->orderBy('person.id')->get()->map(fn ($person) => $this->civilProfile($person));
    }

    public function simulationNames(string $term, array $filters = []): Collection
    {
        return $this->matchName($filters ? $this->filteredPeople($filters) : $this->civilPeopleQuery(), $term)
            ->select('person.name')->distinct()->orderBy('person.name')->pluck('person.name');
    }

    public function simulationRecord(int $id): ?array
    {
        $person = $this->civilPeopleQuery()->addSelect('person.demo_service_code', 'person.phone')->where('person.id', $id)->first();
        if (! $person) {
            return null;
        }
        $familyId = $person->origin_family_id
            ?? (in_array($person->family_role, ['child', 'son', 'daughter'], true) ? $person->family_id : null);
        $parents = [];
        if ($familyId !== null) {
            $parents = DB::table('mock_civil_persons')->where('family_id', $familyId)
                ->whereIn('family_role', ['father', 'mother'])->pluck('national_id', 'family_role')->all();
            $linkedMother = DB::table('mock_civil_families')->where('id', $familyId)->value('mother_person_id');
            if ($linkedMother) {
                $parents['mother'] = DB::table('mock_civil_persons')->where('id', $linkedMother)->value('national_id');
            }
        }

        return $this->civilProfile($person) + ['parentNationalIds' => $parents];
    }

    private function matchName(Builder $query, string $name, bool $exact = false): Builder
    {
        $name = strtr($name, self::NAME_REPLACEMENTS);
        if ($name === '') {
            return $query->whereRaw('1 = 0');
        }

        $literal = strtr($name, ['!' => '!!', '%' => '!%', '_' => '!_']);
        $pattern = $exact ? $literal : '%'.$literal.'%';
        if (ArabicNameNormalizer::hasNormalizedColumn('mock_civil_persons')) {
            return $query->where(function (Builder $sub) use ($pattern, $exact) {
                $sub->where(function (Builder $indexed) use ($pattern, $exact) {
                    $indexed->whereNotNull('person.normalized_name');
                    if ($exact) {
                        $indexed->where('person.normalized_name', '=', strtr($pattern, ['!!' => '!', '!%' => '%', '!_' => '_']));
                    } else {
                        $indexed->whereRaw("person.normalized_name LIKE ? ESCAPE '!'", [$pattern]);
                    }
                })->orWhere(function (Builder $fallback) use ($pattern) {
                    $column = 'person.name';
                    $bindings = [];
                    foreach (self::NAME_REPLACEMENTS as $from => $to) {
                        $column = "REPLACE($column, ?, ?)";
                        array_push($bindings, $from, $to);
                    }
                    $bindings[] = $pattern;
                    $fallback->whereNull('person.normalized_name')->whereRaw("$column LIKE ? ESCAPE '!'", $bindings);
                });
            });
        }

        $column = 'person.name';
        $bindings = [];
        foreach (self::NAME_REPLACEMENTS as $from => $to) {
            $column = "REPLACE($column, ?, ?)";
            array_push($bindings, $from, $to);
        }
        $bindings[] = $pattern;

        return $query->whereRaw("$column LIKE ? ESCAPE '!'", $bindings);
    }

    private function filteredPeople(array $filters): Builder
    {
        $query = $this->peopleQuery();
        match ($filters['account'] ?? null) {
            'linked' => $query->whereNotNull('account.id'),
            'unlinked' => $query->whereNull('account.id'),
            default => null,
        };
        if (isset($filters['record'])) {
            $query->where('person.complete', $filters['record'] === 'complete');
        }
        if (isset($filters['service'])) {
            $query->where(function (Builder $group) use ($filters) {
                $group->where('person.demo_service_code', $filters['service'])
                    ->orWhere(function (Builder $unassigned) use ($filters) {
                        $unassigned->whereNull('person.demo_service_code');
                        $this->filterForService($unassigned, $filters['service']);
                    });
            });
        }

        return $query;
    }

    private function filterForService(Builder $query, string $service): void
    {
        [$type, $label] = match ($service) {
            'birth-certificate-first-issue' => ['birth_certificate', 'شهادة ميلاد'],
            'license-first-issue', 'license-renewal' => ['driving_license', 'رخصة قيادة'],
            'passport-first-issue', 'passport-renewal' => ['passport', 'جواز سفر'],
            default => ['identity', 'بطاقة شخصية'],
        };
        $renewal = str_ends_with($service, '-renewal');
        $lost = $service === 'identity-lost';
        $documents = DB::table('mock_civil_documents')->selectRaw('1')->whereColumn('person_id', 'person.id')
            ->whereIn('document_type', [$type, $label]);
        $issued = DB::table('citizen_documents')->selectRaw('1')->whereColumn('user_id', 'account.id')
            ->where('document_type_code', $type);
        $cards = DB::table('mock_identity_cards')->selectRaw('1')->whereColumn('person_id', 'person.id');

        if ($renewal || $lost) {
            $query->where(function (Builder $group) use ($service, $type, $renewal, $documents, $issued, $cards) {
                $status = $renewal ? 'expired' : 'lost';
                $group->whereExists($documents->where('status', $status));
                $group->orWhereExists($issued->where(function (Builder $document) use ($status, $renewal) {
                    $document->where('status', $status);
                    if ($renewal) {
                        $document->orWhere(fn (Builder $dated) => $dated->where('status', 'active')->whereDate('expires_at', '<', today()));
                    }
                }));
                if ($type === 'identity') {
                    $group->orWhereExists($cards->where('status', $status));
                }
                if ($renewal) {
                    $group->orWhereExists(DB::table('citizen_service_requests')->selectRaw('1')->whereColumn('user_id', 'account.id')
                        ->where('service_code', $service)->whereNotIn('status', ['completed', 'rejected', 'cancelled']));
                } else {
                    $group->orWhereExists(DB::table('lost_card_cases')->selectRaw('1')->whereColumn('user_id', 'account.id')->whereNotNull('active_key'));
                }
            });

            return;
        }

        $query->whereNotExists($documents)->whereNotExists($issued);
        if ($type === 'identity') {
            $query->whereNotExists($cards);
        }
        if ($type === 'birth_certificate') {
            $query->whereExists(DB::table('mock_birth_records')->selectRaw('1')->whereColumn('person_id', 'person.id'));
        }
        if ($type === 'driving_license') {
            $query->whereDate('person.birth_date', '<=', today()->subYears(18));
        }
    }

    public function profile(int $id, User $actor): array
    {
        $person = $this->peopleQuery()->where('person.id', $id)->first();
        abort_unless($person, 404);

        $requests = collect();
        $officialDocuments = collect();
        $identityStatus = null;
        $faceStatus = null;

        if ($person->linked) {
            $account = User::where('mock_person_id', $id)->first([
                'id', 'role', 'is_active', 'registration_status', 'activation_source',
                'national_id', 'identity_verified_at', 'account_activated_at',
            ]);

            if ($account) {
                $gate = Gate::forUser($actor);
                $requests = CitizenServiceRequest::where('user_id', $account->id)->latest('id')
                    ->get(['id', 'user_id', 'government_service_id', 'reference', 'service_code', 'status'])
                    ->filter(fn (CitizenServiceRequest $request) => $gate->allows('track', $request));
                $officialDocuments = CitizenDocument::where('user_id', $account->id)->latest('id')
                    ->get(['id', 'user_id', 'government_service_id', 'document_type', 'document_number', 'status'])
                    ->filter(fn (CitizenDocument $document) => $gate->allows('view', $document));

                if ($gate->allows('activateCitizen', $account)) {
                    $identityStatus = $account->accountStatusLabel();
                    $faceStatus = match (DB::table('mock_face_attempts')->where('user_id', $account->id)->latest('id')->value('result')) {
                        'MATCH' => 'تمت المطابقة تجريبيًا',
                        'REVIEW' => 'تحتاج إلى مراجعة',
                        'NO_MATCH', 'NO_REFERENCE_IMAGE', 'IMAGE_QUALITY_FAILED', 'LIVENESS_FAILED' => 'لم تكتمل المطابقة',
                        default => 'لا توجد نتيجة مطابقة مسجلة',
                    };
                }
            }
        }

        return $this->civilProfile($person) + compact('requests', 'officialDocuments', 'identityStatus', 'faceStatus');
    }

    private function civilProfile(object $person): array
    {
        $members = collect();
        $additionalFamilies = DB::table('mock_civil_families')->where('mother_person_id', $person->id)->pluck('id')->all();
        foreach (array_unique(array_filter([$person->family_id, $person->origin_family_id, ...$additionalFamilies])) as $family) {
            $linkedMother = DB::table('mock_civil_families')->where('id', $family)->value('mother_person_id');
            $relatives = DB::table('mock_civil_persons')->where(function ($query) use ($family, $linkedMother) {
                $query->where('family_id', $family)->orWhere('origin_family_id', $family);
                if ($linkedMother) {
                    $query->orWhere('id', $linkedMother);
                }
            })->orderBy('id')->get(['id', 'name', 'family_role', 'family_id']);
            $birthFamily = $family === ($person->origin_family_id ?? (in_array($person->family_role, ['child', 'son', 'daughter'], true) ? $person->family_id : null));
            foreach ($relatives as $relative) {
                if ($relative->id !== $person->id && $relative->id !== $linkedMother && $birthFamily) {
                    $relative->family_role = $relative->family_id !== $family
                        ? (['father' => 'brother', 'mother' => 'sister'][$relative->family_role] ?? 'sibling')
                        : (['son' => 'brother', 'daughter' => 'sister', 'child' => 'sibling'][$relative->family_role] ?? $relative->family_role);
                }
                unset($relative->family_id);
                $members->push($relative);
            }
        }
        $members = $members->unique('id')->values();
        $card = DB::table('mock_identity_cards')->where('person_id', $person->id)->first(['number', 'status']);
        $birth = DB::table('mock_birth_records')->where('person_id', $person->id)->first(['number']);
        $civilDocuments = DB::table('mock_civil_documents')->where('person_id', $person->id)->orderByDesc('id')
            ->get(['document_type', 'document_number', 'status', 'issued_place', 'issued_at']);

        return compact('person', 'members', 'card', 'birth', 'civilDocuments');
    }

    private function peopleQuery(): Builder
    {
        return $this->civilPeopleQuery()
            ->leftJoin('users as account', 'account.mock_person_id', '=', 'person.id')
            ->selectRaw('CASE WHEN account.id IS NULL THEN 0 ELSE 1 END AS linked');
    }

    private function civilPeopleQuery(): Builder
    {
        return DB::table('mock_civil_persons as person')
            ->leftJoin('mock_civil_families as family', 'family.id', '=', 'person.family_id')
            ->select('person.id', 'person.name', 'person.national_id', 'person.birth_date', 'person.birth_place',
                'person.family_id', 'person.origin_family_id', 'person.family_role', 'person.father_name', 'person.mother_name', 'person.complete',
                'family.reference as family_reference');
    }
}
