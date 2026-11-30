<?php

namespace App\Http\Requests\Admin;

use App\Models\Customer;
use App\Rules\AreaBelongsToGovernorate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCustomerRequest extends FormRequest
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
        /** @var Customer $customer */
        $customer = $this->route('customer');

        return [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::encryptedUnique(Customer::class, Customer::PHONE_INDEX)->ignore($customer),
            ],
            'secondary_phone' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:1000'],
            'governorate_id' => ['nullable', 'integer', 'exists:governorates,id'],
            'area_id' => ['nullable', 'integer', new AreaBelongsToGovernorate],
            'notes' => ['nullable', 'string', 'max:2000'],
            'email' => ['nullable', 'email', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'governorate_id' => 'المحافظة',
            'area_id' => 'المنطقة',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->governorate_id === '' || $this->governorate_id === '0') {
            $this->merge(['governorate_id' => null]);
        }

        if ($this->area_id === '' || $this->area_id === '0') {
            $this->merge(['area_id' => null]);
        }
    }
}
