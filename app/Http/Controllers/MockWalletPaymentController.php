<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\MockWalletAccount;
use App\Models\MockWalletPayment;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\Operations\AppointmentBookings;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\MockWalletAccountService;
use App\Services\Tracking\ApplicationTimeline;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class MockWalletPaymentController extends Controller
{
    public function __construct(
        private MockPaymentGateway $gateway,
        private MockWalletAccountService $accounts
    ) {}

    /**
     * إرجاع تفاصيل رسوم الطلب وحالة الدفع والخط الزمني (للمودال المدمج الشامل)
     */
    public function details(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active, 403);
        $passport = $application->service_code === 'passport-first-issue' ? $application->passportApplication : null;
        if ($passport) {
            Gate::authorize('view', $passport);
        } else {
            Gate::authorize('view', $application);
        }

        $charge = $application->charge()->first();
        $successfulPayment = MockWalletPayment::where('citizen_service_request_id', $application->id)
            ->where('status', MockPaymentGateway::STATUS_SUCCESS)
            ->latest('id')
            ->first();

        // رقم السداد المخصص للطلب
        $isIdentityRenewal = $application->service_code === 'identity-renewal';
        $isIdentityLost = $application->service_code === 'identity-lost';
        $isIdentityLostJourney = $isIdentityLost && IdentityJourney::applies($application);
        $isPickupIdentity = $isIdentityRenewal || $isIdentityLostJourney;
        $isDocumentRenewal = DocumentRenewal::applies($application);
        $isIdentityJourney = IdentityJourney::applies($application);
        $postalInvoice = null;
        if (($isPickupIdentity || $isIdentityLost) && $request->user()->id === $application->user_id
            && $request->user()->role === 'citizen' && in_array($application->status, ['accepted', 'approved'], true)
            && $charge?->status === 'due' && $charge->invoice_number) {
            if (! $isPickupIdentity || app(AppointmentBookings::class)->existingForAcceptance($application)) {
                $postalInvoice = $charge->invoice_number;
            }
        } elseif ($application->service_code === 'birth-certificate-first-issue'
            && $request->user()->id === $application->user_id
            && $request->user()->role === 'citizen'
            && in_array($application->status, ['accepted', 'approved'], true)
            && $charge?->status === 'due' && $charge->invoice_number) {
            $postalInvoice = $charge->invoice_number;
        } elseif ($isDocumentRenewal && $request->user()->id === $application->user_id
            && $request->user()->role === 'citizen' && $application->status === 'approved'
            && $charge?->status === 'due' && $charge->invoice_number
            && app(AppointmentBookings::class)->existingForAcceptance($application)) {
            $postalInvoice = $charge->invoice_number;
        }
        $paymentNumber = ($isPickupIdentity || $isDocumentRenewal || $isIdentityLost)
            ? ($postalInvoice ?? $charge?->invoice_number)
            : ($charge?->invoice_number ?? ('PAY-'.str_pad((string) $application->id, 8, '0', STR_PAD_LEFT)));

        $canPayWallet = true;
        try {
            $this->gateway->assertWalletAvailable($application);
            if ($application->service_code === 'license-first-issue' && ! app(\App\Services\Operations\RequestPrerequisites::class)->paymentAvailable($application)) {
                $canPayWallet = false;
            }
            if ($application->service_code === 'birth-certificate-first-issue' && (! in_array($application->status, ['accepted', 'approved'], true) || $charge?->status !== 'due')) {
                $canPayWallet = false;
            }
        } catch (ValidationException) {
            $canPayWallet = false;
        }

        $walletAccounts = [];
        if ($request->user()->role === 'citizen' && $request->user()->id === $application->user_id) {
            foreach ([MockWalletAccount::TYPE_JAIB, MockWalletAccount::TYPE_JAWALI] as $type) {
                $acc = $this->accounts->ensureForCitizen($request->user(), $type);
                $walletAccounts[$type] = [
                    'id' => $acc->id,
                    'wallet_type' => $acc->wallet_type,
                    'account_number' => $acc->account_number,
                    'phone_number' => $acc->phone_number,
                    'balance' => $acc->balance,
                    'currency' => $acc->currency,
                    'status' => $acc->status,
                    'status_label' => $acc->statusLabel(),
                ];
            }
        }

        // رقم الهاتف المسجل لصاحب الطلب
        $registeredPhone = collect([
            $passport?->phone,
            $application->request_data['phone'] ?? null,
            $application->identityCardForm?->data['phone'] ?? null,
            $application->citizen?->phone,
            $request->user()->phone,
        ])->first(fn ($value) => filled($value));

        // جلب الخط الزمني والخطوة التالية
        $timelineService = app(ApplicationTimeline::class);
        $nextStep = $timelineService->nextAction($application);
        $timelineRows = collect($timelineService->rows($application, false)->items())->map(function ($row) {
            return [
                'action_label' => ApplicationTimeline::LABELS[$row->action] ?? 'تحديث مسجل',
                'occurred_at' => (string) $row->occurred_at,
                'public_reason' => $row->public_reason,
            ];
        });

        // اسم المشترك المربوط بالطلب والمحفظة
        $subscriberName = collect([
            $application->request_data['applicant_name'] ?? null,
            $application->identityCardForm?->data['applicant_name'] ?? null,
            $application->citizen?->name,
            $request->user()->name,
        ])->first(fn ($value) => filled($value));

        // موعد الحضور أو الاستلام إن وجد (يُعرض للمواطن بعد تأكيد السداد)
        $appointment = $application->appointments()->with('slot')->whereIn('status', ['booked', 'confirmed'])->latest('id')->first();
        if (($isDocumentRenewal || $isIdentityJourney) && $charge?->status !== 'paid' && $request->user()->role === 'citizen') {
            $appointment = null;
        }
        $appointmentInstructions = match (true) {
            $isIdentityLostJourney => [
                'حمّل النموذج الإلكتروني لاستلام البطاقة البديلة من الزر أدناه واحتفظ بنسخة منه.',
                'تابع إشعار جاهزية البطاقة قبل التوجه إلى المركز.',
                'احضر شخصيًا في التاريخ والوقت المحددين إلى مركز الاستلام الموضح أعلاه.',
                'أحضر رقم بلاغ الفقدان ومرجع الطلب والنموذج الإلكتروني لاستلام البطاقة البديلة.',
            ],
            $isIdentityRenewal => [
                'حمّل النموذج الإلكتروني لاستلام البطاقة من الزر أدناه واحتفظ بنسخة منه.',
                'تابع إشعار جاهزية البطاقة قبل التوجه إلى المركز.',
                'احضر شخصيًا في التاريخ والوقت المحددين إلى مركز الاستلام الموضح أعلاه.',
                'أحضر البطاقة الشخصية السابقة ومرجع الطلب والنموذج الإلكتروني لتسليمها واستلام البطاقة المجددة.',
            ],
            $isDocumentRenewal => [
                'تابع إشعار جاهزية الوثيقة في حسابك.',
                'احضر شخصيًا إلى مركز الاستلام في التاريخ والوقت المحددين أعلاه.',
                'أحضر الوثيقة السابقة ومرجع الطلب وإشعار السداد لاستكمال التسليم.',
            ],
            default => [
                'مراجعة مصلحة الأحوال المدنية في الموعد المحدد وإحضار أصول الوثائق والمستندات.',
                'إجراء فحص فصيلة الدم داخل المصلحة وتسليم النتيجة للموظف المختص.',
                'تسجيل بصمات أصابع اليد والتقاط الصورة الحيوية للوجه على أجهزة الأحوال المدنية.',
                'استلام البطاقة الشخصية الخاصة بك بعد اعتمادها وطباعتها.',
            ],
        };
        $appointmentDetails = $appointment ? [
            'title' => $isIdentityLostJourney ? 'موعد استلام البطاقة الشخصية (بدل فاقد)' : (($isIdentityRenewal || $isDocumentRenewal) ? 'موعد استلام الوثيقة المجددة' : 'موعد الحضور إلى مصلحة الأحوال المدنية'),
            'date_time' => $appointment->slot?->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i'),
            'center' => $appointment->slot?->center,
            'instructions' => $appointmentInstructions,
            'pickup_form_url' => ($isPickupIdentity && $application->identityCardForm && $charge?->status === 'paid')
                ? route('citizen.identity-renewal.pickup-form', $application->identityCardForm)
                : null,
        ] : null;

        if ($passport?->paid_at && $visit = $passport->activeAppointment) {
            $appointmentDetails = [
                'title' => 'موعد الحضور لاستلام جواز السفر',
                'date_time' => $visit->appointment_date->format('Y-m-d').' '.$visit->start_time,
                'center' => $passport->office->name,
                'instructions' => ['أحضر أصول الوثائق إلى مكتب الجوازات في الموعد المحدد.'],
            ];
        }

        return response()->json([
            'request_id' => $application->id,
            'reference' => $application->reference,
            'service_name' => $application->service?->name ?? 'خدمة إصدار رسمي',
            'service_type' => $passport ? 'passport_issuance' : null,
            'passport_holder_name' => $passport?->holderName(),
            'passport_office_name' => $passport?->office?->name,
            'passport_governorate_name' => $passport?->governorate?->name,
            'citizen_name' => $passport ? $passport->holderName() : $subscriberName,
            'subscriber_name' => $subscriberName,
            'applicant_phone' => $registeredPhone,
            'request_status' => $application->statusLabel(),
            'next_step' => $nextStep,
            'timeline' => $timelineRows,
            'appointment' => $appointmentDetails,
            'amount' => $charge?->amount ?? $application->service_fee ?? '0.00',
            'currency' => $charge?->currency ?? $application->service_currency ?? 'ريال يمني',
            'payment_number' => $paymentNumber,
            'postal_invoice_number' => $postalInvoice,
            'can_pay_wallet' => $canPayWallet,
            'wallet_accounts' => $walletAccounts,
            'has_fee' => ($charge && (float) $charge->amount > 0) || ($application->service_fee && (float) $application->service_fee > 0),
            'is_paid' => $charge?->status === 'paid',
            'status_label' => $charge?->status === 'paid' ? 'مدفوع' : ($charge?->status === 'refunded' ? 'مسترد — بانتظار إعادة السداد' : 'بانتظار السداد'),
            'receipt_url' => ($charge?->status === 'paid' && $request->user()->role === 'citizen')
                ? route('citizen.applications.payment-receipt.pdf', $application->id)
                : null,
            'successful_payment' => $successfulPayment ? [
                'wallet' => $successfulPayment->walletLabel(),
                'transaction_reference' => $successfulPayment->transaction_reference,
                'paid_at' => $successfulPayment->paid_at?->format('Y-m-d H:i:s'),
                'amount' => $successfulPayment->amount.' '.$successfulPayment->currency,
                'verify_url' => $successfulPayment->verification_token
                    ? route('payments.verify.token', ['token' => $successfulPayment->verification_token])
                    : null,
            ] : null,
        ]);
    }

    /**
     * طلب إرسال وتوليد كود OTP دفع تجريبي للمحفظة (المبلغ يُحتسب تلقائياً من قاعدة البيانات)
     */
    public function requestOtp(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->id === $application->user_id, 403);

        $validated = $request->validate([
            'wallet_type' => ['required', 'string', 'in:jaib,jawali'],
            'phone' => ['nullable', 'string', 'max:20'],
            'wallet_account_id' => ['nullable', 'integer'],
            'amount' => ['prohibited'],
            'status' => ['prohibited'],
        ], [
            'amount.prohibited' => 'لا يُسمح بتعديل أو إرسال مبلغ الرسوم من المتصفح؛ يُحتسب المبلغ تلقائيًا من قاعدة البيانات.',
        ]);

        $payment = $this->gateway->generatePaymentCode(
            $application,
            $request->user(),
            $validated['wallet_type'],
            $validated['phone'] ?? null,
            isset($validated['wallet_account_id']) ? (int) $validated['wallet_account_id'] : null
        );

        // حفظ الكود في session لربطه مع محاكاة رسائل الجوال
        $recentCodes = $request->session()->get('mock_wallet_codes', []);
        $recentCodes[] = [
            'wallet' => $validated['wallet_type'],
            'code' => $payment->payment_code,
            'phone' => $payment->phone_number,
            'amount' => $payment->amount.' '.$payment->currency,
            'expires_at' => $payment->code_expires_at?->toIso8601String(),
            'created_at' => now()->format('H:i:s'),
        ];
        $request->session()->put('mock_wallet_codes', array_slice($recentCodes, -5));

        $account = $payment->account;

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء رمز التحقق التجريبي (OTP) بنجاح وإرساله لمحاكاة رسائل الجوال.',
            'payment_id' => $payment->id,
            'transaction_reference' => $payment->transaction_reference,
            'payment_code' => $payment->payment_code,
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'wallet_balance' => $account?->balance,
            'expires_at' => $payment->code_expires_at?->toIso8601String(),
        ]);
    }

    /**
     * تأكيد عملية الدفع والتحقق من OTP والرصيد وخصم الرسوم عبر الخادم
     */
    public function verifyPayment(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->id === $application->user_id, 403);

        $validated = $request->validate([
            'wallet_type' => ['required', 'string', 'in:jaib,jawali'],
            'payment_code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
            'amount' => ['prohibited'],
            'status' => ['prohibited'],
            'user_id' => ['prohibited'],
        ], [
            'amount.prohibited' => 'لا يُسمح بإرسال أو تعديل المبلغ من المتصفح.',
        ]);

        $result = $this->gateway->verifyAndProcess(
            $application,
            $validated['wallet_type'],
            $validated['payment_code'],
            $validated['phone'],
            $validated['idempotency_key'] ?? null,
            $request->user()
        );

        $statusCode = match ($result['status']) {
            MockPaymentGateway::STATUS_SUCCESS => 200,
            MockPaymentGateway::STATUS_ALREADY_USED => 409,
            MockPaymentGateway::STATUS_EXPIRED => 410,
            default => 422,
        };

        return response()->json($result, $statusCode);
    }

    /**
     * إلغاء عملية دفع معلقة قبل تأكيدها
     */
    public function cancelPayment(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->id === $application->user_id, 403);

        $validated = $request->validate([
            'payment_id' => ['nullable', 'integer'],
        ]);

        $payment = $this->gateway->cancelPendingPayment(
            $application,
            $request->user(),
            isset($validated['payment_id']) ? (int) $validated['payment_id'] : null
        );

        return response()->json([
            'ok' => true,
            'status' => MockPaymentGateway::STATUS_CANCELLED,
            'message' => 'تم إلغاء عملية الدفع المعلقة بنجاح دون خصم أي مبلغ.',
            'payment' => $payment,
        ]);
    }

    /**
     * شحن رصيد تجريبي لمحفظة المواطن الخاصة فقط
     */
    public function topUpWallet(Request $request, MockWalletAccount $account)
    {
        abort_unless($request->user()->is_active && $request->user()->role === 'citizen' && $account->user_id === $request->user()->id, 403);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
        ]);

        $tx = $this->accounts->topUp($account, (string) $validated['amount'], $request->user(), 'شحن تجريبي من صفحة مدفوعاتي');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => 'تم شحن الرصيد التجريبي بنجاح.',
                'balance' => $tx->balance_after,
                'transaction' => $tx,
            ]);
        }

        return back()->with('status', "تم شحن الرصيد التجريبي بمبلغ {$tx->amount} {$tx->currency}. الرصيد الحالي: {$tx->balance_after} {$tx->currency}.");
    }
}
