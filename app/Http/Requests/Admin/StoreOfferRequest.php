<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfferRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['sometimes', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'products' => ['required', 'array', 'min:2'],
            'products.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')],
            'products.*.quantity' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'products.required' => 'يجب اختيار منتجين على الأقل للعرض.',
            'products.min' => 'يجب اختيار منتجين على الأقل للعرض.',
            'products.*.quantity.required' => 'يجب تحديد الكمية أو الوزن لكل منتج.',
            'products.*.quantity.min' => 'الكمية أو الوزن يجب أن يكون أكبر من صفر.',
            'image.image' => 'الملف لازم يكون صورة.',
            'image.max' => 'حجم الصورة لازم يكون أقل من 2 ميجابايت.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_active' => $this->boolean('is_active'),
            'remove_image' => $this->boolean('remove_image'),
            'description' => $this->filled('description') ? $this->input('description') : null,
            'starts_at' => $this->filled('starts_at') ? $this->input('starts_at') : null,
            'ends_at' => $this->filled('ends_at') ? $this->input('ends_at') : null,
        ]);
    }
}
