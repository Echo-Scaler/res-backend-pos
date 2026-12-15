<?php

namespace App\Services;

use App\Models\Restaurant;

class OrderPricingService
{
    public function __construct(
        private readonly TaxCalculationService $taxCalculationService,
    ) {}

    /**
     * Calculate authoritative MMK totals for an order using Restaurant Tax/Service settings.
     *
     * @return array{
     *   subtotal: int,
     *   discount_amount: int,
     *   taxable_subtotal: int,
     *   service_charge: int,
     *   tax_amount: int,
     *   packaging_fee: int,
     *   rounding_difference: int,
     *   total_amount: int,
     * }
     */
    public function calculateTotals(
        int $subtotal,
        int $discountAmount = 0,
        string $channel = 'dine_in',
        string $paymentMethod = 'cash',
        ?Restaurant $restaurant = null
    ): array {
        $discountAmount = max(0, min($subtotal, $discountAmount));
        $taxableSubtotal = max(0, $subtotal - $discountAmount);

        $breakdown = $this->taxCalculationService->calculate(
            subtotal: $taxableSubtotal,
            channel: $channel,
            paymentMethod: $paymentMethod,
            restaurant: $restaurant,
        );

        return [
            'subtotal' => $subtotal,
            'discount_amount' => $discountAmount,
            'taxable_subtotal' => $taxableSubtotal,
            'service_charge' => (int) $breakdown['service_charge_amount'],
            'tax_amount' => (int) $breakdown['tax_amount'],
            'packaging_fee' => (int) $breakdown['packaging_fee'],
            'rounding_difference' => (int) $breakdown['rounding_difference'],
            'total_amount' => (int) $breakdown['final_total'],
        ];
    }
}
