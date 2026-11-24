<?php

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProductReview>
 */
class ProductReviewFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'product_id' => Product::factory(),
            'order_id' => Order::factory()->state([
                'status' => OrderStatus::Delivered,
            ]),
            'rating' => fake()->numberBetween(1, 5),
            'comment' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (ProductReview $review): void {
            if ($review->order_id) {
                $orderCustomerId = Order::query()->whereKey($review->order_id)->value('customer_id');

                if ($orderCustomerId) {
                    $review->customer_id = $orderCustomerId;
                }
            }
        });
    }
}
