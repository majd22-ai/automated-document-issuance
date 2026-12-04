<?php

namespace App\Services\Passport;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceAssessment;
use App\Models\GovernmentService;
use App\Models\PassportApplication;
use App\Models\User;
use App\Services\Registration\MockCivilSystems;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PassportCivilLookupService
{
    public function normalize(string $value): string
    {
        $clean = preg_replace('/[\x{064B}-\x{065F}ـ]/u', '', trim($value));
        $clean = preg_replace('/\s+/u', ' ', $clean);

        return strtr($clean, [
            'أ' => 'ا',
            'إ' => 'ا',
            'آ' => 'ا',
            'ٱ' => 'ا',
            'ى' => 'ي',
            'ة' => 'ه',
        ]);
    }

    public function lookupAdult(User $citizen, string $nationalId): array
    {
        $nationalId = trim($nationalId);
        $accountNationalId = $citizen->nationalIdentity();
        if (! $citizen->mock_person_id && (! $accountNationalId || $accountNationalId !== $nationalId)) {
            throw ValidationException::withMessages(['national_id' => 'يلزم أن يطابق الرقم الوطني حساب المواطن.']);
        }

        if ($citizen->mock_person_id) {
            $accountPerson = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
            if (! $accountPerson || $accountPerson->national_id !== $nationalId) {
                throw ValidationException::withMessages([
                    'national_id' => 'الرقم الوطني المُدخل لا يطابق السجل المدني المرتبط بحسابك. في طلب البالغ (لنفسي) يجب التقديم برقم بطاقتك الشخصية.',
                ]);
            }
        } elseif ($accountNationalId && $accountNationalId !== $nationalId) {
            throw ValidationException::withMessages([
                'national_id' => 'الرقم الوطني المُدخل لا يطابق الرقم الوطني المسجل في حسابك.',
            ]);
        }

        $person = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $person) {
            throw ValidationException::withMessages([
                'national_id' => 'لم يتم العثور على سجل مطابق لهذا الرقم الوطني في السجل المدني المحاكى.',
            ]);
        }
        if ($person->birth_date > today()->subYears(18)->toDateString()) {
            throw ValidationException::withMessages(['national_id' => 'يُقدّم طلب القاصر عبر ولي الأمر.']);
        }

        $card = DB::table('mock_identity_cards')
            ->where('person_id', $person->id)
            ->orderByDesc('id')
            ->first();

        if (! $card || $card->status !== 'active') {
            throw ValidationException::withMessages([
                'national_id' => 'البطاقة الشخصية غير موجودة أو غير سارية في السجل المدني المحاكى. يرجى مراجعة خدمة تصحيح/تجديد الهوية.',
            ]);
        }

        $priorPassport = $this->findPriorActivePassport($person->id, $citizen->id);
        $blocked = $this->isBlockedInAssessments($citizen->id);

        return [
            'civil_record_id' => $person->id,
            'snapshot' => $this->buildSnapshot($person, $card),
            'prior_passport' => $priorPassport,
            'blocked' => $blocked,
            'source' => 'السجل المدني المحاكى (mock_civil_persons)',
        ];
    }

    public function lookupGuardian(User $citizen, string $nationalId): array
    {
        $nationalId = trim($nationalId);
        $accountNationalId = $citizen->nationalIdentity();
        if (! $citizen->mock_person_id && (! $accountNationalId || $accountNationalId !== $nationalId)) {
            throw ValidationException::withMessages(['guardian_national_id' => 'يلزم أن يطابق الرقم الوطني حساب ولي الأمر.']);
        }

        if ($citizen->mock_person_id) {
            $accountPerson = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
            if (! $accountPerson || $accountPerson->national_id !== $nationalId) {
                throw ValidationException::withMessages([
                    'guardian_national_id' => 'يجب أن يطابق الرقم الوطني لولي الأمر حسابك المسجل في المنصة.',
                ]);
            }
        } elseif ($accountNationalId && $accountNationalId !== $nationalId) {
            throw ValidationException::withMessages([
                'guardian_national_id' => 'يجب أن يطابق الرقم الوطني لولي الأمر الرقم المسجل في حسابك.',
            ]);
        }

        $person = DB::table('mock_civil_persons')->where('national_id', $nationalId)->first();
        if (! $person) {
            throw ValidationException::withMessages([
                'guardian_national_id' => 'لم يتم العثور على بيانات ولي الأمر في السجل المدني المحاكى.',
            ]);
        }

        $card = DB::table('mock_identity_cards')->where('person_id', $person->id)->orderByDesc('id')->first();
        if (! $card || $card->status !== 'active') {
            throw ValidationException::withMessages([
                'guardian_national_id' => 'بطاقة ولي الأمر غير سارية في السجل المدني المحاكى.',
            ]);
        }

        return [
            'civil_record_id' => $person->id,
            'snapshot' => $this->buildSnapshot($person, $card),
        ];
    }

    public function lookupMinor(User $citizen, array $guardianSnapshot, array $input): array
    {
        $minorNationalId = trim((string) ($input['minor_national_id'] ?? ''));
        $birthRecordNumber = trim((string) ($input['minor_birth_record_number'] ?? ''));
        $minorName = trim((string) ($input['minor_name'] ?? ''));
        $minorBirthDate = trim((string) ($input['minor_birth_date'] ?? ''));
        $minorBirthPlace = trim((string) ($input['minor_birth_place'] ?? ''));

        $person = null;
        $card = null;
        $birthRecord = null;

        if ($minorNationalId !== '') {
            $person = DB::table('mock_civil_persons')->where('national_id', $minorNationalId)->first();
            if (! $person) {
                throw ValidationException::withMessages([
                    'minor_national_id' => 'لم يتم العثور على القاصر برقم البطاقة الشخصية المُدخل في السجل المدني المحاكى.',
                ]);
            }
            $card = DB::table('mock_identity_cards')->where('person_id', $person->id)->orderByDesc('id')->first();
            $birthRecord = DB::table('mock_birth_records')->where('person_id', $person->id)->first();
        } else {
            if ($birthRecordNumber !== '') {
                $birthRecord = DB::table('mock_birth_records')->where('number', $birthRecordNumber)->first();
                if ($birthRecord) {
                    $person = DB::table('mock_civil_persons')->where('id', $birthRecord->person_id)->first();
                }
            }

            if (! $person && $minorName !== '' && $minorBirthDate !== '') {
                $candidates = DB::table('mock_civil_persons')
                    ->where('birth_date', $minorBirthDate)
                    ->when($minorBirthPlace !== '', fn ($q) => $q->where('birth_place', $minorBirthPlace))
                    ->get();

                $normTarget = $this->normalize($minorName);
                $person = $candidates->first(fn ($c) => $this->normalize($c->name) === $normTarget);
                if ($person) {
                    $birthRecord = DB::table('mock_birth_records')->where('person_id', $person->id)->first();
                }
            }

            if (! $person) {
                throw ValidationException::withMessages([
                    'minor_birth_record_number' => 'تعذر التحقق من هوية القاصر في السجل المدني المحاكى أو قيد الميلاد. تأكد من صحة رقم قيد الميلاد والبيانات الأساسية.',
                ]);
            }

            $card = DB::table('mock_identity_cards')->where('person_id', $person->id)->orderByDesc('id')->first();
            if (! $birthRecord) {
                throw ValidationException::withMessages(['minor_birth_record_number' => 'يلزم وجود قيد ميلاد للقاصر الذي لا يُبحث عنه برقمه الوطني.']);
            }
        }

        if (($birthRecordNumber !== '' && $birthRecord?->number !== $birthRecordNumber)
            || ($minorBirthDate !== '' && $person->birth_date !== $minorBirthDate)
            || ($minorBirthPlace !== '' && $this->normalize($person->birth_place) !== $this->normalize($minorBirthPlace))
            || ($minorName !== '' && $this->normalize($person->name) !== $this->normalize($minorName))) {
            throw ValidationException::withMessages(['minor_birth_record_number' => 'بيانات القاصر المدخلة لا تطابق القيد التجريبي.']);
        }

        if ((int) $person->id === (int) $guardianSnapshot['id']) {
            throw ValidationException::withMessages([
                'minor_national_id' => 'لا يمكن تقديم طلب قاصر لنفس سجل ولي الأمر. استخدم خيار "إصدار جواز لنفسي".',
            ]);
        }

        if (! $person->birth_date || Carbon::parse($person->birth_date)->isFuture() || Carbon::parse($person->birth_date)->diffInYears(today()) >= 18) {
            throw ValidationException::withMessages([
                'minor_birth_date' => 'صاحب السجل بالغ (18 عاماً فأكثر)؛ مسار القاصر مخصص لمن هم دون سن 18 عاماً فقط.',
            ]);
        }

        $familyLinked = $this->isFamilyLinked((int) $guardianSnapshot['id'], $person);
        $priorPassport = $this->findPriorActivePassport($person->id, null);

        $snapshot = $this->buildSnapshot($person, $card);
        $snapshot['birth_record_number'] = $birthRecord?->number;
        $snapshot['family_verified_in_registry'] = $familyLinked;

        return [
            'civil_record_id' => $person->id,
            'has_national_id' => (bool) ($person->national_id && $card),
            'birth_record_number' => $birthRecord?->number,
            'family_verified_in_registry' => $familyLinked,
            'requires_guardianship_proof' => ! $familyLinked,
            'snapshot' => $snapshot,
            'prior_passport' => $priorPassport,
            'source' => 'السجل المدني المحاكى وسجل المواليد (mock_civil_persons / mock_birth_records)',
        ];
    }

    public function verifyForEmployee(PassportApplication $app): array
    {
        $holderPerson = $app->passport_holder_civil_record_id
            ? DB::table('mock_civil_persons')->where('id', $app->passport_holder_civil_record_id)->first()
            : null;

        $card = $holderPerson
            ? DB::table('mock_identity_cards')->where('person_id', $holderPerson->id)->orderByDesc('id')->first()
            : null;

        $birthRecord = $holderPerson
            ? DB::table('mock_birth_records')->where('person_id', $holderPerson->id)->first()
            : null;

        $duplicateOpen = PassportApplication::where('id', '!=', $app->id)
            ->where('passport_holder_civil_record_id', $app->passport_holder_civil_record_id)
            ->whereNotNull('active_holder_key')
            ->exists();

        $priorPassport = $holderPerson
            ? $this->findPriorActivePassport($holderPerson->id, $app->passport_holder_type === 'self' ? $app->applicant_user_id : null)
            : null;

        $holderAccountId = $app->isMinor() ? User::where('mock_person_id', $app->passport_holder_civil_record_id)->value('id') : $app->applicant_user_id;
        $blocked = $holderAccountId ? $this->isBlockedInAssessments($holderAccountId) : null;

        return [
            'civil_record_exists' => (bool) $holderPerson,
            'civil_record_complete' => (bool) ($holderPerson?->complete ?? false),
            'card_exists' => (bool) $card,
            'card_status' => $card?->status ?? ($app->isMinor() ? 'غير مطلوب للقاصر' : 'غير متوفرة'),
            'card_valid' => $card ? $card->status === 'active' : ($app->isMinor() && (bool) $birthRecord),
            'birth_record_number' => $birthRecord?->number,
            'has_duplicate_open_request' => $duplicateOpen,
            'has_prior_active_passport' => (bool) $priorPassport,
            'prior_passport_detail' => $priorPassport,
            'travel_restriction' => $blocked,
        ];
    }

    private function buildSnapshot(object $person, ?object $card): array
    {
        $gender = $person->gender ?? (in_array($person->family_role, ['mother', 'daughter'], true) ? 'أنثى' : 'ذكر');
        $nationality = $person->nationality ?? 'يمني';

        return [
            'id' => $person->id,
            'name' => $person->name,
            'national_id' => $person->national_id,
            'gender' => $gender,
            'birth_date' => $person->birth_date,
            'birth_place' => $person->birth_place,
            'nationality' => $nationality,
            'father_name' => $person->father_name,
            'mother_name' => $person->mother_name,
            'family_id' => $person->family_id,
            'origin_family_id' => $person->origin_family_id,
            'family_role' => $person->family_role,
            'phone' => $person->phone,
            'card_number' => $card?->number,
            'card_status' => $card?->status ?? 'غير متوفرة',
            'card_status_label' => match ($card?->status) {
                'active' => 'سارية',
                'expired' => 'منتهية',
                'cancelled' => 'ملغاة',
                'lost' => 'مفقودة',
                default => 'غير صادرة',
            },
            'complete' => (bool) $person->complete,
        ];
    }

    private function isFamilyLinked(int $guardianPersonId, object $minor): bool
    {
        $guardian = DB::table('mock_civil_persons')->where('id', $guardianPersonId)->first();
        if (! $guardian) {
            return false;
        }

        if ($minor->family_id && $guardian->family_id && (int) $minor->family_id === (int) $guardian->family_id
            && in_array($guardian->family_role, ['father', 'mother'], true)) {
            return true;
        }

        if ($minor->family_id && DB::table('mock_civil_families')->where('id', $minor->family_id)->where('mother_person_id', $guardianPersonId)->exists()) {
            return true;
        }

        return false;
    }

    private function findPriorActivePassport(int $personId, ?int $userId): ?array
    {
        $mockDoc = DB::table('mock_civil_documents')
            ->where('person_id', $personId)
            ->whereIn('document_type', ['جواز سفر', 'passport'])
            ->where('status', 'active')
            ->first();

        if ($mockDoc) {
            return [
                'source' => 'السجل المدني المحاكى',
                'number' => $mockDoc->document_number,
                'status' => $mockDoc->status,
            ];
        }

        $issuedId = PassportApplication::where('passport_holder_civil_record_id', $personId)
            ->whereHas('documentRecord')->with('documentRecord')->latest('id')->first()?->documentRecord?->citizen_document_id;
        if ($issuedId || $userId) {
            $platformDoc = CitizenDocument::where('document_type_code', 'passport')->where('status', 'active')
                ->where(fn ($query) => $query->whereKey($issuedId)->when($userId, fn ($query) => $query
                    ->orWhere(fn ($query) => $query->where('user_id', $userId)
                        ->whereDoesntHave('application.passportApplication'))))
                ->where(fn ($query) => $query->whereNull('expires_at')->orWhereDate('expires_at', '>=', today()))
                ->first();
            if ($platformDoc) {
                return [
                    'source' => 'الوثائق المصدرة في المنصة',
                    'number' => $platformDoc->document_number,
                    'status' => $platformDoc->status,
                ];
            }
        }

        return null;
    }

    private function isBlockedInAssessments(int $userId): ?string
    {
        $service = GovernmentService::where('code', 'passport-first-issue')->first();
        if (! $service) {
            return null;
        }

        $assessment = CitizenServiceAssessment::where('government_service_id', $service->id)
            ->where('user_id', $userId)
            ->where('is_blocked', true)
            ->latest('id')
            ->first();

        return $assessment ? ($assessment->public_block_reason ?: 'يوجد منع/قيد مسجل في تقييم الخدمة.') : null;
    }
}
