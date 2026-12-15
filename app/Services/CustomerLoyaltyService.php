<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\CustomerPointLedger;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class CustomerLoyaltyService
{
    /**
     * Award loyalty points (1 pt per 1,000 MMK) idempotently when an order is settled.
     */
    public function awardForOrder(Order $order, ?int $actorId = null): ?CustomerPointLedger
    {
        if (! $order->customer_id) {
            return null;
        }

        $idempotencyKey = "EARN-ORDER-{$order->id}";
        $existing = CustomerPointLedger::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        $pointsEarned = intdiv((int) $order->total_amount, 1000);

        return DB::transaction(function () use ($order, $pointsEarned, $idempotencyKey, $actorId): CustomerPointLedger {
            $customer = Customer::where('id', $order->customer_id)
                ->lockForUpdate()
                ->firstOrFail();

            $newBalance = $customer->points_balance + $pointsEarned;
            $customer->update([
                'points_balance' => $newBalance,
                'total_spent' => $customer->total_spent + (int) $order->total_amount,
                'visit_count' => $customer->visit_count + 1,
                'last_visit_at' => now(),
            ]);

            return CustomerPointLedger::create([
                'idempotency_key' => $idempotencyKey,
                'restaurant_id' => $order->restaurant_id,
                'customer_id' => $customer->id,
                'order_id' => $order->id,
                'movement_type' => 'EARN',
                'points_delta' => $pointsEarned,
                'balance_after' => $newBalance,
                'reason' => "Order #{$order->order_number} settlement",
                'actor_id' => $actorId,
                'created_at' => now(),
            ]);
        });
    }

    /**
     * Perform an idempotent point adjustment or redemption with pessimistic row locking.
     */
    public function adjustPoints(
        Customer $customer,
        int $delta,
        string $movementType,
        string $reason,
        ?int $actorId = null,
        ?string $idempotencyKey = null,
        ?int $orderId = null,
    ): CustomerPointLedger {
        $key = $idempotencyKey ?: (string) Str::uuid();
        $existing = CustomerPointLedger::where('idempotency_key', $key)->first();
        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($customer, $delta, $movementType, $reason, $actorId, $key, $orderId): CustomerPointLedger {
            $locked = Customer::where('id', $customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            $newBalance = $locked->points_balance + $delta;
            if ($newBalance < 0) {
                throw new InvalidArgumentException('Insufficient loyalty points balance.');
            }

            $locked->update(['points_balance' => $newBalance]);

            return CustomerPointLedger::create([
                'idempotency_key' => $key,
                'restaurant_id' => $locked->restaurant_id,
                'customer_id' => $locked->id,
                'order_id' => $orderId,
                'movement_type' => $movementType,
                'points_delta' => $delta,
                'balance_after' => $newBalance,
                'reason' => $reason,
                'actor_id' => $actorId,
                'created_at' => now(),
            ]);
        });
    }
}
