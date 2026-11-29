<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('merch_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('merch_id')->nullable()->constrained('merches')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('order_token')->unique();
            $table->string('mercadopago_id')->nullable();
            $table->string('product_title');
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('total_amount', 10, 2);
            $table->string('size_or_variant')->nullable();

            // Datos de envío (tipo Mercado Libre / Amazon)
            $table->string('recipient_name');
            $table->string('recipient_email');
            $table->string('phone');
            $table->string('street_address');
            $table->string('neighborhood');
            $table->string('postal_code', 20);
            $table->string('city');
            $table->string('state');
            $table->string('country')->default('México');
            $table->text('references')->nullable();

            // Estado de pago y envío
            $table->string('payment_status')->default('pending'); // pending, paid, cancelled
            $table->string('shipping_status')->default('pending'); // pending, shipped, delivered
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('merch_orders');
    }
};
