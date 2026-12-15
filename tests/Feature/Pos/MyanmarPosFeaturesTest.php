<?php

namespace Tests\Feature\Pos;

use App\Http\Controllers\Web\SelfCheckoutKioskController;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MyanmarPosFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $cashier;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create(['name' => 'Yangon Tea House', 'slug' => 'yangon-tea-house']);
        $this->cashier = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->cashier->assignRole('CASHIER');

        $cat = Category::create(['restaurant_id' => $this->restaurant->id, 'name' => 'Tea', 'slug' => 'tea']);
        $this->product = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $cat->id,
            'name' => 'Laphet Yay',
            'price' => 2500,
            'cost_price' => 800,
            'is_available' => true,
        ]);
    }

    public function test_mmqr_aya_cb_pay_settlement_works_at_kiosk_and_cashier(): void
    {
        foreach (['MMQR', 'AYAPAY', 'CBPAY'] as $method) {
            $res = $this->postJson(route('kiosk.takeaway.store'), [
                'restaurant_id' => $this->restaurant->id,
                'kiosk_token' => SelfCheckoutKioskController::signTerminalToken($this->restaurant->id),
                'idempotency_key' => (string) Str::uuid(),
                'payment_method' => $method,
                'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
            ]);
            $res->assertOk()->assertJson(['success' => true]);
            $this->assertDatabaseHas('payments', [
                'restaurant_id' => $this->restaurant->id,
                'payment_method' => $method,
                'status' => 'SUCCESS',
            ]);
        }
    }

    public function test_zero_penny_drift_n_way_split_bill_in_mmk(): void
    {
        $order = Order::create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-20261215-0777',
            'subtotal' => 10000,
            'total_amount' => 10000,
            'status' => 'OCCUPIED',
            'payment_status' => 'UNPAID',
        ]);

        $res = $this->actingAs($this->cashier)->postJson(route('cashier.orders.split', $order), [
            'split_count' => 3,
        ]);

        $res->assertOk()->assertJson([
            'success' => true,
            'total_amount' => 10000,
            'split_count' => 3,
        ]);

        $amounts = collect($res->json('shares'))->pluck('amount')->all();
        $this->assertEquals([3334, 3333, 3333], $amounts);
        $this->assertEquals(10000, array_sum($amounts));
    }
}
