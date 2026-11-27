<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Indexes for the desktop feed (created_at + id) and order status lists/filters.
     * order_items.product_id already has an index from its foreign key.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->index('status', 'orders_status_index');
            $table->index('created_at', 'orders_created_at_index');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_status_index');
            $table->dropIndex('orders_created_at_index');
        });
    }
};
