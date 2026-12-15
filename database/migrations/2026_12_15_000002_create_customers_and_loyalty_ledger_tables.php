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
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 32);
            $table->string('email')->nullable();
            $table->string('tier', 24)->default('STANDARD'); // STANDARD, VIP
            $table->unsignedBigInteger('points_balance')->default(0);
            $table->unsignedBigInteger('total_spent')->default(0); // Integer MMK
            $table->unsignedInteger('visit_count')->default(0);
            $table->timestamp('last_visit_at')->nullable();
            $table->text('notes')->nullable(); // Allergies, seating preferences
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['restaurant_id', 'phone']);
            $table->index(['restaurant_id', 'tier']);
        });

        Schema::create('customer_point_ledger', function (Blueprint $table) {
            $table->id();
            $table->string('idempotency_key', 64)->unique();
            $table->foreignId('restaurant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->string('movement_type', 24); // EARN, REDEEM, ADJUSTMENT, VOID
            $table->bigInteger('points_delta');
            $table->unsignedBigInteger('balance_after');
            $table->string('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['restaurant_id', 'customer_id', 'created_at'], 'idx_cust_ledger_loc_cust_time');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_point_ledger');
        Schema::dropIfExists('customers');
    }
};
