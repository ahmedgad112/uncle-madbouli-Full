<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        $columnType = DB::selectOne("SHOW COLUMNS FROM users LIKE 'role'");

        if ($columnType !== null && str_starts_with(strtolower((string) $columnType->Type), 'enum')) {
            DB::statement("ALTER TABLE users MODIFY role VARCHAR(50) NOT NULL DEFAULT 'call_center'");
        }

        $hasIndex = collect(DB::select("SHOW INDEX FROM users WHERE Column_name = 'role' AND Key_name = 'users_role_index'"))
            ->isNotEmpty();

        if (! $hasIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->index('role');
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            return;
        }

        DB::table('users')
            ->whereNotIn('role', ['admin', 'call_center', 'cashier'])
            ->update(['role' => 'call_center']);

        $hasIndex = collect(DB::select("SHOW INDEX FROM users WHERE Key_name = 'users_role_index'"))
            ->isNotEmpty();

        if ($hasIndex) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropIndex(['role']);
            });
        }

        DB::statement("ALTER TABLE users MODIFY role ENUM('admin', 'call_center', 'cashier') NOT NULL DEFAULT 'call_center'");
    }
};
