<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateGovernorateFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('orders.update') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'governorates' => ['required', 'array', 'min:1'],
            'governorates.*.id' => ['required', 'integer', 'distinct', 'exists:governorates,id'],
            'governorates.*.delivery_fee' => ['required', 'numeric', 'min:0', 'max:9999.99'],
            'governorates.*.is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $governorates = $this->input('governorates');

        if (! is_array($governorates)) {
            return;
        }

        $this->merge([
            'governorates' => array_map(function (mixed $row): mixed {
                if (! is_array($row)) {
                    return $row;
                }

                $row['is_active'] = filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOLEAN);

                return $row;
            }, $governorates),
        ]);
    }
}
