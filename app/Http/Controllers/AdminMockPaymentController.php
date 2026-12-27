<?php

namespace App\Http\Controllers;

use App\Models\GovernmentService;
use App\Models\ManualPayment;
use App\Models\MockWalletAccount;
use App\Models\MockWalletPayment;
use App\Models\PostalCollection;
use App\Services\Oversight\AuditTrail;
use App\Services\Oversight\OperationalReports;
use App\Services\Payment\MockPaymentGateway;
use App\Services\Payment\MockWalletAccountService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMockPaymentController extends Controller
{
    public function __construct(
        private MockPaymentGateway $gateway,
        private MockWalletAccountService $accounts
    ) {}

    public function index(Request $request)
    {
        $query = $this->filteredQuery($request);
        $payments = (clone $query)->paginate(15)->withQueryString();

        $stats = [
            'total' => MockWalletPayment::count(),
            'success' => MockWalletPayment::where('status', MockPaymentGateway::STATUS_SUCCESS)->count(),
            'failed' => MockWalletPayment::where('status', MockPaymentGateway::STATUS_FAILED)->count(),
            'pending' => MockWalletPayment::where('status', MockPaymentGateway::STATUS_PENDING)->count(),
            'cancelled' => MockWalletPayment::where('status', MockPaymentGateway::STATUS_CANCELLED)->count(),
            'refunded' => MockWalletPayment::where('status', MockPaymentGateway::STATUS_REFUNDED)->count(),
            'total_amount' => (float) MockWalletPayment::where('status', MockPaymentGateway::STATUS_SUCCESS)->sum('amount'),
            'refunded_amount' => (float) MockWalletPayment::where('status', MockPaymentGateway::STATUS_REFUNDED)->sum('amount'),
            'jaib_amount' => (float) MockWalletPayment::where('status', MockPaymentGateway::STATUS_SUCCESS)->where('wallet_type', 'jaib')->sum('amount'),
            'jawali_amount' => (float) MockWalletPayment::where('status', MockPaymentGateway::STATUS_SUCCESS)->where('wallet_type', 'jawali')->sum('amount'),
            'manual_count' => ManualPayment::count(),
            'manual_amount' => (float) ManualPayment::sum('amount'),
            'postal_count' => PostalCollection::count(),
            'postal_amount' => (float) PostalCollection::sum('amount'),
        ];

        $serviceBreakdown = DB::table('mock_wallet_payments as p')
            ->join('citizen_service_requests as r', 'r.id', '=', 'p.citizen_service_request_id')
            ->leftJoin('government_services as s', 's.id', '=', 'r.government_service_id')
            ->where('p.status', MockPaymentGateway::STATUS_SUCCESS)
            ->selectRaw('COALESCE(s.name, r.service_name, r.service_code) as service_name, COUNT(*) as tx_count, SUM(p.amount) as total_amount')
            ->groupByRaw('COALESCE(s.name, r.service_name, r.service_code)')
            ->orderByDesc('total_amount')
            ->get();

        $services = GovernmentService::where('is_active', true)->orderBy('id')->get(['id', 'code', 'name']);
        $walletAccounts = MockWalletAccount::with('user:id,name')->latest('id')->limit(30)->get();

        return response()
            ->view('admin.mock-payments.index', compact('payments', 'stats', 'serviceBreakdown', 'services', 'walletAccounts'))
            ->header('Cache-Control', 'no-store, private');
    }

    public function refund(Request $request, MockWalletPayment $payment): RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $refunded = $this->gateway->refundPayment($payment, $request->user(), $validated['reason']);

        return back()->with('status', "تم استرداد العملية {$refunded->transaction_reference} بنجاح (مرجع الاسترداد: {$refunded->refund_reference}).");
    }

    public function topUp(Request $request, MockWalletAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:1', 'max:500000'],
            'description' => ['nullable', 'string', 'max:200'],
        ]);

        $tx = $this->accounts->topUp(
            $account,
            (string) $validated['amount'],
            $request->user(),
            $validated['description'] ?? 'شحن رصيد تجريبي من لوحة الإدارة'
        );

        return back()->with('status', "تم شحن المحفظة {$account->account_number} بمبلغ {$tx->amount} {$tx->currency}. الرصيد الحالي: {$tx->balance_after} {$tx->currency}.");
    }

    public function updateWalletStatus(Request $request, MockWalletAccount $account): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:active,frozen,suspended'],
        ]);

        $updated = $this->accounts->updateStatus($account, $validated['status'], $request->user());

        return back()->with('status', "تم تحديث حالة المحفظة {$updated->account_number} إلى: {$updated->statusLabel()}.");
    }

    public function export(Request $request)
    {
        $rows = $this->filteredQuery($request)->limit(2000)->get();

        app(AuditTrail::class)->record(
            'mock_wallet.report_exported',
            'report',
            null,
            $request->user(),
            changes: ['count' => $rows->count()]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $write = fn ($row) => fputcsv($out, array_map([OperationalReports::class, 'csvCell'], $row), ',', '"', '');

            $write(['التقرير المالي لعمليات الدفع الإلكتروني التجريبي', now()->toDateTimeString()]);
            $write([
                'الرقم المرجعي',
                'رقم الطلب',
                'الخدمة',
                'المواطن',
                'المحفظة',
                'المبلغ',
                'العملة',
                'الحالة',
                'تاريخ السداد',
                'مرجع الاسترداد',
                'سبب الفشل/الاسترداد',
            ]);

            foreach ($rows as $p) {
                $write([
                    $p->transaction_reference,
                    $p->application?->reference ?? '—',
                    $p->application?->service?->name ?? $p->application?->service_name ?? '—',
                    $p->application?->citizen?->name ?? $p->user?->name ?? '—',
                    $p->walletLabel(),
                    $p->amount,
                    $p->currency,
                    $p->statusLabel(),
                    $p->paid_at?->format('Y-m-d H:i') ?? '—',
                    $p->refund_reference ?? '—',
                    $p->refund_reason ?? $p->failure_reason ?? '—',
                ]);
            }
            fclose($out);
        }, 'mock-payments-report-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function filteredQuery(Request $request)
    {
        $query = MockWalletPayment::with(['application.service', 'application.citizen', 'application.issuedDocument', 'charge', 'account'])
            ->latest('id');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('refund_reference', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhereHas('application', fn ($appQuery) => $appQuery->where('reference', 'like', "%{$search}%"));
            });
        }

        if ($wallet = $request->input('wallet')) {
            $query->where('wallet_type', $wallet);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($serviceId = $request->input('service_id')) {
            $query->whereHas('application', fn ($q) => $q->where('government_service_id', (int) $serviceId));
        }

        if ($from = $request->input('from')) {
            $query->whereDate('created_at', '>=', $from);
        }

        if ($to = $request->input('to')) {
            $query->whereDate('created_at', '<=', $to);
        }

        return $query;
    }
}
