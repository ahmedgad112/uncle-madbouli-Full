<?php

namespace App\Http\Requests\Storefront;

use App\Enums\FulfillmentType;
use App\Services\CheckoutPreferenceService;
use App\Services\ShopSettingService;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('customer') !== null;
    }

    protected function prepareForValidation(): void
    {
        app(CheckoutPreferenceService::class)->persistFromRequest($this);
    }

    protected function failedValidation(Validator $validator): void
    {
        throw (new ValidationException($validator))
            ->redirectTo(route('checkout.show'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $enabledKeys = array_column(
            app(ShopSettingService::class)->enabledPaymentMethods(),
            'key',
        );

        return [
            'fulfillment_type' => ['required', Rule::enum(FulfillmentType::class)],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => $this->input('fulfillment_type') === FulfillmentType::Pickup->value),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'payment_method' => ['required', 'string', Rule::in($enabledKeys)],
            'order_notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'branch_id.required' => 'يرجى اختيار الفرع للاستلام.',
            'branch_id.exists' => 'الفرع المحدد غير متاح.',
            'payment_method.required' => 'يرجى اختيار طريقة الدفع.',
            'payment_method.in' => 'طريقة الدفع المحددة غير متاحة.',
        ];
    }
}
