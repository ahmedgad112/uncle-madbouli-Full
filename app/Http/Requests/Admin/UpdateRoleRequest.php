<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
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
        /** @var Role $role */
        $role = $this->route('role');

        return [
            'label' => ['required', 'string', 'max:100'],
            'dashboard_route' => ['required', 'string', Rule::in(Role::dashboardRouteOptions())],
            'key' => [
                Rule::prohibitedIf($role->is_system),
                'sometimes',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('roles', 'key')->ignore($role->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.prohibited' => 'لا يمكن تغيير مفتاح الأدوار الأساسية للنظام.',
            'key.regex' => 'مفتاح الدور يجب أن يبدأ بحرف إنجليزي صغير ويحتوي على حروف وأرقام وشرطة سفلية فقط.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('key') && is_string($this->input('key'))) {
            $this->merge([
                'key' => strtolower(trim($this->input('key'))),
            ]);
        }
    }
}
