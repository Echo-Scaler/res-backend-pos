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
        Schema::table('restaurants', function (Blueprint $table) {
            $table->string('kitchen_printer_ip', 45)->nullable()->after('auto_print_receipt');
            $table->string('counter_printer_ip', 45)->nullable()->after('kitchen_printer_ip');
            $table->unsignedSmallInteger('kiosk_idle_timeout_seconds')->default(45)->after('counter_printer_ip');
            $table->boolean('kds_auto_dispatch')->default(true)->after('kiosk_idle_timeout_seconds');
            $table->boolean('table_dirty_after_checkout')->default(false)->after('kds_auto_dispatch');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('restaurants', function (Blueprint $table) {
            $table->dropColumn([
                'kitchen_printer_ip',
                'counter_printer_ip',
                'kiosk_idle_timeout_seconds',
                'kds_auto_dispatch',
                'table_dirty_after_checkout',
            ]);
        });
    }
};
