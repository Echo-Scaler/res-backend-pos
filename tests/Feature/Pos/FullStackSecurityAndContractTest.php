<?php

namespace Tests\Feature\Pos;

use App\Http\Controllers\Web\SelfCheckoutKioskController;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\KdsTicket;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Restaurant;
use App\Models\User;
use App\Services\TwoFactorAuthService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FullStackSecurityAndContractTest extends TestCase
{
    use RefreshDatabase;

    private Restaurant $restA;

    private Restaurant $restB;

    private User $ownerA;

    private User $ownerB;

    private User $cashierA;

    private User $staffB;

    private Product $productA;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->restA = Restaurant::create(['name' => 'Rest A', 'slug' => 'rest-a']);
        $this->restB = Restaurant::create(['name' => 'Rest B', 'slug' => 'rest-b']);

        $this->ownerA = User::factory()->create(['restaurant_id' => $this->restA->id]);
        $this->ownerA->assignRole('OWNER');

        $this->cashierA = User::factory()->create(['restaurant_id' => $this->restA->id]);
        $this->cashierA->assignRole('CASHIER');

        $this->ownerB = User::factory()->create(['restaurant_id' => $this->restB->id]);
        $this->ownerB->assignRole('OWNER');

        $this->staffB = User::factory()->create(['restaurant_id' => $this->restB->id]);
        $this->staffB->assignRole('STAFF');

        $catA = Category::create(['restaurant_id' => $this->restA->id, 'name' => 'Food', 'slug' => 'food']);
        $this->productA = Product::create([
            'restaurant_id' => $this->restA->id,
            'category_id' => $catA->id,
            'name' => 'Mohinga',
            'price' => 3500,
            'cost_price' => 1500,
            'is_available' => true,
        ]);
    }

    public function test_unauthenticated_access_is_blocked_on_protected_portals(): void
    {
        $this->get(route('kds.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.customers.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.payments.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.settings.business'))->assertRedirect(route('admin.login'));
    }

    public function test_cross_tenant_idor_is_blocked_across_customers_and_kds(): void
    {
        $customerA = Customer::create([
            'restaurant_id' => $this->restA->id,
            'name' => 'Tenant A Guest',
            'phone' => '09111222333',
            'tier' => 'VIP',
        ]);

        $orderA = Order::create([
            'restaurant_id' => $this->restA->id,
            'order_number' => 'ORD-A-001',
            'subtotal' => 3500,
            'total_amount' => 3500,
            'status' => 'OCCUPIED',
        ]);

        $ticketA = KdsTicket::create([
            'restaurant_id' => $this->restA->id,
            'order_id' => $orderA->id,
            'station' => 'HOT_KITCHEN',
            'status' => 'FIRED',
            'round_number' => 1,
            'items_snapshot' => [['item_name' => 'Mohinga', 'quantity' => 1]],
        ]);

        // Owner B cannot read, update, or adjust points on Tenant A's customer
        $this->actingAs($this->ownerB)->getJson(route('admin.customers.show', $customerA))->assertForbidden();
        $this->actingAs($this->ownerB)->putJson(route('admin.customers.update', $customerA), [
            'name' => 'Hacked', 'phone' => '09111222333', 'tier' => 'VIP',
        ])->assertForbidden();
        $this->actingAs($this->ownerB)->postJson(route('admin.customers.points', $customerA), [
            'movement_type' => 'EARN', 'points_delta' => 100, 'reason' => 'IDOR',
        ])->assertForbidden();

        // Staff B cannot bump Tenant A's KDS ticket
        $this->actingAs($this->staffB)->postJson(route('kds.tickets.bump', $ticketA))->assertForbidden();
    }

    public function test_form_boundary_and_xss_payload_safety(): void
    {
        // Kiosk Takeaway boundary checks: quantity 0, quantity 51, invalid payment method
        $kioskTokenA = SelfCheckoutKioskController::signTerminalToken($this->restA->id);
        $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restA->id,
            'kiosk_token' => $kioskTokenA,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'BITCOIN',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 0]],
        ])->assertStatus(422)->assertJsonValidationErrors(['payment_method', 'items.0.quantity']);

        $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restA->id,
            'kiosk_token' => $kioskTokenA,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'KBZPAY',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 51]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.quantity']);

        // Business Settings boundary checks: idle timeout 14 (<15) and 301 (>300), invalid paper width
        $this->actingAs($this->ownerA)->post(route('admin.settings.business.update'), [
            'printer_paper_width' => '100mm',
            'kiosk_idle_timeout_seconds' => 14,
            'auto_kick_drawer' => true,
            'auto_print_receipt' => true,
            'kds_auto_dispatch' => true,
            'table_dirty_after_checkout' => false,
        ])->assertSessionHasErrors(['printer_paper_width', 'kiosk_idle_timeout_seconds']);

        // XSS payload in Customer name must be HTML-escaped on render
        $this->actingAs($this->ownerA)->post(route('admin.customers.store'), [
            'name' => '<script>alert("xss")</script>',
            'phone' => '09555666777',
            'tier' => 'STANDARD',
        ])->assertRedirect(route('admin.customers.index'));

        $this->actingAs($this->ownerA)->get(route('admin.customers.index'))
            ->assertOk()
            ->assertDontSee('<script>alert("xss")</script>', false)
            ->assertSee('&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;', false);
    }

    public function test_e2e_kiosk_cash_fallback_to_cashier_settlement_dispatches_kds_and_masks_pan(): void
    {
        // 1. Guest submits Takeaway Cash Fallback at Kiosk
        $kioskRes = $this->postJson(route('kiosk.takeaway.store'), [
            'restaurant_id' => $this->restA->id,
            'kiosk_token' => SelfCheckoutKioskController::signTerminalToken($this->restA->id),
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'CASH_COUNTER',
            'items' => [['product_id' => $this->productA->id, 'quantity' => 2]],
        ]);
        $kioskRes->assertOk()->assertJson(['success' => true, 'cash_fallback' => true]);

        $order = Order::where('restaurant_id', $this->restA->id)->firstOrFail();
        $this->assertEquals('PENDING', $order->status);
        $this->assertEquals(0, KdsTicket::where('order_id', $order->id)->count());

        // 2. Cashier settles the Cash Fallback order -> dispatches KDS ticket
        $this->actingAs($this->cashierA)->postJson(route('cashier.orders.settle', $order), [
            'payment_method' => 'CASH',
            'amount_tendered' => 10000,
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertEquals('COMPLETED', $order->fresh()->status);
        $this->assertEquals(1, KdsTicket::where('order_id', $order->id)->count());

        // 3. Masked card last-4 renders safely in /admin/payments
        Payment::create([
            'restaurant_id' => $this->restA->id,
            'order_id' => $order->id,
            'payment_method' => 'CARD',
            'amount' => 7000,
            'status' => 'SUCCESS',
            'masked_pan_last4' => '4242',
        ]);

        $this->actingAs($this->ownerA)->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('4242');
    }

    public function test_security_headers_are_present_on_web_responses(): void
    {
        $res = $this->get(route('kiosk.index'));
        $res->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_login_endpoints_enforce_rate_limiting_against_brute_force(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/login', [
                'email' => 'nobody@example.com',
                'password' => 'wrong-password',
            ])->assertStatus(401);
        }

        // 6th attempt within 1 minute must be throttled with 429 Too Many Requests
        $this->postJson('/api/login', [
            'email' => 'nobody@example.com',
            'password' => 'wrong-password',
        ])->assertStatus(429);
    }

    public function test_kiosk_cross_tenant_scoping_api_rbac_and_unavailable_product_are_blocked(): void
    {
        $orderA = Order::create([
            'restaurant_id' => $this->restA->id,
            'order_number' => 'ORD-A-SCOPE-01',
            'subtotal' => 3500,
            'total_amount' => 3500,
            'status' => 'OCCUPIED',
            'payment_status' => 'UNPAID',
        ]);

        // Kiosk scoped to Rest B cannot lookup or settle Rest A's order
        $kioskTokenB = SelfCheckoutKioskController::signTerminalToken($this->restB->id);
        $this->getJson(route('kiosk.lookup', ['orderNumber' => $orderA->order_number, 'restaurant_id' => $this->restB->id, 'kiosk_token' => $kioskTokenB]))
            ->assertNotFound();
        $this->postJson(route('kiosk.orders.settle', $orderA), [
            'restaurant_id' => $this->restB->id,
            'kiosk_token' => $kioskTokenB,
            'idempotency_key' => (string) Str::uuid(),
            'payment_method' => 'KBZPAY',
        ])->assertForbidden();

        // STAFF Sanctum token cannot access Owner/Manager financial reports API
        $this->actingAs($this->staffB, 'sanctum')
            ->getJson('/api/v1/reports/profit-loss')
            ->assertForbidden();

        // Unavailable product cannot be ordered via Table QR
        $hiddenProduct = Product::create([
            'restaurant_id' => $this->restA->id,
            'category_id' => $this->productA->category_id,
            'name' => 'Sold Out Dish',
            'price' => 5000,
            'cost_price' => 2000,
            'is_available' => false,
        ]);
        $tableA = DiningTable::create([
            'restaurant_id' => $this->restA->id,
            'table_number' => 'T-99',
            'seating_capacity' => 4,
            'status' => 'VACANT',
            'is_active' => true,
        ]);

        $this->postJson(route('customer.order.submit', $tableA->qr_token), [
            'idempotency_key' => (string) Str::uuid(),
            'items' => [['product_id' => $hiddenProduct->id, 'quantity' => 1]],
        ])->assertNotFound();

        // /api/setup must be locked (403) once a restaurant already exists
        $this->postJson('/api/setup', [
            'restaurant_name' => 'Rogue Bistro',
            'owner_name' => 'Attacker',
            'owner_email' => 'attacker@example.com',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertForbidden();

        // Kiosk lookup without restaurant_id must be rejected (422)
        $this->getJson(route('kiosk.lookup', ['orderNumber' => $orderA->order_number]))
            ->assertStatus(422);

        // Kiosk lookup without valid kiosk_token must be rejected (403)
        $this->getJson(route('kiosk.lookup', ['orderNumber' => $orderA->order_number, 'restaurant_id' => $this->restA->id, 'kiosk_token' => 'bad-token']))
            ->assertForbidden();

        // Cashier discount > 100% must fail validation (422)
        $this->actingAs($this->cashierA)->postJson(route('cashier.orders.settle', $orderA), [
            'payment_method' => 'CASH',
            'discount_type' => 'PERCENT',
            'discount_value' => 150,
            'amount_tendered' => 3500,
        ])->assertStatus(422)->assertJsonValidationErrors(['discount_value']);
    }

    public function test_web_login_enforces_two_factor_challenge_when_enabled(): void
    {
        $secret = TwoFactorAuthService::generateSecretKey();
        $this->ownerA->forceFill([
            'two_factor_secret' => encrypt($secret),
            'two_factor_recovery_codes' => encrypt(json_encode(['REC-1111'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        // Password login must redirect to 2FA challenge instead of dashboard
        $loginRes = $this->post(route('admin.login.submit'), [
            'email' => $this->ownerA->email,
            'password' => 'password',
        ]);
        $loginRes->assertRedirect(route('admin.two-factor.challenge'));
        $this->assertGuest();

        // Invalid OTP fails
        $this->post(route('admin.two-factor.verify'), ['code' => '000000'])
            ->assertSessionHasErrors('code');
        $this->assertGuest();

        // Valid recovery code completes login
        $this->post(route('admin.two-factor.verify'), ['code' => 'REC-1111'])
            ->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->ownerA);
    }

    public function test_payment_webhook_verifies_hmac_signature_and_settles_order(): void
    {
        $order = Order::create([
            'restaurant_id' => $this->restA->id,
            'order_number' => 'ORD-WEBHOOK-01',
            'subtotal' => 7000,
            'total_amount' => 7000,
            'status' => 'PENDING',
            'payment_status' => 'UNPAID',
        ]);

        $payload = json_encode([
            'order_number' => 'ORD-WEBHOOK-01',
            'gateway_txn_id' => 'KBZ-TXN-8899',
            'amount' => 7000,
            'status' => 'CAPTURED',
        ]);

        // Forged signature rejected
        $this->call('POST', '/api/v1/payments/webhook/kbzpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => 'forged-sig',
        ], $payload)->assertUnauthorized();

        // Valid HMAC-SHA256 signature settles order
        $sig = hash_hmac('sha256', $payload, (string) config('services.payment_webhook_secret', config('app.key')));
        $this->call('POST', '/api/v1/payments/webhook/kbzpay', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SIGNATURE' => $sig,
        ], $payload)->assertOk()->assertJson(['success' => true]);

        $this->assertEquals('PAID', $order->fresh()->payment_status);
        $this->assertDatabaseHas('payments', ['gateway_txn_id' => 'KBZ-TXN-8899']);
    }
}
