<?php

namespace App\Http\Requests\Customer;

use App\Models\Customer;
use App\Rules\AreaBelongsToGovernorate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class RegisterRequest extends FormRequest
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
            'phone' => ['required', 'string', 'max:20', Rule::encryptedUnique(Customer::class, Customer::PHONE_INDEX)],
            'email' => ['nullable', 'email', 'max:255', Rule::encryptedUnique(Customer::class, Customer::EMAIL_INDEX)],
            'address' => ['required', 'string', 'max:500'],
            'governorate_id' => ['required', 'integer', Rule::exists('governorates', 'id')->where('is_active', true)],
            'area_id' => ['nullable', 'integer', new AreaBelongsToGovernorate(requiredWhenGovernorateHasAreas: true)],
            'password' => ['required', 'string', Password::defaults(), 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'password.uncompromised' => 'كلمة المرور دي اتسرّبت قبل كده على الإنترنت ومش آمنة. اختار كلمة مرور مختلفة وما تكونش مستخدمة في مكان تاني.',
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
        if ($this->email === '' || $this->email === null) {
            $this->merge(['email' => null]);
        }

        if ($this->area_id === '' || $this->area_id === '0') {
            $this->merge(['area_id' => null]);
        }
    }
}
