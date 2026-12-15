<?php

namespace Tests\Unit;

use App\Models\Restaurant;
use App\Services\OrderPricingService;
use App\Services\TaxCalculationService;
use Tests\TestCase;

class PosDomainServicesTest extends TestCase
{
    public function test_order_pricing_service_clamps_discounts_and_applies_takeaway_packaging_and_rounding(): void
    {
        $service = new OrderPricingService(new TaxCalculationService);

        $restaurant = new Restaurant([
            'is_tax_enabled' => true,
            'default_tax_percent' => 5.0,
            'tax_calculation_mode' => 'exclusive',
            'is_service_charge_enabled' => true,
            'default_service_charge_percent' => 10.0,
            'service_charge_dine_in_only' => true,
            'takeaway_packaging_fee' => 500,
            'rounding_method' => 'round_50',
            'rounding_direction' => 'nearest',
            'round_cash_only' => true,
        ]);

        // Takeaway: no service charge, +500 packaging, +5% tax, rounded to nearest 50 for cash
        $takeaway = $service->calculateTotals(
            subtotal: 10300,
            discountAmount: 0,
            channel: 'takeaway',
            paymentMethod: 'cash',
            restaurant: $restaurant,
        );

        $this->assertEquals(0, $takeaway['service_charge']);
        $this->assertEquals(500, $takeaway['packaging_fee']);
        $this->assertEquals(515, $takeaway['tax_amount']);
        $this->assertEquals(11300, $takeaway['total_amount']); // 10300 + 515 + 500 = 11315 -> 11300

        // Discount clamping: discount > subtotal must clamp to subtotal (0 payable + packaging)
        $clamped = $service->calculateTotals(
            subtotal: 5000,
            discountAmount: 99999,
            channel: 'dine_in',
            paymentMethod: 'digital',
            restaurant: $restaurant,
        );
        $this->assertEquals(5000, $clamped['discount_amount']);
        $this->assertEquals(0, $clamped['taxable_subtotal']);
        $this->assertEquals(0, $clamped['total_amount']);
    }
}
