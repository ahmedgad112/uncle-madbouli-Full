<?php

namespace App\Http\Requests\Storefront;

use App\Enums\FulfillmentType;
use App\Models\Order;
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
            'payment_sender_number' => [
                Rule::requiredIf(fn (): bool => Order::paymentMethodRequiresTransferProof($this->string('payment_method')->toString())),
                'nullable',
                'string',
                'max:50',
            ],
            'payment_reference' => ['nullable', 'string', 'max:100'],
            'payment_proof' => [
                Rule::requiredIf(fn (): bool => Order::paymentMethodRequiresTransferProof($this->string('payment_method')->toString())),
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
            'card_number' => [
                Rule::requiredIf(fn (): bool => Order::paymentMethodRequiresCardDetails($this->string('payment_method')->toString())),
                'nullable',
                'string',
                'regex:/^[0-9\s-]{12,23}$/',
            ],
            'card_expiry' => [
                Rule::requiredIf(fn (): bool => Order::paymentMethodRequiresCardDetails($this->string('payment_method')->toString())),
                'nullable',
                'string',
                'regex:/^(0[1-9]|1[0-2])\s*\/\s*\d{2}$/',
            ],
            'card_cvv' => [
                Rule::requiredIf(fn (): bool => Order::paymentMethodRequiresCardDetails($this->string('payment_method')->toString())),
                'nullable',
                'string',
                'regex:/^\d{3,4}$/',
            ],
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
            'payment_sender_number.required' => 'يرجى إدخال الرقم الذي حوّلت منه.',
            'payment_proof.required' => 'يرجى رفع صورة إثبات التحويل.',
            'payment_proof.image' => 'صورة التحويل يجب أن تكون ملف صورة.',
            'payment_proof.mimes' => 'صورة التحويل يجب أن تكون بصيغة jpg أو png أو webp.',
            'payment_proof.max' => 'حجم صورة التحويل يجب ألا يتجاوز 5 ميجابايت.',
            'card_number.required' => 'يرجى إدخال رقم البطاقة.',
            'card_number.regex' => 'رقم البطاقة غير صحيح.',
            'card_expiry.required' => 'يرجى إدخال تاريخ انتهاء البطاقة.',
            'card_expiry.regex' => 'تاريخ الانتهاء يجب أن يكون بالصيغة MM/YY.',
            'card_cvv.required' => 'يرجى إدخال رمز CVV.',
            'card_cvv.regex' => 'رمز CVV غير صحيح.',
        ];
    }
}
