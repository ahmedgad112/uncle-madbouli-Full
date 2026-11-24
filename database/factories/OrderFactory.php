<?php

namespace Database\Factories;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $subtotal = fake()->randomFloat(2, 100, 1000);
        $deliveryFee = fake()->randomFloat(2, 0, 50);

        return [
            'order_number' => Order::generateOrderNumber(),
            'customer_id' => Customer::factory(),
            'created_by_id' => User::factory()->callCenter(),
            'branch_id' => Branch::factory(),
            'fulfillment_type' => FulfillmentType::Delivery,
            'status' => OrderStatus::Assigned,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'total_amount' => $subtotal + $deliveryFee,
            'order_notes' => fake()->optional()->sentence(),
        ];
    }

    public function pending(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Pending,
            'branch_id' => null,
        ]);
    }

    public function preparing(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Preparing,
        ]);
    }

    public function delivered(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Delivered,
        ]);
    }

    public function withDiscount(DiscountCode $code): static
    {
        return $this->state(function (array $attributes) use ($code): array {
            $subtotal = (float) $attributes['subtotal'];
            $discountAmount = $code->calculateDiscount($subtotal);
            $deliveryFee = (float) $attributes['delivery_fee'];

            return [
                'discount_code_id' => $code->id,
                'discount_code' => $code->code,
                'discount_amount' => $discountAmount,
                'total_amount' => round(max(0, $subtotal - $discountAmount + $deliveryFee), 2),
            ];
        });
    }
}
