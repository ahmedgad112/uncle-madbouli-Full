<?php

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;
use Illuminate\Support\Facades\DB;

test('system roles are seeded', function () {
    expect(Role::query()->where('is_system', true)->count())->toBe(4)
        ->and(Role::query()->where('key', UserRole::Admin->value)->exists())->toBeTrue();
});

test('admin can create a custom role with permissions', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.permissions.roles.store'), [
            'key' => 'warehouse_manager',
            'label' => 'مشرف المخزن',
            'dashboard_route' => 'admin.dashboard',
            'permissions' => [
                Permission::ProductsView->value,
                Permission::ProductsUpdate->value,
                Permission::DashboardView->value,
            ],
        ])
        ->assertRedirect(route('admin.permissions.index'));

    $this->assertDatabaseHas('roles', [
        'key' => 'warehouse_manager',
        'label' => 'مشرف المخزن',
        'is_system' => false,
    ]);

    expect(app(PermissionService::class)->roleHas('warehouse_manager', Permission::ProductsView))
        ->toBeTrue()
        ->and(app(PermissionService::class)->roleHas('warehouse_manager', Permission::ProductsDelete))
        ->toBeFalse();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'role.created',
        'user_id' => $admin->id,
    ]);
});

test('custom role permissions control page access', function () {
    $role = Role::factory()->create([
        'key' => 'inventory',
        'label' => 'مخزن',
        'dashboard_route' => 'admin.dashboard',
    ]);

    app(PermissionService::class)->syncRole($role->key, [
        Permission::ProductsView->value,
        Permission::DashboardView->value,
    ]);

    $user = User::factory()->create(['role' => $role->key]);

    $this->actingAs($user)
        ->get(route('admin.products.index'))
        ->assertSuccessful();

    $this->actingAs($user)
        ->get(route('admin.categories.index'))
        ->assertForbidden();
});

test('admin can update custom role label and dashboard', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::factory()->create([
        'key' => 'supervisor',
        'label' => 'مشرف',
        'dashboard_route' => 'admin.dashboard',
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.permissions.roles.update', $role), [
            'label' => 'مشرف عام',
            'dashboard_route' => 'call-center.index',
            'key' => 'general_supervisor',
        ])
        ->assertRedirect(route('admin.permissions.index'));

    expect($role->fresh())
        ->label->toBe('مشرف عام')
        ->key->toBe('general_supervisor')
        ->dashboard_route->toBe('call-center.index');
});

test('system roles cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::query()->where('key', UserRole::Cashier->value)->firstOrFail();

    $this->actingAs($admin)
        ->delete(route('admin.permissions.roles.destroy', $role))
        ->assertForbidden();

    expect(Role::query()->where('key', UserRole::Cashier->value)->exists())->toBeTrue();
});

test('custom role with assigned users cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::factory()->create(['key' => 'auditor', 'label' => 'مراجع']);
    User::factory()->create(['role' => $role->key]);

    $this->actingAs($admin)
        ->delete(route('admin.permissions.roles.destroy', $role))
        ->assertStatus(422);

    expect(Role::query()->where('key', 'auditor')->exists())->toBeTrue();
});

test('admin can delete unused custom role', function () {
    $admin = User::factory()->admin()->create();
    $role = Role::factory()->create(['key' => 'temp_role', 'label' => 'مؤقت']);
    app(PermissionService::class)->syncRole($role->key, [Permission::DashboardView->value]);

    $this->actingAs($admin)
        ->delete(route('admin.permissions.roles.destroy', $role))
        ->assertRedirect(route('admin.permissions.index'));

    $this->assertDatabaseMissing('roles', ['key' => 'temp_role']);
    expect(DB::table('role_permissions')->where('role', 'temp_role')->count())->toBe(0);
});

test('permissions sync includes custom roles', function () {
    $admin = User::factory()->admin()->create();
    Role::factory()->create(['key' => 'reporter', 'label' => 'تقارير']);

    $this->actingAs($admin)
        ->put(route('admin.permissions.update'), [
            'role_permissions' => [
                UserRole::Admin->value => array_map(fn (Permission $p) => $p->value, Permission::cases()),
                UserRole::CallCenter->value => [Permission::CallCenterAccess->value],
                UserRole::Cashier->value => [Permission::CashierAccess->value],
                'reporter' => [Permission::ReportsView->value, Permission::DashboardView->value],
            ],
        ])
        ->assertRedirect(route('admin.permissions.index'));

    expect(app(PermissionService::class)->roleHas('reporter', Permission::ReportsView))->toBeTrue();
});

test('staff can be assigned a custom role', function () {
    $admin = User::factory()->admin()->create();
    Role::factory()->create(['key' => 'editor', 'label' => 'محرر']);

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'محرر جديد',
            'email' => 'editor@example.com',
            'password' => 'Staff123',
            'role' => 'editor',
            'branch_id' => null,
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'editor@example.com',
        'role' => 'editor',
    ]);
});
