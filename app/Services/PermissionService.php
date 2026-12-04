<?php

namespace App\Services;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PermissionService
{
    private const CACHE_KEY = 'role_permissions';

    /**
     * @return list<string>
     */
    public function forRole(UserRole|string $role): array
    {
        $key = $role instanceof UserRole ? $role->value : $role;
        $all = $this->allRolePermissions();

        return $all[$key] ?? [];
    }

    /**
     * @return list<string>
     */
    public function forUser(User $user): array
    {
        return $this->forRole($user->role);
    }

    public function roleHas(UserRole|string $role, Permission|string $permission): bool
    {
        $roleKey = $role instanceof UserRole ? $role->value : $role;
        $permissionKey = $permission instanceof Permission ? $permission->value : $permission;

        return in_array($permissionKey, $this->forRole($roleKey), true);
    }

    public function userHas(User $user, Permission|string $permission): bool
    {
        return $this->roleHas($user->role, $permission);
    }

    /**
     * @param  array<string, list<string>>  $rolePermissions
     */
    public function sync(array $rolePermissions): void
    {
        DB::transaction(function () use ($rolePermissions): void {
            DB::table('role_permissions')->delete();

            $rows = [];

            foreach ($rolePermissions as $role => $permissions) {
                foreach ($permissions as $permission) {
                    $rows[] = [
                        'role' => $role,
                        'permission' => $permission,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('role_permissions')->insert($rows);
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @param  list<string>  $permissions
     */
    public function syncRole(string $role, array $permissions): void
    {
        DB::transaction(function () use ($role, $permissions): void {
            DB::table('role_permissions')->where('role', $role)->delete();

            $rows = [];

            foreach ($permissions as $permission) {
                $rows[] = [
                    'role' => $role,
                    'permission' => $permission,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            if ($rows !== []) {
                DB::table('role_permissions')->insert($rows);
            }
        });

        Cache::forget(self::CACHE_KEY);
    }

    public function deleteRolePermissions(string $role): void
    {
        DB::table('role_permissions')->where('role', $role)->delete();
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array<string, list<string>>
     */
    public function allRolePermissions(): array
    {
        if (app()->environment('testing')) {
            return $this->loadFromDatabase();
        }

        return Cache::rememberForever(self::CACHE_KEY, fn (): array => $this->loadFromDatabase());
    }

    /**
     * @return list<string>
     */
    public function rolesWithPermission(Permission|string $permission): array
    {
        $permissionKey = $permission instanceof Permission ? $permission->value : $permission;

        return array_values(array_keys(array_filter(
            $this->allRolePermissions(),
            fn (array $permissions): bool => in_array($permissionKey, $permissions, true),
        )));
    }

    /**
     * @return list<string>
     */
    public function roleKeys(): array
    {
        return Role::query()->orderBy('key')->pluck('key')->all();
    }

    /**
     * @return array<string, list<string>>
     */
    private function loadFromDatabase(): array
    {
        $grouped = [];

        foreach (DB::table('role_permissions')->get() as $row) {
            $grouped[$row->role][] = $row->permission;
        }

        return $grouped;
    }

    public function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
