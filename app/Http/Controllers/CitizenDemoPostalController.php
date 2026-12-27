<?php

namespace App\Http\Controllers;

use App\Models\CitizenServiceRequest;
use App\Models\PostalCollector;
use App\Models\PostalOffice;
use App\Models\RequestCharge;
use App\Services\DocumentRenewal;
use App\Services\Identity\IdentityJourney;
use App\Services\LostCardWorkflow;
use App\Services\Postal\PostalCollections;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CitizenDemoPostalController extends Controller
{
    public function show(Request $request)
    {
        $this->authorizeSimulation($request);
        $invoice = $request->validate(['invoice' => ['nullable', 'string', 'max:50']])['invoice'] ?? '';

        return redirect()->route('citizen.dashboard', ['tools' => 'citizen-postal', 'invoice' => $invoice ?: null])
            ->header('Cache-Control', 'no-store, private');
    }

    public function pay(Request $request, PostalCollections $collections)
    {
        $this->authorizeSimulation($request);
        $data = $request->validate(['invoice' => ['required', 'string', 'max:50'], 'operation_token' => ['required', 'uuid'], 'amount' => ['missing']]);
        $invoice = str_replace(
            preg_split('//u', '٠١٢٣٤٥٦٧٨٩۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789'),
            strtoupper(trim($data['invoice']))
        );
        $charge = RequestCharge::where('user_id', $request->user()->id)
            ->where('invoice_number', $invoice)
            ->whereHas('application', fn ($query) => $query->whereIn('service_code', ['identity-first-issue', 'identity-renewal', 'identity-lost', ...DocumentRenewal::CODES]))->first();

        if (! $charge && preg_match('/^PAY-0*(\d+)$/', $invoice, $matches)) {
            $appId = (int) $matches[1];
            $charge = RequestCharge::where('user_id', $request->user()->id)
                ->where('citizen_service_request_id', $appId)
                ->whereNotNull('invoice_number')
                ->whereHas('application', fn ($query) => $query->whereIn('service_code', ['identity-first-issue', 'identity-renewal', 'identity-lost', ...DocumentRenewal::CODES]))
                ->first();

            if (! $charge) {
                $pendingApp = CitizenServiceRequest::where('user_id', $request->user()->id)
                    ->whereKey($appId)
                    ->first();
                if ($pendingApp && in_array($pendingApp->status, ['submitted', 'under_review'], true)) {
                    throw ValidationException::withMessages([
                        'invoice' => 'طلبك رقم '.$pendingApp->reference.' لا يزال بانتظار مراجعة وموافقة الموظف المختص. فور موافقة الموظف سيصلك إشعار برقم فاتورة السداد الفعلي (8 أرقام) لإتمام الدفع عبر مكتب البريد التجريبي.',
                    ]);
                }
            }
        }
        if (! $charge || (! IdentityJourney::applies($charge->application)
                && ! LostCardWorkflow::applies($charge->application)
                && ! DocumentRenewal::applies($charge->application))) {
            throw ValidationException::withMessages(['invoice' => 'أدخل رقم فاتورة السداد المرتبط بحسابك. يُتاح رقم الفاتورة بعد مراجعة الطلب وحجز الموعد.']);
        }
        $office = PostalOffice::firstOrCreate(['code' => 'DEMO-ONLINE'], [
            'name' => 'مكتب البريد التجريبي الإلكتروني', 'area' => 'المحاكاة', 'address' => 'بوابة المنصة', 'status' => 'active',
        ]);
        $collector = PostalCollector::firstOrCreate(['username' => 'demo_online_gateway'], [
            'postal_office_id' => $office->id, 'name' => 'بوابة الدفع التجريبية',
            'password' => Str::random(64), 'is_active' => true, 'can_collect' => true,
        ]);
        abort_unless($collector->postal_office_id === $office->id, 409);
        $receipt = $collections->collect($collector, $charge, $data, $request->user());
        $receiptDetails = [
            'receipt_reference' => $receipt->receipt_reference,
            'invoice_number' => $charge->invoice_number,
            'amount' => $receipt->amount,
            'currency' => $receipt->currency,
            'paid_at' => $receipt->collected_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i'),
        ];
        if ($request->expectsJson()) {
            return response()->json(['status' => 'paid'] + $receiptDetails)
                ->header('Cache-Control', 'no-store, private')
                ->header('X-Postal-Operation-Token', (string) Str::uuid());
        }

        return redirect()->route('citizen.dashboard', ['tools' => 'citizen-postal'])->with('demoPostalReceipt', $receiptDetails);
    }

    private function authorizeSimulation(Request $request): void
    {
        abort_unless(PostalCollections::citizenSimulationEnabled() && $request->user()->is_active, 404);
    }
}
