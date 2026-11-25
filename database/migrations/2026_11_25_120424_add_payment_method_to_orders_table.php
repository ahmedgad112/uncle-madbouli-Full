<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_method')->nullable()->after('fulfillment_type');
            $table->string('payment_method_label')->nullable()->after('payment_method');
            $table->string('payment_account')->nullable()->after('payment_method_label');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['payment_method', 'payment_method_label', 'payment_account']);
        });
    }
};
