<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->boolean('is_service_paused')->default(false);
            $table->boolean('auto_close_outside_hours')->default(false);
            $table->string('closed_message')->nullable();
            $table->time('opens_at')->nullable();
            $table->time('closes_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shop_settings', function (Blueprint $table) {
            $table->dropColumn([
                'is_service_paused',
                'auto_close_outside_hours',
                'closed_message',
                'opens_at',
                'closes_at',
            ]);
        });
    }
};
