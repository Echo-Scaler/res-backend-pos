<?php

namespace App\Services;

use App\Models\InventoryItem;
use App\Models\InventoryLedger;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;

class InventoryLedgerService
{
    /**
     * Deduct recipe-linked inventory items for an order using pessimistic row locking
     * and append-only inventory_ledger entries.
     */
    public function deductForOrder(Order $order, ?int $actorId = null): void
    {
        $order->loadMissing('items.product.recipes');

        $deductionsByName = [];
        foreach ($order->items as $orderItem) {
            $product = $orderItem->product;
            if (! $product instanceof Product || ! $product->track_inventory) {
                continue;
            }

            foreach ($product->recipes as $recipe) {
                $key = strtolower(trim($recipe->ingredient_name));
                $deductionsByName[$key] = ($deductionsByName[$key] ?? 0) + ((float) $recipe->quantity_used * $orderItem->quantity);
            }
        }

        if ($deductionsByName === []) {
            return;
        }

        DB::transaction(function () use ($order, $deductionsByName, $actorId): void {
            $items = InventoryItem::where('restaurant_id', $order->restaurant_id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy(fn (InventoryItem $item) => strtolower(trim($item->name)));

            foreach ($deductionsByName as $nameKey => $qtyToDeduct) {
                $inventoryItem = $items->get($nameKey);
                if (! $inventoryItem || $qtyToDeduct <= 0) {
                    continue;
                }

                $idempotencyKey = "ORDER-{$order->id}-ITEM-{$inventoryItem->id}";
                if (InventoryLedger::where('idempotency_key', $idempotencyKey)->exists()) {
                    continue;
                }

                $newBalance = max(0, (float) $inventoryItem->current_stock - $qtyToDeduct);
                $inventoryItem->update(['current_stock' => $newBalance]);

                InventoryLedger::create([
                    'idempotency_key' => $idempotencyKey,
                    'restaurant_id' => $order->restaurant_id,
                    'inventory_item_id' => $inventoryItem->id,
                    'movement_type' => 'SALE',
                    'qty_delta' => -$qtyToDeduct,
                    'balance_after' => $newBalance,
                    'reference_type' => 'ORDER',
                    'reference_id' => $order->order_number,
                    'actor_id' => $actorId,
                    'created_at' => now(),
                ]);
            }
        });
    }
}
