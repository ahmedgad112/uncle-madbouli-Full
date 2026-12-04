<?php

namespace Database\Factories;

use App\Models\DeliveryCompletion;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DeliveryCompletion>
 */
class DeliveryCompletionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->delivery(),
            'driver_name' => fake()->name(),
            'order_kind' => DeliveryCompletion::KIND_WEB,
            'order_ref' => 'ORD-'.fake()->unique()->numerify('########'),
            'customer_name' => fake()->name(),
            'payment_method_label' => 'كاش',
            'order_total' => 140,
            'delivery_fee' => 20,
            'delivered_at' => now(),
        ];
    }
}
