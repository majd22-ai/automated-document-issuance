<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\MockWalletPayment;
use App\Services\Payment\MockPaymentGateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class MockWalletPaymentController extends Controller
{
    public function __construct(private MockPaymentGateway $gateway) {}

    /**
     * إرجاع تفاصيل رسوم الطلب وحالة الدفع والخط الزمني (للمودال المدمج الشامل)
     */
    public function details(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && ($request->user()->id === $application->user_id || $request->user()->role === 'admin' || $request->user()->role === 'employee'), 403);
        $passport = $application->service_code === 'passport-first-issue' ? $application->passportApplication : null;
        if ($passport) {
            Gate::authorize('view', $passport);
        }

        $charge = $application->charge()->first();
        $successfulPayment = MockWalletPayment::where('citizen_service_request_id', $application->id)
            ->where('status', MockPaymentGateway::STATUS_SUCCESS)
            ->latest('id')
            ->first();

        // رقم السداد المخصص للطلب
        $isIdentityRenewal = $application->service_code === 'identity-renewal';
        $postalInvoice = null;
        if ($isIdentityRenewal && $request->user()->id === $application->user_id
            && $request->user()->role === 'citizen' && $application->status === 'accepted'
            && $charge?->status === 'due' && $charge->invoice_number
            && app(\App\Services\Operations\AppointmentBookings::class)->existingForAcceptance($application)) {
            $postalInvoice = $charge->invoice_number;
        }
        $paymentNumber = $isIdentityRenewal
            ? $postalInvoice
            : ($charge?->invoice_number ?? ('PAY-' . str_pad((string) $application->id, 8, '0', STR_PAD_LEFT)));

        // رقم الهاتف المسجل لصاحب الطلب
        $registeredPhone = $passport?->phone
            ?? $application->request_data['phone']
            ?? $application->identityCardForm?->data['phone']
            ?? $application->citizen?->phone
            ?? $request->user()->phone;

        // جلب الخط الزمني والخطوة التالية
        $timelineService = app(\App\Services\Tracking\ApplicationTimeline::class);
        $nextStep = $timelineService->nextAction($application);
        $timelineRows = collect($timelineService->rows($application, false)->items())->map(function ($row) {
            return [
                'action_label' => \App\Services\Tracking\ApplicationTimeline::LABELS[$row->action] ?? 'تحديث مسجل',
                'occurred_at' => (string) $row->occurred_at,
                'public_reason' => $row->public_reason,
            ];
        });

        // اسم المشترك المربوط بالطلب والمحفظة
        $subscriberName = $application->request_data['applicant_name']
            ?? $application->identityCardForm?->data['applicant_name']
            ?? $application->citizen?->name
            ?? $request->user()->name;

        // موعد الحضور إن وجد مع تعليمات الزيارة
        $appointment = $application->appointments()->with('slot')->whereIn('status', ['booked', 'confirmed'])->latest('id')->first();
        if (\App\Services\DocumentRenewal::applies($application) && $charge?->status !== 'paid' && $request->user()->role === 'citizen') {
            $appointment = null;
        }
        $appointmentDetails = $appointment ? [
            'date_time' => $appointment->slot?->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i'),
            'center' => $appointment->slot?->center,
            'instructions' => [
                'مراجعة مصلحة الأحوال المدنية في الموعد المحدد وإحضار أصول الوثائق والمستندات.',
                'إجراء فحص فصيلة الدم داخل المصلحة وتسليم النتيجة للموظف المختص.',
                'تسجيل بصمات أصابع اليد والتقاط الصورة الحيوية للوجه على أجهزة الأحوال المدنية.',
                'استلام البطاقة الشخصية الخاصة بك بعد اعتمادها وطباعتها.'
            ]
        ] : null;

        if ($passport?->paid_at && $visit = $passport->activeAppointment) {
            $appointmentDetails = [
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
            'has_fee' => ($charge && $charge->amount > 0) || ($application->service_fee && $application->service_fee > 0),
            'is_paid' => $charge?->status === 'paid',
            'status_label' => $charge?->status === 'paid' ? 'مدفوع' : 'بانتظار السداد',
            'successful_payment' => $successfulPayment ? [
                'wallet' => $successfulPayment->walletLabel(),
                'transaction_reference' => $successfulPayment->transaction_reference,
                'paid_at' => $successfulPayment->paid_at?->format('Y-m-d H:i:s'),
                'amount' => $successfulPayment->amount . ' ' . $successfulPayment->currency,
            ] : null,
        ]);
    }

    /**
     * طلب إرسال وتوليد كود دفع تجريبي للمحفظة
     */
    public function requestOtp(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->id === $application->user_id, 403);

        $validated = $request->validate([
            'wallet_type' => ['required', 'string', 'in:jaib,jawali'],
            'phone' => ['nullable', 'string', 'max:20'],
            'amount' => ['nullable', 'numeric', 'min:0.01'],
        ]);

        $payment = $this->gateway->generatePaymentCode(
            $application,
            $request->user(),
            $validated['wallet_type'],
            $validated['phone'] ?? null,
            isset($validated['amount']) ? (string) $validated['amount'] : null
        );

        // حفظ الكود في session لربطه مع محاكاة رسائل الجوال
        $recentCodes = $request->session()->get('mock_wallet_codes', []);
        $recentCodes[] = [
            'wallet' => $validated['wallet_type'],
            'code' => $payment->payment_code,
            'phone' => $payment->phone_number,
            'amount' => $payment->amount . ' ' . $payment->currency,
            'expires_at' => $payment->code_expires_at?->toIso8601String(),
            'created_at' => now()->format('H:i:s'),
        ];
        $request->session()->put('mock_wallet_codes', array_slice($recentCodes, -5));

        return response()->json([
            'ok' => true,
            'message' => 'تم إنشاء كود الدفع بنجاح وإرساله لمحاكاة رسائل الجوال.',
            'payment_code' => $payment->payment_code, // يرسل أيضاً في الاستجابة للمعاينة السريعة
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'expires_at' => $payment->code_expires_at?->toIso8601String(),
        ]);
    }

    /**
     * تأكيد عملية الدفع والتحقق منها
     */
    public function verifyPayment(Request $request, CitizenServiceRequest $application): JsonResponse
    {
        abort_unless($request->user()->is_active && $request->user()->id === $application->user_id, 403);

        $validated = $request->validate([
            'wallet_type' => ['required', 'string', 'in:jaib,jawali'],
            'payment_code' => ['required', 'string', 'max:20'],
            'phone' => ['required', 'string', 'max:20'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        $result = $this->gateway->verifyAndProcess(
            $application,
            $validated['wallet_type'],
            $validated['payment_code'],
            $validated['phone'],
            $validated['idempotency_key'] ?? null
        );

        $statusCode = match ($result['status']) {
            MockPaymentGateway::STATUS_SUCCESS => 200,
            MockPaymentGateway::STATUS_ALREADY_USED => 409,
            MockPaymentGateway::STATUS_EXPIRED => 410,
            default => 422,
        };

        return response()->json($result, $statusCode);
    }
}
