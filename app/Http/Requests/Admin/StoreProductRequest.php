<?php

namespace App\Http\Requests\Admin;

use App\Enums\UnitType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProductRequest extends FormRequest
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
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'unit_type' => ['required', Rule::enum(UnitType::class)],
            'sizes' => ['nullable', 'array', 'max:10'],
            'sizes.*.id' => ['required', 'string', 'max:50', 'distinct'],
            'sizes.*.label' => ['required', 'string', 'max:100'],
            'sizes.*.price' => ['required', 'numeric', 'min:0.01', 'max:999999.99'],
            'images' => ['nullable', 'array', 'max:10'],
            'images.*' => ['image', 'max:2048'],
            'is_available' => ['required', 'boolean'],
            'stock_quantity' => ['sometimes', 'numeric', 'min:0', 'max:999999.99'],
            'low_stock_threshold' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:9999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'is_available' => $this->boolean('is_available'),
            'stock_quantity' => $this->input('stock_quantity', 999999.99),
            'low_stock_threshold' => $this->input('low_stock_threshold', 10),
        ]);
    }
}
