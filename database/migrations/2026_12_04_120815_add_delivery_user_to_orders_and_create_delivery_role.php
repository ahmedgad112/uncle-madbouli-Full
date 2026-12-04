<?php

use App\Services\PermissionService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * @var list<string>
     */
    private const DELIVERY_PERMISSIONS = [
        'delivery.access',
        'delivery.orders.view',
        'delivery.orders.complete',
    ];

    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->foreignId('delivery_user_id')
                ->nullable()
                ->after('branch_id')
                ->constrained('users')
                ->nullOnDelete();
        });

        $now = now();

        DB::table('roles')->insertOrIgnore([
            'key' => 'delivery',
            'label' => 'دليفري',
            'dashboard_route' => 'delivery.orders',
            'is_system' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $rows = [];

        foreach (self::DELIVERY_PERMISSIONS as $permission) {
            $rows[] = [
                'role' => 'delivery',
                'permission' => $permission,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        foreach ([...self::DELIVERY_PERMISSIONS, 'orders.assign_delivery'] as $permission) {
            $rows[] = [
                'role' => 'admin',
                'permission' => $permission,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('role_permissions')->insertOrIgnore($rows);

        app(PermissionService::class)->flushCache();
    }

    public function down(): void
    {
        DB::table('role_permissions')
            ->where('role', 'delivery')
            ->orWhereIn('permission', [...self::DELIVERY_PERMISSIONS, 'orders.assign_delivery'])
            ->delete();

        DB::table('users')->where('role', 'delivery')->delete();
        DB::table('roles')->where('key', 'delivery')->delete();

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('delivery_user_id');
        });

        app(PermissionService::class)->flushCache();
    }
};
