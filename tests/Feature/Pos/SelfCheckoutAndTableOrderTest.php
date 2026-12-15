<?php

namespace Tests\Feature\Pos;

use App\Http\Controllers\Web\SelfCheckoutKioskController;
use App\Models\Category;
use App\Models\DiningTable;
use App\Models\InventoryItem;
use App\Models\KdsTicket;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductRecipe;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SelfCheckoutAndTableOrderTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $staff;

    private DiningTable $table;

    private Product $burger;

    private Product $beer;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create([
            'name' => 'Labor-Saving Bistro',
            'slug' => 'labor-saving-bistro',
            'is_tax_enabled' => true,
            'default_tax_percent' => 5.00,
            'tax_calculation_mode' => 'exclusive',
            'is_service_charge_enabled' => false,
            'rounding_method' => 'none',
        ]);

        $this->staff = User::factory()->create([
            'restaurant_id' => $this->restaurant->id,
            'pin_code' => Hash::make('4321'),
        ]);
        $this->staff->assignRole('STAFF');

        $category = Category::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Main',
            'slug' => 'main',
        ]);

        $this->burger = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Wagyu Burger',
            'price' => 10000,
            'cost_price' => 5000,
            'is_available' => true,
            'track_inventory' => true,
            'kds_station' => 'HOT_KITCHEN',
        ]);

        $this->beer = Product::create([
            'restaurant_id' => $this->restaurant->id,
            'category_id' => $category->id,
            'name' => 'Craft Beer',
            'price' => 5000,
            'cost_price' => 2000,
            'is_available' => true,
            'is_age_restricted' => true,
            'kds_station' => 'DRINK_BAR',
        ]);

        $beef = InventoryItem::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Wagyu Patty',
            'unit' => 'pcs',
            'current_stock' => 20,
            'min_stock_alert' => 5,
            'unit_cost' => 3000,
        ]);

        ProductRecipe::create([
            'product_id' => $this->burger->id,
            'ingredient_name' => 'Wagyu Patty',
            'unit' => 'pcs',
            'quantity_used' => 1,
            'cost_amount' => 3000,
        ]);

        $this->table = DiningTable::create([
            'restaurant_id' => $this->restaurant->id,
            'table_number' => 'T-01',
            'seating_capacity' => 4,
            'status' => 'VACANT',
            'is_active' => true,
        ]);
    }

    public function test_qr_repeat_rounds_append_to_active_order_and_respect_idempotency(): void
    {
        $key1 = (string) Str::uuid();
        $res1 = $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => $key1,
            'items' => [['product_id' => $this->burger->id, 'quantity' => 1]],
        ]);
        $res1->assertOk();

        // Duplicate idempotency key should not create a second order or duplicate items
        $resDup = $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => $key1,
            'items' => [['product_id' => $this->burger->id, 'quantity' => 1]],
        ]);
        $resDup->assertOk();
        $this->assertEquals(1, Order::count());

        // Second QR round should append to the same active order and dispatch round #2 KDS ticket
        $res2 = $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->beer->id, 'quantity' => 2]],
        ]);
        $res2->assertOk();

        $this->assertEquals(1, Order::count());
        $order = Order::first();
        $this->assertEquals(20000, $order->subtotal);
        $this->assertEquals(2, KdsTicket::where('order_id', $order->id)->count());
        $this->assertEquals(2, KdsTicket::where('order_id', $order->id)->max('round_number'));
    }

    public function test_kiosk_takeaway_prepay_generates_token_deducts_ledger_and_enforces_age_pin(): void
    {
        $kioskToken = SelfCheckoutKioskController::signTerminalToken($this->restaurant->id);

        // Age-restricted item without PIN must return 422 ATTENDANT_APPROVAL_REQUIRED
        $blocked = $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => $kioskToken,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'KBZPAY',
            'items' => [['product_id' => $this->beer->id, 'quantity' => 1]],
        ]);
        $blocked->assertStatus(422)->assertJson(['code' => 'ATTENDANT_APPROVAL_REQUIRED']);

        // With valid staff PIN + inventory-tracked item
        $ok = $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => $kioskToken,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'KBZPAY',
            'attendant_pin' => '4321',
            'items' => [
                ['product_id' => $this->burger->id, 'quantity' => 2],
                ['product_id' => $this->beer->id, 'quantity' => 1],
            ],
        ]);

        $ok->assertOk()->assertJson(['success' => true]);
        $this->assertNotEmpty($ok->json('pickup_token'));

        $this->assertDatabaseHas('inventory_ledger', [
            'restaurant_id' => $this->restaurant->id,
            'movement_type' => 'SALE',
            'qty_delta' => -2.0,
            'balance_after' => 18.0,
        ]);
    }

    public function test_kiosk_dine_in_settlement_rotates_qr_token_and_releases_table(): void
    {
        $oldToken = $this->table->qr_token;
        $this->postJson(route('customer.order.submit', $oldToken), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->burger->id, 'quantity' => 1]],
        ])->assertOk();

        $order = Order::first();

        $kioskToken = SelfCheckoutKioskController::signTerminalToken($this->restaurant->id);
        $lookup = $this->getJson(route('kiosk.lookup', ['orderNumber' => $order->order_number, 'restaurant_id' => $this->restaurant->id, 'kiosk_token' => $kioskToken]));
        $lookup->assertOk()->assertJson(['success' => true]);

        $settle = $this->postJson(route('kiosk.orders.settle', $order), [
            'restaurant_id' => $this->restaurant->id,
            'kiosk_token' => $kioskToken,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'KBZPAY',
        ]);
        $settle->assertOk()->assertJson(['success' => true, 'cash_fallback' => false]);

        $this->table->refresh();
        $this->assertEquals('VACANT', $this->table->status);
        $this->assertNull($this->table->current_order_id);
        $this->assertNotEquals($oldToken, $this->table->qr_token);
    }

    public function test_kds_bump_marks_ticket_and_order_ready(): void
    {
        $this->postJson(route('customer.order.submit', $this->table->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $this->burger->id, 'quantity' => 1]],
        ])->assertOk();

        $ticket = KdsTicket::first();
        $res = $this->actingAs($this->staff)->postJson(route('kds.tickets.bump', $ticket));
        $res->assertOk()->assertJson(['success' => true]);

        $this->assertEquals('READY', $ticket->fresh()->status);
        $this->assertEquals('READY_FOR_DELIVERY', $ticket->order->fresh()->kitchen_status);
    }

    public function test_kiosk_and_kds_views_render_accessible_ui(): void
    {
        $kioskRes = $this->get(route('kiosk.index'));
        $kioskRes->assertOk()
            ->assertSee('Self-Checkout Kiosk')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false);

        $kdsRes = $this->actingAs($this->staff)->get(route('kds.index'));
        $kdsRes->assertOk()
            ->assertSee('Kitchen Display System')
            ->assertSee('All Stations');
    }
}
