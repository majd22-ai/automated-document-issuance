<?php

namespace App\Services;

use App\Enums\ServiceRequestStatus;
use App\Models\CitizenAttachment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\IdentityCardForm;
use App\Models\LostCardCase;
use App\Models\MockNewspaperLossNotice;
use App\Models\User;
use App\Notifications\CitizenActivity;
use App\Services\Attachments\ValidateAttachmentFile;
use App\Services\Issuance\DocumentAudit;
use App\Services\Oversight\AuditTrail;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Registration\MockCivilSystems;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LostCardWorkflow
{
    public const SERVICE = 'identity-lost';

    public const CENTER = 'مركز الأحوال المدنية – صنعاء (تجريبي)';

    public const ISSUANCE_RULES = [
        'enabled' => true, 'source_reference' => 'سياسة بدل الفاقد للمحاكاة الأكاديمية',
        'expiry' => ['required' => false], 'number_prefix' => 'SIM-IDR', 'include_year' => true,
        'electronic_copy' => 'internal_html', 'citizen_download' => true,
        'delivery' => ['methods' => ['pickup'], 'centers' => [self::CENTER]],
        'completion_stage' => 'delivery',
    ];

    public const EDITABLE_FIELDS = [
        'given_name' => 'اسم الفرد', 'father_name' => 'اسم الأب', 'grandfather_name' => 'اسم الجد', 'family_name' => 'اللقب',
        'issuing_governorate' => 'محافظة الإصدار', 'issuing_center' => 'مركز الإصدار', 'previous_issued_on' => 'تاريخ الإصدار السابق',
    ];

    public const JOURNEY_DISPLAY_FIELDS = [
        'loss_reference' => 'رقم بلاغ الفقدان',
        'applicant_name' => 'الاسم الكامل',
        'national_id' => 'الرقم الوطني',
        'phone' => 'رقم الجوال',
        'birth_date' => 'تاريخ الميلاد',
        'birth_place' => 'مكان الميلاد',
        'lost_on' => 'تاريخ الفقدان',
        'loss_place' => 'مكان الفقدان',
        'loss_circumstances' => 'وصف ظروف الفقدان',
        'lost_card_number' => 'رقم البطاقة المفقودة',
    ];

    public static function applies(CitizenServiceRequest $request): bool
    {
        return $request->service_code === self::SERVICE && self::enabled();
    }

    public static function enabled(): bool
    {
        return app()->environment(['local', 'testing']);
    }

    public static function normalizeName(?string $value): string
    {
        return Str::squish((string) $value);
    }

    public static function normalizeDigits(?string $value): string
    {
        if ($value === null) {
            return '';
        }

        return strtr(trim($value), array_combine(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789')
        ));
    }

    public static function isQuadrupleName(?string $value): bool
    {
        $parts = preg_split('/\s+/u', self::normalizeName($value), -1, PREG_SPLIT_NO_EMPTY);

        return count($parts) >= 4;
    }

    public static function holderName(array $data): string
    {
        $fromParts = Str::squish(implode(' ', array_map(
            fn ($part) => (string) ($data[$part] ?? ''),
            ['given_name', 'father_name', 'grandfather_name', 'family_name']
        )));

        return $fromParts !== '' ? $fromParts : self::normalizeName($data['applicant_name'] ?? '');
    }

    public function service(): GovernmentService
    {
        return GovernmentService::where('code', self::SERVICE)->firstOrFail();
    }

    public function canOperate(User $user): bool
    {
        return self::enabled() && $user->is_active && ($user->role === 'admin'
            || $user->canReviewService(GovernmentService::where('code', self::SERVICE)->value('id'), 'can_review'));
    }

    public function cards(User $citizen): array
    {
        $cards = $citizen->documents()->where('document_type_code', 'identity')->where('status', 'active')
            ->get(['id', 'document_number'])->mapWithKeys(fn ($document) => ['document:'.$document->id => $document->document_number])->all();
        if ($citizen->mock_person_id && MockCivilSystems::enabled()) {
            $number = DB::table('mock_identity_cards')->where('person_id', $citizen->mock_person_id)
                ->where('status', 'active')->value('number');
            if ($number) {
                $cards['mock'] = $number;
            }
        }

        return $cards;
    }

    public function civilPersonFor(User $citizen): ?object
    {
        if (! MockCivilSystems::enabled()) {
            return null;
        }
        if ($citizen->mock_person_id) {
            return DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
        }
        if (filled($citizen->national_id)) {
            return DB::table('mock_civil_persons')->where('national_id', $citizen->national_id)->first();
        }

        return null;
    }

    public function previousCard(CitizenServiceRequest $request, User $citizen, bool $invalidate = false): ?CitizenDocument
    {
        $case = LostCardCase::where('application_id', $request->id)->where('user_id', $citizen->id)->lockForUpdate()->first();
        $isJourneyReplacement = (bool) $request->identityCardForm?->isLostReplacement()
            || ($case && $case->hasValidSimulationEvidence());

        if ($isJourneyReplacement) {
            if (! $case || ! $case->confirmedForReplacement()) {
                throw ValidationException::withMessages(['identity' => 'يلزم بلاغ فقدان مؤكد مرتبط بالطلب.']);
            }
            $query = $citizen->documents()->where('document_type_code', 'identity')->whereDoesntHave('successor');
            $old = $case->card_number
                ? (clone $query)->where('document_number', $case->card_number)->lockForUpdate()->first()
                : (clone $query)->latest('id')->lockForUpdate()->first();

            if ($old && $invalidate && $old->status === 'active') {
                $this->markDocumentLost($old, $citizen, $case);
            }
            if ($old && ! in_array($old->status, ['lost', 'expired'], true)) {
                throw ValidationException::withMessages(['document' => 'يجب أن تكون البطاقة السابقة بحالة مفقودة قبل إصدار البدل.']);
            }

            return $old;
        }

        $person = $case && $case->ready() ? DB::table('mock_civil_persons')->where('national_id', $case->national_id)
            ->when($citizen->mock_person_id, fn ($query) => $query->where('id', $citizen->mock_person_id))->first() : null;
        if (! $person || Str::squish($person->name) !== Str::squish($case->holder_name)
            || Str::squish($citizen->name) !== Str::squish($case->holder_name)
            || ($citizen->nationalIdentity() && $citizen->nationalIdentity() !== $case->national_id)) {
            throw ValidationException::withMessages(['identity' => 'يلزم بلاغ مرتبط ومطابقة هوية صاحب الطلب مع السجل المدني التجريبي.']);
        }
        $old = $citizen->documents()->where('document_type_code', 'identity')->where('document_number', $case->card_number)->lockForUpdate()->first();
        $mock = DB::table('mock_identity_cards')->where('person_id', $person->id)->where('number', $case->card_number)->lockForUpdate()->first();
        if ($invalidate && ! $old && $mock?->status === 'active') {
            $old = $citizen->documents()->create([
                'document_type' => 'بطاقة شخصية', 'document_type_code' => 'identity',
                'document_number' => $case->card_number, 'status' => 'active', 'issued_at' => $case->previous_issued_on,
            ]);
        }
        if (! $old || $old->successor()->exists() || ! in_array($old->status, $invalidate ? ['active', 'lost'] : ['lost'], true)) {
            throw ValidationException::withMessages(['document' => 'تعذر مطابقة البطاقة المفقودة أو سبق استبدالها.']);
        }
        if ($invalidate) {
            $this->markDocumentLost($old, $citizen, $case);
            if ($mock) {
                DB::table('mock_identity_cards')->where('id', $mock->id)->update(['status' => 'lost']);
            }
        }

        return $old;
    }

    public function report(User $citizen, array $data): LostCardCase
    {
        return DB::transaction(function () use ($citizen, $data) {
            $citizen = User::whereKey($citizen->id)->lockForUpdate()->firstOrFail();
            Gate::forUser($citizen)->authorize('create', CitizenServiceRequest::class);

            $reportToken = filled($data['report_token'] ?? null) ? (string) $data['report_token'] : null;
            if ($reportToken && ($byToken = LostCardCase::where('user_id', $citizen->id)->where('report_token', $reportToken)->first())) {
                return $byToken;
            }

            $holderName = self::normalizeName($data['holder_name'] ?? $citizen->name);
            if (! self::isQuadrupleName($holderName)) {
                throw ValidationException::withMessages(['holder_name' => 'أدخل الاسم الرباعي كاملاً (أربعة مقاطع على الأقل).']);
            }

            $nationalInput = self::normalizeDigits($data['national_id'] ?? null);
            $nationalId = filled($nationalInput) ? $nationalInput : null;

            $cardNumber = null;
            $issuedOn = null;
            if (filled($data['card'] ?? null)) {
                $cardNumber = $this->cards($citizen)[$data['card']] ?? null;
                if (! $cardNumber) {
                    throw ValidationException::withMessages(['card' => 'اختر بطاقة شخصية مرتبطة بحسابك.']);
                }
                if (! $nationalId) {
                    $nationalId = $citizen->nationalIdentity()
                        ?? ($citizen->mock_person_id ? DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->value('national_id') : null);
                }
                $issuedOn = str_starts_with($data['card'], 'document:')
                    ? $citizen->documents()->find(substr($data['card'], strlen('document:')))?->issued_at?->format('Y-m-d')
                    : null;
            } else {
                $doc = $citizen->documents()->where('document_type_code', 'identity')
                    ->whereIn('status', ['active', 'expired'])
                    ->whereDoesntHave('successor')
                    ->latest('id')
                    ->first();
                if ($doc) {
                    $cardNumber = $doc->document_number;
                    $issuedOn = $doc->issued_at?->format('Y-m-d');
                } elseif ($citizen->mock_person_id && MockCivilSystems::enabled()) {
                    $cardNumber = DB::table('mock_identity_cards')
                        ->where('person_id', $citizen->mock_person_id)
                        ->value('number');
                }
            }

            $activeKey = hash('sha256', $citizen->id.':'.($cardNumber ?: ($reportToken ?: Str::uuid())));
            $existingActive = $cardNumber
                ? LostCardCase::where('active_key', $activeKey)->whereNull('application_id')->first()
                : null;
            if ($existingActive) {
                return $existingActive;
            }

            $case = new LostCardCase;
            $case->forceFill([
                'reference' => 'LOSS-'.Str::ulid(),
                'user_id' => $citizen->id,
                'active_key' => $activeKey,
                'submission_token' => (string) Str::uuid(),
                'report_token' => $reportToken ?: (string) Str::uuid(),
                'holder_name' => $holderName,
                'national_id' => $nationalId,
                'card_number' => $cardNumber,
                'previous_issued_on' => $issuedOn,
                'lost_on' => $data['lost_on'],
                'loss_place' => trim((string) $data['loss_place']),
                'loss_circumstances' => filled($data['loss_circumstances'] ?? null) ? trim((string) $data['loss_circumstances']) : null,
            ])->save();

            $this->audit('reported', $case, $citizen);
            $serviceId = $this->service()->id;
            User::where('role', 'employee')->where('is_active', true)
                ->whereHas('reviewPermissions', fn ($query) => $query->where('government_service_id', $serviceId)->where('can_review', true))
                ->each(fn (User $staff) => $staff->notifyNow(new CitizenActivity('lost-card:reported:'.$case->id, [
                    'kind' => 'lost_card_report', 'lost_card_case_id' => $case->id,
                    'title' => 'بلاغ فقدان بطاقة شخصية جديد', 'body' => 'تم تسجيل بلاغ فقدان بطاقة برقم '.$case->reference.' بانتظار المتابعة.',
                ])));

            return $case;
        }, 3);
    }

    public function confirmPublicationAndInvalidate(LostCardCase $case, User $actor): IdentityCardForm
    {
        return DB::transaction(function () use ($case, $actor) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);

            $service = $this->service();
            abort_unless($service->is_active && $service->rules_approved, 404);

            if (! $case->citizen_confirmed_at) {
                $case->citizen_confirmed_at = now();
            }

            $this->invalidateLostCards($case, $citizen);

            if (! $case->police()->exists()) {
                $case->police()->forceCreate([
                    'reference' => 'POL-'.Str::ulid(),
                    'recorded_by' => $citizen->id,
                    'status' => 'valid',
                ]);
            }
            $police = $case->police()->first();
            if ($police && ! $case->notice()->exists()) {
                (new MockNewspaperLossNotice)->forceFill([
                    'mock_police_loss_report_id' => $police->id,
                    'reference' => 'NEWS-'.Str::ulid(),
                    'recorded_by' => $citizen->id,
                    'status' => 'pending',
                ])->save();
            }

            $form = $case->replacement_form_id
                ? IdentityCardForm::whereKey($case->replacement_form_id)->lockForUpdate()->first()
                : null;

            if (! $form) {
                $form = new IdentityCardForm;
                $form->forceFill([
                    'user_id' => $citizen->id,
                    'government_service_id' => $service->id,
                    'reference' => 'LOST-'.Str::ulid(),
                    'status' => 'draft',
                    'journey_version' => 1,
                    'current_step' => 1,
                    'version' => 1,
                    'data' => array_filter([
                        'applicant_name' => $case->holder_name,
                        'national_id' => $case->national_id,
                        'loss_reference' => $case->reference,
                        'lost_on' => $case->lost_on,
                        'loss_place' => $case->loss_place,
                        'loss_circumstances' => $case->loss_circumstances,
                        'lost_card_number' => $case->card_number,
                    ], fn ($value) => $value !== null && $value !== ''),
                ]);
                $form->save();
                $case->replacement_form_id = $form->id;
            }

            $case->save();
            $this->audit('publication_confirmed', $case, $citizen);

            return $form;
        }, 3);
    }

    private function invalidateLostCards(LostCardCase $case, User $citizen): void
    {
        $docsQuery = $citizen->documents()
            ->where('document_type_code', 'identity')
            ->where('status', 'active');
        if (filled($case->card_number)) {
            $docsQuery->where('document_number', $case->card_number);
        }
        $docs = $docsQuery->lockForUpdate()->get();
        foreach ($docs as $doc) {
            $this->markDocumentLost($doc, $citizen, $case);
            $case->card_number ??= $doc->document_number;
            $case->previous_issued_on ??= $doc->issued_at?->format('Y-m-d');
        }

        if ($citizen->mock_person_id && MockCivilSystems::enabled()) {
            $mockCards = DB::table('mock_identity_cards')
                ->where('person_id', $citizen->mock_person_id)
                ->when(filled($case->card_number), fn ($q) => $q->where('number', $case->card_number))
                ->lockForUpdate()
                ->get();
            foreach ($mockCards as $mockCard) {
                $case->card_number ??= $mockCard->number;
                if ($mockCard->status === 'active') {
                    DB::table('mock_identity_cards')->where('id', $mockCard->id)->update(['status' => 'lost']);
                }
            }
        }
    }

    private function markDocumentLost(CitizenDocument $doc, User $actor, LostCardCase $case): void
    {
        if ($doc->status === 'lost') {
            return;
        }
        $from = $doc->status;
        $doc->forceFill(['status' => 'lost', 'workflow_version' => $doc->workflow_version + 1])->save();
        app(DocumentAudit::class)->record(
            $doc,
            $actor,
            'marked_lost',
            from: $from,
            to: 'lost',
            details: ['lost_card_case_id' => $case->id, 'loss_reference' => $case->reference]
        );
    }

    public function sendVerificationOtp(LostCardCase $case, User $actor, string $fullName, string $phone, ?int $expectedVersion = null): string
    {
        $normalizedName = self::normalizeName($fullName);
        if (! self::isQuadrupleName($normalizedName)) {
            throw ValidationException::withMessages(['full_name' => 'أدخل الاسم الرباعي كاملاً (أربعة مقاطع على الأقل).']);
        }
        $normalizedPhone = MockPaymentGateway::normalizePhone($phone);
        if (! preg_match('/^7\d{8}$/', $normalizedPhone)) {
            throw ValidationException::withMessages(['phone' => 'أدخل رقم جوال يمني صحيحًا (9 أرقام تبدأ بـ 7).']);
        }

        $rateKey = 'lost-card-otp:'.$case->id.':'.$actor->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw ValidationException::withMessages(['phone' => 'تجاوزت الحد المسموح لطلب الرموز. انتظر دقيقة ثم أعد المحاولة.']);
        }

        return DB::transaction(function () use ($case, $actor, $normalizedName, $normalizedPhone, $rateKey) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);
            $form = IdentityCardForm::whereKey($case->replacement_form_id)->lockForUpdate()->firstOrFail();
            abort_unless($case->confirmedForReplacement(), 409, 'أكد بلاغ الفقدان أولاً.');
            abort_if($form->submitted_at && ! $form->correctionIsOpen(), 409, 'أُرسل الطلب؛ لا يمكن تعديل المسودة.');

            $person = $this->civilPersonFor($citizen);
            if (MockCivilSystems::enabled()) {
                if (! $person) {
                    throw ValidationException::withMessages(['full_name' => 'هذا الحساب غير مرتبط بقيد في السجل المدني التجريبي.']);
                }
                if (self::normalizeName($person->name) !== $normalizedName || self::normalizeName($citizen->name) !== $normalizedName) {
                    throw ValidationException::withMessages(['full_name' => 'الاسم الرباعي لا يطابق السجل المدني المرتبط بحسابك.']);
                }
            } elseif (self::normalizeName($citizen->name) !== $normalizedName) {
                throw ValidationException::withMessages(['full_name' => 'الاسم الرباعي لا يطابق بيانات المواطن المسجلة في الحساب.']);
            }

            $accountPhone = MockPaymentGateway::normalizePhone($citizen->phone);
            if ($accountPhone === '' || $accountPhone !== $normalizedPhone) {
                throw ValidationException::withMessages(['phone' => 'رقم الجوال لا يطابق رقم الجوال المسجل والمربوط بحساب المواطن.']);
            }

            RateLimiter::hit($rateKey, 60);
            $code = (string) random_int(100000, 999999);
            $case->forceFill([
                'otp_hash' => Hash::make($code),
                'otp_sent_at' => now(),
                'otp_expires_at' => now()->addMinutes(3),
                'otp_attempts' => 0,
                'otp_verified_phone' => '+967'.$normalizedPhone,
                'otp_verified_at' => null,
            ])->save();

            $form->forceFill([
                'data' => array_replace($form->data ?? [], [
                    'applicant_name' => $person?->name ?? $citizen->name,
                    'phone' => '+967'.$normalizedPhone,
                ]),
                'version' => $form->version + 1,
            ])->save();

            $this->audit('otp_sent', $case, $citizen);

            return $code;
        }, 3);
    }

    public function verifyOtp(LostCardCase $case, User $actor, string $otp, ?int $expectedVersion = null): IdentityCardForm
    {
        $otp = self::normalizeDigits($otp);

        return DB::transaction(function () use ($case, $actor, $otp) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);
            $form = IdentityCardForm::whereKey($case->replacement_form_id)->lockForUpdate()->firstOrFail();
            abort_unless($case->confirmedForReplacement(), 409, 'أكد بلاغ الفقدان أولاً.');
            abort_if($form->submitted_at && ! $form->correctionIsOpen(), 409, 'أُرسل الطلب؛ لا يمكن تعديل المسودة.');

            if ($case->otp_verified_at !== null && ! $case->otp_hash) {
                return $form;
            }

            if (! $case->otp_hash || ! $case->otp_expires_at || now()->gte($case->otp_expires_at)) {
                throw ValidationException::withMessages(['otp' => 'انتهت صلاحية رمز التحقق أو لم يُرسل بعد. أعد إرسال الرمز.']);
            }
            if ($case->otp_attempts >= 5) {
                throw ValidationException::withMessages(['otp' => 'تم استنفاد عدد المحاولات المسموح. أعد طلب رمز جديد.']);
            }
            $case->increment('otp_attempts');
            if (! Hash::check($otp, $case->otp_hash)) {
                throw ValidationException::withMessages(['otp' => 'رمز التحقق غير صحيح.']);
            }

            $person = $this->civilPersonFor($citizen);
            $nationalId = $person?->national_id ?? $citizen->nationalIdentity() ?? $case->national_id;
            $cardNumber = $case->card_number;
            if (! $cardNumber && $person && MockCivilSystems::enabled()) {
                $cardNumber = DB::table('mock_identity_cards')->where('person_id', $person->id)->value('number');
            }

            $case->forceFill([
                'otp_hash' => null,
                'otp_verified_at' => now(),
                'national_id' => $nationalId ?: $case->national_id,
                'card_number' => $cardNumber,
            ])->save();

            $merged = array_filter([
                'applicant_name' => $person?->name ?? $citizen->name,
                'national_id' => $nationalId,
                'birth_date' => $person?->birth_date ?? data_get($form->data, 'birth_date'),
                'birth_place' => $person?->birth_place ?? data_get($form->data, 'birth_place'),
                'gender' => $person?->gender ?? data_get($form->data, 'gender'),
                'nationality' => $person?->nationality ?? 'اليمنية',
                'phone' => $case->otp_verified_phone ?? $citizen->phone,
                'loss_reference' => $case->reference,
                'lost_on' => $case->lost_on,
                'loss_place' => $case->loss_place,
                'loss_circumstances' => $case->loss_circumstances,
                'lost_card_number' => $cardNumber,
            ], fn ($v) => $v !== null && $v !== '');

            $form->forceFill([
                'data' => array_replace($form->data ?? [], $merged),
                'current_step' => max($form->current_step, 2),
                'status' => 'awaiting_data',
                'version' => $form->version + 1,
            ])->save();

            $this->audit('otp_verified', $case, $citizen);

            return $form;
        }, 3);
    }

    public function saveReplacementStep(LostCardCase $case, User $actor, int $step, string $action, int $expectedVersion, ?UploadedFile $photo): IdentityCardForm
    {
        $newPath = null;
        try {
            return DB::transaction(function () use ($case, $actor, $step, $action, $expectedVersion, $photo, &$newPath) {
                $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
                $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);
                $form = IdentityCardForm::whereKey($case->replacement_form_id)->lockForUpdate()->firstOrFail();
                abort_unless($case->confirmedForReplacement() && $case->otp_verified_at !== null, 409, 'أكمل التحقق عبر رسالة الجوال أولاً.');
                $correction = $form->correctionIsOpen();
                abort_if($form->submitted_at && ! $correction, 409, 'أُرسل الطلب؛ لا يمكن تعديل المسودة.');
                abort_unless($form->version === $expectedVersion, 409, 'تغيرت المسودة في نافذة أخرى. حدّث الصفحة.');
                abort_if($step > $form->current_step, 409, 'أكمل المرحلة السابقة أولاً.');

                if ($step === 3 && $photo) {
                    $this->storeReplacementPhoto($form, $photo, $newPath, $correction);
                }
                if ($step === 3 && $action === 'next' && ! $form->citizen_attachment_id) {
                    throw ValidationException::withMessages(['photo' => 'ارفع الصورة الشخصية المستوفية للشروط قبل المتابعة.']);
                }

                $nextStep = $action === 'next' ? min(4, $step + 1) : $step;
                $form->forceFill([
                    'current_step' => max($form->current_step, $nextStep),
                    'status' => 'awaiting_data',
                    'version' => $form->version + 1,
                ])->save();

                return $form;
            }, 3);
        } catch (\Throwable $error) {
            if ($newPath) {
                try {
                    Storage::disk('attachments')->delete($newPath);
                } catch (\Throwable) {
                }
            }
            throw $error;
        }
    }

    private function storeReplacementPhoto(IdentityCardForm $form, UploadedFile $file, ?string &$newPath, bool $correction): void
    {
        try {
            $metadata = app(ValidateAttachmentFile::class)->inspect($file, [
                'max_kb' => config('identity_card.photo.max_kb', 2048),
                'allowed_mime_types' => ['image/jpeg', 'image/png'],
            ]);
        } catch (ValidationException $error) {
            throw ValidationException::withMessages(['photo' => $error->errors()['file'] ?? ['تعذر التحقق من الصورة.']]);
        }
        Validator::make(
            ['photo' => $file],
            ['photo' => ['image', 'dimensions:min_width='.config('identity_card.photo.min_width', 600).',min_height='.config('identity_card.photo.min_height', 600)]],
            ['photo.dimensions' => 'أبعاد الصورة الشخصية يجب ألا تقل عن 600 × 600 بكسل.']
        )->validate();

        // Photo quality is reviewed manually by the employee (no automated PhotoQuality check for lost card replacement).

        $extension = $metadata['extension'];
        unset($metadata['extension']);
        $code = 'identity_photo';
        $requestId = $correction ? $form->citizen_service_request_id : null;
        $slot = CitizenAttachment::slot($form->user_id, $form->government_service_id, $requestId, $code);
        $attachment = $form->photo ?? CitizenAttachment::where('slot_key', $slot)->first() ?? new CitizenAttachment;
        abort_if($attachment->citizen_service_request_id && (! $correction || $attachment->citizen_service_request_id !== $requestId), 409);
        abort_if($attachment->exists && ($attachment->user_id !== $form->user_id || $attachment->government_service_id !== $form->government_service_id), 409);

        $oldPath = $attachment->storage_path;
        $newPath = 'citizen-files/'.Str::uuid().'.'.$extension;
        $stream = fopen($file->getRealPath(), 'rb');
        try {
            abort_unless(Storage::disk('attachments')->put($newPath, $stream, ['visibility' => 'private']), 503);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        $attachment->forceFill($metadata + [
            'user_id' => $form->user_id,
            'government_service_id' => $form->government_service_id,
            'citizen_service_request_id' => $requestId,
            'slot_key' => $slot,
            'document_code' => $code,
            'document_name' => 'الصورة الشخصية لطلب بدل الفاقد',
            'kind' => 'photo',
            'rules_version' => $form->service->rules_version,
            'storage_path' => $newPath,
            'version_token' => (string) Str::uuid(),
            'review_status' => 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'public_reason' => null,
            'expires_at' => null,
        ])->save();

        abort_unless($attachment->intact(), 503);
        $form->citizen_attachment_id = $attachment->id;
        if ($oldPath && $oldPath !== $newPath) {
            DB::afterCommit(function () use ($oldPath) {
                try {
                    Storage::disk('attachments')->delete($oldPath);
                } catch (\Throwable) {
                    Log::warning('lost_card_photo_cleanup_deferred');
                }
            });
        }
    }

    public function replacementFingerprint(User $actor, LostCardCase $case, IdentityCardForm $form): string
    {
        return hash('sha256', json_encode([
            'owner' => $actor->id,
            'case' => $case->id,
            'confirmed' => $case->citizen_confirmed_at?->timestamp,
            'otp_verified' => $case->otp_verified_at?->timestamp,
            'form' => $form->id,
            'version' => $form->version,
            'data' => $form->data,
            'photo' => $form->photo?->only(['id', 'version_token', 'sha256', 'review_status', 'rules_version']),
            'service' => $form->service->submissionFingerprint(),
            'citizen' => ServiceRequestSubmission::citizenFingerprint($actor),
        ], JSON_THROW_ON_ERROR));
    }

    public function submitReplacement(LostCardCase $case, User $actor, int $expectedVersion, ?array $review, ServiceRequestSubmission $submission): CitizenServiceRequest
    {
        return DB::transaction(function () use ($case, $actor, $expectedVersion, $review, $submission) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);
            $form = IdentityCardForm::whereKey($case->replacement_form_id)->lockForUpdate()->firstOrFail();

            if ($case->application_id && $form->submitted_at && ! $form->correctionIsOpen()) {
                return $case->application;
            }
            $correction = $form->correctionIsOpen();
            abort_unless($case->confirmedForReplacement() && $case->otp_verified_at !== null, 409, 'أكمل مراحل التحقق وبلاغ الفقدان أولاً.');
            if ($form->version !== $expectedVersion) {
                throw ValidationException::withMessages(['version' => 'تغيرت البيانات منذ فتح المراجعة. حدّث الصفحة ثم أعد التقديم.']);
            }
            if (! $review || ($review['expires_at'] ?? 0) < now()->timestamp
                || ! isset($review['fingerprint'])
                || ! hash_equals($review['fingerprint'], $this->replacementFingerprint($citizen, $case, $form))) {
                throw ValidationException::withMessages(['review_token' => 'تغيرت البيانات أو الصورة أو انتهت صلاحية المراجعة. أعد مراجعة الملخص ثم قدّم الطلب.']);
            }

            $photo = $form->photo;
            if (! $photo || ! $photo->intact() || in_array($photo->review_status, ['rejected', 'replacement_required'], true)) {
                throw ValidationException::withMessages(['photo' => 'الصورة الشخصية مفقودة أو مطلوب استبدالها؛ عد إلى مرحلة الصورة وأرفقها.']);
            }

            if ($correction) {
                $application = CitizenServiceRequest::whereKey($form->citizen_service_request_id)->lockForUpdate()->firstOrFail();
                abort_unless($application->status === 'requires_correction' && ! $application->issuedDocument()->exists(), 409);
                $form->forceFill([
                    'status' => 'pending_photo_review',
                    'correction_opened_at' => null,
                    'declared_at' => now(),
                    'resubmitted_at' => now(),
                    'current_step' => 4,
                    'version' => $form->version + 1,
                ])->save();
                $responses = $application->deficiencies()->where('status', '!=', 'resolved')->get()
                    ->mapWithKeys(fn ($row) => [$row->id => 'تم استكمال صورة ومراجعة طلب بدل الفاقد.'])->all();
                $application->transitionTo(ServiceRequestStatus::Submitted, $citizen, null, ['responses' => $responses]);
                $this->audit('replacement_resubmitted', $case, $citizen);

                return $application;
            }

            $service = $this->service();
            $payloadData = Arr::only($form->data ?? [], [
                'applicant_name', 'national_id', 'phone', 'birth_date', 'birth_place',
                'loss_reference', 'lost_on', 'loss_place', 'loss_circumstances', 'lost_card_number',
            ]);
            if ($case->police) {
                $payloadData['police_reference'] = $case->police->reference;
            }
            if ($case->notice) {
                $payloadData['notice_reference'] = $case->notice->reference;
                if ($case->notice->published_on) {
                    $payloadData['notice_published_on'] = $case->notice->published_on;
                }
                if ($case->notice->issue_number) {
                    $payloadData['notice_issue'] = $case->notice->issue_number;
                }
                if ($case->notice->page_number) {
                    $payloadData['notice_page'] = $case->notice->page_number;
                }
            }

            $preview = $submission->preview($citizen, $service, ['data' => $payloadData], identityLostIntake: true);
            $application = $submission->submit($citizen, $service, $case->submission_token, $preview, $form);
            $case->forceFill(['application_id' => $application->id])->save();
            $form->forceFill([
                'citizen_service_request_id' => $application->id,
                'status' => 'pending_photo_review',
                'declared_at' => now(),
                'submitted_at' => now(),
                'current_step' => 4,
                'version' => $form->version + 1,
            ])->save();
            $this->audit('replacement_submitted', $case, $citizen);

            return $application;
        }, 3);
    }

    public function recordPolice(LostCardCase $case, User $actor): void
    {
        DB::transaction(function () use ($case, $actor) {
            $case = $this->lockedCase($case, $actor);
            if ($case->police()->exists()) {
                return;
            }
            $case->police()->forceCreate(['reference' => 'POL-'.Str::ulid(), 'recorded_by' => $actor->id, 'status' => 'valid']);
            $this->audit('police_recorded', $case, $actor);
        }, 3);
    }

    public function requestNotice(LostCardCase $case, User $actor): void
    {
        DB::transaction(function () use ($case, $actor) {
            $case = $this->lockedCase($case, $actor);
            $police = $case->police;
            abort_unless($police?->status === 'valid', 409);
            if ($case->notice()->exists()) {
                return;
            }
            (new MockNewspaperLossNotice)->forceFill([
                'mock_police_loss_report_id' => $police->id, 'reference' => 'NEWS-'.Str::ulid(),
                'recorded_by' => $actor->id, 'status' => 'pending',
            ])->save();
            $this->audit('notice_requested', $case, $actor);
        }, 3);
    }

    public function publish(LostCardCase $case, User $actor, array $data): void
    {
        DB::transaction(function () use ($case, $actor, $data) {
            $case = $this->lockedCase($case, $actor);
            $notice = $case->notice;
            abort_unless($case->police?->status === 'valid' && $notice, 409);
            if ($notice->status === 'published') {
                return;
            }
            abort_unless($notice->status === 'pending', 409);
            if ($data['published_on'] < $case->lost_on) {
                throw ValidationException::withMessages(['published_on' => 'لا يمكن أن يسبق تاريخ النشر تاريخ الفقد.']);
            }
            $notice->forceFill($data + ['status' => 'published', 'published_by' => $actor->id])->save();
            $this->audit('notice_published', $case, $actor);
            $this->invalidateLostCards($case, $case->citizen);
            $case->save();
            $case->citizen->notifyNow(new CitizenActivity('lost-card:ready:'.$case->id, [
                'kind' => 'lost_card_ready', 'lost_card_case_id' => $case->id,
                'title' => 'توثيق النشر في صحيفة الثورة',
                'body' => 'تم توثيق نشر إعلان فقدان بطاقتك في صحيفة الثورة (رقم العدد '.$notice->issue_number.' — صفحة '.$notice->page_number.').',
            ]));
            $this->audit('citizen_notified', $case, $actor);
        }, 3);
    }

    /** Legacy direct replacement submit kept only for direct API compatibility when not using the staged wizard. */
    public function submit(LostCardCase $case, User $actor, array $data, ServiceRequestSubmission $submission): CitizenServiceRequest
    {
        return DB::transaction(function () use ($case, $actor, $data, $submission) {
            $citizen = User::whereKey($actor->id)->lockForUpdate()->firstOrFail();
            $case = LostCardCase::where('user_id', $citizen->id)->lockForUpdate()->findOrFail($case->id);
            if ($case->application_id) {
                return $case->application;
            }
            abort_unless($case->ready(), 409);
            if (Str::squish($data['signature']) !== Str::squish($case->holder_name)) {
                throw ValidationException::withMessages(['signature' => 'اكتب اسم صاحب الطلب كما هو مسجل في بيانات الحساب.']);
            }
            if (self::holderName($data) !== Str::squish($case->holder_name)) {
                throw ValidationException::withMessages(['given_name' => 'رتّب أجزاء الاسم بحيث تطابق الاسم الكامل في بيانات الحساب.']);
            }
            if ($case->previous_issued_on && $data['previous_issued_on'] !== $case->previous_issued_on) {
                throw ValidationException::withMessages(['previous_issued_on' => 'تاريخ إصدار البطاقة يجب أن يطابق السجل.']);
            }
            $service = $this->service();
            $payload = ['data' => $data + [
                'national_id' => $case->national_id, 'lost_card_number' => $case->card_number,
                'loss_reference' => $case->reference, 'police_reference' => $case->police->reference,
                'notice_reference' => $case->notice->reference, 'notice_published_on' => $case->notice->published_on,
                'notice_issue' => $case->notice->issue_number, 'notice_page' => $case->notice->page_number,
            ]];
            $preview = $submission->preview($citizen, $service, $payload);
            $application = $submission->submit($citizen, $service, $case->submission_token, $preview);
            $case->forceFill(['application_id' => $application->id])->save();
            $this->audit('replacement_submitted', $case, $citizen);

            return $application;
        }, 3);
    }

    private function lockedCase(LostCardCase $case, User $actor): LostCardCase
    {
        abort_unless($this->canOperate($actor->fresh()), 403);

        return LostCardCase::lockForUpdate()->findOrFail($case->id);
    }

    private function audit(string $event, LostCardCase $case, User $actor): void
    {
        app(AuditTrail::class)->record('lost_card.'.$event, 'lost_card_case', $case->id, $actor);
    }
}
