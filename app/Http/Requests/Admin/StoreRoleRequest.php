<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoleRequest extends FormRequest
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
        return [
            'key' => [
                'required',
                'string',
                'max:50',
                'regex:/^[a-z][a-z0-9_]*$/',
                Rule::unique('roles', 'key'),
            ],
            'label' => ['required', 'string', 'max:100'],
            'dashboard_route' => ['required', 'string', Rule::in(Role::dashboardRouteOptions())],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', Rule::in(array_map(fn (Permission $p): string => $p->value, Permission::cases()))],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'key.regex' => 'مفتاح الدور يجب أن يبدأ بحرف إنجليزي صغير ويحتوي على حروف وأرقام وشرطة سفلية فقط.',
            'key.unique' => 'مفتاح الدور مستخدم مسبقاً.',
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
