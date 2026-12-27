<?php

namespace App\Services\Payment;

use App\Enums\PassportApplicationStatus;
use App\Models\AppointmentSlot;
use App\Models\CitizenAppointment;
use App\Models\CitizenDocument;
use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\DocumentRenewal;
use App\Services\Documents\UnifiedPdfGenerator;
use App\Services\Identity\IdentityJourney;
use App\Services\Identity\IdentityRenewals;
use App\Services\LostCardWorkflow;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Operations\AppointmentBookings;
use App\Services\Operations\RequestCharges;
use App\Services\Operations\RequestPrerequisites;
use App\Services\Passport\PassportWorkflow;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MockPaymentGateway
{
    public const STATUS_SUCCESS = 'SUCCESS';

    public const STATUS_FAILED = 'FAILED';

    public const STATUS_PENDING = 'PENDING';

    public const STATUS_EXPIRED = 'EXPIRED';

    public const STATUS_ALREADY_USED = 'ALREADY_USED';

    public function __construct(
        private RequestCharges $charges,
        private CitizenUpdates $updates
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
     * إنشاء جلسة / كود دفع تجريبي للمحفظة
     */
    public function generatePaymentCode(
        CitizenServiceRequest $request,
        User $user,
        string $walletType,
        ?string $phone = null,
        ?string $amount = null
    ): MockWalletPayment {
        $this->assertWalletAvailable($request);
        $walletType = strtolower($walletType);
        if (! in_array($walletType, ['jaib', 'jawali'], true)) {
            throw ValidationException::withMessages(['wallet' => 'نوع المحفظة غير مدعوم.']);
        }

        if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        $charge = $this->charges->ensure($request);
        if (! $charge) {
            $charge = RequestCharge::where('citizen_service_request_id', $request->id)->first();
        }
        if (! $charge) {
            // إنشاء الالتزام المالي إذا كان الطلب يحمل رسوماً
            if ($request->service_fee && $request->service_fee > 0) {
                try {
                    $charge = (new RequestCharge)->forceFill([
                        'user_id' => $request->user_id,
                        'government_service_id' => $request->government_service_id,
                        'citizen_service_request_id' => $request->id,
                        'amount' => $request->service_fee,
                        'currency' => $request->service_currency ?? 'ريال يمني',
                        'status' => 'due',
                        'invoice_number' => (string) random_int(10000000, 99999999),
                    ]);
                    $charge->save();
                } catch (QueryException $e) {
                    $charge = RequestCharge::where('citizen_service_request_id', $request->id)->first();
                    if (! $charge) {
                        throw $e;
                    }
                }
            }
        }

        if (! $charge || $charge->amount === '0.00') {
            throw ValidationException::withMessages(['charge' => 'لا توجد رسوم مستحقة لهذا الطلب.']);
        }

        if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        if ($charge->status === 'paid') {
            throw ValidationException::withMessages(['charge' => 'تم سداد رسوم هذا الطلب مسبقاً.']);
        }

        // توليد كود دفع تجريبي فريد مكون من 6 أرقام
        $paymentCode = (string) random_int(100000, 999999);
        $prefix = strtoupper($walletType === 'jaib' ? 'JB' : 'JW');
        $transactionReference = $prefix.'-'.date('Ymd').'-'.strtoupper(Str::random(8));

        // رقم الهاتف المسجل لصاحب الطلب
        $registeredPhone = collect([
            $request->service_code === 'passport-first-issue' ? $request->passportApplication?->phone : null,
            $request->request_data['phone'] ?? null,
            $request->identityCardForm?->data['phone'] ?? null,
            $request->citizen?->phone,
            $user->phone,
        ])->first(fn ($value) => filled($value));

        // المبلغ المُعتمد داخل كود الشراء (لشهادة الميلاد يُعتمد رسم الخادم فقط ولا يُقبل أي مبلغ من المتصفح)
        $codeAmount = ($request->service_code !== 'birth-certificate-first-issue' && $amount && is_numeric($amount) && (float) $amount > 0)
            ? number_format((float) $amount, 2, '.', '')
            : $charge->amount;

        return DB::transaction(function () use (
            $request,
            $charge,
            $user,
            $walletType,
            $paymentCode,
            $transactionReference,
            $phone,
            $registeredPhone,
            $codeAmount
        ) {
            // إبطال أي أكواد معلقة سابقة لنفس الطلب والمحفظة
            MockWalletPayment::where('citizen_service_request_id', $request->id)
                ->where('status', self::STATUS_PENDING)
                ->update(['status' => self::STATUS_EXPIRED, 'failure_reason' => 'تم إصدار كود جديد بديل']);

            return MockWalletPayment::create([
                'citizen_service_request_id' => $request->id,
                'request_charge_id' => $charge->id,
                'user_id' => $user->id,
                'wallet_type' => $walletType,
                'transaction_reference' => $transactionReference,
                'payment_code' => $paymentCode,
                'phone_number' => $phone ?? $registeredPhone ?? '770000000',
                'amount' => $codeAmount,
                'currency' => $charge->currency,
                'status' => self::STATUS_PENDING,
                'code_expires_at' => now()->addMinutes(15),
            ]);
        });
    }

    /**
     * التحقق من عملية الدفع وتنفيذها عبر الخادم
     */
    public function verifyAndProcess(
        CitizenServiceRequest $request,
        string $walletType,
        string $inputCode,
        string $phone,
        ?string $idempotencyKey = null
    ): array {
        $this->assertWalletAvailable($request);
        $walletType = strtolower($walletType);

        // حماية تكرار الطلب Idempotency (مقيّدة بالمستخدم والطلب لمنع تسرب بيانات مواطن آخر)
        if ($idempotencyKey) {
            $existing = MockWalletPayment::where('citizen_service_request_id', $request->id)
                ->where('user_id', $request->user_id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();
            if ($existing) {
                return [
                    'status' => $existing->status,
                    'message' => $existing->status === self::STATUS_SUCCESS ? 'تمت معالجة العملية بنجاح سابقاً.' : $existing->failure_reason,
                    'payment' => $existing,
                ];
            }
        }

        $charge = $request->charge()->first();
        if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }
        if (! $charge || $charge->status === 'paid') {
            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'هذا الطلب تم سداد رسومه مسبقاً ولا يمكن دفعها مجدداً.',
            ];
        }

        // 1. التحقق من مطابقة رقم الهاتف لرقم هاتف صاحب الطلب المسجل
        $registeredPhone = collect([
            $request->service_code === 'passport-first-issue' ? $request->passportApplication?->phone : null,
            $request->request_data['phone'] ?? null,
            $request->identityCardForm?->data['phone'] ?? null,
            $request->citizen?->phone,
            $request->user?->phone,
        ])->first(fn ($value) => filled($value));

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
        // 999999 -> فشل العملية (رصيد غير كافٍ)
        // 888888 -> كود منتهي الصلاحية
        // 777777 -> كود مستخدم مسبقاً
        if ($inputCode === '999999') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $inputCode, $phone, self::STATUS_FAILED, 'رصيد المحفظة غير كافٍ لإتمام العملية (محاكاة فشل).');

            return [
                'status' => self::STATUS_FAILED,
                'message' => 'فشلت عملية الدفع: رصيد المحفظة غير كافٍ أو تم رفض العملية من المحفظة.',
                'payment' => $payment,
            ];
        }

        if ($inputCode === '888888') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $inputCode, $phone, self::STATUS_EXPIRED, 'انتهت صلاحية كود الدفع.');

            return [
                'status' => self::STATUS_EXPIRED,
                'message' => 'انتهت صلاحية كود الدفع، يرجى طلب كود جديد.',
                'payment' => $payment,
            ];
        }

        if ($inputCode === '777777') {
            $payment = $this->recordFailedAttempt($request, $charge, $walletType, $inputCode, $phone, self::STATUS_ALREADY_USED, 'تم استخدام هذا الكود في عملية سابقة.');

            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'كود الدفع مستخدم مسبقاً، يرجى إنشاء كود جديد.',
                'payment' => $payment,
            ];
        }

        // البحث عن الدفعة المعلقة
        $payment = MockWalletPayment::where('citizen_service_request_id', $request->id)
            ->where('wallet_type', $walletType)
            ->where('status', self::STATUS_PENDING)
            ->latest('id')
            ->first();

        if (! $payment) {
            return [
                'status' => self::STATUS_FAILED,
                'message' => 'لا يوجد كود دفع نشط لهذا الطلب. يرجى طلب كود التحقق أولاً.',
            ];
        }

        // التحقق من انتهاء الصلاحية
        if ($payment->code_expires_at && $payment->code_expires_at->isPast()) {
            $payment->update([
                'status' => self::STATUS_EXPIRED,
                'failure_reason' => 'انتهت صلاحية كود الدفع',
            ]);

            return [
                'status' => self::STATUS_EXPIRED,
                'message' => 'انتهت صلاحية كود الدفع، يرجى طلب كود جديد.',
                'payment' => $payment,
            ];
        }

        // التحقق من صحة الكود المُدخل
        if ($payment->payment_code !== trim($inputCode)) {
            return [
                'status' => self::STATUS_FAILED,
                'message' => 'كود الدفع غير صحيح، يرجى التأكد وإعادة المحاولة.',
                'payment' => $payment,
            ];
        }

        // 2. التحقق من كفاية مبلغ كود الشراء المولد (إذا كان أقل من رسوم الخدمة يرفض)
        if ((float) $payment->amount < (float) $charge->amount) {
            $payment->update([
                'status' => self::STATUS_FAILED,
                'failure_reason' => "مبلغ كود الشراء ({$payment->amount} {$payment->currency}) أقل من رسوم الخدمة المطلوبة ({$charge->amount} {$charge->currency}).",
            ]);

            return [
                'status' => self::STATUS_FAILED,
                'message' => "فشل الدفع: قيمة كود الشراء المُولد ({$payment->amount} {$payment->currency}) أقل من إجمالي الرسوم المستحقة للخدمة ({$charge->amount} {$charge->currency}). يرجى توليد كود شراء بالمبلغ المطلوب كاملاً.",
                'payment' => $payment,
            ];
        }

        // تنفيذ الدفع الناجح ذرياً (Atomic Transaction)
        return DB::transaction(function () use ($payment, $charge, $request, $phone, $idempotencyKey) {
            if ($request->service_code === 'birth-certificate-first-issue') {
                User::whereKey($request->user_id)->lockForUpdate()->firstOrFail();
                GovernmentService::whereKey($request->government_service_id)->lockForUpdate()->firstOrFail();
                $request = CitizenServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $charge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();
                $payment = MockWalletPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
                $this->assertWalletAvailable($request);
                if ($idempotencyKey) {
                    $existing = MockWalletPayment::where('citizen_service_request_id', $request->id)
                        ->where('user_id', $request->user_id)
                        ->where('idempotency_key', $idempotencyKey)
                        ->first();
                    if ($existing) {
                        return [
                            'status' => $existing->status,
                            'message' => $existing->status === self::STATUS_SUCCESS ? 'تمت معالجة العملية بنجاح سابقاً.' : $existing->failure_reason,
                            'payment' => $existing,
                        ];
                    }
                }
                if ($payment->status !== self::STATUS_PENDING) {
                    return [
                        'status' => self::STATUS_ALREADY_USED,
                        'message' => 'كود الدفع تم استخدامه أو انتهت صلاحيته.',
                    ];
                }
                if ($charge->status !== 'due' || $payment->amount !== $charge->amount || $payment->currency !== $charge->currency) {
                    throw ValidationException::withMessages(['charge' => 'الفاتورة مسددة أو غير مستحقة أو بيانات الدفع لا تطابقها.']);
                }
            }
            if (in_array($request->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($request)) {
                $request = CitizenServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $charge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();
                $this->assertWalletAvailable($request);
                if ($charge->status !== 'due' || $payment->amount !== $charge->amount || $payment->currency !== $charge->currency) {
                    throw ValidationException::withMessages(['charge' => 'الفاتورة مسددة أو بيانات عملية الدفع لا تطابقها.']);
                }
            }
            $replacement = LostCardWorkflow::applies($request) && ! IdentityJourney::applies($request);
            if ($replacement) {
                $request = CitizenServiceRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
                $charge = RequestCharge::whereKey($charge->id)->lockForUpdate()->firstOrFail();
                $isSimulatedReplacement = LostCardCase::where('application_id', $request->id)
                    ->whereNotNull('simulated_police_report_id')
                    ->whereNotNull('simulated_publication_request_id')
                    ->exists();
                $allowedStatuses = $isSimulatedReplacement ? ['accepted', 'approved'] : ['approved'];
                if (! in_array($request->status, $allowedStatuses, true) || $charge->status !== 'due') {
                    throw ValidationException::withMessages(['charge' => 'الفاتورة غير مستحقة أو سبق سدادها.']);
                }
            }
            $passport = $request->service_code === 'passport-first-issue'
                ? $request->passportApplication()->lockForUpdate()->first() : null;
            if ($passport && $passport->statusEnum() !== PassportApplicationStatus::AwaitingPayment) {
                throw ValidationException::withMessages(['charge' => 'تمت معالجة فاتورة الجواز مسبقًا.']);
            }
            $paidAt = now();
            $payment->update([
                'status' => self::STATUS_SUCCESS,
                'phone_number' => $phone,
                'idempotency_key' => $idempotencyKey,
                'paid_at' => $paidAt,
                'gateway_response' => [
                    'verified' => true,
                    'gateway' => 'MockGateway',
                    'service_type' => $passport ? 'passport_issuance' : null,
                    'wallet' => $payment->wallet_type,
                    'reference' => $payment->transaction_reference,
                    'timestamp' => $paidAt->toIso8601String(),
                ],
            ]);

            // تحديث حالة الفاتورة
            $charge->forceFill([
                'status' => 'paid',
            ])->save();

            // جدولة موعد الحضور لمصلحة الأحوال المدنية تلقائياً إن لم يكن هناك موعد سابق
            if ($passport) {
                app(PassportWorkflow::class)->confirmPayment($passport);

                return ['status' => self::STATUS_SUCCESS, 'message' => 'تم سداد رسوم الجواز وتأكيد الموعد.', 'payment' => $payment];
            }
            if ($replacement && ! IdentityJourney::applies($request)) {
                $issuedDoc = $request->issuedDocument()->first();
                if (! $issuedDoc) {
                    $docNumber = 'ID-REP-'.str_pad((string) $request->id, 6, '0', STR_PAD_LEFT).'-'.now()->format('y');
                    $issuedDoc = new CitizenDocument;
                    $issuedDoc->forceFill([
                        'user_id' => $request->user_id,
                        'government_service_id' => $request->government_service_id,
                        'citizen_service_request_id' => $request->id,
                        'document_type' => 'البطاقة الشخصية (بدل فاقد)',
                        'document_type_code' => 'identity',
                        'document_number' => $docNumber,
                        'status' => 'active',
                        'issued_at' => now()->toDateString(),
                        'expires_at' => now()->addYears(10)->toDateString(),
                        'issued_recorded_at' => now(),
                        'issuance_rules' => [
                            'enabled' => true,
                            'electronic_copy' => 'internal_html',
                            'citizen_download' => true,
                            'delivery' => ['methods' => ['pickup'], 'centers' => [LostCardWorkflow::CENTER]],
                        ],
                        'holder_snapshot' => [
                            'full_name' => $request->request_data['applicant_name'] ?? $request->citizen?->name,
                            'national_id' => $request->request_data['national_id'] ?? $request->citizen?->national_id,
                            'birth_date' => $request->request_data['birth_date'] ?? null,
                            'birth_place' => $request->request_data['birth_place'] ?? null,
                            'replacement' => true,
                        ],
                    ])->save();
                    try {
                        app(UnifiedPdfGenerator::class)->generate($issuedDoc, 'identity');
                    } catch (\Throwable) {
                        // PDF generation fallback handled gracefully when viewing electronic copy.
                    }
                    DB::table('citizen_service_requests')
                        ->where('id', $request->id)
                        ->update([
                            'status' => 'completed',
                            'active_request_key' => null,
                            'completed_at' => now(),
                            'updated_at' => now(),
                        ]);
                    $request->refresh();
                }

                $this->updates->notify(
                    $request->citizen,
                    'lost-card-issued:'.$issuedDoc->id,
                    'lost_card_issued',
                    'تم إصدار بطاقة بدل فاقد بنجاح',
                    'تم إصدار بطاقة بدل فاقد بنجاح. انقر «تفاصيل» للاطلاع على البيانات وموعد التسليم وعرض الوثيقة الإلكترونية.',
                    $request->id,
                    $issuedDoc->id
                );

                return ['status' => self::STATUS_SUCCESS, 'message' => 'تم سداد رسوم بدل الفاقد وإصدار البطاقة بنجاح.', 'payment' => $payment];
            }

            if (in_array($request->service_code, ['identity-renewal', 'identity-lost'], true) && IdentityJourney::applies($request)) {
                app(IdentityRenewals::class)->notifyPaid($request);

                return ['status' => self::STATUS_SUCCESS, 'message' => $replacement ? 'تم تأكيد سداد رسوم بدل الفاقد.' : 'تم تأكيد سداد رسوم التجديد.', 'payment' => $payment];
            }

            $appointment = $request->appointments()->whereIn('status', ['booked', 'confirmed'])->with('slot')->latest('id')->first();
            if (! $appointment) {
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

            // إرسال إشعار للمواطن
            $walletName = $payment->wallet_type === 'jaib' ? 'محفظة جيب' : 'محفظة جوالي';
            $isIdentity = $request->service_code === 'identity-first-issue';
            $title = $isIdentity ? 'تم دفع رسوم إصدار بطاقة شخصية' : 'تم دفع رسوم الخدمة بنجاح';
            $body = $isIdentity
                ? "تم دفع رسوم الخدمة بنجاح عبر {$walletName} (مرجع العملية: {$payment->transaction_reference}). يرجى الحضور إلى مصلحة الأحوال المدنية لإجراء فحص الدم وتسجيل بصمات اليد والوجه واستلام البطاقة."
                : "تم دفع رسوم الخدمة بنجاح عبر {$walletName}، وتم تأكيد عملية السداد الخاصة بطلبك (مرجع العملية: {$payment->transaction_reference}).";

            $this->updates->notify(
                $request->citizen,
                'payment:'.$payment->id.':success',
                $isIdentity ? 'identity_first_issue_paid' : 'payment_success',
                $title,
                $body,
                $request->id
            );

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم دفع رسوم الخدمة بنجاح، وتم تأكيد عملية السداد وتحديد موعد حضورك لاستكمال الإجراءات.',
                'payment' => $payment,
            ];
        });
    }

    private function assertWalletAvailable(CitizenServiceRequest $request): void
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
        if (DocumentRenewal::applies($request)) {
            throw ValidationException::withMessages(['charge' => 'تسدد فاتورة التجديد في مكتب البريد التجريبي.']);
        }
        if (LostCardWorkflow::applies($request) && ! $request->charge()->exists()) {
            throw ValidationException::withMessages(['charge' => 'تتاح الفاتورة بعد اعتماد طلب بدل الفاقد.']);
        }
        if ($request->service_code === 'passport-first-issue' && $request->passportApplication && ! $request->charge) {
            throw ValidationException::withMessages(['charge' => 'تتاح فاتورة الجواز بعد الموافقة على الطلب وحجز الموعد.']);
        }
        if ($request->service_code === 'identity-first-issue' && IdentityJourney::applies($request)) {
            throw ValidationException::withMessages(['charge' => 'تُسدّد رسوم إصدار البطاقة لأول مرة برقم الفاتورة في مكتب البريد التجريبي.']);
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
