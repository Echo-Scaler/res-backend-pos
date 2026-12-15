<?php

namespace Tests\Feature\Admin;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Restaurant;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsAndBusinessSettingsTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restaurant;

    private User $owner;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restaurant = Restaurant::create([
            'name' => 'Golden Bistro',
            'slug' => 'golden-bistro',
        ]);

        $this->owner = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->owner->assignRole('OWNER');

        $this->staff = User::factory()->create(['restaurant_id' => $this->restaurant->id]);
        $this->staff->assignRole('STAFF');
    }

    public function test_owner_can_view_payments_hub_and_filter_by_method(): void
    {
        $order = Order::create([
            'restaurant_id' => $this->restaurant->id,
            'order_number' => 'ORD-20261215-0010',
            'subtotal' => 10000,
            'total_amount' => 10000,
            'status' => 'COMPLETED',
            'payment_status' => 'PAID',
        ]);

        Payment::create([
            'restaurant_id' => $this->restaurant->id,
            'order_id' => $order->id,
            'payment_method' => 'KBZPAY',
            'amount' => 10000,
            'status' => 'SUCCESS',
            'gateway_txn_id' => 'KBZ-998877',
        ]);

        $this->actingAs($this->owner)
            ->get(route('admin.payments.index', ['method' => 'KBZPAY']))
            ->assertOk()
            ->assertSee('ORD-20261215-0010')
            ->assertSee('KBZ-998877');

        $this->actingAs($this->staff)
            ->get(route('admin.payments.index'))
            ->assertForbidden();
    }

    public function test_owner_can_update_business_hardware_settings_with_validation_and_audit(): void
    {
        $this->actingAs($this->owner)
            ->get(route('admin.settings.business'))
            ->assertOk()
            ->assertSee('Thermal Printers');

        // Invalid IP must fail Form Request validation
        $this->actingAs($this->owner)->post(route('admin.settings.business.update'), [
            'printer_paper_width' => '80mm',
            'kitchen_printer_ip' => 'not-an-ip',
            'auto_kick_drawer' => true,
            'auto_print_receipt' => true,
            'kiosk_idle_timeout_seconds' => 45,
            'kds_auto_dispatch' => true,
            'table_dirty_after_checkout' => false,
        ])->assertSessionHasErrors('kitchen_printer_ip');

        // Valid update persists and writes audit log
        $this->actingAs($this->owner)->post(route('admin.settings.business.update'), [
            'printer_paper_width' => '58mm',
            'kitchen_printer_ip' => '192.168.1.200',
            'counter_printer_ip' => '192.168.1.201',
            'auto_kick_drawer' => true,
            'auto_print_receipt' => false,
            'kiosk_idle_timeout_seconds' => 60,
            'kds_auto_dispatch' => true,
            'table_dirty_after_checkout' => true,
        ])->assertRedirect(route('admin.settings.business'));

        $this->restaurant->refresh();
        $this->assertEquals('58mm', $this->restaurant->printer_paper_width);
        $this->assertEquals('192.168.1.200', $this->restaurant->kitchen_printer_ip);
        $this->assertEquals(60, $this->restaurant->kiosk_idle_timeout_seconds);
        $this->assertTrue($this->restaurant->table_dirty_after_checkout);

        $this->assertDatabaseHas('audit_logs', [
            'restaurant_id' => $this->restaurant->id,
            'action' => 'BUSINESS_SETTINGS_UPDATED',
        ]);
    }
}
