<?php

namespace App\Http\Requests\Customer;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProductReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');

        if (! $order instanceof Order) {
            return false;
        }

        return $order->customer_id === $this->user('customer')?->id
            && $order->status === OrderStatus::Delivered;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'يرجى اختيار التقييم.',
            'rating.min' => 'التقييم يجب أن يكون من 1 إلى 5.',
            'rating.max' => 'التقييم يجب أن يكون من 1 إلى 5.',
            'comment.max' => 'التعليق طويل جداً.',
        ];
    }

    /**
     * @return list<\Closure>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                /** @var Order $order */
                $order = $this->route('order');
                $productId = (int) $this->input('product_id');

                $productInOrder = $order->items()
                    ->where('product_id', $productId)
                    ->exists();

                if (! $productInOrder) {
                    $validator->errors()->add('product_id', 'هذا المنتج غير موجود في الطلب.');

                    return;
                }

                $alreadyReviewed = ProductReview::query()
                    ->where('order_id', $order->id)
                    ->where('product_id', $productId)
                    ->exists();

                if ($alreadyReviewed) {
                    $validator->errors()->add('product_id', 'لقد قيّمت هذا المنتج مسبقاً لهذا الطلب.');
                }
            },
        ];
    }
}
