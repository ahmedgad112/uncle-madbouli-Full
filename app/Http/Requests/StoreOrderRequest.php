<?php

namespace App\Http\Requests;

use App\Enums\FulfillmentType;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('fulfillment_type')) {
            $this->merge([
                'fulfillment_type' => FulfillmentType::Delivery->value,
            ]);
        }

        if ($this->input('fulfillment_type') === FulfillmentType::Pickup->value) {
            $this->merge([
                'delivery_fee' => 0,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'fulfillment_type' => ['required', Rule::enum(FulfillmentType::class)],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => $this->input('fulfillment_type') === FulfillmentType::Pickup->value),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'delivery_fee' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'order_notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('is_available', true)],
            'items.*.quantity_or_weight' => ['required', 'numeric', 'min:0.01'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Add at least one product to the order.',
            'items.min' => 'Add at least one product to the order.',
            'branch_id.required' => 'اختر الفرع عند الاستلام من الفرع.',
        ];
    }

    /**
     * @return list<array{product: Product, quantity: float, unit_price: float, total_price: float}>
     */
    public function validatedItems(): array
    {
        $productIds = collect($this->validated('items'))->pluck('product_id')->unique()->all();

        $products = Product::query()
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $items = collect($this->validated('items'))
            ->map(function (array $item) use ($products): array {
                $product = $products->get($item['product_id']);
                $quantity = (float) $item['quantity_or_weight'];
                $unitPrice = (float) $product->price;
                $totalPrice = round($quantity * $unitPrice, 2);

                return [
                    'product' => $product,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_price' => $totalPrice,
                ];
            })
            ->all();

        app(StockService::class)->validateAvailability($items);

        return $items;
    }
}
