<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Services\InventoryLedgerService;
use App\Services\KdsDispatchService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PaymentWebhookController extends Controller
{
    public function handle(
        Request $request,
        string $provider,
        KdsDispatchService $kdsDispatchService,
        InventoryLedgerService $inventoryLedgerService,
    ): JsonResponse {
        $secret = (string) config('services.payment_webhook_secret', config('app.key'));
        $signature = (string) $request->header('X-Signature', '');
        $expected = hash_hmac('sha256', $request->getContent(), $secret);

        if ($signature === '' || ! hash_equals($expected, $signature)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ], 401);
        }

        $validated = $request->validate([
            'order_number' => ['required', 'string', 'max:64'],
            'gateway_txn_id' => ['required', 'string', 'max:128'],
            'amount' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'string', 'in:CAPTURED,SETTLED'],
        ]);

        $order = Order::where('order_number', $validated['order_number'])->firstOrFail();

        if ($order->payment_status === 'PAID') {
            return response()->json(['success' => true, 'message' => 'Already settled.']);
        }

        if ((int) $validated['amount'] < (int) $order->total_amount) {
            return response()->json(['success' => false, 'message' => 'Underpaid webhook amount.'], 422);
        }

        DB::transaction(function () use ($order, $provider, $validated, $request, $kdsDispatchService, $inventoryLedgerService): void {
            $idempotencyKey = strtoupper($provider).'-'.$validated['gateway_txn_id'];
            if (Payment::where('idempotency_key', $idempotencyKey)->exists()) {
                return;
            }

            Payment::create([
                'restaurant_id' => $order->restaurant_id,
                'order_id' => $order->id,
                'idempotency_key' => $idempotencyKey,
                'payment_method' => strtoupper($provider),
                'amount' => $order->total_amount,
                'tendered_amount' => $validated['amount'],
                'change_amount' => 0,
                'status' => 'SUCCESS',
                'gateway_provider' => strtoupper($provider),
                'gateway_txn_id' => $validated['gateway_txn_id'],
                'reference_no' => $validated['gateway_txn_id'],
            ]);

            $order->update([
                'paid_amount' => $order->total_amount,
                'status' => 'COMPLETED',
                'payment_status' => 'PAID',
            ]);

            if ($order->table_number) {
                $table = DiningTable::where('restaurant_id', $order->restaurant_id)
                    ->where('table_number', $order->table_number)
                    ->first();
                if ($table) {
                    $table->update(['status' => 'VACANT', 'current_order_id' => null]);
                    $table->regenerateQrToken();
                }
            }

            if ($order->kdsTickets()->doesntExist()) {
                $kdsDispatchService->dispatch($order);
            }
            $inventoryLedgerService->deductForOrder($order);

            AuditLog::create([
                'restaurant_id' => $order->restaurant_id,
                'user_id' => null,
                'user_name' => 'Payment Gateway Webhook',
                'action' => 'GATEWAY_WEBHOOK_SETTLED',
                'description' => "Gateway {$provider} settled Order #{$order->order_number} (Txn: {$validated['gateway_txn_id']})",
                'ip_address' => $request->ip(),
            ]);
        });

        return response()->json(['success' => true, 'message' => 'Webhook processed.']);
    }
}
