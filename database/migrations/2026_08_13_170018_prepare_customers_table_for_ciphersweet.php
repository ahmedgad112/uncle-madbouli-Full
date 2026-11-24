<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropUnique(['phone']);
            $table->dropIndex(['phone']);
            $table->text('phone')->nullable()->change();
            $table->text('secondary_phone')->nullable()->change();
            $table->text('email')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->string('phone')->nullable()->change();
            $table->string('secondary_phone')->nullable()->change();
            $table->string('email')->nullable()->change();
            $table->unique('phone');
            $table->index('phone');
        });
    }
};
