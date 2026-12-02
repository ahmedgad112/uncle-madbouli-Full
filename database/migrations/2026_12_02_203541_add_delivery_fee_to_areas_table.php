<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->decimal('delivery_fee', 8, 2)->default(0)->after('name');
        });

        DB::table('areas')->update([
            'delivery_fee' => DB::raw('(SELECT delivery_fee FROM governorates WHERE governorates.id = areas.governorate_id)'),
        ]);
    }

    public function down(): void
    {
        Schema::table('areas', function (Blueprint $table) {
            $table->dropColumn('delivery_fee');
        });
    }
};
