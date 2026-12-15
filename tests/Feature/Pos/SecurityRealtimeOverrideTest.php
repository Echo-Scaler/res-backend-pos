<?php

namespace Tests\Feature\Pos;

use App\Http\Controllers\Web\SelfCheckoutKioskController;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityRealtimeOverrideTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $cashier;

    private User $staff;

    private DiningTable $table;

    private Product $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create(['name' => 'Secure POS', 'slug' => 'secure-pos']);

        $this->cashier = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->cashier->assignRole('CASHIER');

        $this->staff = User::factory()->create([
            'restaurant_id' => $this->restaurant->id,
            'pin_code' => Hash::make('9876'),
        ]);
        $this->staff->assignRole('STAFF');

        $category = Category::create(['restaurant_id' => $this->restaurant->id, 'name' => 'Main', 'slug' => 'main']);
        $this->product = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Shan Noodles',
            'price' => 4000,
            'cost_price' => 1500,
            'is_available' => true,
        ]);

        $this->table = DiningTable::create([
            'restaurant_id' => $this->restaurant->id,
            'table_number' => 'T-05',
            'seating_capacity' => 4,
            'status' => 'VACANT',
            'is_active' => true,
        ]);
    }

    public function test_expired_qr_session_blocks_table_view_and_ordering(): void
    {
        // Active first order sets 120-min expiry
        $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertOk();

        $this->table->refresh();
        $this->assertNotNull($this->table->qr_session_expires_at);

        // Simulate expired session
        $this->table->update(['qr_session_expires_at' => now()->subMinute()]);

        $this->get(route('customer.order.table', $this->table->qr_token))->assertForbidden();
        $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertForbidden()->assertJson(['code' => 'QR_SESSION_EXPIRED']);
    }

    public function test_cashier_live_state_returns_active_tables_and_kiosk_cash_orders(): void
    {
        $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertOk();

        $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => SelfCheckoutKioskController::signTerminalToken($this->restaurant->id),
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'CASH_COUNTER',
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
        ])->assertOk();

        $res = $this->actingAs($this->cashier)->getJson(route('cashier.liveState'));
        $res->assertOk()
            ->assertJsonCount(1, 'active_tables')
            ->assertJsonCount(1, 'pending_kiosk_orders');
    }

    public function test_kiosk_void_item_requires_valid_staff_pin_and_recalculates_order(): void
    {
        $order = Order::create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-20261215-0099',
            'table_number' => 'T-05',
            'subtotal' => 8000,
            'tax_amount' => 400,
            'total_amount' => 8400,
            'status' => 'OCCUPIED',
            'payment_status' => 'UNPAID',
        ]);

        $item1 = OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'item_name' => 'Shan Noodles',
            'quantity' => 1,
            'unit_price' => 4000,
            'subtotal' => 4000,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'item_name' => 'Shan Noodles',
            'quantity' => 1,
            'unit_price' => 4000,
            'subtotal' => 4000,
        ]);

        $kioskToken = SelfCheckoutKioskController::signTerminalToken($this->restaurant->id);

        // Wrong PIN rejected
        $this->postJson(route('kiosk.orders.voidItem', $order), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => $kioskToken,
            'order_item_id' => $item1->id,
            'attendant_pin' => '0000',
            'void_reason' => 'Wrong order',
        ])->assertStatus(422)->assertJson(['code' => 'INVALID_STAFF_PIN']);

        // Valid Staff PIN voids item and recalculates totals
        $this->postJson(route('kiosk.orders.voidItem', $order), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => $kioskToken,
            'order_item_id' => $item1->id,
            'attendant_pin' => '9876',
            'void_reason' => 'Guest changed mind',
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertTrue($item1->fresh()->is_voided);
        $this->assertEquals(4000, $order->fresh()->subtotal);
        $this->assertEquals(4200, $order->fresh()->total_amount);
        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $this->restaurant->id,
            'action' => 'KIOSK_ITEM_VOIDED',
        ]);
    }
}
