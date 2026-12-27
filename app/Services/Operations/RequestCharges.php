<?php

namespace App\Services\Operations;

use App\Models\CitizenServiceRequest;
use App\Models\GovernmentService;
use App\Models\LostCardCase;
use App\Models\ManualPayment;
use App\Models\RequestCharge;
use App\Models\User;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\LostCardWorkflow;
use App\Services\Notifications\CitizenUpdates;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RequestCharges
{
    public function __construct(private LockedRequest $locks) {}

    public static function money(mixed $amount): ?string
    {
        if ((! is_string($amount) && ! is_int($amount)) || ! preg_match('/^(0|[1-9][0-9]{0,9})(?:\.([0-9]{1,2}))?$/D', (string) $amount, $parts)) {
            return null;
        }

        return $parts[1].'.'.str_pad($parts[2] ?? '', 2, '0');
    }

    public function ensure(CitizenServiceRequest $application): ?RequestCharge
    {
        return DB::transaction(function () use ($application) {
            User::whereKey($application->user_id)->lockForUpdate()->firstOrFail();
            GovernmentService::whereKey($application->government_service_id)->lockForUpdate()->firstOrFail();
            $application = CitizenServiceRequest::whereKey($application->id)->lockForUpdate()->firstOrFail();
            $journey = IdentityJourney::applies($application);
            $replacement = LostCardWorkflow::applies($application) && ! $journey;
            $simulatedReplacement = $replacement && LostCardCase::where('application_id', $application->id)
                ->whereNotNull('simulated_police_report_id')
                ->whereNotNull('simulated_publication_request_id')
                ->exists();
            $renewal = DocumentRenewal::applies($application);
            if ($renewal && ! in_array($application->status, ['approved', 'processing', 'completed'], true)) {
                return null;
            }
            if ($replacement && ! $simulatedReplacement && ! in_array($application->status, ['approved', 'processing', 'completed'], true)) {
                return null;
            }
            if ($simulatedReplacement && ! in_array($application->status, ['accepted', 'approved', 'processing', 'completed'], true)) {
                return null;
            }
            if ($journey && ! in_array($application->status, ['accepted', 'approved', 'processing', 'completed'], true)) {
                return null;
            }
            if ($application->service_code === 'license-first-issue' && ! in_array($application->status, ['accepted', 'approved', 'processing'], true)) {
                return null;
            }
            $isBirthCertificate = $application->service_code === 'birth-certificate-first-issue';
            if ($isBirthCertificate) {
                $existing = $application->charge()->first();
                if ($existing) {
                    return $existing;
                }
                if (! in_array($application->status, ['accepted', 'approved'], true)) {
                    return null;
                }
            }
            $existing = $application->charge()->first();
            if ($existing) {
                return $existing;
            }
            if ($application->service_fee === null) {
                return null;
            }
            $amount = self::money($application->service_fee);
            if ($amount === null || ! filled($application->service_currency)) {
                throw ValidationException::withMessages(['charge' => 'بيانات رسم الطلب التاريخية غير مكتملة؛ لا يمكن افتراض رسوم.']);
            }
            $charge = (new RequestCharge)->forceFill(['user_id' => $application->user_id, 'government_service_id' => $application->government_service_id, 'citizen_service_request_id' => $application->id, 'amount' => $amount, 'currency' => $application->service_currency, 'status' => $amount === '0.00' ? 'not_required' : 'due', 'source_reference' => $application->service_snapshot['source_reference'] ?? null]);
            if ($journey || $replacement || $renewal || $isBirthCertificate) {
                $invoice = 'INV-'.Str::ulid();
                if (in_array($application->service_code, ['identity-first-issue', 'identity-renewal', 'identity-lost', 'birth-certificate-first-issue'], true) || $renewal) {
                    do {
                        $invoice = (string) random_int(10000000, 99999999);
                    } while (RequestCharge::where('invoice_number', $invoice)->exists());
                }
                $charge->forceFill(['invoice_number' => $invoice]);
            }
            $charge->save();
            if (! $renewal && ! $journey && ! $simulatedReplacement && ! $isBirthCertificate) {
                app(CitizenUpdates::class)->charge($charge);
            }

            return $charge;
        });
    }

    public function record(User $actor, CitizenServiceRequest $application, array $data): ManualPayment
    {
        try {
            return $this->locks->run($actor, $application, 'recordOperations', function ($actor, $owner, $service, $request) use ($data) {
                if (DocumentRenewal::applies($request)) {
                    throw ValidationException::withMessages(['charge' => 'سدد فاتورة التجديد من مكتب البريد التجريبي.']);
                }
                if (LostCardWorkflow::applies($request)) {
                    throw ValidationException::withMessages(['charge' => 'سدد فاتورة بدل الفاقد عبر البريد التجريبي أو المحفظة.']);
                }
                if (IdentityJourney::applies($request)) {
                    throw ValidationException::withMessages(['charge' => 'سداد رحلة الهوية الجديدة من بوابة البريد فقط.']);
                }
                if ($request->service_code === 'license-first-issue' && ! $actor->canReviewService($service->id, 'can_manage_finance')) {
                    abort(403);
                }
                if ($request->service_code === 'license-first-issue' && ! app(RequestPrerequisites::class)->paymentAvailable($request)) {
                    throw ValidationException::withMessages(['charge' => 'لم يصل طلب رخصة القيادة إلى مرحلة استحقاق الدفع.']);
                }
                $charge = $this->ensure($request);
                if (! $charge || $charge->amount === '0.00') {
                    throw ValidationException::withMessages(['charge' => 'لا يوجد التزام مالي مستحق قابل لتسجيل دفعة.']);
                }
                if (self::money($data['amount']) !== $charge->amount || $data['currency'] !== $charge->currency) {
                    throw ValidationException::withMessages(['amount' => 'المبلغ والعملة يجب أن يطابقا الرسم المستحق بالكامل.']);
                }
                $reference = mb_strtoupper(trim($data['receipt_reference']));
                $receipt = ManualPayment::where('receipt_reference', $reference)->first();
                if ($receipt) {
                    if ($receipt->request_charge_id === $charge->id && $receipt->amount === $charge->amount && $receipt->method === $data['method'] && $receipt->paid_at->toDateString() === $data['paid_at']) {
                        return $receipt;
                    }
                    throw ValidationException::withMessages(['receipt_reference' => 'مرجع الإيصال مستخدم مسبقًا ولا يمكن إعادة استخدامه.']);
                }
                $hasWalletPaid = $charge->mockWalletPayments()->where('status', \App\Services\Payment\MockPaymentGateway::STATUS_SUCCESS)->exists();
                if (! in_array($charge->status, ['due', 'refunded'], true) || $charge->payment()->exists() || $charge->postalCollection()->exists() || $hasWalletPaid) {
                    throw ValidationException::withMessages(['charge' => 'هذا الرسم مسدد بالفعل أو غير قابل للسداد.']);
                }
                $payment = (new ManualPayment)->forceFill(['request_charge_id' => $charge->id, 'amount' => $charge->amount, 'currency' => $charge->currency, 'receipt_reference' => $reference, 'method' => $data['method'], 'paid_at' => $data['paid_at'], 'recorded_by' => $actor->id, 'recorded_at' => now()]);
                $payment->save();
                $charge->forceFill(['status' => 'paid'])->save();
                $this->locks->invalidate($request);
                $this->locks->audit('manual_payment_recorded', $payment->id, $request, $actor);

                return $payment;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['receipt_reference' => 'تعارض تسجيل الإيصال أو سداد متزامن؛ حدّث الصفحة للتحقق.']);
        }
    }
}
