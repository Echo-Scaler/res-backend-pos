<?php

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\CustomerLoyaltyService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create([
            'name' => 'Golden Bistro',
            'slug' => 'golden-bistro',
        ]);

        $this->owner = User::factory()->create([
            'restaurant_id' => $this->restaurant->id,
        ]);
        $this->owner->assignRole('OWNER');
    }

    public function test_owner_can_view_and_create_customers_with_unique_phone(): void
    {
        $this->actingAs($this->owner)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Customer CRM');

        $this->actingAs($this->owner)->post(route('admin.customers.store'), [
            'name' => 'Su Su',
            'phone' => '09791234567',
            'tier' => 'VIP',
            'notes' => 'No peanuts',
        ])->assertRedirect(route('admin.customers.index'));

        $this->assertDatabaseHas('customers', [
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Su Su',
            'phone' => '09791234567',
            'tier' => 'VIP',
        ]);

        // Duplicate phone within same restaurant must fail validation
        $this->actingAs($this->owner)->post(route('admin.customers.store'), [
            'name' => 'Duplicate',
            'phone' => '09791234567',
            'tier' => 'STANDARD',
        ])->assertSessionHasErrors('phone');
    }

    public function test_loyalty_points_are_earned_idempotently_and_cannot_go_negative(): void
    {
        $customer = Customer::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Kyaw Kyaw',
            'phone' => '09441122334',
            'tier' => 'STANDARD',
        ]);

        $order = Order::create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-20261215-0001',
            'customer_id' => $customer->id,
            'subtotal' => 25000,
            'total_amount' => 25000,
            'status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);

        $service = app(CustomerLoyaltyService::class);
        $service->awardForOrder($order, $this->owner->id);
        $service->awardForOrder($order, $this->owner->id); // Duplicate call must be idempotent

        $customer->refresh();
        $this->assertEquals(25, $customer->points_balance);
        $this->assertEquals(25000, $customer->total_spent);
        $this->assertEquals(1, $customer->visit_count);

        // Over-redemption must fail with 422
        $res = $this->actingAs($this->owner)->postJson(route('admin.customers.points', $customer), [
            'idempotency_key' => (string) Str::uuid(),
            'movement_type' => 'REDEEM',
            'points_delta' => 100,
            'reason' => 'Free meal attempt',
        ]);
        $res->assertStatus(422);
        $this->assertEquals(25, $customer->fresh()->points_balance);

        // Valid redemption succeeds
        $ok = $this->actingAs($this->owner)->postJson(route('admin.customers.points', $customer), [
            'idempotency_key' => (string) Str::uuid(),
            'movement_type' => 'REDEEM',
            'points_delta' => 10,
            'reason' => 'Coffee reward',
        ]);
        $ok->assertOk()->assertJson(['success' => true]);
        $this->assertEquals(15, $customer->fresh()->points_balance);
    }

    public function test_phone_lookup_returns_member_json(): void
    {
        Customer::create([
            'restaurant_id' => $this->restaurant->id,
            'name' => 'Mya Mya',
            'phone' => '09998877665',
            'tier' => 'VIP',
        ]);

        $this->actingAs($this->owner)
            ->getJson(route('admin.customers.lookup', ['phone' => '09998877665']))
            ->assertOk()
            ->assertJsonPath('customer.name', 'Mya Mya');
    }
}
