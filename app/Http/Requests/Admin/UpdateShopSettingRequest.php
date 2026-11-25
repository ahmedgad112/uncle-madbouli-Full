<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShopSettingRequest extends FormRequest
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
            'delivery_fee' => ['sometimes', 'required', 'numeric', 'min:0', 'max:9999.99'],
            'announcement_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'announcement_link_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hotline_phone' => ['sometimes', 'nullable', 'string', 'max:100'],
            'opening_hours' => ['sometimes', 'nullable', 'string', 'max:255'],
            'contact_email' => ['sometimes', 'nullable', 'string', 'max:255'],
            'header_subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_badge_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_title_1' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_title_2' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_description' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'hero_search_placeholder' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_cta_menu_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_cta_offers_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_cta_register_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'hero_image' => ['sometimes', 'nullable', 'image', 'max:5120'],
            'remove_hero_image' => ['sometimes', 'boolean'],
            'hero_stats' => ['sometimes', 'array', 'size:4'],
            'hero_stats.*.value' => ['required', 'string', 'max:50'],
            'hero_stats.*.label' => ['required', 'string', 'max:255'],
            'features' => ['sometimes', 'array', 'size:4'],
            'features.*.title' => ['required', 'string', 'max:255'],
            'features.*.desc' => ['required', 'string', 'max:255'],
            'testimonials_eyebrow' => ['sometimes', 'nullable', 'string', 'max:255'],
            'testimonials_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'testimonials' => ['sometimes', 'array', 'min:1', 'max:6'],
            'testimonials.*.name' => ['required', 'string', 'max:255'],
            'testimonials.*.role' => ['required', 'string', 'max:255'],
            'testimonials.*.text' => ['required', 'string', 'max:1000'],
            'testimonials.*.rating' => ['required', 'integer', 'min:1', 'max:5'],
            'storefront_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'storefront_subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'footer_about_text' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'footer_brand_subtitle' => ['sometimes', 'nullable', 'string', 'max:255'],
            'footer_branches_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'footer_contact_title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'copyright_text' => ['sometimes', 'nullable', 'string', 'max:255'],
            'is_service_paused' => ['sometimes', 'boolean'],
            'auto_close_outside_hours' => ['sometimes', 'boolean'],
            'closed_message' => ['sometimes', 'nullable', 'string', 'max:500'],
            'opens_at' => [
                Rule::when($this->boolean('auto_close_outside_hours'), ['required'], ['sometimes', 'nullable']),
                'date_format:H:i',
            ],
            'closes_at' => [
                Rule::when($this->boolean('auto_close_outside_hours'), ['required'], ['sometimes', 'nullable']),
                'date_format:H:i',
            ],
            'payment_methods' => ['sometimes', 'array', 'min:1', 'max:12'],
            'payment_methods.*.key' => ['nullable', 'string', 'max:50'],
            'payment_methods.*.label' => ['required', 'string', 'max:100'],
            'payment_methods.*.account_number' => ['nullable', 'string', 'max:100'],
            'payment_methods.*.is_enabled' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('remove_hero_image')) {
            $this->merge([
                'remove_hero_image' => filter_var($this->input('remove_hero_image'), FILTER_VALIDATE_BOOLEAN),
            ]);
        }

        foreach (['is_service_paused', 'auto_close_outside_hours'] as $field) {
            if ($this->has($field)) {
                $this->merge([
                    $field => filter_var($this->input($field), FILTER_VALIDATE_BOOLEAN),
                ]);
            }
        }

        if ($this->has('payment_methods') && is_array($this->input('payment_methods'))) {
            $methods = [];

            foreach ($this->input('payment_methods') as $method) {
                if (! is_array($method)) {
                    continue;
                }

                $methods[] = [
                    ...$method,
                    'is_enabled' => filter_var($method['is_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
                ];
            }

            $this->merge(['payment_methods' => $methods]);
        }

        foreach (['opens_at', 'closes_at'] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value) === 1) {
                $this->merge([$field => substr($value, 0, 5)]);
            }
        }
    }
}
