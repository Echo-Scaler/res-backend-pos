<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\Order\StoreTableOrderRequest;
use App\Http\Resources\OrderSlipResource;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\InventoryLedgerService;
use App\Services\KdsDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    /**
     * Display the Mobile Customer Self-Ordering page for a dining table.
     */
    public function show(string $qr_token): View
    {
        $table = DiningTable::where('qr_token', $qr_token)
            ->where('is_active', true)
            ->firstOrFail();

        if ($table->isQrSessionExpired()) {
            abort(403, 'Table QR session has expired. Please ask staff to refresh your table QR.');
        }

        return view('order.table', compact('table'));
    }

    /**
     * Store an order placed by customer scanning table QR code.
     */
    public function store(
        StoreTableOrderRequest $request,
        string $qr_token,
        KdsDispatchService $kdsDispatchService,
        InventoryLedgerService $inventoryLedgerService,
    ): JsonResponse {
        $table = DiningTable::where('qr_token', $qr_token)
            ->where('is_active', true)
            ->firstOrFail();

        if ($table->isQrSessionExpired()) {
            return response()->json([
                'success' => false,
                'code' => 'QR_SESSION_EXPIRED',
                'message' => 'Table QR session has expired. Please ask staff to refresh your table QR.',
            ], 403);
        }

        $restaurant = $table->restaurant;
        $itemsData = $request->validated('items');
        $idempotencyKey = $request->header('X-Idempotency-Key') ?: $request->input('idempotency_key');

        if ($idempotencyKey) {
            $existingIdempotent = Order::where('idempotency_key', $idempotencyKey)->first();
            if ($existingIdempotent) {
                return response()->json([
                    'success' => true,
                    'message' => "Order #{$existingIdempotent->order_number} already processed.",
                    'order' => new OrderSlipResource($existingIdempotent->fresh(['items'])),
                    'customer_bill_url' => route('admin.orders.printCustomerBill', $existingIdempotent),
                    'kitchen_chit_url' => route('admin.orders.printKitchenChit', $existingIdempotent),
                ]);
            }
        }

        return DB::transaction(function () use ($table, $restaurant, $itemsData, $request, $idempotencyKey, $kdsDispatchService, $inventoryLedgerService) {
            $subtotal = 0;
            $orderItemsToInsert = [];

            foreach ($itemsData as $item) {
                $product = Product::where('restaurant_id', $restaurant->id)
                    ->where('id', $item['product_id'])
                    ->where('is_available', true)
                    ->firstOrFail();

                $qty = (int) $item['quantity'];
                $itemSubtotal = $product->price * $qty;
                $subtotal += $itemSubtotal;

                $costPrice = $product->cost_price ?? 0;
                $profit = ($product->price - $costPrice) * $qty;

                $orderItemsToInsert[] = [
                    'product_id' => $product->id,
                    'category_id' => $product->category_id,
                    'item_name' => $product->name,
                    'is_alcohol' => (bool) ($product->is_age_restricted ?? false),
                    'quantity' => $qty,
                    'unit_price' => $product->price,
                    'cost_price' => $costPrice,
                    'subtotal' => $itemSubtotal,
                    'profit' => $profit,
                    'special_notes' => $item['special_notes'] ?? null,
                    'is_cooked' => false,
                    'is_verified' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            // Check if table already has an active unpaid order (Repeat Round append)
            $activeOrder = $table->current_order_id
                ? Order::where('id', $table->current_order_id)
                    ->whereNotIn('status', ['COMPLETED', 'CANCELLED', 'VOID'])
                    ->first()
                : null;

            $createdItems = collect();

            if ($activeOrder) {
                foreach ($orderItemsToInsert as $itemRow) {
                    $itemRow['order_id'] = $activeOrder->id;
                    $createdItems->push(OrderItem::create($itemRow));
                }

                $newSubtotal = $activeOrder->subtotal + $subtotal;
                $taxable = max(0, $newSubtotal - $activeOrder->discount_amount);
                $newTax = (int) round($taxable * 0.05);
                $newTotal = $taxable + $newTax;

                $activeOrder->update([
                    'subtotal' => $newSubtotal,
                    'tax_amount' => $newTax,
                    'total_amount' => $newTotal,
                    'kitchen_status' => 'PENDING_COOK',
                ]);

                $order = $activeOrder;
                $auditAction = 'CUSTOMER_SELF_ORDER_ROUND';
            } else {
                $todayCount = Order::where('restaurant_id', $restaurant->id)
                    ->whereDate('created_at', today())
                    ->lockForUpdate()
                    ->count();
                $orderNumber = 'ORD-'.now()->format('Ymd').'-'.str_pad($todayCount + 1, 4, '0', STR_PAD_LEFT);

                // Commercial Tax (5%) per Myanmar Revenue standard
                $taxAmount = round($subtotal * 0.05);
                $totalAmount = $subtotal + $taxAmount;

                $order = Order::create([
                    'restaurant_id' => $restaurant->id,
                    'order_number' => $orderNumber,
                    'idempotency_key' => $idempotencyKey,
                    'table_number' => $table->table_number,
                    'order_type' => 'DINE_IN',
                    'channel' => 'QR_TABLE',
                    'status' => 'OCCUPIED',
                    'kitchen_status' => 'PENDING_COOK',
                    'payment_status' => 'UNPAID',
                    'subtotal' => $subtotal,
                    'tax_amount' => $taxAmount,
                    'discount_amount' => 0,
                    'total_amount' => $totalAmount,
                    'reprint_count' => 0,
                ]);

                foreach ($orderItemsToInsert as $itemRow) {
                    $itemRow['order_id'] = $order->id;
                    $createdItems->push(OrderItem::create($itemRow));
                }

                // Update table status to OCCUPIED, bind current order, and start 120-min QR session TTL
                $table->update([
                    'status' => 'OCCUPIED',
                    'current_order_id' => $order->id,
                    'qr_session_expires_at' => now()->addMinutes(120),
                ]);

                $auditAction = 'CUSTOMER_SELF_ORDER';
            }

            // Auto-dispatch to KDS immediately (Labor-Saving: zero manual verify gate)
            $kdsDispatchService->dispatch($order, $createdItems);
            $inventoryLedgerService->deductForOrder($order);

            AuditLog::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => null,
                'user_name' => "Customer (Table {$table->table_number})",
                'action' => $auditAction,
                'description' => "Customer at Table {$table->table_number} placed Order #{$order->order_number} (".count($orderItemsToInsert)." dishes, {$order->total_amount} MMK)",
                'ip_address' => $request->ip(),
            ]);

            return response()->json([
                'success' => true,
                'message' => "Order #{$order->order_number} submitted to kitchen for Table {$table->table_number}!",
                'order' => new OrderSlipResource($order->fresh(['items'])),
                'customer_bill_url' => route('admin.orders.printCustomerBill', $order),
                'kitchen_chit_url' => route('admin.orders.printKitchenChit', $order),
            ]);
        });
    }

    /**
     * Quick Simulation helper: Generate a realistic live active order for testing from Admin / Expediter Screen.
     */
    public function simulate(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $restaurant = $user->restaurant;

        $targetTableNumber = $request->input('table_number');
        if ($targetTableNumber) {
            $table = DiningTable::where('restaurant_id', $restaurant->id)
                ->where('table_number', $targetTableNumber)
                ->first();
        } else {
            $table = DiningTable::where('restaurant_id', $restaurant->id)->first();
        }

        if (! $table) {
            return redirect()->back()->with('error', 'No dining tables found to simulate an order.');
        }

        $products = Product::where('restaurant_id', $restaurant->id)->where('is_available', true)->take(3)->get();
        if ($products->isEmpty()) {
            return redirect()->back()->with('error', 'No active products found in menu.');
        }

        $todayCount = Order::where('restaurant_id', $restaurant->id)
            ->whereDate('created_at', today())
            ->count();
        $orderNumber = 'ORD-'.now()->format('Ymd').'-'.str_pad($todayCount + 1, 4, '0', STR_PAD_LEFT);

        $order = DB::transaction(function () use ($table, $restaurant, $products, $orderNumber, $request, $user) {
            $subtotal = 0;
            $itemsData = [];

            foreach ($products as $index => $prod) {
                $qty = ($index === 0) ? 2 : 1;
                $lineSubtotal = $prod->price * $qty;
                $subtotal += $lineSubtotal;

                $notes = match ($index) {
                    0 => 'Less spicy, extra crisp',
                    1 => 'Cold with ice',
                    default => null,
                };

                $costPrice = $prod->cost_price ?? 0;
                $profit = ($prod->price - $costPrice) * $qty;

                $itemsData[] = [
                    'product_id' => $prod->id,
                    'category_id' => $prod->category_id,
                    'item_name' => $prod->name,
                    'quantity' => $qty,
                    'unit_price' => $prod->price,
                    'cost_price' => $costPrice,
                    'subtotal' => $lineSubtotal,
                    'profit' => $profit,
                    'special_notes' => $notes,
                    'is_cooked' => false,
                    'is_verified' => false,
                ];
            }

            $taxAmount = round($subtotal * 0.05);
            $totalAmount = $subtotal + $taxAmount;

            $order = Order::create([
                'restaurant_id' => $restaurant->id,
                'order_number' => $orderNumber,
                'table_number' => $table->table_number,
                'status' => 'OCCUPIED',
                'kitchen_status' => 'PENDING_COOK',
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => 0,
                'total_amount' => $totalAmount,
                'reprint_count' => 0,
            ]);

            foreach ($itemsData as $itemRow) {
                $itemRow['order_id'] = $order->id;
                OrderItem::create($itemRow);
            }

            $table->update([
                'status' => 'OCCUPIED',
                'current_order_id' => $order->id,
            ]);

            AuditLog::create([
                'restaurant_id' => $restaurant->id,
                'user_id' => $user->id,
                'user_name' => $user->name,
                'action' => 'SIMULATE_TABLE_ORDER',
                'description' => "Staff {$user->name} created test active Order #{$order->order_number} for Table {$table->table_number}",
                'ip_address' => $request->ip(),
            ]);

            return $order;
        });

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Live active order generated for Table {$table->table_number}!",
                'order' => new OrderSlipResource($order->fresh(['items'])),
            ]);
        }

        return redirect()->route('admin.orders.index')->with('success', "Live active order generated for Table {$table->table_number}!");
    }
}
