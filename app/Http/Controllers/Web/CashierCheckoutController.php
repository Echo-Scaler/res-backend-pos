<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\SettleOrderRequest;
use App\Http\Requests\Pos\SplitOrderBillRequest;
use App\Http\Resources\Pos\CashierOrderResource;
use App\Http\Resources\Pos\ReceiptResource;
use App\Models\AuditLog;
use App\Models\CashDrawerSession;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Services\InventoryLedgerService;
use App\Services\KdsDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CashierCheckoutController extends Controller
{
    /**
     * Display the Real Cashier Register Dashboard with active tables & drawer status.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $restaurant = $user->restaurant;

        $activeSession = CashDrawerSession::where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->where('status', 'OPEN')
            ->latest('id')
            ->first();

        // Get dining tables that are currently occupied or billing
        $activeTables = DiningTable::where('restaurant_id', $restaurant->id)
            ->whereIn('status', ['OCCUPIED', 'BILLING'])
            ->with(['currentOrder.items'])
            ->orderByRaw("CASE WHEN status = 'BILLING' THEN 1 ELSE 2 END")
            ->orderBy('table_number')
            ->get();

        // Today's completed transactions count and sales for register KPI
        $completedOrdersToday = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', today())
            ->where('status', 'COMPLETED');

        $register = [
            'status' => $activeSession ? 'OPEN' : 'CLOSED',
            'terminal_id' => $activeSession ? $activeSession->terminal_code : 'POS-REG-01',
            'opening_balance' => $activeSession ? number_format($activeSession->opening_float, 0).' MMK' : '0 MMK',
            'current_sales' => $activeSession ? number_format($activeSession->cash_sales + $activeSession->digital_sales, 0).' MMK' : '0 MMK',
            'cash_sales' => $activeSession ? number_format($activeSession->cash_sales, 0).' MMK' : '0 MMK',
            'digital_sales' => $activeSession ? number_format($activeSession->digital_sales, 0).' MMK' : '0 MMK',
            'expected_cash' => $activeSession ? number_format($activeSession->expected_cash, 0).' MMK' : '0 MMK',
            'transactions_count' => $completedOrdersToday->count(),
            'pending_billing_count' => $activeTables->where('status', 'BILLING')->count(),
        ];

        $recentOrders = Order::where('restaurant_id', $restaurant->id)
            ->where('status', 'COMPLETED')
            ->latest('updated_at')
            ->take(5)
            ->get();

        $pendingKioskOrders = Order::where('restaurant_id', $restaurant->id)
            ->where('channel', 'KIOSK')
            ->where('status', 'PENDING')
            ->where('payment_status', 'UNPAID')
            ->with('items')
            ->latest('id')
            ->get();

        return view('admin.roles.cashier', compact('user', 'restaurant', 'activeSession', 'activeTables', 'register', 'recentOrders', 'pendingKioskOrders'));
    }

    /**
     * Live polling endpoint for real-time Counter POS updates (tables & Kiosk cash queue).
     */
    public function liveState(Request $request): JsonResponse
    {
        $restaurantId = $request->user()->restaurant_id;

        $activeTables = DiningTable::where('restaurant_id', $restaurantId)
            ->whereIn('status', ['OCCUPIED', 'BILLING'])
            ->with('currentOrder')
            ->orderBy('table_number')
            ->get()
            ->map(fn (DiningTable $t) => [
                'id' => $t->id,
                'table_number' => $t->table_number,
                'status' => $t->status,
                'order_id' => $t->current_order_id,
                'order_number' => $t->currentOrder?->order_number,
                'total_amount' => (int) ($t->currentOrder?->total_amount ?? 0),
            ]);

        $pendingKioskOrders = Order::where('restaurant_id', $restaurantId)
            ->where('channel', 'KIOSK')
            ->where('status', 'PENDING')
            ->where('payment_status', 'UNPAID')
            ->latest('id')
            ->get(['id', 'order_number', 'pickup_token', 'total_amount', 'created_at']);

        return response()->json([
            'success' => true,
            'active_tables' => $activeTables,
            'pending_kiosk_orders' => $pendingKioskOrders,
            'pending_billing_count' => $activeTables->where('status', 'BILLING')->count(),
            'signature' => md5($activeTables->toJson().$pendingKioskOrders->toJson()),
        ]);
    }

    /**
     * Get JSON order details for checkout modal calculation.
     */
    public function getOrderDetails(Order $order, Request $request): JsonResponse
    {
        $user = $request->user();
        if ($order->restaurant_id !== $user->restaurant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $order->load(['items', 'restaurant']);

        return response()->json([
            'success' => true,
            'order' => new CashierOrderResource($order),
        ]);
    }

    /**
     * Settle active table bill with Cash / KBZPay / WavePay / Card.
     */
    public function settleOrder(SettleOrderRequest $request, Order $order): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $restaurant = $user->restaurant;

        if ($order->restaurant_id !== $restaurant->id) {
            abort(403, 'Unauthorized order settlement.');
        }

        if ($order->status === 'COMPLETED' || $order->payment_status === 'PAID') {
            $msg = 'ဤအော်ဒါသည် ငွေရှင်းပြီးစီးပြီး ဖြစ်ပါသည်။';
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => $msg], 422);
            }

            return redirect()->back()->with('error', $msg);
        }

        $activeSession = CashDrawerSession::where('restaurant_id', $restaurant->id)
            ->where('user_id', $user->id)
            ->where('status', 'OPEN')
            ->first();

        return DB::transaction(function () use ($request, $order, $restaurant, $user, $activeSession) {
            // Calculate Discount
            $discountType = $request->input('discount_type', 'NONE');
            $discountValue = (float) $request->input('discount_value', 0);
            $discountAmount = 0;

            if ($discountType === 'PERCENT' && $discountValue > 0) {
                $discountAmount = (int) round($order->subtotal * ($discountValue / 100));
            } elseif ($discountType === 'FIXED' && $discountValue > 0) {
                $discountAmount = (int) min($order->subtotal, $discountValue);
            }

            $taxableSubtotal = max(0, $order->subtotal - $discountAmount);
            // 5% Commercial Tax
            $taxAmount = (int) round($taxableSubtotal * 0.05);
            $totalDue = $taxableSubtotal + $taxAmount;

            $method = $request->input('payment_method');
            $tendered = (int) $request->input('amount_tendered', $totalDue);
            $changeAmount = 0;

            if ($method === 'CASH') {
                if ($tendered < $totalDue) {
                    throw new \InvalidArgumentException('ပေးချေငွေ ('.number_format($tendered, 0).' MMK) သည် ကျသင့်ငွေ ('.number_format($totalDue, 0).' MMK) ထက် နည်းနေပါသည်။');
                }
                $changeAmount = $tendered - $totalDue;

                Payment::create([
                    'restaurant_id' => $restaurant->id,
                    'order_id' => $order->id,
                    'cash_drawer_session_id' => $activeSession?->id,
                    'payment_method' => 'CASH',
                    'amount' => $totalDue,
                    'tendered_amount' => $tendered,
                    'change_amount' => $changeAmount,
                    'status' => 'SUCCESS',
                    'reference_no' => 'CASH-'.now()->format('His'),
                ]);
            } elseif ($method === 'SPLIT') {
                $cashPart = (int) $request->input('split_cash_amount', 0);
                $digitalPart = (int) $request->input('split_digital_amount', 0);
                $digitalMethod = $request->input('split_digital_method', 'KBZPAY');
                $digitalRef = $request->input('split_digital_ref');

                if (($cashPart + $digitalPart) < $totalDue) {
                    throw new \InvalidArgumentException('Split ငွေပေးချေမှု ပေါင်းလဒ်သည် စုစုပေါင်း ကျသင့်ငွေနှင့် မပြည့်မီပါ။');
                }

                if ($cashPart > 0) {
                    Payment::create([
                        'restaurant_id' => $restaurant->id,
                        'order_id' => $order->id,
                        'cash_drawer_session_id' => $activeSession?->id,
                        'payment_method' => 'CASH',
                        'amount' => $cashPart,
                        'tendered_amount' => $cashPart,
                        'change_amount' => 0,
                        'status' => 'SUCCESS',
                        'reference_no' => 'SPLIT-CASH-'.now()->format('His'),
                    ]);
                }

                if ($digitalPart > 0) {
                    Payment::create([
                        'restaurant_id' => $restaurant->id,
                        'order_id' => $order->id,
                        'cash_drawer_session_id' => $activeSession?->id,
                        'payment_method' => $digitalMethod,
                        'amount' => $digitalPart,
                        'tendered_amount' => $digitalPart,
                        'change_amount' => 0,
                        'status' => 'SUCCESS',
                        'reference_no' => $digitalRef ?? $digitalMethod.'-'.now()->format('His'),
                    ]);
                }
            } else {
                // Digital single payment (KBZPAY, WAVEPAY, CARD)
                Payment::create([
                    'restaurant_id' => $restaurant->id,
                    'order_id' => $order->id,
                    'cash_drawer_session_id' => $activeSession?->id,
                    'payment_method' => $method,
                    'amount' => $totalDue,
                    'tendered_amount' => $totalDue,
                    'change_amount' => 0,
                    'status' => 'SUCCESS',
                    'reference_no' => $request->input('reference_no') ?? $method.'-'.now()->format('His'),
                ]);
            }

            // Update Order
            $order->update([
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalDue,
                'paid_amount' => $totalDue,
                'status' => 'COMPLETED',
                'payment_status' => 'PAID',
                'cash_drawer_session_id' => $activeSession?->id,
            ]);

            // Release Dining Table to VACANT and rotate QR token to block post-departure orders
            $table = DiningTable::where('restaurant_id', $restaurant->id)
                ->where('table_number', $order->table_number)
                ->first();

            if ($table) {
                $table->update([
                    'status' => 'VACANT',
                    'current_order_id' => null,
                ]);
                $table->regenerateQrToken();
            }

            app(InventoryLedgerService::class)->deductForOrder($order, $user->id);

            if ($order->kdsTickets()->doesntExist()) {
                app(KdsDispatchService::class)->dispatch($order);
            }

            // Recalculate Cashier Session
            $activeSession?->recalculate();

            AuditLog::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'action' => 'SETTLE_ORDER_BILL',
                'description' => "Cashier {$user->name} settled Order #{$order->order_number} for Table {$order->table_number} (".number_format($totalDue, 0)." MMK via {$method})",
                'ip_address' => $request->ip(),
            ]);

            $receiptUrl = route('cashier.orders.receipt', $order);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => "Order #{$order->order_number} ငွေရှင်းပြီးစီးပါပြီ။ ပြန်အမ်းငွေ: ".number_format($changeAmount, 0).' MMK',
                    'receipt_url' => $receiptUrl,
                    'order' => new ReceiptResource($order->fresh(['items', 'restaurant', 'payments', 'cashDrawerSession.cashier'])),
                ]);
            }

            return redirect()->route('cashier.orders.receipt', $order)
                ->with('success', "Order #{$order->order_number} ငွေရှင်းပြီးစီးပါပြီ။");
        });
    }

    /**
     * Zero-Penny-Drift N-Way Equal Split-Bill calculation in integer MMK.
     */
    public function splitBill(SplitOrderBillRequest $request, Order $order): JsonResponse
    {
        $user = $request->user();
        if ($order->restaurant_id !== $user->restaurant_id) {
            return response()->json(['success' => false, 'message' => 'Unauthorized access.'], 403);
        }

        $splitCount = (int) $request->validated('split_count');
        $total = (int) $order->total_amount;
        $baseShare = intdiv($total, $splitCount);
        $remainder = $total % $splitCount;

        $shares = [];
        for ($i = 0; $i < $splitCount; $i++) {
            $amount = $baseShare + ($i < $remainder ? 1 : 0);
            $shares[] = [
                'guest_index' => $i + 1,
                'amount' => $amount,
                'amount_formatted' => number_format($amount, 0).' MMK',
            ];
        }

        return response()->json([
            'success' => true,
            'order_number' => $order->order_number,
            'total_amount' => $total,
            'split_count' => $splitCount,
            'shares' => $shares,
        ]);
    }

    /**
     * Print Official 80mm Thermal Receipt (Tax Invoice & Bill).
     */
    public function printReceipt(Order $order, Request $request): View
    {
        $user = $request->user();
        if ($order->restaurant_id !== $user->restaurant_id) {
            abort(403, 'Unauthorized receipt access.');
        }

        $order->load(['items', 'restaurant', 'payments', 'staff', 'cashDrawerSession.cashier']);

        return view('admin.orders.print-receipt', compact('order'));
    }
}
