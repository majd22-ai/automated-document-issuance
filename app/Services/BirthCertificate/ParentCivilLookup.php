<?php

namespace App\Services\BirthCertificate;

use App\Services\Registration\MockCivilSystems;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class ParentCivilLookup
{
    public const ROLE_LABELS = [
        'father' => 'الأب',
        'mother' => 'الأم',
    ];

    /**
     * Securely look up a father or mother record by national ID in the civil registry.
     * Never modifies the underlying registry record.
     *
     * @return array{
     *   person_id: int,
     *   role: string,
     *   national_id: string,
     *   name: string,
     *   birth_date: ?string,
     *   birth_place: ?string,
     *   nationality: string,
     *   gender: ?string,
     *   card_status: string,
     *   source: string,
     *   verified_at: string
     * }
     */
    public function lookup(string $role, string $nationalId): array
    {
        abort_unless(MockCivilSystems::enabled(), 404);
        if (! isset(self::ROLE_LABELS[$role])) {
            throw ValidationException::withMessages(['role' => 'نوع القرابة غير صالح.']);
        }

        $label = self::ROLE_LABELS[$role];
        $field = $role === 'father' ? 'father_national_id' : 'mother_national_id';
        $nationalId = trim($nationalId);

        if ($nationalId === '' || ! preg_match('/^[0-9]{5,20}$/D', $nationalId)) {
            throw ValidationException::withMessages([
                $field => "أدخل الرقم الوطني لـ{$label} بشكل صحيح (من 5 إلى 20 رقمًا).",
            ]);
        }

        $person = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $person) {
            throw ValidationException::withMessages([
                $field => "لم يتم العثور على سجل مطابق للرقم الوطني لـ{$label} في السجل المدني.",
            ]);
        }

        if (! (bool) $person->complete) {
            throw ValidationException::withMessages([
                $field => "سجل {$label} غير مكتمل في السجل المدني ولا يمكن اعتماده.",
            ]);
        }

        $gender = mb_strtolower(trim((string) ($person->gender ?? '')), 'UTF-8');
        if ($role === 'father' && in_array($gender, ['female', 'أنثى', 'انثى', 'f'], true)) {
            throw ValidationException::withMessages([
                $field => 'الرقم الوطني المدخل للأب يخص سجلًا مسجلًا كأنثى في السجل المدني.',
            ]);
        }
        if ($role === 'mother' && in_array($gender, ['male', 'ذكر', 'm'], true)) {
            throw ValidationException::withMessages([
                $field => 'الرقم الوطني المدخل للأم يخص سجلًا مسجلًا كذكر في السجل المدني.',
            ]);
        }

        $card = null;
        if (Schema::hasTable('mock_identity_cards')) {
            $card = DB::table('mock_identity_cards')
                ->where('person_id', $person->id)
                ->orderByDesc('id')
                ->first();
        }
        if (! $card || $card->status !== 'active') {
            throw ValidationException::withMessages([
                $field => "البطاقة الشخصية لـ{$label} غير موجودة أو غير سارية في السجل المدني.",
            ]);
        }

        return [
            'person_id' => (int) $person->id,
            'role' => $role,
            'national_id' => (string) $person->national_id,
            'name' => (string) $person->name,
            'birth_date' => $person->birth_date ? (string) $person->birth_date : null,
            'birth_place' => $person->birth_place ? (string) $person->birth_place : null,
            'nationality' => filled($person->nationality ?? null) ? (string) $person->nationality : 'يمني',
            'gender' => $person->gender ? (string) $person->gender : null,
            'card_status' => (string) $card->status,
            'source' => 'mock_civil_persons',
            'verified_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Re-verify parents server-side and overwrite any browser-supplied names with authoritative registry values.
     *
     * @return array{data: array, parent_snapshots: array<string, array>}
     */
    public function enforceAuthoritativeParents(array $data): array
    {
        $snapshots = [];
        foreach (['father', 'mother'] as $role) {
            $idKey = $role.'_national_id';
            $nameKey = $role.'_name';
            if (filled($data[$idKey] ?? null)) {
                $record = $this->lookup($role, (string) $data[$idKey]);
                $data[$idKey] = $record['national_id'];
                $data[$nameKey] = $record['name'];
                $snapshots[$role] = $record;
            }
        }

        return [
            'data' => $data,
            'parent_snapshots' => $snapshots,
        ];
    }

    /**
     * Whether strict registry verification is active for the current environment.
     */
    public function shouldEnforce(): bool
    {
        return MockCivilSystems::enabled()
            && Schema::hasTable('mock_civil_persons')
            && DB::table('mock_civil_persons')->exists();
    }
}
