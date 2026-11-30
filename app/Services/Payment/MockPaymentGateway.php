<?php

namespace App\Services\Payment;

use App\Models\CitizenServiceRequest;
use App\Models\MockWalletPayment;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\Notifications\CitizenUpdates;
use App\Services\Operations\RequestCharges;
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

    /**
     * إنشاء جلسة / كود دفع تجريبي للمحفظة
     */
    public function generatePaymentCode(
        CitizenServiceRequest $request,
        User $user,
        string $walletType,
        ?string $phone = null
    ): MockWalletPayment {
        $walletType = strtolower($walletType);
        if (!in_array($walletType, ['jaib', 'jawali'], true)) {
            throw ValidationException::withMessages(['wallet' => 'نوع المحفظة غير مدعوم.']);
        }

        if ($request->service_code === 'license-first-issue' && ! app(\App\Services\Operations\RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        $charge = $this->charges->ensure($request);
        if (!$charge) {
            // إنشاء الالتزام المالي إذا كان الطلب يحمل رسوماً
            if ($request->service_fee && $request->service_fee > 0) {
                $charge = \App\Models\RequestCharge::create([
                    'user_id' => $request->user_id,
                    'government_service_id' => $request->government_service_id,
                    'citizen_service_request_id' => $request->id,
                    'amount' => $request->service_fee,
                    'currency' => $request->service_currency ?? 'ريال يمني',
                    'status' => 'due',
                    'invoice_number' => (string) random_int(10000000, 99999999),
                ]);
            }
        }

        if (!$charge || $charge->amount === '0.00') {
            throw ValidationException::withMessages(['charge' => 'لا توجد رسوم مستحقة لهذا الطلب.']);
        }

        if ($request->service_code === 'license-first-issue' && ! app(\App\Services\Operations\RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }

        if ($charge->status === 'paid') {
            throw ValidationException::withMessages(['charge' => 'تم سداد رسوم هذا الطلب مسبقاً.']);
        }

        // توليد كود دفع تجريبي فريد مكون من 6 أرقام
        $paymentCode = (string) random_int(100000, 999999);
        $prefix = strtoupper($walletType === 'jaib' ? 'JB' : 'JW');
        $transactionReference = $prefix . '-' . date('Ymd') . '-' . strtoupper(Str::random(8));

        return DB::transaction(function () use (
            $request,
            $charge,
            $user,
            $walletType,
            $paymentCode,
            $transactionReference,
            $phone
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
                'phone_number' => $phone ?? $user->phone ?? '770000000',
                'amount' => $charge->amount,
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
        $walletType = strtolower($walletType);

        // حماية تكرار الطلب Idempotency
        if ($idempotencyKey) {
            $existing = MockWalletPayment::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return [
                    'status' => $existing->status,
                    'message' => $existing->status === self::STATUS_SUCCESS ? 'تمت معالجة العملية بنجاح سابقاً.' : $existing->failure_reason,
                    'payment' => $existing,
                ];
            }
        }

        $charge = $request->charge()->first();
        if ($request->service_code === 'license-first-issue' && ! app(\App\Services\Operations\RequestPrerequisites::class)->paymentAvailable($request)) {
            throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
        }
        if (!$charge || $charge->status === 'paid') {
            return [
                'status' => self::STATUS_ALREADY_USED,
                'message' => 'هذا الطلب تم سداد رسومه مسبقاً ولا يمكن دفعها مجدداً.',
            ];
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

        if (!$payment) {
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

        // تنفيذ الدفع الناجح ذرياً (Atomic Transaction)
        return DB::transaction(function () use ($payment, $charge, $request, $phone, $idempotencyKey) {
            $paidAt = now();
            $payment->update([
                'status' => self::STATUS_SUCCESS,
                'phone_number' => $phone,
                'idempotency_key' => $idempotencyKey,
                'paid_at' => $paidAt,
                'gateway_response' => [
                    'verified' => true,
                    'gateway' => 'MockGateway',
                    'wallet' => $payment->wallet_type,
                    'reference' => $payment->transaction_reference,
                    'timestamp' => $paidAt->toIso8601String(),
                ],
            ]);

            // تحديث حالة الفاتورة
            $charge->forceFill([
                'status' => 'paid',
            ])->save();

            // إرسال إشعار للمواطن
            $walletName = $payment->wallet_type === 'jaib' ? 'محفظة جيب' : 'محفظة جوالي';
            $this->updates->notify(
                $request->citizen,
                'payment:' . $payment->id . ':success',
                'payment_success',
                'تم دفع رسوم الخدمة بنجاح',
                "تم دفع رسوم الخدمة بنجاح عبر {$walletName}، وتم تأكيد عملية السداد الخاصة بطلبك (مرجع العملية: {$payment->transaction_reference}).",
                $request->id
            );

            return [
                'status' => self::STATUS_SUCCESS,
                'message' => 'تم دفع رسوم الخدمة بنجاح، وتم تأكيد عملية السداد الخاصة بطلبك.',
                'payment' => $payment,
            ];
        });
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
            'transaction_reference' => $prefix . '-' . date('Ymd') . '-' . strtoupper(Str::random(8)),
            'payment_code' => $code,
            'phone_number' => $phone,
            'amount' => $charge->amount,
            'currency' => $charge->currency,
            'status' => $status,
            'failure_reason' => $reason,
        ]);
    }
}
