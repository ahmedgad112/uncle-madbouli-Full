<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpsertDesktopDriverRequest extends FormRequest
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
        $existingUser = User::query()
            ->where('desktop_driver_id', (int) $this->route('driverId'))
            ->first();
        $existingUserId = $existingUser?->id;

        $usernameRule = Rule::unique('users', 'username');

        if ($existingUserId !== null) {
            $usernameRule->ignore($existingUserId);
        }

        $keepsEmailLogin = $existingUser !== null
            && $existingUser->username === null
            && $this->input('username') === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'username' => [
                $keepsEmailLogin ? 'nullable' : 'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9_.\-]+$/',
                $usernameRule,
            ],
            'password' => [
                $existingUserId === null ? 'required' : 'nullable',
                'string',
                Password::min(8)->letters()->numbers(),
            ],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'username.unique' => 'اسم المستخدم مستخدم بالفعل على الموقع.',
            'username.regex' => 'اسم المستخدم يجب أن يحتوي على حروف إنجليزية وأرقام و_ . - فقط.',
            'password.required' => 'كلمة مرور الطيار مطلوبة لإنشاء حسابه.',
            'password.min' => 'كلمة المرور يجب ألا تقل عن 8 أحرف، وتحتوي على حروف وأرقام.',
            'password.letters' => 'كلمة المرور يجب أن تحتوي على حروف.',
            'password.numbers' => 'كلمة المرور يجب أن تحتوي على أرقام.',
        ];
    }

    /**
     * Accounts created on the website log in with their email and have no username.
     * When the desktop sends that email back for such an account, it is kept as it is.
     */
    protected function prepareForValidation(): void
    {
        if (! is_string($this->input('username'))) {
            return;
        }

        $username = strtolower(trim($this->input('username')));

        $linkedUser = User::query()
            ->where('desktop_driver_id', (int) $this->route('driverId'))
            ->first();

        if ($linkedUser !== null && $linkedUser->username === null && $linkedUser->email !== null
            && strtolower($linkedUser->email) === $username) {
            $this->merge(['username' => null]);

            return;
        }

        $this->merge(['username' => $username]);
    }
}
