<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Database\Seeders\PermissionSeeder;
use Illuminate\Support\Facades\DB;

test('permissions table is seeded', function () {
    expect(DB::table('role_permissions')
        ->where('role', UserRole::Admin->value)
        ->count())->toBe(count(Permission::cases()));
});

test('admin role has all permissions after seeding', function () {
    $permissions = app(PermissionService::class)->forRole(UserRole::Admin);

    expect($permissions)->toHaveCount(count(Permission::cases()));
});

test('cashier cannot access admin products without permission', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('admin.products.index'))
        ->assertForbidden();
});

test('admin can manage permissions page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.permissions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Admin/Permissions/Index'));
});

test('admin can update role permissions and action is logged', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.permissions.update'), [
            'role_permissions' => [
                UserRole::Cashier->value => [
                    Permission::CashierAccess->value,
                    Permission::CashierOrdersView->value,
                ],
                UserRole::Admin->value => array_map(fn (Permission $p) => $p->value, Permission::cases()),
                UserRole::CallCenter->value => [Permission::CallCenterAccess->value],
            ],
        ])
        ->assertRedirect(route('admin.permissions.index'));

    expect(app(PermissionService::class)->roleHas(UserRole::Cashier, Permission::CashierOrdersUpdate))
        ->toBeFalse();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'permissions.updated',
        'user_id' => $admin->id,
    ]);
});

test('seeding grants admin missing catalog permissions without wiping custom roles', function () {
    $role = Role::factory()->create(['key' => 'reporter', 'label' => 'تقارير']);

    app(PermissionService::class)->sync([
        UserRole::Admin->value => [Permission::DashboardView->value],
        UserRole::CallCenter->value => [Permission::CallCenterAccess->value],
        UserRole::Cashier->value => [Permission::CashierAccess->value],
        $role->key => [Permission::ReportsView->value],
    ]);

    (new PermissionSeeder)->run();

    expect(app(PermissionService::class)->forRole(UserRole::Admin))
        ->toHaveCount(count(Permission::cases()))
        ->and(app(PermissionService::class)->roleHas(UserRole::Admin, Permission::OrdersDelete))->toBeTrue()
        ->and(app(PermissionService::class)->roleHas($role->key, Permission::ReportsView))->toBeTrue();
});

test('permissions page lists the order delete permission', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.permissions.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Permissions/Index')
            ->where('permissions', fn ($permissions) => collect($permissions)->contains('value', Permission::OrdersDelete->value)));
});

test('admin can view activity logs', function () {
    $admin = User::factory()->admin()->create();

    ActivityLog::query()->create([
        'user_id' => $admin->id,
        'action' => 'test.action',
        'description' => 'Test log entry',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.activity-logs.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/ActivityLogs/Index')
            ->has('logs.data', 1));
});
