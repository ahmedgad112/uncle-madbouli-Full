<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOrderRequest extends FormRequest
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
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('branch_id') === '') {
            $this->merge(['branch_id' => null]);
        }

        $status = OrderStatus::from($this->input('status'));

        if ($status === OrderStatus::Assigned && ! $this->filled('branch_id')) {
            $this->merge([
                'branch_id' => $this->route('order')?->branch_id,
            ]);
        }
    }
}
