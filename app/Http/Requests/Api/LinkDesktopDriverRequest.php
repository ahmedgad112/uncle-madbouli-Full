<?php

namespace App\Http\Requests\Api;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LinkDesktopDriverRequest extends FormRequest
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
            'driver_id' => [
                'required',
                'integer',
                'min:1',
                Rule::unique(User::class, 'desktop_driver_id')->ignore((int) $this->route('userId')),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'driver_id.unique' => 'الطيار ده متربط بحساب موقع تاني.',
        ];
    }
}
