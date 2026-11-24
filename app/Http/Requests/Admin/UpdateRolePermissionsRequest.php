<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use App\Services\PermissionService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can(Permission::PermissionsManage->value) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $validPermissions = array_map(fn (Permission $p): string => $p->value, Permission::cases());

        return [
            'role_permissions' => ['required', 'array'],
            'role_permissions.*' => ['array'],
            'role_permissions.*.*' => ['string', Rule::in($validPermissions)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $rolePermissions = $this->input('role_permissions', []);
        $filtered = [];

        foreach (app(PermissionService::class)->roleKeys() as $role) {
            $permissions = collect($rolePermissions[$role] ?? [])
                ->filter(fn ($p): bool => is_string($p))
                ->unique()
                ->values()
                ->all();

            $filtered[$role] = $permissions;
        }

        // Preserve any newly created role keys submitted in the same request cycle
        foreach (array_keys(is_array($rolePermissions) ? $rolePermissions : []) as $role) {
            if (! is_string($role) || array_key_exists($role, $filtered)) {
                continue;
            }

            if (! Role::query()->where('key', $role)->exists()) {
                continue;
            }

            $filtered[$role] = collect($rolePermissions[$role] ?? [])
                ->filter(fn ($p): bool => is_string($p))
                ->unique()
                ->values()
                ->all();
        }

        $this->merge(['role_permissions' => $filtered]);
    }
}
