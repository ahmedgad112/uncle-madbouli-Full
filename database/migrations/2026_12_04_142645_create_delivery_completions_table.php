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
        Schema::create('delivery_completions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('driver_name');
            $table->string('order_kind', 8);
            $table->string('order_ref', 64);
            $table->string('customer_name')->nullable();
            $table->string('payment_method_label')->nullable();
            $table->decimal('order_total', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(0);
            $table->timestamp('delivered_at');
            $table->timestamps();

            $table->unique(['order_kind', 'order_ref']);
            $table->index(['user_id', 'delivered_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_completions');
    }
};
