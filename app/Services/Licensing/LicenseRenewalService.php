<?php

namespace App\Services\Licensing;

use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\DrivingLicense;
use App\Models\GovernmentService;
use App\Models\LicenseRenewalSetting;
use App\Models\MedicalExam;
use App\Models\MockWalletAccount;
use App\Models\MockWalletTransaction;
use App\Models\PracticalExam;
use App\Models\RequestCharge;
use App\Models\TheoryExam;
use App\Models\TrafficViolation;
use App\Models\User;
use App\Models\VerificationCode;
use App\Services\DocumentRenewal;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Oversight\AuditTrail;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\MockWalletAccountService;
use App\Services\Registration\MockPortraits;
use App\Services\Requirements\PriorDocumentRequirements;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LicenseRenewalService
{
    public const SERVICE_CODE = 'license-renewal';

    public const MAX_VIOLATION_OTP_ATTEMPTS = 5;

    public function __construct(
        private CivilLookup $civil,
        private MockPortraits $portraits,
        private MockWalletAccountService $wallets,
        private CitizenUpdates $updates,
        private AuditTrail $audit,
        private CodeService $codes,
        private PriorDocumentRequirements $priorRequirements
    ) {}

    public function service(): GovernmentService
    {
        return GovernmentService::where('code', self::SERVICE_CODE)->firstOrFail();
    }

    /**
     * استرجاع بيانات المواطن وصورته الشخصية من السجل المدني التجريبي تلقائيًا
     */
    public function holderProfile(User $citizen): array
    {
        $person = null;
        if (Schema::hasTable('mock_civil_persons')) {
            if ($citizen->mock_person_id) {
                $person = DB::table('mock_civil_persons')->where('id', $citizen->mock_person_id)->first();
            } elseif (filled($citizen->national_id)) {
                $person = DB::table('mock_civil_persons')->where('national_id', $citizen->national_id)->first();
            }
        }

        $profile = $person ? $this->civil->profile($person, $citizen) : [
            'name_ar' => $citizen->name,
            'national_id' => $citizen->nationalIdentity(),
            'birth_date' => $citizen->birth_date?->format('Y-m-d'),
            'nationality' => $citizen->nationality ?? 'اليمنية',
            'phone' => $citizen->phone,
            'email' => $citizen->email,
            'address' => $citizen->national_address,
        ];

        $hasPortrait = $person && $this->portraits->viewableImage($person) !== null;

        return [
            'profile' => $profile,
            'person' => $person,
            'has_portrait' => $hasPortrait,
        ];
    }

    /**
     * استرجاع الرخص الحالية والسابقة للمواطن مع حالتها وأهليتها للتجديد
     */
    public function citizenLicenses(User $citizen): Collection
    {
        $service = $this->service();
        $docs = $citizen->documents()
            ->where('document_type_code', 'driving_license')
            ->with(['successor', 'application'])
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();

        return $docs->map(function (CitizenDocument $doc) use ($citizen, $service) {
            $class = DocumentRenewal::licenseClass($doc) ?? 'خصوصي';
            $hasSuccessor = $doc->successor !== null;
            [$check, $eligibleDoc] = $this->priorRequirements->evaluate($citizen, $service, $doc);
            $isRenewable = ! $hasSuccessor && $eligibleDoc !== null && in_array($doc->status, ['active', 'expired'], true);

            $daysLeft = $doc->expires_at ? (int) today()->diffInDays($doc->expires_at, false) : null;
            $statusLabel = match (true) {
                $doc->status === 'superseded' || $hasSuccessor => 'مستبدلة برخصة مجددة',
                $doc->status === 'revoked' || $doc->status === 'cancelled' => 'ملغاة',
                $doc->expires_at && $doc->expires_at->lt(today()) => 'منتهية الصلاحية',
                $daysLeft !== null && $daysLeft <= 90 => 'سارية (قريبة الانتهاء)',
                $doc->status === 'active' => 'سارية',
                default => $doc->status,
            };

            return [
                'document' => $doc,
                'id' => $doc->id,
                'license_number' => $doc->document_number,
                'license_class' => $class,
                'issued_at' => $doc->issued_at?->format('Y-m-d'),
                'expires_at' => $doc->expires_at?->format('Y-m-d'),
                'days_left' => $daysLeft,
                'status' => $doc->status,
                'status_label' => $statusLabel,
                'is_renewable' => $isRenewable,
                'ineligible_reason' => $isRenewable ? null : ($hasSuccessor ? 'تم تجديد هذه الرخصة مسبقًا.' : $check->message),
            ];
        });
    }

    /**
     * التحقق من المخالفات المرورية للمواطن
     */
    public function violationsSummary(User $citizen): array
    {
        $all = Schema::hasTable('traffic_violations')
            ? TrafficViolation::with('vehicle')->where('user_id', $citizen->id)->latest('id')->get()
            : collect();

        $unpaid = $all->filter(fn (TrafficViolation $v) => $v->status !== 'paid')->values();
        $paid = $all->filter(fn (TrafficViolation $v) => $v->status === 'paid')->values();
        $unpaidTotal = $unpaid->reduce(fn (string $carry, TrafficViolation $v) => bcadd($carry, number_format((float) $v->amount, 2, '.', ''), 2), '0.00');

        return [
            'all' => $all,
            'unpaid' => $unpaid,
            'paid' => $paid,
            'has_unpaid' => $unpaid->isNotEmpty(),
            'unpaid_count' => $unpaid->count(),
            'unpaid_total' => $unpaidTotal,
        ];
    }

    /**
     * طلب رمز OTP تجريبي لسداد مخالفة مرورية عبر جيب أو جوالي
     */
    public function requestViolationOtp(User $citizen, TrafficViolation $violation, string $walletType): array
    {
        abort_unless($citizen->is_active && $citizen->role === 'citizen' && $violation->user_id === $citizen->id, 403);
        $walletType = strtolower($walletType);
        if (! in_array($walletType, [MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI], true)) {
            throw ValidationException::withMessages(['wallet_type' => 'نوع المحفظة غير مدعوم.']);
        }

        return DB::transaction(function () use ($citizen, $violation, $walletType) {
            $locked = TrafficViolation::whereKey($violation->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $citizen->id) {
                abort(403);
            }
            if ($locked->status === 'paid') {
                throw ValidationException::withMessages(['violation' => 'تم سداد هذه المخالفة مسبقًا.']);
            }

            $account = $this->wallets->ensureForCitizen($citizen, $walletType);
            if (! $account->isActive()) {
                throw ValidationException::withMessages(['wallet' => 'حساب المحفظة التجريبية غير نشط ('.$account->statusLabel().').']);
            }
            if (! $account->hasSufficientBalance((string) $locked->amount)) {
                throw ValidationException::withMessages([
                    'balance' => "رصيد المحفظة غير كافٍ لسداد المخالفة. المتاح: {$account->balance} {$account->currency}، المطلوب: {$locked->amount} {$locked->currency}.",
                ]);
            }

            $otp = (string) random_int(100000, 999999);
            $expiresAt = now()->addMinutes(10);

            $locked->forceFill([
                'wallet_type' => $walletType,
                'mock_wallet_account_id' => $account->id,
                'payment_otp_hash' => Hash::make($otp),
                'payment_otp_code' => $otp,
                'payment_otp_expires_at' => $expiresAt,
                'payment_otp_attempts' => 0,
            ])->save();

            return [
                'violation_id' => $locked->id,
                'violation_number' => $locked->violation_number,
                'wallet_type' => $walletType,
                'otp_code' => $otp,
                'amount' => $locked->amount,
                'currency' => $locked->currency,
                'wallet_balance' => $account->balance,
                'expires_at' => $expiresAt->toIso8601String(),
            ];
        }, 3);
    }

    /**
     * تأكيد سداد المخالفة المرورية برمز OTP مع خصم ذري من المحفظة وإصدار إيصال
     */
    public function confirmViolationPayment(User $citizen, TrafficViolation $violation, string $otpCode): TrafficViolation
    {
        abort_unless($citizen->is_active && $citizen->role === 'citizen' && $violation->user_id === $citizen->id, 403);
        $otpCode = trim($otpCode);

        return DB::transaction(function () use ($citizen, $violation, $otpCode) {
            $locked = TrafficViolation::whereKey($violation->id)->lockForUpdate()->firstOrFail();
            if ($locked->user_id !== $citizen->id) {
                abort(403);
            }
            if ($locked->status === 'paid') {
                throw ValidationException::withMessages(['violation' => 'تم سداد هذه المخالفة مسبقًا ولا يمكن خصمها مرتين.']);
            }
            if (! $locked->payment_otp_hash || ! $locked->payment_otp_expires_at || $locked->payment_otp_expires_at->isPast()) {
                throw ValidationException::withMessages(['otp' => 'انتهت صلاحية رمز التحقق (OTP) أو لم يُطلب بعد.']);
            }
            if ($locked->payment_otp_attempts >= self::MAX_VIOLATION_OTP_ATTEMPTS) {
                throw ValidationException::withMessages(['otp' => 'تم استنفاد عدد محاولات إدخال رمز OTP. اطلب رمزًا جديدًا.']);
            }

            if (! Hash::check($otpCode, $locked->payment_otp_hash)) {
                $locked->increment('payment_otp_attempts');
                throw ValidationException::withMessages(['otp' => 'رمز التحقق (OTP) غير صحيح.']);
            }

            $account = MockWalletAccount::whereKey($locked->mock_wallet_account_id)->lockForUpdate()->first();
            if (! $account || $account->user_id !== $citizen->id) {
                abort(403, 'لا يمكن الخصم من محفظة لا تخص صاحب الحساب.');
            }
            if (! $account->isActive()) {
                throw ValidationException::withMessages(['wallet' => 'حساب المحفظة التجريبية غير نشط ('.$account->statusLabel().').']);
            }

            $amount = number_format((float) $locked->amount, 2, '.', '');
            if (bccomp((string) $account->balance, $amount, 2) < 0) {
                throw ValidationException::withMessages([
                    'balance' => "رصيد المحفظة غير كافٍ. الرصيد المتاح: {$account->balance} {$account->currency}، والمطلوب: {$amount} {$locked->currency}.",
                ]);
            }

            $before = number_format((float) $account->balance, 2, '.', '');
            $after = bcsub($before, $amount, 2);
            $account->forceFill(['balance' => $after])->save();

            $prefix = strtoupper(($locked->wallet_type ?? 'jaib') === 'jaib' ? 'TRV-JB' : 'TRV-JW');
            $receiptRef = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(6));
            $token = bin2hex(random_bytes(32));

            MockWalletTransaction::create([
                'mock_wallet_account_id' => $account->id,
                'type' => MockWalletTransaction::TYPE_DEBIT,
                'amount' => $amount,
                'balance_before' => $before,
                'balance_after' => $after,
                'currency' => $account->currency,
                'reference' => 'VDEB-'.date('Ymd').'-'.strtoupper(Str::random(8)),
                'description' => 'سداد مخالفة مرورية رقم '.$locked->violation_number,
                'actor_id' => $citizen->id,
                'created_at' => now(),
            ]);

            $locked->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
                'receipt_reference' => $receiptRef,
                'payment_otp_hash' => null,
                'payment_otp_code' => null,
                'payment_otp_expires_at' => null,
                'verification_token' => $token,
                'verification_token_hash' => hash('sha256', $token),
            ])->save();

            $this->audit->record(
                'traffic_violation.paid_via_wallet',
                TrafficViolation::class,
                $locked->id,
                $citizen,
                changes: [
                    'violation_number' => $locked->violation_number,
                    'amount' => $amount,
                    'wallet_type' => $locked->wallet_type,
                    'receipt_reference' => $receiptRef,
                    'balance_after' => $after,
                ]
            );

            $walletLabel = $locked->wallet_type === 'jawali' ? 'محفظة جوالي' : 'محفظة جيب';
            $this->updates->notify(
                $citizen,
                'violation:paid:'.$locked->id,
                'violation_paid',
                'تم سداد المخالفة المرورية بنجاح',
                "تم سداد المخالفة رقم {$locked->violation_number} بمبلغ {$amount} {$locked->currency} عبر {$walletLabel} (مرجع الإيصال: {$receiptRef})."
            );

            return $locked->fresh();
        }, 3);
    }

    /**
     * التحقق الإلكتروني التلقائي من الفحص الطبي (من نظام المراكز الطبية المرتبطة)
     */
    public function medicalStatus(User $citizen): array
    {
        $ttlDays = (int) config('licensing.types.medical.ttl_days', 90);
        $cutoff = today()->subDays($ttlDays);
        $nationalId = $citizen->nationalIdentity();

        $exam = null;
        if (Schema::hasTable('medical_exams') && filled($nationalId)) {
            $exam = MedicalExam::with('institution')
                ->where('national_id', $nationalId)
                ->where('status', 'approved')
                ->where('outcome', 'fit')
                ->whereDate('examined_at', '>=', $cutoff)
                ->latest('examined_at')
                ->latest('id')
                ->first();
        }

        if ($exam) {
            return [
                'verified' => true,
                'exam' => $exam,
                'institution_name' => $exam->institution?->name ?? 'مركز فحص طبي معتمد (محاكاة)',
                'examined_at' => $exam->examined_at?->format('Y-m-d'),
                'valid_until' => $exam->examined_at?->copy()->addDays($ttlDays)->format('Y-m-d'),
                'message' => 'تم التحقق إلكترونيًا من وجود فحص طبي معتمد ولائق وساري الصلاحية.',
            ];
        }

        return [
            'verified' => false,
            'exam' => null,
            'institution_name' => null,
            'examined_at' => null,
            'valid_until' => null,
            'message' => 'لا يوجد فحص طبي إلكتروني معتمد وساري (خلال آخر '.$ttlDays.' يومًا). أجرِ الفحص في بوابة المراكز الطبية أو أدخل كود الفحص الطبي (MED-XXXXXX).',
        ];
    }

    /**
     * التحقق من كود الفحص الطبي الإلكتروني MED-XXXXXX
     */
    public function verifyMedicalCode(User $citizen, string $inputCode): MedicalExam
    {
        $nationalId = $citizen->nationalIdentity();
        if (! filled($nationalId)) {
            throw ValidationException::withMessages(['medical_code' => 'حسابك غير مرتبط برقم وطني للتحقق من الفحص الطبي.']);
        }

        $type = $this->codes->typeOf($inputCode);
        if ($type !== 'medical') {
            throw ValidationException::withMessages(['medical_code' => 'صيغة كود الفحص الطبي غير صحيحة (يجب أن يبدأ بـ MED-).']);
        }

        $code = VerificationCode::where('code_hash', $this->codes->hash($inputCode))->first();
        if (! $code || $code->exam_type !== 'medical' || $code->national_id !== $nationalId) {
            throw ValidationException::withMessages(['medical_code' => 'كود الفحص الطبي غير صحيح أو لا يطابق هويتك.']);
        }
        if ($code->status === 'revoked' || $code->isExpired()) {
            throw ValidationException::withMessages(['medical_code' => 'كود الفحص الطبي منتهي الصلاحية أو ملغى.']);
        }

        $exam = MedicalExam::whereKey($code->exam_id)->first();
        if (! $exam || $exam->status !== 'approved' || $exam->outcome !== 'fit') {
            throw ValidationException::withMessages(['medical_code' => 'نتيجة الفحص الطبي المرتبطة بالكود غير لائقة أو غير معتمدة.']);
        }

        return $exam;
    }

    /**
     * مدد التجديد والرسوم الفعالة من لوحة الإدارة
     */
    public function durationOptions(): Collection
    {
        if (Schema::hasTable('license_renewal_settings')) {
            $rows = LicenseRenewalSetting::activeOptions();
            if ($rows->isNotEmpty()) {
                return $rows;
            }
        }

        $service = $this->service();
        $fallback = new LicenseRenewalSetting([
            'years' => 5,
            'label' => '5 سنوات (الافتراضي)',
            'fee' => $service->fee ?? '9500.00',
            'currency' => $service->currency ?? 'ريال يمني',
            'is_active' => true,
            'requires_theory_test' => false,
            'requires_practical_test' => false,
        ]);

        return collect([$fallback]);
    }

    /**
     * البحث عن طلب تجديد قائم (غير منتهٍ) لمنع تكرار الطلبات
     */
    public function activeRenewalRequest(User $citizen, ?int $previousDocumentId = null): ?CitizenServiceRequest
    {
        $terminal = $this->service()->terminalStatuses();
        $query = $citizen->serviceRequests()
            ->where('service_code', self::SERVICE_CODE)
            ->whereNotIn('status', $terminal)
            ->with(['charge.payment', 'charge.mockWalletPayments', 'charge.postalCollection'])
            ->latest('id');

        if ($previousDocumentId !== null) {
            return $query->get()->first(fn (CitizenServiceRequest $r) => (int) data_get($r->request_data, 'previous_document_id') === $previousDocumentId);
        }

        return $query->first();
    }

    /**
     * إنشاء/تجهيز طلب تجديد الرخصة واحتساب الرسوم تلقائيًا وتوليد الفاتورة للدفع عبر جيب/جوالي
     */
    public function createOrPrepareRenewal(User $citizen, int $documentId, int $years): CitizenServiceRequest
    {
        abort_unless($citizen->is_active && $citizen->role === 'citizen', 403);

        return DB::transaction(function () use ($citizen, $documentId, $years) {
            User::whereKey($citizen->id)->lockForUpdate()->firstOrFail();
            $service = $this->service();
            abort_unless($service->is_active && $service->rules_approved, 422, 'خدمة تجديد رخصة القيادة غير مفعلة حاليًا.');

            // 1. التحقق من ملكية الرخصة وأهليتها للتجديد
            $document = $citizen->documents()
                ->where('document_type_code', 'driving_license')
                ->whereKey($documentId)
                ->lockForUpdate()
                ->first();

            if (! $document || $document->successor()->exists()) {
                throw ValidationException::withMessages(['previous_document_id' => 'اختر رخصة قيادة صالحة للتجديد تخص حسابك ولم يسبق تجديدها.']);
            }
            [$priorCheck, $candidate] = $this->priorRequirements->evaluate($citizen, $service, $document);
            if (! $candidate) {
                throw ValidationException::withMessages(['previous_document_id' => $priorCheck->message]);
            }

            // 2. التحقق من خلو السجل من المخالفات المرورية غير المسددة
            $violations = $this->violationsSummary($citizen);
            if ($violations['has_unpaid']) {
                throw ValidationException::withMessages([
                    'violations' => "توجد ({$violations['unpaid_count']}) مخالفات مرورية غير مسددة بإجمالي {$violations['unpaid_total']} ريال يمني. يجب سدادها قبل متابعة التجديد.",
                ]);
            }

            // 3. التحقق الإلكتروني من الفحص الطبي
            $medical = $this->medicalStatus($citizen);
            if (! $medical['verified'] || ! $medical['exam']) {
                throw ValidationException::withMessages(['medical' => $medical['message']]);
            }

            // 4. التحقق من مدة التجديد واحتساب الرسوم تلقائيًا من قاعدة البيانات
            $setting = LicenseRenewalSetting::where('years', $years)->where('is_active', true)->first();
            if (! $setting) {
                throw ValidationException::withMessages(['renewal_years' => 'مدة التجديد المختارة غير متاحة في إعدادات الخدمة.']);
            }

            // 5. التحقق من اشتراط الاختبار النظري/العملي فقط إذا نصت قواعد الخدمة على ذلك
            $this->assertOptionalTestsIfRequired($citizen, $service, $setting);

            // 6. منع تكرار طلبات التجديد النشطة لنفس المواطن/الرخصة
            $existing = $this->activeRenewalRequest($citizen);
            if ($existing) {
                if ((int) data_get($existing->request_data, 'previous_document_id') === $document->id) {
                    $existingCharge = $existing->charge()->lockForUpdate()->first();
                    if ($existingCharge && $existingCharge->status === 'paid') {
                        return $existing->fresh(['charge', 'service']);
                    }
                    // منع تعديل الطلب إذا كان قيد المعالجة أو معتمداً بالفعل
                    if (in_array($existing->status, ['under_review', 'accepted', 'approved', 'processing'], true)) {
                        throw ValidationException::withMessages(['request' => 'لديك طلب تجديد قائم قيد المعالجة رقم '.$existing->reference.'.']);
                    }

                    return $existing->fresh(['charge', 'service']);
                }

                throw ValidationException::withMessages(['request' => 'لديك طلب تجديد رخصة قيادة نشط بالفعل برقم '.$existing->reference.'.']);
            }

            $licenseClass = DocumentRenewal::licenseClass($document) ?? 'خصوصي';
            $fee = number_format((float) $setting->fee, 2, '.', '');
            $currency = $setting->currency ?: 'ريال يمني';

            $reference = 'LRN-'.date('Y').'-'.strtoupper(Str::random(8));
            $activeKey = 'license-renewal:'.$citizen->id.':'.$document->id;

            $request = (new CitizenServiceRequest)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'service_code' => $service->code,
                'service_name' => $service->name,
                'service_fee' => $fee,
                'service_currency' => $currency,
                'service_rules_version' => $service->rules_version,
                'service_snapshot' => $service->attributesToArray(),
                'reference' => $reference,
                'active_request_key' => $activeKey,
                'status' => 'submitted',
                'submitted_at' => now(),
                'request_data' => [
                    'full_name' => $citizen->name,
                    'national_id' => $citizen->nationalIdentity() ?? '',
                    'current_license_number' => $document->document_number,
                    'current_expiry' => $document->expires_at?->format('Y-m-d') ?? today()->format('Y-m-d'),
                    'medical_check_reference' => 'MED-EXAM-'.$medical['exam']->id,
                    'previous_document_id' => $document->id,
                    'license_number' => $document->document_number,
                    'license_class' => $licenseClass,
                    'renewal_years' => $setting->years,
                    'renewal_label' => $setting->label,
                    'calculated_fee' => $fee,
                    'medical_exam_id' => $medical['exam']->id,
                    'medical_verified_at' => now()->toIso8601String(),
                    'violations_cleared_at' => now()->toIso8601String(),
                    'absher_renewal' => true,
                    'phone' => $citizen->phone ?? '770000000',
                    'applicant_name' => $citizen->name,
                ],
            ]);
            $request->save();

            do {
                $invoice = (string) random_int(10000000, 99999999);
            } while (RequestCharge::where('invoice_number', $invoice)->exists());

            (new RequestCharge)->forceFill([
                'user_id' => $citizen->id,
                'government_service_id' => $service->id,
                'citizen_service_request_id' => $request->id,
                'amount' => $fee,
                'currency' => $currency,
                'status' => 'due',
                'invoice_number' => $invoice,
                'source_reference' => 'إعدادات تجديد الرخصة: '.$setting->label,
            ])->save();

            $this->audit->record(
                'license_renewal.initiated',
                CitizenServiceRequest::class,
                $request->id,
                $citizen,
                changes: [
                    'previous_document_id' => $document->id,
                    'license_class' => $licenseClass,
                    'renewal_years' => $setting->years,
                    'fee' => $fee,
                ]
            );

            $this->updates->notify(
                $citizen,
                'license-renewal:created:'.$request->id,
                'request_submitted',
                'تم إنشاء طلب تجديد رخصة القيادة',
                "تم إنشاء طلب تجديد الرخصة رقم {$request->reference} لمدة {$setting->years} سنوات برسوم {$fee} {$currency}. أتمّ سداد الرسوم لإرسال الطلب للاعتماد.",
                $request->id
            );

            return $request->fresh(['charge', 'service']);
        }, 3);
    }

    /**
     * تأكيد الطلب وإرساله للاعتماد بعد التحقق من سداد الرسوم والمخالفات والفحص الطبي
     */
    public function confirmAndSendForApproval(User $citizen, CitizenServiceRequest $application): CitizenServiceRequest
    {
        abort_unless($citizen->is_active && $citizen->role === 'citizen' && $application->user_id === $citizen->id, 403);

        return DB::transaction(function () use ($citizen, $application) {
            $request = CitizenServiceRequest::whereKey($application->id)->lockForUpdate()->firstOrFail();
            abort_unless($request->service_code === self::SERVICE_CODE && $request->user_id === $citizen->id, 403);

            // إعادة التحقق من المخالفات والفحص الطبي والسداد قبل التأكيد النهائي
            $this->assertPreApprovalChecks($request);

            $data = $request->request_data ?? [];
            if (! empty($data['confirmed_for_approval_at'])) {
                return $request;
            }

            $data['confirmed_for_approval_at'] = now()->toIso8601String();
            $request->forceFill(['request_data' => $data])->save();

            $this->audit->record(
                'license_renewal.confirmed_for_approval',
                CitizenServiceRequest::class,
                $request->id,
                $citizen,
                changes: ['reference' => $request->reference]
            );

            $this->updates->notify(
                $citizen,
                'license-renewal:confirmed:'.$request->id,
                'request_submitted',
                'تم تأكيد وإرسال طلب تجديد الرخصة للاعتماد',
                "تم تأكيد طلب تجديد رخصة القيادة رقم {$request->reference} وسداد الرسوم بنجاح، وأُحيل للمراجعة والاعتماد وإصدار الرخصة المجددة.",
                $request->id
            );

            return $request->fresh(['charge', 'service']);
        }, 3);
    }

    /**
     * إعادة التحقق الصارم قبل الاعتماد أو الإصدار (مخالفات + فحص طبي + سداد)
     */
    public function assertReadyForIssuance(CitizenServiceRequest $request): void
    {
        if ($request->service_code !== self::SERVICE_CODE) {
            return;
        }

        $owner = $request->citizen;
        if (! $owner) {
            throw ValidationException::withMessages(['citizen' => 'تعذر العثور على صاحب الطلب.']);
        }

        // 1. إعادة التحقق من عدم وجود مخالفات مرورية غير مسددة لحظة الإصدار
        $violations = $this->violationsSummary($owner);
        if ($violations['has_unpaid']) {
            throw ValidationException::withMessages([
                'violations' => "لا يمكن إصدار الرخصة المجددة لوجود ({$violations['unpaid_count']}) مخالفة مرورية غير مسددة على المواطن.",
            ]);
        }

        // 2. إعادة التحقق من الفحص الطبي الإلكتروني في رحلة التجديد المحدثة
        if (data_get($request->request_data, 'absher_renewal')) {
            $medical = $this->medicalStatus($owner);
            if (! $medical['verified']) {
                throw ValidationException::withMessages([
                    'medical' => 'لا يمكن إصدار الرخصة المجددة: الفحص الطبي الإلكتروني غير سارٍ أو غير معتمد.',
                ]);
            }
        }

        // 3. إعادة التحقق من السداد المؤكد
        $charge = $request->charge()->lockForUpdate()->first();
        if (! $charge || $charge->status !== 'paid') {
            throw ValidationException::withMessages([
                'payment' => 'لا يمكن إصدار الرخصة المجددة قبل تأكيد سداد رسوم التجديد.',
            ]);
        }
    }

    private function assertPreApprovalChecks(CitizenServiceRequest $request): void
    {
        $owner = $request->citizen;
        $violations = $this->violationsSummary($owner);
        if ($violations['has_unpaid']) {
            throw ValidationException::withMessages(['violations' => 'توجد مخالفات مرورية غير مسددة؛ سددها أولاً.']);
        }

        $medical = $this->medicalStatus($owner);
        if (! $medical['verified']) {
            throw ValidationException::withMessages(['medical' => $medical['message']]);
        }

        $charge = $request->charge()->lockForUpdate()->first();
        $walletPaid = $charge && $charge->mockWalletPayments()->where('status', MockPaymentGateway::STATUS_SUCCESS)->exists();
        $settled = $charge && $charge->status === 'paid' && ($walletPaid || $charge->payment()->exists() || $charge->postalCollection()->exists());
        if (! $settled) {
            throw ValidationException::withMessages(['payment' => 'يجب سداد رسوم التجديد قبل تأكيد الطلب وإرساله للاعتماد.']);
        }
    }

    private function assertOptionalTestsIfRequired(User $citizen, GovernmentService $service, LicenseRenewalSetting $setting): void
    {
        $rulesRequireTests = (bool) data_get($service->workflow_rules, 'tests.required', false);
        $needTheory = $setting->requires_theory_test || $rulesRequireTests;
        $needPractical = $setting->requires_practical_test || $rulesRequireTests;

        if (! $needTheory && ! $needPractical) {
            return;
        }

        $nationalId = $citizen->nationalIdentity();
        if ($needTheory && (! filled($nationalId) || ! TheoryExam::where('national_id', $nationalId)->where('status', 'approved')->where('passed', true)->exists())) {
            throw ValidationException::withMessages(['tests' => 'تشترط قواعد هذه المدة اجتياز الاختبار النظري المعتمد.']);
        }
        if ($needPractical && (! filled($nationalId) || ! PracticalExam::where('national_id', $nationalId)->where('status', 'approved')->where('passed', true)->exists())) {
            throw ValidationException::withMessages(['tests' => 'تشترط قواعد هذه المدة اجتياز الاختبار العملي المعتمد.']);
        }
    }
}
