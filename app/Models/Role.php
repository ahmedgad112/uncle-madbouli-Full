<?php

namespace App\Models;

use App\Enums\Permission;
use App\Enums\UserRole;
use App\Services\PermissionService;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $key
 * @property string $label
 * @property string $dashboard_route
 * @property bool $is_system
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['key', 'label', 'dashboard_route', 'is_system'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'role', 'key');
    }

    /**
     * @return list<string>
     */
    public static function dashboardRouteOptions(): array
    {
        return [
            'admin.dashboard',
            'call-center.index',
            'cashier.orders',
            'delivery.orders',
        ];
    }

    /**
     * @param  list<string>|null  $permissions
     */
    public function requiresAssignedBranch(?array $permissions = null): bool
    {
        if ($this->key === UserRole::Admin->value) {
            return false;
        }

        if ($this->key === UserRole::Cashier->value) {
            return true;
        }

        $permissions ??= app(PermissionService::class)->forRole($this->key);

        return in_array(Permission::CashierAccess->value, $permissions, true);
    }

    /**
     * @return list<array{id: int, value: string, label: string, is_system: bool, dashboard_route: string, requires_branch: bool}>
     */
    public static function options(): array
    {
        $permissions = app(PermissionService::class)->allRolePermissions();

        return static::query()
            ->orderByDesc('is_system')
            ->orderBy('label')
            ->get()
            ->map(function (self $role) use ($permissions): array {
                $rolePermissions = $permissions[$role->key] ?? [];

                return [
                    'id' => $role->id,
                    'value' => $role->key,
                    'label' => $role->label,
                    'is_system' => $role->is_system,
                    'dashboard_route' => $role->dashboard_route,
                    'requires_branch' => $role->requiresAssignedBranch($rolePermissions),
                ];
            })
            ->all();
    }
}
