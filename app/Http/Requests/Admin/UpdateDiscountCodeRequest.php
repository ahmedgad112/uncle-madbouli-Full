<?php

namespace App\Http\Requests\Admin;

use App\Models\DiscountCode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDiscountCodeRequest extends FormRequest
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
        /** @var DiscountCode $discountCode */
        $discountCode = $this->route('discountCode');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('discount_codes', 'code')->ignore($discountCode->id),
            ],
            'discount_percentage' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'is_active' => ['required', 'boolean'],
            'max_uses' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => DiscountCode::normalizeCode((string) $this->input('code', '')),
            'is_active' => $this->boolean('is_active'),
            'max_uses' => $this->filled('max_uses') ? (int) $this->input('max_uses') : null,
        ]);
    }
}
