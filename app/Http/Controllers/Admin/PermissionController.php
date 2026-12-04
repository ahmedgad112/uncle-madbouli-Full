<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreRoleRequest;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Http\Requests\Admin\UpdateRoleRequest;
use App\Models\Role;
use App\Services\ActivityLogger;
use App\Services\PermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class PermissionController extends Controller
{
    public function index(PermissionService $permissions): Response
    {
        return Inertia::render('Admin/Permissions/Index', [
            'permissions' => Permission::catalog(),
            'roles' => Role::options(),
            'rolePermissions' => $permissions->allRolePermissions(),
            'dashboardRoutes' => [
                ['value' => 'admin.dashboard', 'label' => 'لوحة التحكم'],
                ['value' => 'call-center.index', 'label' => 'مركز الاتصال'],
                ['value' => 'cashier.orders', 'label' => 'الكاشير'],
                ['value' => 'delivery.orders', 'label' => 'الدليفري'],
            ],
        ]);
    }

    public function storeRole(StoreRoleRequest $request, PermissionService $permissions, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $rolePermissions = $data['permissions'] ?? [];
        unset($data['permissions']);

        $role = DB::transaction(function () use ($data, $rolePermissions, $permissions): Role {
            $role = Role::query()->create([
                ...$data,
                'is_system' => false,
            ]);

            $permissions->syncRole($role->key, $rolePermissions);

            return $role;
        });

        $logger->log(
            action: 'role.created',
            description: "Role created: {$role->label}",
            subject: $role,
            properties: [
                'key' => $role->key,
                'permissions' => $rolePermissions,
            ],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إنشاء الدور بنجاح.',
        ]);

        return redirect()->route('admin.permissions.index');
    }

    public function updateRole(UpdateRoleRequest $request, Role $role, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $oldKey = $role->key;

        DB::transaction(function () use ($role, $data, $oldKey): void {
            if (isset($data['key']) && $data['key'] !== $oldKey && ! $role->is_system) {
                DB::table('users')->where('role', $oldKey)->update(['role' => $data['key']]);
                DB::table('role_permissions')->where('role', $oldKey)->update(['role' => $data['key']]);
            }

            $role->update($data);
        });

        app(PermissionService::class)->flushCache();

        $logger->log(
            action: 'role.updated',
            description: "Role updated: {$role->label}",
            subject: $role,
            properties: $data,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث الدور بنجاح.',
        ]);

        return redirect()->route('admin.permissions.index');
    }

    public function destroyRole(Role $role, PermissionService $permissions, ActivityLogger $logger): RedirectResponse
    {
        abort_if($role->is_system, 403, 'لا يمكن حذف الأدوار الأساسية للنظام.');
        abort_if($role->users()->exists(), 422, 'لا يمكن حذف دور مرتبط بموظفين. انقل الموظفين أولاً.');

        $label = $role->label;
        $key = $role->key;

        DB::transaction(function () use ($role, $permissions): void {
            $permissions->deleteRolePermissions($role->key);
            $role->delete();
        });

        $logger->log(
            action: 'role.deleted',
            description: "Role deleted: {$label}",
            properties: ['key' => $key],
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف الدور بنجاح.',
        ]);

        return redirect()->route('admin.permissions.index');
    }

    public function update(UpdateRolePermissionsRequest $request, PermissionService $permissions, ActivityLogger $logger): RedirectResponse
    {
        $permissions->sync($request->validated('role_permissions'));

        $logger->log(
            action: 'permissions.updated',
            description: 'Updated role permissions',
            properties: $request->validated('role_permissions'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حفظ الصلاحيات بنجاح.',
        ]);

        return redirect()->route('admin.permissions.index');
    }
}
