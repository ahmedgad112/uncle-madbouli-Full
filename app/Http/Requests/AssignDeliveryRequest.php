<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignDeliveryRequest extends FormRequest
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
            'delivery_user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn(
                    'id',
                    User::query()->deliveryStaff()->select('id'),
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_user_id.exists' => 'الدليفري المحدد غير صالح.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('delivery_user_id') === '') {
            $this->merge(['delivery_user_id' => null]);
        }
    }
}
