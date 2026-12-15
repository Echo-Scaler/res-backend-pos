<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\CashDrawerSession;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentManagementController extends Controller
{
    public function index(Request $request): View
    {
        $restaurant = $request->user()->restaurant;
        $method = $request->query('method');
        $search = $request->query('search');

        $paymentsQuery = Payment::where('restaurant_id', $restaurant->id)
            ->with(['order', 'cashDrawerSession.cashier'])
            ->latest('id');

        if ($method && in_array($method, ['CASH', 'KBZPAY', 'WAVEPAY', 'AYAPAY', 'CBPAY', 'MMQR', 'CARD'], true)) {
            $paymentsQuery->where('payment_method', $method);
        }

        if ($search) {
            $paymentsQuery->where(function ($q) use ($search) {
                $q->where('reference_no', 'like', "%{$search}%")
                    ->orWhere('gateway_txn_id', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('order_number', 'like', "%{$search}%"));
            });
        }

        $payments = $paymentsQuery->paginate(15)->withQueryString();

        $settled = Payment::where('restaurant_id', $restaurant->id)->where('status', 'SUCCESS');
        $stats = [
            'total_volume' => (int) (clone $settled)->sum('amount'),
            'cash_volume' => (int) (clone $settled)->where('payment_method', 'CASH')->sum('amount'),
            'digital_volume' => (int) (clone $settled)->where('payment_method', '!=', 'CASH')->sum('amount'),
            'open_shifts' => CashDrawerSession::where('restaurant_id', $restaurant->id)->where('status', 'OPEN')->count(),
        ];

        $shifts = CashDrawerSession::where('restaurant_id', $restaurant->id)
            ->with('cashier')
            ->latest('id')
            ->take(10)
            ->get();

        return view('admin.payments.index', compact('restaurant', 'payments', 'stats', 'shifts', 'method', 'search'));
    }
}
