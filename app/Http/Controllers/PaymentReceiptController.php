<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\MockWalletPayment;
use App\Services\Payment\MockPaymentGateway;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class PaymentReceiptController extends Controller
{
    public function download(Request $request, string $id)
    {
        $application = CitizenServiceRequest::with(['service', 'citizen'])->findOrFail($id);
        $user = $request->user();
        $isAdmin = $user->role === 'admin' && $user->is_active;
        $isFinanceEmployee = $user->role === 'employee' && $user->is_active
            && $user->canReviewService($application->government_service_id, 'can_manage_finance');

        if (! $isAdmin && ! $isFinanceEmployee) {
            Gate::authorize('view', $application);
            abort_unless($user->role === 'citizen' && $application->submitted_at, 404);
        }

        $charge = $application->charge()->with(['payment', 'mockWalletPayments.account', 'postalCollection'])->firstOrFail();
        $walletPayment = $charge->mockWalletPayments
            ->where('status', MockPaymentGateway::STATUS_SUCCESS)
            ->sortByDesc('id')->first();
        $payment = $charge->payment;
        $postal = $charge->postalCollection;
        abort_unless($charge->status === 'paid' && ($postal || $payment || $walletPayment), 404);

        $verifyUrl = null;
        $accountNumber = null;

        if ($postal) {
            abort_unless($postal->amount === $charge->amount && $postal->currency === $charge->currency, 404);
            $reference = $postal->receipt_reference;
            $method = 'مكتب البريد التجريبي';
            $paidAt = $postal->collected_at;
            $verifyUrl = route('public.verify', ['code' => $reference]);
        } else {
            abort_unless($payment
                ? $payment->amount === $charge->amount && $payment->currency === $charge->currency
                : $walletPayment->amount === $charge->amount && $walletPayment->currency === $charge->currency
                    && $walletPayment->user_id === $application->user_id
                    && ($walletPayment->gateway_response['verified'] ?? false) === true, 404);
            $reference = $payment?->receipt_reference ?? $walletPayment->transaction_reference;
            $method = $payment?->method === 'cash' ? 'نقدي مسجل من الموظف المالي'
                : ($payment?->method === 'bank_transfer' ? 'تحويل بنكي تم التحقق منه'
                    : 'محفظة إلكترونية تجريبية — '.$walletPayment?->walletLabel());
            $paidAt = $payment?->paid_at ?? $walletPayment->paid_at;
            $accountNumber = $walletPayment?->account?->account_number;
            $verifyUrl = $walletPayment?->verification_token
                ? route('payments.verify.token', ['token' => $walletPayment->verification_token])
                : route('public.verify', ['code' => $reference]);
        }

        $qrCode = Builder::create()
            ->writer(new SvgWriter)
            ->data($verifyUrl)
            ->size(130)
            ->margin(2)
            ->build()
            ->getDataUri();

        $pdf = app('dompdf.wrapper')
            ->loadView('payments.receipt-pdf', compact('application', 'charge', 'reference', 'method', 'paidAt', 'qrCode', 'verifyUrl', 'accountNumber'))
            ->setPaper('a4', 'portrait')
            ->setOptions(['isRemoteEnabled' => false]);

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="payment-receipt-'.$application->reference.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ]);
    }

    /**
     * التحقق العام من إيصال الدفع الإلكتروني التجريبي عبر رمز QR
     */
    public function verifyPublic(string $token): Response
    {
        $normalized = strtolower(trim($token));
        $hash = hash('sha256', $normalized);

        $payment = MockWalletPayment::with(['application.service', 'charge'])
            ->where('verification_token_hash', $hash)
            ->first();

        $valid = $payment
            && $payment->status === MockPaymentGateway::STATUS_SUCCESS
            && $payment->charge?->status === 'paid'
            && ($payment->gateway_response['verified'] ?? false) === true;

        $refunded = $payment && $payment->status === MockPaymentGateway::STATUS_REFUNDED;

        return response()
            ->view('payments.verify-public', [
                'found' => (bool) $payment,
                'valid' => $valid,
                'refunded' => $refunded,
                'payment' => $payment,
                'checkedAt' => now()->format('Y-m-d H:i'),
            ])
            ->header('Cache-Control', 'no-store, private')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
