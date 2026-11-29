<?php

namespace App\Http\Controllers;

use App\Models\MockWalletPayment;
use Illuminate\Http\Request;

class AdminMockPaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = MockWalletPayment::with(['application.service', 'application.citizen', 'charge'])
            ->latest('id');

        // تصفية بالبحث (رقم الطلب أو رقم العملية أو الهاتف)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('transaction_reference', 'like', "%{$search}%")
                    ->orWhere('phone_number', 'like', "%{$search}%")
                    ->orWhereHas('application', fn ($appQuery) => $appQuery->where('reference', 'like', "%{$search}%"));
            });
        }

        // تصفية بالمحفظة
        if ($wallet = $request->input('wallet')) {
            $query->where('wallet_type', $wallet);
        }

        // تصفية بالحالة
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $payments = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => MockWalletPayment::count(),
            'success' => MockWalletPayment::where('status', 'SUCCESS')->count(),
            'failed' => MockWalletPayment::where('status', 'FAILED')->count(),
            'pending' => MockWalletPayment::where('status', 'PENDING')->count(),
            'total_amount' => MockWalletPayment::where('status', 'SUCCESS')->sum('amount'),
        ];

        return view('admin.mock-payments.index', compact('payments', 'stats'));
    }
}
