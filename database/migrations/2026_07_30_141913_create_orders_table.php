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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique(); // رقم الأوردر المميز

            // ربط العميل من جدول customers
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');

            // ربط موظف الكول سنتر من جدول users
            $table->foreignId('created_by_id')->nullable()->constrained('users');

            // ربط الفرع الموجه له الطلب من جدول branches
            $table->foreignId('branch_id')->nullable()->constrained('branches');

            // حالة الطلب
            $table->enum('status', [
                'pending',           // في انتظار التحويل لفرع
                'assigned',          // تم التحويل للفرع
                'preparing',         // قيد التحضير في الفرع
                'out_for_delivery',  // خرج للتوصيل
                'delivered',         // تم التسليم
                'cancelled',          // ملغي
            ])->default('pending');

            $table->decimal('subtotal', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total_amount', 10, 2);
            $table->text('order_notes')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
