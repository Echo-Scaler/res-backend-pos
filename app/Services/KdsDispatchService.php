<?php

namespace App\Services;

use App\Models\KdsTicket;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Collection;

class KdsDispatchService
{
    /**
     * Automatically dispatch order items into station-specific KDS tickets
     * without requiring manual staff verification.
     *
     * @param  Collection<int, OrderItem>|null  $items  Only newly added items (for repeat rounds), or null for all items.
     */
    public function dispatch(Order $order, ?Collection $items = null): void
    {
        $order->loadMissing('items.product');
        $targetItems = $items ?? $order->items;

        if ($targetItems->isEmpty()) {
            return;
        }

        $nextRound = ((int) $order->kdsTickets()->max('round_number')) + 1;

        $grouped = $targetItems->groupBy(function (OrderItem $item): string {
            return $item->product?->kds_station ?: 'HOT_KITCHEN';
        });

        foreach ($grouped as $station => $stationItems) {
            KdsTicket::create([
                'restaurant_id' => $order->restaurant_id,
                'order_id' => $order->id,
                'station' => $station,
                'status' => 'FIRED',
                'round_number' => $nextRound,
                'items_snapshot' => $stationItems->map(fn (OrderItem $item) => [
                    'order_item_id' => $item->id,
                    'item_name' => $item->item_name,
                    'quantity' => $item->quantity,
                    'special_notes' => $item->special_notes,
                    'is_age_restricted' => (bool) ($item->product?->is_age_restricted ?? $item->is_alcohol),
                ])->values()->all(),
                'fired_at' => now(),
            ]);
        }
    }
}
