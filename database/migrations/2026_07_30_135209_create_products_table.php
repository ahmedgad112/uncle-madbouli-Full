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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم المنتج (مثلاً: ملبن حبل / علبة حلاوة)
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2); // سعر الكيلو أو القطعة
            $table->enum('unit_type', ['kg', 'piece', 'box'])->default('kg'); // نوع الوحدة
            $table->string('image')->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
