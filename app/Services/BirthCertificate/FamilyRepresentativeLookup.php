<?php

namespace App\Services\BirthCertificate;

use App\Services\Payment\MockPaymentGateway;
use App\Services\Registration\MockCivilSystems;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

final class FamilyRepresentativeLookup
{
    public const ALLOWED_ROLES = ['father', 'mother', 'brother', 'sister'];

    /**
     * Verify that an eligible family member (father/mother/brother/sister) belongs to the same family
     * as the applicant, has a complete civil record, holds an active identity card, matches gender,
     * and (for siblings) is at least 18 years old.
     *
     * @return array{role: string, person_id: int, national_id: string, name: string, gender: string, birth_date: ?string, card_status: string, source: string}
     */
    public function lookupForApplicant(int $applicantPersonId, string $role, string $nationalId, ?string $phone = null): array
    {
        $role = trim($role);
        $nationalId = trim($nationalId);

        if (! in_array($role, self::ALLOWED_ROLES, true)) {
            $this->fail('صلة القرابة غير صالحة. المسموح: الأب أو الأم أو الأخ أو الأخت.');
        }

        if ($nationalId === '') {
            $this->fail('أدخل الرقم الوطني لأحد أفراد الأسرة للتحقق.');
        }

        if (! $this->available()) {
            $this->fail('تعذر التحقق من سجل الأسرة حاليًا.');
        }

        $applicant = DB::table('mock_civil_persons')->where('id', $applicantPersonId)->first();
        if (! $applicant) {
            $this->fail('تعذر مطابقة السجل المدني لصاحب الطلب.');
        }

        $rep = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $rep || (int) $rep->id === (int) $applicant->id || ! (bool) $rep->complete) {
            $this->fail('لم يُعثر على فرد أسرة مؤهل ومكتمل البيانات بهذا الرقم الوطني.');
        }

        if (! $this->sharesFamily($applicant, $rep)) {
            $this->fail('لم يُعثر على فرد أسرة مؤهل ومكتمل البيانات بهذا الرقم الوطني.');
        }

        $expectedGender = in_array($role, ['father', 'brother'], true) ? 'male' : 'female';
        if ((string) $rep->gender !== $expectedGender) {
            $this->fail('بيانات القريب لا تطابق صلة القرابة المحددة.');
        }

        if (in_array($role, ['brother', 'sister'], true)) {
            if (empty($rep->birth_date) || Carbon::parse($rep->birth_date)->age < 18) {
                $this->fail('يجب أن يكون الأخ أو الأخت بالغًا (18 عامًا فأكثر) لتقديم طلب شهادة الميلاد.');
            }
        }

        $card = DB::table('mock_identity_cards')
            ->where('person_id', $rep->id)
            ->orderByDesc('id')
            ->first();

        if (! $card || $card->status !== 'active') {
            $this->fail('يجب أن يمتلك فرد الأسرة الممثّل بطاقة شخصية نشطة وسارية.');
        }

        $phoneVerified = false;
        if ($phone !== null && trim($phone) !== '') {
            $expected = MockPaymentGateway::normalizePhone($rep->phone ?? null);
            $actual = MockPaymentGateway::normalizePhone($phone);
            if ($expected === '' || $actual !== $expected) {
                $this->fail('رقم الجوال المُدخل غير مطابق لرقم الجوال المسجل لصاحب الرقم الوطني في السجل المدني.');
            }
            $phoneVerified = true;
        }

        return [
            'role' => $role,
            'person_id' => (int) $rep->id,
            'national_id' => (string) $rep->national_id,
            'name' => (string) $rep->name,
            'gender' => (string) $rep->gender,
            'birth_date' => $rep->birth_date ? (string) $rep->birth_date : null,
            'card_status' => (string) $card->status,
            'phone_verified' => $phoneVerified,
            'source' => 'local_simulation',
        ];
    }

    /**
     * Check whether the applicant has at least one eligible family member with an active ID card.
     */
    public function hasEligibleFamilyMember(int $applicantPersonId): bool
    {
        if (! $this->available()) {
            return false;
        }

        $applicant = DB::table('mock_civil_persons')->where('id', $applicantPersonId)->first();
        if (! $applicant) {
            return false;
        }

        $familyIds = array_values(array_filter([
            $applicant->family_id ?? null,
            $applicant->origin_family_id ?? null,
        ], fn ($v) => $v !== null && $v !== ''));

        if ($familyIds === []) {
            return false;
        }

        $candidates = DB::table('mock_civil_persons')
            ->where('id', '!=', $applicant->id)
            ->where('complete', true)
            ->where(function ($q) use ($familyIds) {
                $q->whereIn('family_id', $familyIds)
                    ->orWhereIn('origin_family_id', $familyIds);
            })
            ->get(['id', 'gender', 'family_role', 'birth_date']);

        foreach ($candidates as $candidate) {
            $hasActiveCard = DB::table('mock_identity_cards')
                ->where('person_id', $candidate->id)
                ->where('status', 'active')
                ->exists();
            if (! $hasActiveCard) {
                continue;
            }
            $isParent = in_array($candidate->family_role, ['father', 'mother', 'head'], true);
            $isAdultSibling = ! empty($candidate->birth_date) && Carbon::parse($candidate->birth_date)->age >= 18;
            if ($isParent || $isAdultSibling) {
                return true;
            }
        }

        return false;
    }

    private function sharesFamily(object $applicant, object $rep): bool
    {
        $appFamilies = array_filter([
            $applicant->family_id ?? null,
            $applicant->origin_family_id ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $repFamilies = array_filter([
            $rep->family_id ?? null,
            $rep->origin_family_id ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        return $appFamilies !== [] && $repFamilies !== [] && array_intersect($appFamilies, $repFamilies) !== [];
    }

    private function available(): bool
    {
        return MockCivilSystems::enabled()
            && Schema::hasTable('mock_civil_persons')
            && Schema::hasTable('mock_identity_cards');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['representative_national_id' => $message]);
    }
}
