<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merch_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('merch_orders', 'shipping_cost')) {
                $table->decimal('shipping_cost', 10, 2)->default(150.00)->after('unit_price');
            }
        });
    }

    public function down(): void
    {
        Schema::table('merch_orders', function (Blueprint $table) {
            if (Schema::hasColumn('merch_orders', 'shipping_cost')) {
                $table->dropColumn('shipping_cost');
            }
        });
    }
};
