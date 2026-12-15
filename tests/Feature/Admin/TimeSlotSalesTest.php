<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\TimeSlotSalesService;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TimeSlotSalesTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create(['name' => 'TimeSlot Bistro', 'slug' => 'timeslot-bistro']);
        $this->owner = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->owner->assignRole('OWNER');
    }

    public function test_zero_fill_and_payment_breakdown_for_three_hour_and_one_hour_slots(): void
    {
        $targetDate = Carbon::parse('2026-12-15');

        $order1 = Order::create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-TS-01',
            'subtotal' => 25000,
            'total_amount' => 25000,
            'status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);

        // 10:15 -> falls into 09:00–12:00 (index 3)
        Payment::create([
            'restaurant_id' => $this->restaurant->id,
            'order_id' => $order1->id,
            'payment_method' => 'CASH',
            'amount' => 10000,
            'status' => 'SUCCESS',
            'created_at' => $targetDate->copy()->setTime(10, 15),
        ]);
        Payment::create([
            'restaurant_id' => $this->restaurant->id,
            'order_id' => $order1->id,
            'payment_method' => 'KBZPAY',
            'amount' => 15000,
            'status' => 'SUCCESS',
            'created_at' => $targetDate->copy()->setTime(10, 20),
        ]);

        // Yesterday payment must NOT leak into 2026-12-15
        Payment::create([
            'restaurant_id' => $this->restaurant->id,
            'order_id' => $order1->id,
            'payment_method' => 'CARD',
            'amount' => 99000,
            'status' => 'SUCCESS',
            'created_at' => $targetDate->copy()->subDay()->setTime(10, 0),
        ]);

        $service = app(TimeSlotSalesService::class);
        $threeHour = $service->getBreakdownForDate($this->restaurant, $targetDate, 3);

        $this->assertCount(8, $threeHour['slots']); // All 8 3-hour slots present (Zero-Fill)
        $this->assertEquals(25000, $threeHour['total_amount']);

        $slot0912 = $threeHour['slots'][3];
        $this->assertEquals('09:00–12:00', $slot0912['label']);
        $this->assertEquals(25000, $slot0912['total_amount']);
        $this->assertEquals(1, $slot0912['orders_count']);
        $this->assertEquals(10000, $slot0912['methods']['CASH']);
        $this->assertEquals(15000, $slot0912['methods']['KBZPAY']);
        $this->assertEquals(0, $slot0912['methods']['WAVEPAY']);

        // Empty slot 00:00–03:00 must be zero-filled
        $this->assertEquals(0, $threeHour['slots'][0]['total_amount']);
        $this->assertEquals(0, $threeHour['slots'][0]['methods']['CASH']);

        // 1-hour mode must return all 24 slots
        $hourly = $service->getBreakdownForDate($this->restaurant, $targetDate, 1);
        $this->assertCount(24, $hourly['slots']);
        $this->assertEquals(25000, $hourly['slots'][10]['total_amount']);
        $this->assertEquals(0, $hourly['slots'][9]['total_amount']);
    }

    public function test_dashboard_renders_time_grouped_sales_and_zero_fill_table(): void
    {
        $this->actingAs($this->owner)
            ->get('/admin/dashboard?date=2026-12-15&bucket=3')
            ->assertOk()
            ->assertSee('Time-Grouped Sales', false)
            ->assertSee('09:00–12:00')
            ->assertSee('0 MMK');
    }
}
