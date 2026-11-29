<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('merch_orders', function (Blueprint $table) {
            if (!Schema::hasColumn('merch_orders', 'items_json')) {
                $table->json('items_json')->nullable()->after('product_title');
            }
        });
    }

    public function down(): void
    {
        Schema::table('merch_orders', function (Blueprint $table) {
            if (Schema::hasColumn('merch_orders', 'items_json')) {
                $table->dropColumn('items_json');
            }
        });
    }
};
