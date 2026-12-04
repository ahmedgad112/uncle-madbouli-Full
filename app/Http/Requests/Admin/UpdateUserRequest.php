<?php

namespace App\Http\Requests\Admin;

use App\Enums\UserRole;
use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->route('user'))],
            'password' => ['nullable', 'string', $this->staffPasswordRule()],
            'phone' => [
                'nullable',
                'string',
                'max:30',
                'regex:/^[0-9+\-\s()]+$/',
                Rule::requiredIf(fn () => $this->input('role') === UserRole::Delivery->value),
            ],
            'role' => ['required', 'string', Rule::exists('roles', 'key')],
            'branch_id' => [
                'nullable',
                'integer',
                Rule::exists('branches', 'id'),
                Rule::requiredIf(fn () => $this->roleRequiresBranch((string) $this->input('role'))),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'phone' => 'رقم التليفون',
            'role' => 'الدور الوظيفي',
            'branch_id' => 'الفرع',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'email.unique' => 'هذا البريد الإلكتروني مستخدم بالفعل.',
            'phone.required' => 'رقم تليفون الدليفري مطلوب.',
            'phone.regex' => 'رقم التليفون يجب أن يحتوي على أرقام فقط.',
            'branch_id.required' => 'يجب اختيار فرع لموظفي الكاشير.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف، وتحتوي على حروف وأرقام.',
            'password.letters' => 'كلمة المرور يجب أن تحتوي على حروف.',
            'password.numbers' => 'كلمة المرور يجب أن تحتوي على أرقام.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('branch_id') === '') {
            $this->merge(['branch_id' => null]);
        }
    }

    private function staffPasswordRule(): Password
    {
        return Password::min(8)->letters()->numbers();
    }

    private function roleRequiresBranch(string $role): bool
    {
        return Role::query()->where('key', $role)->first()?->requiresAssignedBranch() ?? false;
    }
}
