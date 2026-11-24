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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // اسم الموظف
            $table->string('email')->unique(); // الإيميل للدخول
            $table->string('password'); // البأسورد

            // نوع الموظف (أدمن، كول سنتر، كاشير، أو دور مخصص)
            $table->string('role', 50)->default('call_center')->index();

            // لو الموظف كاشير، هيرتبط بالفرع بتاعه
            $table->foreignId('branch_id')->nullable()->constrained('branches')->onDelete('set null');

            $table->rememberToken();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
