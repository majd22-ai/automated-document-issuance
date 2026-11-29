<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MockCivilFamilyRelationshipsSeeder extends Seeder
{
    private const PREFIX = 'kinship-demo-';

    public function run(): void
    {
        abort_unless(app()->environment('local', 'testing'), 403);

        DB::transaction(function () {
            $people = DB::table('mock_civil_persons')->where('fixture_key', 'not like', self::PREFIX.'%')->orderBy('id');
            foreach ($people->get()->whereNotNull('family_id')->groupBy('family_id') as $familyId => $members) {
                $children = $members->whereIn('family_role', ['child', 'son', 'daughter']);
                $father = $members->firstWhere('family_role', 'father');
                $mother = $members->firstWhere('family_role', 'mother');
                if ($children->isEmpty()) {
                    continue;
                }
                // Keep both registration scenarios with their original parents.
                $ordered = $children->sortBy(fn ($person) => match ($person->fixture_key) {
                    'child', 'incomplete' => 0,
                    'match', 'review' => 1,
                    default => 2,
                })->values();
                foreach ($ordered->chunk(4) as $index => $group) {
                    $target = $index === 0 ? $familyId : $this->family("SPLIT-{$familyId}-{$index}");
                    $this->completeFamily($target, $group, $index === 0 ? $father : null, $index === 0 ? $mother : null);
                }
            }

            foreach ($people->get() as $person) {
                if (in_array($person->family_role, ['child', 'son', 'daughter'], true) && $person->family_id) {
                    continue;
                }
                if (! $person->origin_family_id) {
                    $family = $this->family("ORIGIN-{$person->id}");
                    $this->completeFamily($family, collect([$person]), null, null, true);
                }
                if (! $person->family_id) {
                    $family = $this->family("HOUSEHOLD-{$person->id}");
                    $partner = $this->createPerson($family, 'mother', 'مريم صالح ناصر الحارثي', $person->birth_date);
                    $this->assign($person->id, ['family_id' => $family, 'family_role' => 'father']);
                    $parts = preg_split('/\s+/u', trim($person->name));
                    $suffix = implode(' ', [$parts[0], $parts[1] ?? 'صالح', end($parts)]);
                    for ($i = 1; $i <= 1 + $person->id % 2; $i++) {
                        $child = $this->createPerson($family, $i === 1 ? 'daughter' : 'son', ($i === 1 ? 'ليان ' : 'يحيى ').$suffix, Carbon::parse($person->birth_date)->addYears(24 + $i)->toDateString());
                        $this->assign($child->id, ['father_name' => $person->name, 'mother_name' => $partner->name]);
                    }
                }
            }

            DB::table('mock_civil_persons as person')
                ->leftJoin('mock_birth_records as birth', 'birth.person_id', '=', 'person.id')
                ->whereNull('birth.id')->select('person.id as id')->chunkById(200, function ($rows) {
                    DB::table('mock_birth_records')->insertOrIgnore($rows->map(fn ($row) => [
                        'person_id' => $row->id, 'number' => 'MOCK-BIRTH-FAMILY-'.$row->id,
                        'created_at' => now(), 'updated_at' => now(),
                    ])->all());
                }, 'person.id', 'id');
        });
    }

    private function completeFamily(int $family, $children, ?object $father, ?object $mother, bool $origin = false): void
    {
        $example = $children->first();
        $parts = preg_split('/\s+/u', trim($example->name));
        $surname = end($parts);
        $oldest = Carbon::parse($children->min('birth_date'));
        $father ??= $this->createPerson($family, 'father', implode(' ', [$parts[1] ?? 'أحمد', $parts[2] ?? 'علي', 'سعيد', $surname]), $oldest->copy()->subYears(28)->toDateString());
        $mother ??= $this->createPerson($family, 'mother', 'هدى محمد ناصر الحارثي', $oldest->copy()->subYears(25)->toDateString());
        foreach ([$father, $mother] as $parent) {
            if ($parent->birth_date > $oldest->copy()->subYears(18)->toDateString()) {
                $this->assign($parent->id, ['birth_date' => $oldest->copy()->subYears($parent->family_role === 'father' ? 28 : 25)->toDateString()]);
            }
        }
        foreach ($children as $child) {
            $this->assign($child->id, [
                ...($origin ? ['origin_family_id' => $family] : ['family_id' => $family]),
                'father_name' => $father->name, 'mother_name' => $mother->name,
            ]);
        }
        $fatherParts = preg_split('/\s+/u', trim($father->name));
        $suffix = implode(' ', [$fatherParts[0], $fatherParts[1], end($fatherParts)]);
        for ($i = $children->count(); $i < 3; $i++) {
            $sibling = $this->createPerson($family, $i % 2 ? 'daughter' : 'son', ['زياد ', 'ريم ', 'مازن '][$i].$suffix, $oldest->copy()->addYears($i)->toDateString(), 'sibling-'.$i);
            $this->assign($sibling->id, ['father_name' => $father->name, 'mother_name' => $mother->name]);
        }
    }

    private function family(string $reference): int
    {
        $reference = 'MOCK-FAMILY-'.$reference;

        return DB::table('mock_civil_families')->where('reference', $reference)->value('id')
            ?? DB::table('mock_civil_families')->insertGetId(['reference' => $reference, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function createPerson(int $family, string $role, string $name, string $birthDate, ?string $key = null): object
    {
        $key = self::PREFIX.$family.'-'.($key ?? $role);
        $person = DB::table('mock_civil_persons')->where('fixture_key', $key)->first();
        if ($person) {
            return $person;
        }
        $id = DB::table('mock_civil_persons')->insertGetId([
            'fixture_key' => $key, 'family_id' => $family, 'family_role' => $role,
            'name' => $name, 'birth_date' => $birthDate, 'birth_place' => 'منطقة اختبار',
            'created_at' => now(), 'updated_at' => now(),
        ]);
        if (in_array($role, ['father', 'mother'], true)) {
            $number = '98'.str_pad((string) $id, 9, '0', STR_PAD_LEFT);
            $this->assign($id, ['national_id' => $number]);
            DB::table('mock_identity_cards')->insert([
                'person_id' => $id, 'number' => $number, 'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        return DB::table('mock_civil_persons')->find($id);
    }

    private function assign(int $person, array $values): void
    {
        DB::table('mock_civil_persons')->where('id', $person)->update($values);
    }
}
