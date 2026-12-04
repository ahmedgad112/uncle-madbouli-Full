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
        Schema::create('desktop_delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_ref', 64)->unique();
            $table->unsignedBigInteger('pos_order_id')->nullable();
            $table->foreignId('delivery_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('status', 32)->default('pending');
            $table->string('driver_status', 32)->nullable();
            $table->timestamp('driver_status_at')->nullable();
            $table->string('order_type', 32)->nullable();
            $table->string('customer_name')->nullable();
            $table->string('customer_phone', 30)->nullable();
            $table->text('delivery_address')->nullable();
            $table->text('order_notes')->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('cash_to_collect', 12, 2)->default(0);
            $table->string('payment_method', 32)->nullable();
            $table->json('items');
            $table->timestamp('ordered_at')->nullable();
            $table->timestamps();

            $table->index(['delivery_user_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('desktop_delivery_orders');
    }
};
