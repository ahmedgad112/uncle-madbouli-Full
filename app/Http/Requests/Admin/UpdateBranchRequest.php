<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateBranchRequest extends FormRequest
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
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'map_url' => ['nullable', 'string', 'max:2048', 'url:http,https'],
            'governorate_id' => ['required', 'integer', 'exists:governorates,id'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'اسم الفرع',
            'phone' => 'رقم الهاتف',
            'address' => 'العنوان',
            'map_url' => 'لينك الموقع',
            'governorate_id' => 'المحافظة',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'governorate_id' => $this->governorate_id === '' || $this->governorate_id === '0'
                ? null
                : $this->governorate_id,
            'map_url' => $this->map_url === '' ? null : $this->map_url,
        ]);
    }
}
