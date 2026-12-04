<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('email')->nullable()->change();
            $table->string('username', 60)->nullable()->unique()->after('email');
            $table->unsignedInteger('desktop_driver_id')->nullable()->unique()->after('username');
            $table->boolean('is_active')->default(true)->after('role');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['username']);
            $table->dropUnique(['desktop_driver_id']);
            $table->dropColumn(['username', 'desktop_driver_id', 'is_active']);
            $table->string('email')->nullable(false)->change();
        });
    }
};
