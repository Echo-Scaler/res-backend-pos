<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Restaurant;
use Carbon\Carbon;

class TimeSlotSalesService
{
    /**
     * Canonical payment methods tracked per time slot.
     *
     * @var list<string>
     */
    public const METHODS = ['CASH', 'KBZPAY', 'WAVEPAY', 'MMQR', 'AYAPAY', 'CBPAY', 'CARD'];

    /**
     * Build time-grouped sales & payment method breakdown for a single day
     * with strict Zero-Fill (0 MMK) for hours/slots with no sales.
     *
     * @return array{
     *   date: string,
     *   bucket_hours: int,
     *   total_amount: int,
     *   slots: list<array<string, mixed>>
     * }
     */
    public function getBreakdownForDate(Restaurant $restaurant, Carbon $date, int $bucketHours = 3): array
    {
        $bucketHours = in_array($bucketHours, [1, 3], true) ? $bucketHours : 3;
        $slotCount = intdiv(24, $bucketHours);

        $slots = [];
        for ($i = 0; $i < $slotCount; $i++) {
            $startHour = $i * $bucketHours;
            $endHour = $startHour + $bucketHours;
            $label = sprintf('%02d:00–%02d:00', $startHour, $endHour);

            $methods = [];
            foreach (self::METHODS as $method) {
                $methods[$method] = 0;
            }

            $slots[$i] = [
                'index' => $i,
                'label' => $label,
                'start_hour' => $startHour,
                'end_hour' => $endHour,
                'total_amount' => 0,
                'order_ids' => [],
                'orders_count' => 0,
                'methods' => $methods,
            ];
        }

        $payments = Payment::where('restaurant_id', $restaurant->id)
            ->where('status', 'SUCCESS')
            ->whereBetween('created_at', [$date->copy()->startOfDay(), $date->copy()->endOfDay()])
            ->get(['id', 'order_id', 'payment_method', 'amount', 'created_at']);

        $grandTotal = 0;

        foreach ($payments as $payment) {
            $hour = (int) ($payment->created_at?->hour ?? 0);
            $slotIndex = min($slotCount - 1, intdiv($hour, $bucketHours));
            $amount = (int) $payment->amount;
            $method = strtoupper((string) $payment->payment_method);

            $slots[$slotIndex]['total_amount'] += $amount;
            $grandTotal += $amount;

            if ($payment->order_id) {
                $slots[$slotIndex]['order_ids'][$payment->order_id] = true;
            }

            if (array_key_exists($method, $slots[$slotIndex]['methods'])) {
                $slots[$slotIndex]['methods'][$method] += $amount;
            }
        }

        $formattedSlots = array_values(array_map(function (array $slot): array {
            $slot['orders_count'] = count($slot['order_ids']);
            unset($slot['order_ids']);

            return $slot;
        }, $slots));

        return [
            'date' => $date->toDateString(),
            'bucket_hours' => $bucketHours,
            'total_amount' => $grandTotal,
            'slots' => $formattedSlots,
        ];
    }
}
