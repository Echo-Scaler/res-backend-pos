<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Enhance orders for Self-Checkout Kiosk, Idempotency & Pickup Tokens
        Schema::table('orders', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique()->after('order_number');
            $table->string('channel', 32)->default('POS_COUNTER')->after('order_type'); // POS_COUNTER, QR_TABLE, KIOSK
            $table->string('pickup_token', 16)->nullable()->after('table_number');
            $table->string('kiosk_terminal_id', 64)->nullable()->after('pickup_token');
        });

        // 2. Enhance payments for Idempotency & Digital Gateway Isolation (No raw PAN/CVV)
        Schema::table('payments', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique()->after('order_id');
            $table->string('gateway_provider', 64)->nullable()->after('reference_no');
            $table->string('gateway_txn_id', 128)->nullable()->after('gateway_provider');
            $table->char('masked_pan_last4', 4)->nullable()->after('gateway_txn_id');
            $table->string('terminal_serial', 64)->nullable()->after('masked_pan_last4');
        });

        // 3. Enhance products for KDS station routing, age-restricted holds & inventory tracking
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_age_restricted')->default(false)->after('is_available');
            $table->boolean('track_inventory')->default(false)->after('is_age_restricted');
            $table->string('kds_station', 32)->default('HOT_KITCHEN')->after('track_inventory');
        });

        // 4. Append-Only Immutable Inventory Ledger
        Schema::create('inventory_ledger', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 64)->unique();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_item_id')->constrained()->cascadeOnDelete();
            $table->string('movement_type', 24); // SALE, RETURN, TRANSFER, ADJUSTMENT, VOID
            $table->decimal('qty_delta', 12, 3);
            $table->decimal('balance_after', 12, 3);
            $table->string('reference_type', 32); // ORDER, REFUND, STOCKTAKE
            $table->string('reference_id', 64);
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['restaurant_id', 'inventory_item_id', 'created_at'], 'idx_inv_ledger_loc_item_time');
        });

        // 5. Decoupled Kitchen Display System (KDS) Station Tickets
        Schema::create('kds_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('station', 32)->default('HOT_KITCHEN'); // HOT_KITCHEN, COLD_BAR, DRINK_BAR, EXPO
            $table->string('status', 24)->default('FIRED'); // FIRED, IN_PREP, READY, SERVED, VOIDED
            $table->unsignedInteger('round_number')->default(1);
            $table->json('items_snapshot');
            $table->timestamp('fired_at')->useCurrent();
            $table->timestamp('bumped_at')->nullable();
            $table->foreignId('bumped_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['restaurant_id', 'station', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('kds_tickets');
        Schema::dropIfExists('inventory_ledger');

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn(['is_age_restricted', 'track_inventory', 'kds_station']);
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'idempotency_key',
                'gateway_provider',
                'gateway_txn_id',
                'masked_pan_last4',
                'terminal_serial',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn([
                'idempotency_key',
                'channel',
                'pickup_token',
                'kiosk_terminal_id',
            ]);
        });
    }
};
