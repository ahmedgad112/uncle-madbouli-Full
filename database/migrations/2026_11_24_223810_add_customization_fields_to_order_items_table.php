<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->string('size_id')->nullable()->after('product_id');
            $table->string('size_label')->nullable()->after('size_id');
            $table->json('addons')->nullable()->after('size_label');
            $table->text('notes')->nullable()->after('addons');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn(['size_id', 'size_label', 'addons', 'notes']);
        });
    }
};
