<?php

namespace App\Services\Payment;

use App\Enums\PassportApplicationStatus;
use App\Models\AppointmentSlot;
use App\Models\CitizenAppointment;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\MockWalletAccount;
use App\Models\MockWalletPayment;
use App\Models\PassportFeeSetting;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\LostCardWorkflow;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Operations\AppointmentBookings;
use App\Services\Operations\RequestCharges;
use App\Services\Operations\RequestPrerequisites;
use App\Services\Oversight\AuditTrail;
use App\Services\Passport\PassportWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MockPaymentGateway
{
    public const STATUS_SUCCESS = 'SUCCESS';

    public const STATUS_FAILED = 'FAILED';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_EXPIRED = 'EXPIRED';

    public const STATUS_ALREADY_USED = 'ALREADY_USED';

    public const STATUS_CANCELLED = 'CANCELLED';

    public const STATUS_REFUNDED = 'REFUNDED';

    public const MAX_OTP_ATTEMPTS = 5;

    public function __construct(
        private RequestCharges $charges,
        private CitizenUpdates $updates,
        private MockWalletAccountService $accounts
    ) {}

    public static function normalizePhone(?string $phone): string
    {
        if (! $phone) {
            return '';
        }
        $digits = preg_replace('/\D+/', '', $phone);
        $digits = preg_replace('/^(?:00967|967)/', '', $digits);

        return ltrim($digits, '0');
    }

    /**
     * التحقق من وجود سداد ناجح عبر أي قناة (محفظة، يدوي، بريدي)
     */
    public function isChargeSettled(RequestCharge $charge): bool
    {
        if ($charge->status === 'paid') {
            return true;
        }

        if ($charge->payment()->exists() || $charge->postalCollection()->exists()) {
            return true;
        }

        return MockWalletPayment::where('request_charge_id', $charge->id)
            ->where('status', self::STATUS_SUCCESS)
            ->exists();
    }

    /**
     * احتساب أو جلب الالتزام المالي الرسمي للطلب من قاعدة البيانات حصراً (لا يقبل أي مبلغ من العميل)
     */
    public function resolveServerCharge(CitizenServiceRequest $request): ?RequestCharge
    {
        $charge = $this->charges->ensure($request);
        if (! $charge) {
            $charge = RequestCharge::where('citizen_service_request_id', $request->id)->first();
        }

        if ($charge) {
            return $charge;
        }

        $fee = $request->service_fee;
        $currency = $request->service_currency;

        if ($fee === null && $request->service_code === 'passport-first-issue') {
            $passportFee = PassportFeeSetting::activeFee();
            if ($passportFee) {
                $fee = (string) $passportFee->amount;
                $currency = $passportFee->currency;
            }
        }

        if ($fee === null && $request->service) {
            $fee = $request->service->fee !== null ? (string) $request->service->fee : null;
            $currency = $currency ?: $request->service->currency;
        }

        $formatted = RequestCharges::money($fee);
        if ($formatted === null || bccomp($formatted, '0.00', 2) <= 0) {
            return null;
        }

        try {
            $charge = (new RequestCharge)->forceFill([
                'user_id' => $request->user_id,
                'government_service_id' => $request->government_service_id,
                'citizen_service_request_id' => $request->id,
                'amount' => $formatted,
                'currency' => $currency ?: 'ريال يمني',
                'status' => 'due',
                'invoice_number' => (string) random_int(10000000, 99999999),
            ]);
            $charge->save();

            return $charge;
        } catch (QueryException $e) {
            return RequestCharge::where('citizen_service_request_id', $request->id)->first();
        }
    }

    /**
     * إنشاء جلسة / كود OTP دفع تجريبي للمحفظة (بالمبلغ الرسمي من قاعدة البيانات حصراً)
     */
    public function generatePaymentCode(
        CitizenServiceRequest $request,
        User $user,
        string $walletType,
        ?string $phone = null,
        ?int $walletAccountId = null
    ): MockWalletPayment {
        abort_unless($user->is_active && $user->id === $request->user_id, 403);
        $this->assertWalletAvailable($request);

        $walletType = strtolower($walletType);
        if (! in_array($walletType, [MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI], true)) {
            throw ValidationException::withMessages(['wallet' => 'نوع المحفظة غير مدعوم.']);
        }

        if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        $charge = $this->resolveServerCharge($request);
        if (! $charge || bccomp((string) $charge->amount, '0.00', 2) <= 0) {
            throw ValidationException::withMessages(['charge' => 'لا توجد رسوم مستحقة لهذا الطلب.']);
        }

        if ($this->isChargeSettled($charge)) {
            throw ValidationException::withMessages(['charge' => 'تم سداد رسوم هذا الطلب مسبقاً.']);
        }

        // حلّ محفظة المواطن الخاصة مع منع الوصول إلى محافظ المواطنين الآخرين
        $registeredPhone = $this->resolveApplicantPhone($request, $user);
        $account = $this->accounts->resolveOwnedAccount($user, $walletType, $walletAccountId, $phone ?: $registeredPhone);

        if (! $account->isActive()) {
            throw ValidationException::withMessages([
                'wallet' => 'حساب المحفظة التجريبية غير نشط ('.$account->statusLabel().') ولا يمكن إنشاء رمز دفع له.',
            ]);
        }

        // توليد كود OTP تجريبي فريد مكون من 6 أرقام
        $paymentCode = (string) random_int(100000, 999999);
        $prefix = strtoupper($walletType === 'jaib' ? 'JB' : 'JW');
        $transactionReference = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(8));

        return DB::transaction(function () use (
            $request,
            $charge,
            $user,
            $account,
            $walletType,
            $paymentCode,
            $transactionReference,
            $phone,
            $registeredPhone
        ) {
            // قفل الفاتورة والتأكد من عدم سدادها أثناء الإنشاء
            $lockedCharge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();
            if ($this->isChargeSettled($lockedCharge)) {
                throw ValidationException::withMessages(['charge' => 'تم سداد رسوم هذا الطلب مسبقاً.']);
            }

            // إبطال أي أكواد معلقة سابقة لنفس الطلب
            MockWalletPayment::where('citizen_service_request_id', $request->id)
                ->where('status', self::STATUS_PENDING)
                ->update([
                    'status' => self::STATUS_EXPIRED,
                    'failure_reason' => 'تم إصدار رمز تحقق جديد بديل',
                ]);

            return MockWalletPayment::create([
                'citizen_service_request_id' => $request->id,
                'request_charge_id' => $lockedCharge->id,
                'user_id' => $user->id,
                'mock_wallet_account_id' => $account->id,
                'wallet_type' => $walletType,
                'transaction_reference' => $transactionReference,
                'payment_code' => $paymentCode,
                'otp_hash' => Hash::make($paymentCode),
                'otp_attempts' => 0,
                'phone_number' => $phone ?: $registeredPhone ?: $account->phone_number,
                'amount' => $lockedCharge->amount,
                'currency' => $lockedCharge->currency,
                'status' => self::STATUS_PENDING,
                'code_expires_at' => now()->addMinutes(15),
            ]);
        });
    }

    /**
     * التحقق من عملية الدفع، فحص الرصيد، وخصم الرسوم ذرياً عبر الخادم
     */
    public function verifyAndProcess(
        CitizenServiceRequest $request,
        string $walletType,
        string $inputCode,
        string $phone,
        ?string $idempotencyKey = null,
        ?User $actor = null
    ): array {
        $this->assertWalletAvailable($request);
        $walletType = strtolower($walletType);

        if (! in_array($walletType, [MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI], true)) {
            return [
                'status' => self::STATUS_FAILED,
                'message' => 'نوع المحفظة غير مدعوم.',
            ];
        }

        // حماية تكرار الطلب Idempotency (مقيّدة بالمستخدم والطلب لمنع تسرب بيانات مواطن آخر)
        if ($idempotencyKey) {
            $existing = MockWalletPayment::where('citizen_service_request_id', $request->id)
                ->where('user_id', $request->user_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                if ($existing->citizen_service_request_id !== $request->id || $existing->user_id !== $request->user_id) {
                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'مفتاح منع التكرار مرتبط بعملية أخرى.',
                    ];
                }

                return [
                    'status' => $existing->status,
                    'message' => $existing->status === self::STATUS_SUCCESS ? 'تمت معالجة العملية بنجاح سابقاً.' : ($existing->failure_reason ?: 'تمت معالجة الطلب مسبقاً.'),
                    'payment' => $existing,
                ];
            }
        }

        if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        $charge = $request->charge()->first();
        if (! $charge || $this->isChargeSettled($charge)) {
            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'هذا الطلب تم سداد رسومه مسبقاً ولا يمكن دفعها مجدداً.',
            ];
        }

        // 1. التحقق من مطابقة رقم الهاتف لرقم هاتف صاحب الطلب المسجل
        $registeredPhone = $this->resolveApplicantPhone($request, $actor);
        if ($registeredPhone) {
            $cleanInput = self::normalizePhone($phone);
            $cleanExpected = self::normalizePhone($registeredPhone);
            if ($cleanInput !== $cleanExpected) {
                return [
                    'status' => self::STATUS_FAILED,
                    'message' => "فشل التحقق: رقم هاتف المحفظة المُدخل ({$phone}) غير مطابق لرقم هاتف صاحب الطلب المسجل في المنصة ({$registeredPhone}).",
                ];
            }
        }

        // سيناريوهات الاختبار المباشرة بناءً على كود الدفع المُدخل
        $trimmedCode = trim($inputCode);
        if ($trimmedCode === '999999') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $trimmedCode, $phone, self::STATUS_FAILED, 'رصيد المحفظة غير كافٍ لإتمام العملية (محاكاة فشل).');

            return [
                'status' => self::STATUS_FAILED,
                'message' => 'فشلت عملية الدفع: رصيد المحفظة غير كافٍ أو تم رفض العملية من المحفظة.',
                'payment' => $payment,
            ];
        }

        if ($trimmedCode === '888888') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $trimmedCode, $phone, self::STATUS_EXPIRED, 'انتهت صلاحية كود الدفع.');

            return [
                'status' => self::STATUS_EXPIRED,
                'message' => 'انتهت صلاحية كود الدفع، يرجى طلب كود جديد.',
                'payment' => $payment,
            ];
        }

        if ($trimmedCode === '777777') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $trimmedCode, $phone, self::STATUS_ALREADY_USED, 'تم استخدام هذا الكود في عملية سابقة.');

            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'كود الدفع مستخدم مسبقاً، يرجى إنشاء كود جديد.',
                'payment' => $payment,
            ];
        }

        // تنفيذ التحقق والخصم ذرياً داخل معاملة قاعدة بيانات مع قفل الصفوف
        try {
            return DB::transaction(function () use ($request, $charge, $walletType, $trimmedCode, $phone, $idempotencyKey, $actor) {
                User::whereKey($request->user_id)->lockForUpdate()->firstOrFail();
                GovernmentService::whereKey($request->government_service_id)->lockForUpdate()->firstOrFail();
                $request = CitizenServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $charge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();

                // إعادة التحقق بعد القفل لمنع الدفع المكرر المتزامن عبر أي قناة
                if (! in_array($charge->status, ['due', 'refunded'], true) || $this->isChargeSettled($charge)) {
                    return [
                        'status' => self::STATUS_ALREADY_USED,
                        'message' => 'هذا الطلب تم سداد رسومه مسبقاً عبر إحدى قنوات السداد ولا يمكن دفعه مجدداً.',
                    ];
                }
                $payment = MockWalletPayment::where('citizen_service_request_id', $request->id)
                    ->where('wallet_type', $walletType)
                    ->where('status', self::STATUS_PENDING)
                    ->latest('id')
                    ->lockForUpdate()
                    ->first();

                if (! $payment) {
                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'لا يوجد رمز تحقق (OTP) نشط لهذا الطلب. يرجى طلب رمز تحقق أولاً.',
                    ];
                }

                // التحقق من انتهاء صلاحية الرمز
                if ($payment->code_expires_at && $payment->code_expires_at->isPast()) {
                    $payment->update([
                        'status' => self::STATUS_EXPIRED,
                        'failure_reason' => 'انتهت صلاحية رمز التحقق (OTP).',
                    ]);

                    return [
                        'status' => self::STATUS_EXPIRED,
                        'message' => 'انتهت صلاحية رمز التحقق، يرجى طلب رمز جديد.',
                        'payment' => $payment,
                    ];
                }

                // التحقق من عدد المحاولات
                if ($payment->otp_attempts >= self::MAX_OTP_ATTEMPTS) {
                    $payment->update([
                        'status' => self::STATUS_FAILED,
                        'failure_reason' => 'تم تجاوز الحد الأقصى لمحاولات إدخال رمز التحقق.',
                    ]);

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'تم استنفاد عدد المحاولات المسموح لإدخال رمز التحقق. اطلب رمزًا جديدًا.',
                        'payment' => $payment,
                    ];
                }

                // التحقق من مطابقة رمز OTP
                $otpMatches = $payment->otp_hash
                    ? Hash::check($trimmedCode, $payment->otp_hash)
                    : hash_equals((string) $payment->payment_code, $trimmedCode);

                if (! $otpMatches) {
                    $payment->increment('otp_attempts');

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'رمز التحقق غير صحيح، يرجى التأكد وإعادة المحاولة.',
                        'payment' => $payment->fresh(),
                    ];
                }

                // التحقق الصارم من مطابقة المبلغ والعملة للفاتورة الرسمية في قاعدة البيانات
                if (bccomp((string) $payment->amount, (string) $charge->amount, 2) !== 0 || $payment->currency !== $charge->currency) {
                    $payment->update([
                        'status' => self::STATUS_FAILED,
                        'failure_reason' => "عدم تطابق مبلغ العملية ({$payment->amount} {$payment->currency}) مع الرسوم الرسمية ({$charge->amount} {$charge->currency}).",
                    ]);

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'فشل التحقق: مبلغ العملية لا يطابق الرسوم الرسمية المسجلة للخدمة.',
                        'payment' => $payment,
                    ];
                }

                // التحقق من حالة المحفظة التجريبية وكفاية الرصيد وخصم الرسوم ذرياً
                $owner = $actor && $actor->id === $request->user_id ? $actor : $request->citizen;
                $account = $payment->mock_wallet_account_id
                    ? MockWalletAccount::whereKey($payment->mock_wallet_account_id)->lockForUpdate()->first()
                    : $this->accounts->ensureForCitizen($owner, $walletType, $phone);

                if (! $account || $account->user_id !== $request->user_id) {
                    $payment->update([
                        'status' => self::STATUS_FAILED,
                        'failure_reason' => 'حساب المحفظة غير مرتبط بصاحب الطلب.',
                    ]);

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'لا يمكن إتمام الدفع من محفظة غير مرتبطة بحسابك.',
                        'payment' => $payment,
                    ];
                }

                if (! $account->isActive()) {
                    $reason = 'حساب المحفظة التجريبية غير نشط ('.$account->statusLabel().').';
                    $payment->update([
                        'status' => self::STATUS_FAILED,
                        'failure_reason' => $reason,
                    ]);

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'فشلت عملية الدفع: '.$reason,
                        'payment' => $payment,
                    ];
                }

                if (! $account->hasSufficientBalance($charge->amount)) {
                    $reason = "رصيد المحفظة غير كافٍ. الرصيد المتاح: {$account->balance} {$account->currency}، والمطلوب: {$charge->amount} {$charge->currency}.";
                    $payment->update([
                        'status' => self::STATUS_FAILED,
                        'failure_reason' => $reason,
                    ]);

                    return [
                        'status' => self::STATUS_FAILED,
                        'message' => 'فشلت عملية الدفع: '.$reason,
                        'payment' => $payment,
                    ];
                }

                // التحقق من شروط الخدمة الخاصة قبل الخصم
                $passport = $request->service_code === 'passport-first-issue'
                    ? $request->passportApplication()->lockForUpdate()->first()
                    : null;
                if ($passport && $passport->statusEnum() !== PassportApplicationStatus::AwaitingPayment) {
                    throw ValidationException::withMessages(['charge' => 'تمت معالجة فاتورة الجواز مسبقًا.']);
                }

                // خصم الرصيد وتوثيق القيد في دفتر المحفظة
                $debitTx = $this->accounts->debitLocked(
                    $account,
                    (string) $charge->amount,
                    $payment,
                    $owner,
                    'سداد رسوم طلب رقم '.$request->reference.' — '.($request->service?->name ?? $request->service_code)
                );

                // توليد رمز تحقق فريد لإيصال الدفع (QR Verification Token)
                $verificationToken = bin2hex(random_bytes(32));
                $verificationHash = hash('sha256', $verificationToken);
                $paidAt = now();

                $payment->update([
                    'mock_wallet_account_id' => $account->id,
                    'active_success_charge_id' => $charge->id,
                    'status' => self::STATUS_SUCCESS,
                    'phone_number' => $phone,
                    'idempotency_key' => $idempotencyKey,
                    'verification_token' => $verificationToken,
                    'verification_token_hash' => $verificationHash,
                    'paid_at' => $paidAt,
                    'failure_reason' => null,
                    'gateway_response' => [
                        'verified' => true,
                        'gateway' => 'MockGateway',
                        'service_code' => $request->service_code,
                        'service_type' => $passport ? 'passport_issuance' : $request->service?->document_type,
                        'wallet' => $payment->wallet_type,
                        'account_number' => $account->account_number,
                        'ledger_reference' => $debitTx->reference,
                        'balance_after' => $debitTx->balance_after,
                        'reference' => $payment->transaction_reference,
                        'timestamp' => $paidAt->toIso8601String(),
                    ],
                ]);

                // تحديث حالة الفاتورة وإعادة تقييم متطلبات الطلب
                $charge->forceFill(['status' => 'paid'])->save();
                $request->forceFill(['requirements_result' => null, 'requirements_checked_at' => null])->save();

                app(AuditTrail::class)->record(
                    'mock_wallet.payment_succeeded',
                    MockWalletPayment::class,
                    $payment->id,
                    $owner,
                    changes: [
                        'request_id' => $request->id,
                        'charge_id' => $charge->id,
                        'wallet_type' => $payment->wallet_type,
                        'amount' => $payment->amount,
                        'reference' => $payment->transaction_reference,
                        'balance_after' => $debitTx->balance_after,
                    ]
                );

                return $this->finalizePostPaymentWorkflow($request, $payment, $passport, $debitTx->balance_after);
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'تم تسجيل سداد متزامن لهذه الفاتورة بالفعل؛ حدّث الصفحة للتحقق من الإيصال.',
            ];
        }
    }

    /**
     * إلغاء عملية دفع معلقة قبل تأكيدها
     */
    public function cancelPendingPayment(CitizenServiceRequest $request, User $actor, ?int $paymentId = null): MockWalletPayment
    {
        abort_unless($actor->is_active && ($actor->id === $request->user_id || $actor->role === 'admin'), 403);

        return DB::transaction(function () use ($request, $actor, $paymentId) {
            $query = MockWalletPayment::where('citizen_service_request_id', $request->id)
                ->where('status', self::STATUS_PENDING);

            if ($paymentId !== null) {
                $query->whereKey($paymentId);
            }

            $payment = $query->latest('id')->lockForUpdate()->first();
            if (! $payment) {
                throw ValidationException::withMessages(['payment' => 'لا توجد عملية دفع معلقة قابلة للإلغاء لهذا الطلب.']);
            }

            $payment->update([
                'status' => self::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'failure_reason' => 'تم إلغاء عملية الدفع قبل التأكيد.',
            ]);

            app(AuditTrail::class)->record(
                'mock_wallet.payment_cancelled',
                MockWalletPayment::class,
                $payment->id,
                $actor,
                changes: ['request_id' => $request->id, 'reference' => $payment->transaction_reference]
            );

            return $payment;
        });
    }

    /**
     * استرداد عملية دفع إلكتروني ناجحة وإعادة الرصيد للمحفظة التجريبية
     */
    public function refundPayment(MockWalletPayment $payment, User $actor, string $reason): MockWalletPayment
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'يرجى إدخال سبب الاسترداد.']);
        }

        return DB::transaction(function () use ($payment, $actor, $reason) {
            $payment = MockWalletPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $request = CitizenServiceRequest::whereKey($payment->citizen_service_request_id)->lockForUpdate()->firstOrFail();
            $charge = RequestCharge::whereKey($payment->request_charge_id)->lockForUpdate()->firstOrFail();

            $authorized = $actor->is_active && (
                $actor->role === 'admin'
                || ($actor->role === 'employee' && $actor->canReviewService($request->government_service_id, 'can_manage_finance'))
            );
            abort_unless($authorized, 403);

            if ($payment->status !== self::STATUS_SUCCESS) {
                throw ValidationException::withMessages(['payment' => 'يمكن استرداد العمليات الناجحة فقط.']);
            }

            if ($request->issuedDocument()->exists() || $request->status === 'completed') {
                throw ValidationException::withMessages(['payment' => 'لا يمكن استرداد الرسوم بعد إصدار الوثيقة أو اكتمال الطلب.']);
            }

            $refundReference = 'RF-'.date('Ymd').'-'.strtoupper(Str::random(8));
            $refundTx = null;

            if ($payment->mock_wallet_account_id && ($account = MockWalletAccount::whereKey($payment->mock_wallet_account_id)->lockForUpdate()->first())) {
                $refundTx = $this->accounts->refundLocked(
                    $account,
                    (string) $payment->amount,
                    $payment,
                    $actor,
                    'استرداد رسوم الطلب رقم '.$request->reference.' — '.$reason
                );
            }

            $payment->update([
                'status' => self::STATUS_REFUNDED,
                'active_success_charge_id' => null,
                'refunded_at' => now(),
                'refund_reference' => $refundReference,
                'refund_reason' => $reason,
                'refunded_by' => $actor->id,
                'gateway_response' => array_merge($payment->gateway_response ?? [], [
                    'refunded' => true,
                    'refund_reference' => $refundReference,
                    'refund_ledger_reference' => $refundTx?->reference,
                    'refund_reason' => $reason,
                    'refunded_at' => now()->toIso8601String(),
                ]),
            ]);

            $charge->forceFill(['status' => 'refunded'])->save();
            $request->forceFill(['requirements_result' => null, 'requirements_checked_at' => null])->save();

            app(AuditTrail::class)->record(
                'mock_wallet.payment_refunded',
                MockWalletPayment::class,
                $payment->id,
                $actor,
                changes: [
                    'request_id' => $request->id,
                    'charge_id' => $charge->id,
                    'amount' => $payment->amount,
                    'refund_reference' => $refundReference,
                    'reason' => $reason,
                ]
            );

            if ($request->citizen) {
                $this->updates->notify(
                    $request->citizen,
                    'payment:'.$payment->id.':refunded',
                    'payment_refunded',
                    'تم استرداد رسوم الدفع الإلكتروني التجريبي',
                    "تم استرداد مبلغ {$payment->amount} {$payment->currency} للطلب {$request->reference} (مرجع الاسترداد: {$refundReference}). السبب: {$reason}.",
                    $request->id
                );
            }

            return $payment->fresh(['account', 'charge', 'application']);
        }, 3);
    }

    /**
     * تنفيذ إجراءات ما بعد الدفع المناسبة لكل خدمة من الخدمات الثماني
     */
    private function finalizePostPaymentWorkflow(
        CitizenServiceRequest $request,
        MockWalletPayment $payment,
        $passport,
        string $balanceAfter
    ): array {
        $walletName = $payment->wallet_type === 'jaib' ? 'محفظة جيب' : 'محفظة جوالي';

        // 1. إصدار جواز سفر لأول مرة
        if ($passport) {
            app(PassportWorkflow::class)->confirmPayment($passport);

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم سداد رسوم الجواز وتأكيد الموعد بنجاح.',
                'payment' => $payment,
                'balance_after' => $balanceAfter,
            ];
        }

        // 2. تجديد جواز السفر وتجديد رخصة القيادة (DocumentRenewal)
        if (DocumentRenewal::applies($request)) {
            $request->appointments()->where('status', 'booked')->update(['status' => 'confirmed']);
            $visit = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first()?->slot;
            $visitDetails = $visit
                ? ' الموعد المحدد: '.$visit->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i').' في '.$visit->center.'.'
                : '';
            $documentLabel = $request->service_code === 'passport-renewal' ? 'جواز السفر المجدد' : 'رخصة القيادة المجددة';
            app(IdentityJourney::class)->notify(
                $request->citizen,
                $request,
                'renewal-wallet-paid:'.$payment->id,
                'تم سداد رسوم '.$documentLabel,
                'تم سداد رسوم الطلب رقم '.$request->reference." عبر {$walletName} بنجاح (مرجع العملية: {$payment->transaction_reference}).".$visitDetails,
                'renewal_paid'
            );

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم سداد رسوم التجديد بنجاح عبر '.$walletName.'.',
                'payment' => $payment,
                'balance_after' => $balanceAfter,
            ];
        }

        // 3. تجديد وبدل فاقد البطاقة الشخصية (IdentityJourney)
        $replacement = LostCardWorkflow::applies($request) && ! IdentityJourney::applies($request);
        if ($replacement) {
            app(IdentityJourney::class)->notify(
                $request->citizen,
                $request,
                'wallet:'.$payment->id,
                'تم سداد رسوم بدل الفاقد',
                "تم السداد بنجاح عبر {$walletName} (مرجع: {$payment->transaction_reference}). سيصلك إشعار عند تجهيز البطاقة للاستلام."
            );

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم سداد رسوم بدل الفاقد بنجاح.',
                'payment' => $payment,
                'balance_after' => $balanceAfter,
            ];
        }

        if (in_array($request->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($request)) {
            app(IdentityRenewals::class)->notifyPaid($request);

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => $request->service_code === 'identity-lost' ? 'تم تأكيد سداد رسوم بدل الفاقد.' : 'تم تأكيد سداد رسوم التجديد.',
                'payment' => $payment,
                'balance_after' => $balanceAfter,
            ];
        }

        // 4. إصدار البطاقة الشخصية لأول مرة
        if ($request->service_code === 'identity-first-issue') {
            $appointment = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first();
            if (! $appointment && ! IdentityJourney::applies($request)) {
                $this->scheduleDefaultCivilRegistryVisit($request);
            }

            $body = "تم دفع رسوم الخدمة بنجاح عبر {$walletName} (مرجع العملية: {$payment->transaction_reference}). يرجى الحضور إلى مصلحة الأحوال المدنية لإجراء فحص الدم وتسجيل بصمات اليد والوجه واستلام البطاقة.";
            $this->updates->notify(
                $request->citizen,
                'payment:'.$payment->id.':success',
                'identity_first_issue_paid',
                'تم دفع رسوم إصدار بطاقة شخصية',
                $body,
                $request->id
            );

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم دفع رسوم إصدار البطاقة الشخصية بنجاح عبر '.$walletName.'.',
                'payment' => $payment,
                'balance_after' => $balanceAfter,
            ];
        }

        // 5. بقية الخدمات (إصدار رخصة القيادة، شهادة الميلاد، وأي خدمة قياسية أخرى)
        if ($request->service_code === 'birth-certificate-first-issue'
            && ! $request->appointments()->whereIn('status', ['booked', 'confirmed'])->exists()) {
            $this->scheduleDefaultCivilRegistryVisit($request);
        }
        $body = "تم دفع رسوم الخدمة بنجاح عبر {$walletName}، وتم تأكيد عملية السداد الخاصة بطلبك رقم {$request->reference} (مرجع العملية: {$payment->transaction_reference}).";
        $this->updates->notify(
            $request->citizen,
            'payment:'.$payment->id.':success',
            'payment_success',
            'تم دفع رسوم الخدمة بنجاح',
            $body,
            $request->id
        );

        return [
            'status' => self::STATUS_SUCCESS,
            'message' => 'تم دفع رسوم الخدمة بنجاح عبر '.$walletName.' وتأكيد عملية السداد.',
            'payment' => $payment,
            'balance_after' => $balanceAfter,
        ];
    }

    private function scheduleDefaultCivilRegistryVisit(CitizenServiceRequest $request): void
    {
        $start = now()->addDays(3)->setTime(9, 30, 0);
        if ($start->isFriday()) {
            $start = $start->addDays(2);
        } elseif ($start->isSaturday()) {
            $start = $start->addDay();
        }
        $end = $start->copy()->addMinutes(30);
        $center = ! empty($request->request_data['residence_district'])
            ? "مصلحة الأحوال المدنية والسجل المدني - فرع {$request->request_data['residence_district']}"
            : 'مصلحة الأحوال المدنية والسجل المدني - المركز الرئيسي';

        $slot = (new AppointmentSlot)->forceFill([
            'government_service_id' => $request->government_service_id,
            'center' => $center,
            'starts_at' => $start->utc(),
            'ends_at' => $end->utc(),
            'capacity' => 1,
            'created_by' => $request->user_id,
            'is_active' => true,
        ]);
        $slot->save();

        (new CitizenAppointment)->forceFill([
            'user_id' => $request->user_id,
            'government_service_id' => $request->government_service_id,
            'citizen_service_request_id' => $request->id,
            'appointment_slot_id' => $slot->id,
            'status' => 'booked',
            'active_request_key' => $request->id,
            'recorded_by' => $request->user_id,
        ])->save();
    }

    private function resolveApplicantPhone(CitizenServiceRequest $request, ?User $user = null): ?string
    {
        return collect([
            $request->service_code === 'passport-first-issue' ? $request->passportApplication?->phone : null,
            $request->request_data['phone'] ?? null,
            $request->identityCardForm?->data['phone'] ?? null,
            $request->citizen?->phone,
            $user?->phone,
        ])->first(fn ($value) => filled($value));
    }

    /**
     * التحقق من جاهزية الطلب لاستحقاق الدفع الإلكتروني (متاح لجميع الخدمات الثماني وفق مرحلة كل خدمة)
     */
    public function assertWalletAvailable(CitizenServiceRequest $request): void
    {
        if ($request->service_code === 'birth-certificate-first-issue'
            && (! in_array($request->status, ['accepted', 'approved'], true)
                || ! $request->charge()->whereNotNull('invoice_number')->exists())) {
            throw ValidationException::withMessages(['charge' => 'تتاح رسوم إصدار شهادة الميلاد بعد قبول الطلب من الموظف وإصدار الفاتورة فقط.']);
        }
        if (in_array($request->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($request)
            && (! in_array($request->status, ['accepted', 'approved'], true)
                || ! app(AppointmentBookings::class)->existingForAcceptance($request)
                || ! $request->charge()->whereNotNull('invoice_number')->exists())) {
            throw ValidationException::withMessages(['charge' => 'تتاح رسوم الخدمة بعد مراجعة الطلب وحجز الموعد وإصدار الفاتورة.']);
        }

        if ($request->service_code === 'identity-first-issue' && IdentityJourney::applies($request)
            && (! in_array($request->status, ['accepted', 'approved'], true)
                || ! $request->charge()->whereNotNull('invoice_number')->exists())) {
            throw ValidationException::withMessages(['charge' => 'تتاح رسوم إصدار البطاقة بعد القبول المبدئي وإصدار الفاتورة.']);
        }

        if (DocumentRenewal::applies($request)) {
            $isAbsherLicenseRenewal = $request->service_code === 'license-renewal'
                && (bool) data_get($request->request_data, 'absher_renewal', false);
            if ($isAbsherLicenseRenewal) {
                if (! $request->charge()->exists()) {
                    throw ValidationException::withMessages(['charge' => 'لم تُصدر فاتورة تجديد الرخصة بعد.']);
                }
            } elseif (! in_array($request->status, ['approved', 'processing'], true)
                || ! app(AppointmentBookings::class)->existingForAcceptance($request)
                || ! $request->charge()->exists()) {
                throw ValidationException::withMessages(['charge' => 'تتاح رسوم التجديد بعد اعتماد الطلب وحجز الموعد وإصدار الفاتورة.']);
            }
        }

        if (LostCardWorkflow::applies($request) && ! $request->charge()->exists()) {
            throw ValidationException::withMessages(['charge' => 'تتاح الفاتورة بعد اعتماد طلب بدل الفاقد.']);
        }

        if ($request->service_code === 'passport-first-issue' && $request->passportApplication && ! $request->charge) {
            throw ValidationException::withMessages(['charge' => 'تتاح فاتورة الجواز بعد الموافقة على الطلب وحجز الموعد.']);
        }
    }

    private function recordFailedAttempt(
        CitizenServiceRequest $request,
        RequestCharge $charge,
        string $walletType,
        string $code,
        string $phone,
        string $status,
        string $reason
    ): MockWalletPayment {
        $prefix = strtoupper($walletType === 'jaib' ? 'JB' : 'JW');

        return MockWalletPayment::create([
            'citizen_service_request_id' => $request->id,
            'request_charge_id' => $charge->id,
            'user_id' => $request->user_id,
            'wallet_type' => $walletType,
            'transaction_reference' => $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(8)),
            'payment_code' => $code,
            'phone_number' => $phone,
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'status' => $status,
            'failure_reason' => $reason,
        ]);
    }
}
