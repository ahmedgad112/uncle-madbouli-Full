<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_sender_number')->nullable()->after('payment_account');
            $table->string('payment_reference')->nullable()->after('payment_sender_number');
            $table->string('payment_proof')->nullable()->after('payment_reference');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'payment_sender_number',
                'payment_reference',
                'payment_proof',
            ]);
        });
    }
};
