<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BalanceMockCivilDemographicsSeeder extends Seeder
{
    private const ADULT_CUTOFF = '2008-11-29';

    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        DB::transaction(function () {
            $people = DB::table('mock_civil_persons')->orderBy('id')->get();
            if ($people->isEmpty()) {
                return;
            }

            $synthetic = $people->filter(fn ($person) => str_starts_with($person->fixture_key, 'kinship-demo-'))
                ->whereNotIn('id', DB::table('users')->whereNotNull('mock_person_id')->pluck('mock_person_id'));
            $adultWomen = $people->whereIn('family_role', ['mother', 'daughter'])->where('birth_date', '<=', self::ADULT_CUTOFF);
            $girls = $people->where('family_role', 'daughter')->where('birth_date', '>', self::ADULT_CUTOFF);
            $adultConversions = max(0, $adultWomen->count() - 20);
            $girlConversions = max(0, $girls->count() - 6);
            $daughters = $synthetic->whereIn('id', $adultWomen->pluck('id'))->where('family_role', 'daughter');
            $this->convertDaughters($daughters->take($adultConversions), false);
            $this->convertDaughters($synthetic->whereIn('id', $girls->pluck('id'))->take($girlConversions), true);

            $originFamilies = DB::table('mock_civil_families')->where('reference', 'like', 'MOCK-FAMILY-ORIGIN-%')
                ->whereNull('mother_person_id')->orderBy('id')->pluck('id');
            $mothers = $synthetic->where('family_role', 'mother')->whereIn('family_id', $originFamilies);
            $removeMotherRole = max(0, $adultConversions - $daughters->count());
            $replacements = $mothers->skip($removeMotherRole)->values();
            foreach ($mothers->take($removeMotherRole)->values() as $index => $formerMother) {
                $mother = $replacements->get($index);
                if (! $mother) {
                    throw new RuntimeException('Insufficient synthetic origin families to balance demographics.');
                }
                DB::table('mock_civil_families')->where('id', $formerMother->family_id)->update(['mother_person_id' => $mother->id]);
                DB::table('mock_civil_persons')->where('origin_family_id', $formerMother->family_id)
                    ->orWhere(fn ($query) => $query->where('family_id', $formerMother->family_id)->whereIn('family_role', ['child', 'son', 'daughter']))
                    ->update(['mother_name' => $mother->name]);
                $this->convertDaughters(collect([$formerMother]), false);
            }

            $current = DB::table('mock_civil_persons')->get();
            if ($current->whereIn('family_role', ['mother', 'daughter'])->where('birth_date', '<=', self::ADULT_CUTOFF)->count() !== 20
                || $current->where('family_role', 'daughter')->where('birth_date', '>', self::ADULT_CUTOFF)->count() !== 6
                || $current->where('family_role', 'son')->where('birth_date', '>', self::ADULT_CUTOFF)->count() !== 6) {
                throw new RuntimeException('The synthetic population does not match the requested distribution.');
            }
        });
    }

    private function convertDaughters(iterable $people, bool $makeAdult): void
    {
        $names = ['مالك', 'إياد', 'عادل', 'حمزة', 'نواف', 'معاذ'];
        foreach ($people as $person) {
            $father = DB::table('mock_civil_persons')->where('family_id', $person->family_id)->where('family_role', 'father')->first();
            $family = DB::table('mock_civil_families')->find($person->family_id);
            $mother = $family?->mother_person_id
                ? DB::table('mock_civil_persons')->find($family->mother_person_id)
                : DB::table('mock_civil_persons')->where('family_id', $person->family_id)->where('family_role', 'mother')->first();
            $parts = preg_split('/\s+/u', trim($father?->name ?? $person->name));
            $name = implode(' ', [$names[$person->id % count($names)], $parts[0], $parts[1] ?? 'محمد', end($parts)]);
            $birthDate = $person->family_role === 'mother' ? Carbon::parse($father->birth_date)->addYears(19)->toDateString() : $person->birth_date;
            DB::table('mock_civil_persons')->where('id', $person->id)->update([
                'name' => $name,
                'family_role' => 'son',
                'birth_date' => $makeAdult ? self::ADULT_CUTOFF : $birthDate,
                'father_name' => $father?->name,
                'mother_name' => $mother?->name,
                'updated_at' => now(),
            ]);
        }
    }
}
