<?php

namespace App\Services\Licensing;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Reads the real civil-registry records (mock_civil_persons) — never fabricates data. */
final class CivilLookup
{
    public function person(string $nationalId): ?object
    {
        $nationalId = $this->normalize($nationalId);

        return $nationalId === '' ? null : DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
    }

    public function personOrFail(string $nationalId): object
    {
        $person = $this->person($nationalId);
        if (! $person) {
            throw ValidationException::withMessages(['national_id' => 'الرقم الوطني غير موجود في السجل المدني.']);
        }

        return $person;
    }

    public function normalize(string $value): string
    {
        $value = strtr(trim($value), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        return preg_match('/^[0-9]{6,20}$/D', $value) ? $value : '';
    }

    public function citizenFor(object $person): ?User
    {
        return User::where('role', 'citizen')->where(function ($q) use ($person) {
            $q->where('mock_person_id', $person->id)->orWhere('national_id', $person->national_id);
        })->orderBy('id')->first();
    }

    public function owns(User $user, object $person): bool
    {
        return $user->role === 'citizen' && $user->is_active
            && ((string) $user->national_id === (string) $person->national_id
                || ($user->mock_person_id && (int) $user->mock_person_id === (int) $person->id));
    }

    /** Read-only profile used by citizen portal and printed form. Missing registry fields are returned as null. */
    public function profile(object $person, ?User $citizen = null): array
    {
        $card = DB::table('mock_identity_cards')->where('person_id', $person->id)->first();
        $citizen ??= $this->citizenFor($person);

        return [
            'name_ar' => $person->name,
            'name_en' => null,
            'national_id' => $person->national_id,
            'birth_date' => $person->birth_date,
            'birth_place' => $person->birth_place,
            'gender' => $person->gender,
            'nationality' => $person->nationality,
            'father_name' => $person->father_name,
            'mother_name' => $person->mother_name,
            'id_card_number' => $card?->number,
            'id_card_status' => $card ? ($card->status === 'active' ? 'سارية' : $card->status) : null,
            'phone' => $person->phone ?: $citizen?->phone,
            'email' => $citizen && ! str_ends_with((string) $citizen->email, '.test') ? $citizen->email : $citizen?->email,
            'address' => $citizen?->national_address,
        ];
    }

    /** Minimal data shown to partner staff. */
    public function staffView(object $person): array
    {
        $profile = $this->profile($person);

        return array_intersect_key($profile, array_flip(['name_ar', 'national_id', 'birth_date', 'gender', 'nationality', 'id_card_number', 'id_card_status']));
    }
}
