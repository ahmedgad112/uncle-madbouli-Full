<?php

use App\Services\PermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('role_permissions')->insertOrIgnore([
            'role' => 'admin',
            'permission' => 'orders.delete',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        app(PermissionService::class)->flushCache();
    }

    public function down(): void
    {
        DB::table('role_permissions')
            ->where('role', 'admin')
            ->where('permission', 'orders.delete')
            ->delete();

        app(PermissionService::class)->flushCache();
    }
};
