<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\SettleKioskOrderRequest;
use App\Http\Requests\Pos\StoreKioskTakeawayOrderRequest;
use App\Http\Requests\Pos\VoidKioskOrderItemRequest;
use App\Http\Resources\Pos\ReceiptResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\InventoryLedgerService;
use App\Services\KdsDispatchService;
use App\Services\OrderPricingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class SelfCheckoutKioskController extends Controller
{
    public static function signTerminalToken(int $restaurantId): string
    {
        return hash_hmac('sha256', "kiosk:{$restaurantId}", (string) config('app.key'));
    }

    private function hasValidTerminalToken(int $restaurantId, ?string $token): bool
    {
        return $restaurantId > 0 && is_string($token) && hash_equals(self::signTerminalToken($restaurantId), $token);
    }

    /**
     * Render the Self-Checkout Kiosk UI (Hybrid: Takeaway Pre-Pay + Dine-In Bill Scan).
     */
    public function index(Request $request): View
    {
        $restaurant = $request->user()?->restaurant ?? Restaurant::firstOrFail();
        $categories = Category::where('restaurant_id', $restaurant->id)
            ->with(['products' => fn ($q) => $q->where('is_available', true)])
            ->get();
        $kioskToken = self::signTerminalToken($restaurant->id);

        return view('kiosk.index', compact('restaurant', 'categories', 'kioskToken'));
    }

    /**
     * Lookup an unpaid Dine-In order by Order Number (scanned from Bill Slip barcode).
     */
    public function lookupOrder(Request $request, string $orderNumber): JsonResponse
    {
        $restaurantId = $request->integer('restaurant_id');
        if ($restaurantId <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Kiosk restaurant_id is required.',
            ], 422);
        }

        if (! $this->hasValidTerminalToken($restaurantId, $request->query('kiosk_token') ?: $request->header('X-Kiosk-Token'))) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_KIOSK_TOKEN',
                'message' => 'Unauthorized Kiosk terminal.',
            ], 403);
        }

        $order = Order::where('order_number', trim($orderNumber))
            ->where('restaurant_id', $restaurantId)
            ->with(['items', 'restaurant'])
            ->first();

        if (! $order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found. Please check the bill slip barcode.',
            ], 404);
        }

        if ($order->status === 'COMPLETED' || $order->payment_status === 'PAID') {
            return response()->json([
                'success' => false,
                'message' => "Order #{$order->order_number} is already paid.",
            ], 422);
        }

        return response()->json([
            'success' => true,
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'table_number' => $order->table_number,
                'subtotal' => $order->subtotal,
                'tax_amount' => $order->tax_amount,
                'service_charge' => $order->service_charge,
                'total_amount' => $order->total_amount,
                'items' => $order->items->where('is_voided', false)->values()->map(fn ($i) => [
                    'id' => $i->id,
                    'item_name' => $i->item_name,
                    'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price,
                    'subtotal' => $i->subtotal,
                ]),
            ],
        ]);
    }

    /**
     * Create and settle (or route to cash counter) a Takeaway Pre-Pay Kiosk order.
     */
    public function storeTakeaway(
        StoreKioskTakeawayOrderRequest $request,
        OrderPricingService $pricingService,
        KdsDispatchService $kdsDispatchService,
        InventoryLedgerService $inventoryLedgerService,
    ): JsonResponse {
        $validated = $request->validated();
        if (! $this->hasValidTerminalToken((int) $validated['restaurant_id'], $request->input('kiosk_token') ?: $request->header('X-Kiosk-Token'))) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_KIOSK_TOKEN',
                'message' => 'Unauthorized Kiosk terminal.',
            ], 403);
        }

        $idempotencyKey = $validated['idempotency_key'];

        $existing = Order::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return response()->json([
                'success' => true,
                'message' => "Order #{$existing->order_number} already processed.",
                'pickup_token' => $existing->pickup_token,
                'order' => new ReceiptResource($existing->fresh(['items', 'restaurant', 'payments'])),
            ]);
        }

        $restaurant = Restaurant::findOrFail($validated['restaurant_id']);

        return DB::transaction(function () use ($validated, $restaurant, $idempotencyKey, $request, $pricingService, $kdsDispatchService, $inventoryLedgerService) {
            $subtotal = 0;
            $requiresAgeCheck = false;
            $itemsToInsert = [];

            foreach ($validated['items'] as $item) {
                $product = Product::where('restaurant_id', $restaurant->id)
                    ->where('id', $item['product_id'])
                    ->where('is_available', true)
                    ->firstOrFail();

                if ($product->is_age_restricted) {
                    $requiresAgeCheck = true;
                }

                $qty = (int) $item['quantity'];
                $lineSubtotal = $product->price * $qty;
                $subtotal += $lineSubtotal;
                $costPrice = $product->cost_price ?? 0;

                $itemsToInsert[] = [
                    'product_id' => $product->id,
                    'category_id' => $product->category_id,
                    'item_name' => $product->name,
                    'is_alcohol' => (bool) $product->is_age_restricted,
                    'quantity' => $qty,
                    'unit_price' => $product->price,
                    'cost_price' => $costPrice,
                    'subtotal' => $lineSubtotal,
                    'profit' => ($product->price - $costPrice) * $qty,
                    'special_notes' => $item['special_notes'] ?? null,
                    'is_cooked' => false,
                    'is_verified' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            $approverId = null;
            if ($requiresAgeCheck) {
                $pin = $validated['attendant_pin'] ?? null;
                $approver = $this->verifyAttendantPin($restaurant->id, $pin);
                if (! $approver) {
                    return response()->json([
                        'success' => false,
                        'code' => 'ATTENDANT_APPROVAL_REQUIRED',
                        'message' => 'Age-restricted item detected. Staff PIN approval is required.',
                    ], 422);
                }
                $approverId = $approver->id;
            }

            $paymentMethod = $validated['payment_method'];
            $isCashCounter = $paymentMethod === 'CASH_COUNTER';
            $pricing = $pricingService->calculateTotals(
                subtotal: $subtotal,
                discountAmount: 0,
                channel: 'takeaway',
                paymentMethod: $isCashCounter ? 'cash' : 'digital',
                restaurant: $restaurant,
            );

            $todayCount = Order::where('restaurant_id', $restaurant->id)
                ->whereDate('created_at', today())
                ->lockForUpdate()
                ->count();
            $orderNumber = 'ORD-'.now()->format('Ymd').'-'.str_pad($todayCount + 1, 4, '0', STR_PAD_LEFT);
            $pickupToken = 'T-'.str_pad(($todayCount % 999) + 1, 3, '0', STR_PAD_LEFT);

            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'order_number' => $orderNumber,
                'idempotency_key' => $idempotencyKey,
                'pickup_token' => $pickupToken,
                'kiosk_terminal_id' => $validated['kiosk_terminal_id'] ?? 'KIOSK-01',
                'order_type' => 'TAKEAWAY',
                'channel' => 'KIOSK',
                'subtotal' => $pricing['subtotal'],
                'discount_amount' => 0,
                'tax_amount' => $pricing['tax_amount'],
                'service_charge' => $pricing['service_charge'],
                'total_amount' => $pricing['total_amount'],
                'paid_amount' => $isCashCounter ? 0 : $pricing['total_amount'],
                'status' => $isCashCounter ? 'PENDING' : 'COMPLETED',
                'kitchen_status' => 'PENDING_COOK',
                'payment_status' => $isCashCounter ? 'UNPAID' : 'PAID',
                'approved_by' => $approverId,
                'reprint_count' => 0,
            ]);

            $createdItems = collect();
            foreach ($itemsToInsert as $row) {
                $row['order_id'] = $order->id;
                $createdItems->push(OrderItem::create($row));
            }

            if (! $isCashCounter) {
                Payment::create([
                    'restaurant_id' => $restaurant->id,
                    'order_id' => $order->id,
                    'idempotency_key' => $idempotencyKey.'-PAY',
                    'payment_method' => $paymentMethod,
                    'amount' => $pricing['total_amount'],
                    'tendered_amount' => $pricing['total_amount'],
                    'change_amount' => 0,
                    'status' => 'SUCCESS',
                    'reference_no' => $validated['reference_no'] ?? $paymentMethod.'-'.now()->format('His'),
                    'gateway_provider' => $paymentMethod,
                    'terminal_serial' => $validated['kiosk_terminal_id'] ?? 'KIOSK-01',
                ]);

                $kdsDispatchService->dispatch($order, $createdItems);
                $inventoryLedgerService->deductForOrder($order, $approverId);
            }

            AuditLog::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $approverId,
                'user_name' => 'Self-Checkout Kiosk',
                'action' => $isCashCounter ? 'KIOSK_CASH_FALLBACK' : 'KIOSK_TAKEAWAY_ORDER',
                'description' => "Kiosk Takeaway Order #{$order->order_number} (Token {$pickupToken}, {$pricing['total_amount']} MMK via {$paymentMethod})",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => $isCashCounter
                    ? "Please pay at the Cashier Counter with Order #{$order->order_number}."
                    : "Payment confirmed! Your Pickup Token is {$pickupToken}.",
                'pickup_token' => $pickupToken,
                'cash_fallback' => $isCashCounter,
                'order' => new ReceiptResource($order->fresh(['items', 'restaurant', 'payments'])),
            ]);
        });
    }

    /**
     * Settle an existing Dine-In order at the Self-Checkout Kiosk (or route Cash Fallback to Cashier).
     */
    public function settleOrder(
        SettleKioskOrderRequest $request,
        Order $order,
        InventoryLedgerService $inventoryLedgerService,
    ): JsonResponse {
        $validated = $request->validated();
        $restaurantId = (int) $validated['restaurant_id'];
        if (! $this->hasValidTerminalToken($restaurantId, $request->input('kiosk_token') ?: $request->header('X-Kiosk-Token')) || $order->restaurant_id !== $restaurantId) {
            return response()->json(['success' => false, 'code' => 'INVALID_KIOSK_TOKEN', 'message' => 'Unauthorized order terminal.'], 403);
        }
        $idempotencyKey = $validated['idempotency_key'];

        $existingPayment = Payment::where('idempotency_key', $idempotencyKey)->first();
        if ($existingPayment) {
            return response()->json([
                'success' => true,
                'message' => "Order #{$order->order_number} already settled.",
                'order' => new ReceiptResource($order->fresh(['items', 'restaurant', 'payments'])),
            ]);
        }

        if ($order->status === 'COMPLETED' || $order->payment_status === 'PAID') {
            return response()->json([
                'success' => false,
                'message' => "Order #{$order->order_number} is already paid.",
            ], 422);
        }

        $paymentMethod = $validated['payment_method'];
        if ($paymentMethod === 'CASH_COUNTER') {
            if ($order->table_number) {
                DiningTable::where('restaurant_id', $order->restaurant_id)
                    ->where('table_number', $order->table_number)
                    ->update(['status' => 'BILLING']);
            }

            return response()->json([
                'success' => true,
                'cash_fallback' => true,
                'message' => "Please proceed to the Cashier Counter to pay cash for Order #{$order->order_number}.",
            ]);
        }

        return DB::transaction(function () use ($order, $validated, $idempotencyKey, $paymentMethod, $request, $inventoryLedgerService) {
            Payment::create([
                'restaurant_id' => $order->restaurant_id,
                'order_id' => $order->id,
                'idempotency_key' => $idempotencyKey,
                'payment_method' => $paymentMethod,
                'amount' => $order->total_amount,
                'tendered_amount' => $order->total_amount,
                'change_amount' => 0,
                'status' => 'SUCCESS',
                'reference_no' => $validated['reference_no'] ?? $paymentMethod.'-'.now()->format('His'),
                'gateway_provider' => $paymentMethod,
                'gateway_txn_id' => $validated['gateway_txn_id'] ?? null,
                'masked_pan_last4' => $validated['masked_pan_last4'] ?? null,
                'terminal_serial' => $validated['kiosk_terminal_id'] ?? 'KIOSK-01',
            ]);

            $order->update([
                'paid_amount' => $order->total_amount,
                'status' => 'COMPLETED',
                'payment_status' => 'PAID',
                'kiosk_terminal_id' => $validated['kiosk_terminal_id'] ?? 'KIOSK-01',
            ]);

            if ($order->table_number) {
                $table = DiningTable::where('restaurant_id', $order->restaurant_id)
                    ->where('table_number', $order->table_number)
                    ->first();

                if ($table) {
                    $table->update([
                        'status' => 'VACANT',
                        'current_order_id' => null,
                    ]);
                    $table->regenerateQrToken();
                }
            }

            $inventoryLedgerService->deductForOrder($order);

            AuditLog::create([
                'restaurant_id' => $order->restaurant_id,
                'user_id' => null,
                'user_name' => 'Self-Checkout Kiosk',
                'action' => 'KIOSK_SETTLE_ORDER',
                'description' => "Kiosk settled Order #{$order->order_number} ({$order->total_amount} MMK via {$paymentMethod})",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'cash_fallback' => false,
                'message' => "Thank you! Order #{$order->order_number} payment complete.",
                'order' => new ReceiptResource($order->fresh(['items', 'restaurant', 'payments'])),
            ]);
        });
    }

    /**
     * Staff Override Mode: Void/cancel an item on an unpaid Dine-In order with Staff PIN verification.
     */
    public function voidOrderItem(VoidKioskOrderItemRequest $request, Order $order): JsonResponse
    {
        $validated = $request->validated();
        $restaurantId = (int) $validated['restaurant_id'];
        if (! $this->hasValidTerminalToken($restaurantId, $request->input('kiosk_token') ?: $request->header('X-Kiosk-Token')) || $order->restaurant_id !== $restaurantId) {
            return response()->json(['success' => false, 'code' => 'INVALID_KIOSK_TOKEN', 'message' => 'Unauthorized order terminal.'], 403);
        }

        if ($order->status === 'COMPLETED' || $order->payment_status === 'PAID') {
            return response()->json([
                'success' => false,
                'message' => 'Cannot void items on an already settled order.',
            ], 422);
        }
        $approver = $this->verifyAttendantPin($order->restaurant_id, $validated['attendant_pin']);
        if (! $approver) {
            return response()->json([
                'success' => false,
                'code' => 'INVALID_STAFF_PIN',
                'message' => 'Invalid Staff PIN. Only authorized staff can void items.',
            ], 422);
        }

        $item = $order->items()
            ->where('id', $validated['order_item_id'])
            ->where('is_voided', false)
            ->firstOrFail();

        DB::transaction(function () use ($order, $item, $approver, $validated, $request): void {
            $item->update([
                'is_voided' => true,
                'voided_by' => $approver->id,
                'void_reason' => $validated['void_reason'],
            ]);

            $newSubtotal = (int) $order->items()->where('is_voided', false)->sum('subtotal');
            $taxable = max(0, $newSubtotal - $order->discount_amount);
            $newTax = (int) round($taxable * 0.05);
            $newTotal = $taxable + $newTax;

            $order->update([
                'subtotal' => $newSubtotal,
                'tax_amount' => $newTax,
                'total_amount' => $newTotal,
            ]);

            AuditLog::create([
                'restaurant_id' => $order->restaurant_id,
                'user_id' => $approver->id,
                'user_name' => $approver->name,
                'action' => 'KIOSK_ITEM_VOIDED',
                'description' => "Staff {$approver->name} voided '{$item->item_name}' on Order #{$order->order_number}. Reason: {$validated['void_reason']}",
                'ip_address' => $request->ip(),
            ]);
        });

        $order->refresh()->load('items');

        return response()->json([
            'success' => true,
            'message' => "Item '{$item->item_name}' voided by {$approver->name}.",
            'order' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'table_number' => $order->table_number,
                'total_amount' => $order->total_amount,
                'items' => $order->items->where('is_voided', false)->values()->map(fn ($i) => [
                    'id' => $i->id,
                    'item_name' => $i->item_name,
                    'quantity' => $i->quantity,
                    'unit_price' => $i->unit_price,
                    'subtotal' => $i->subtotal,
                ]),
            ],
        ]);
    }

    private function verifyAttendantPin(int $restaurantId, ?string $pin): ?User
    {
        if (! $pin) {
            return null;
        }

        $candidates = User::where('restaurant_id', $restaurantId)
            ->whereNotNull('pin_code')
            ->get();

        foreach ($candidates as $candidate) {
            if (Hash::check($pin, $candidate->pin_code) && $candidate->hasAnyRole(['OWNER', 'MANAGER', 'STAFF'])) {
                return $candidate;
            }
        }

        return null;
    }
}
