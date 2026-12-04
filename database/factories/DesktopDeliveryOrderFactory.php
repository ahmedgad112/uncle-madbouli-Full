<?php

namespace Database\Factories;

use App\Models\DesktopDeliveryOrder;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DesktopDeliveryOrder>
 */
class DesktopDeliveryOrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $posOrderId = fake()->unique()->numberBetween(1, 100000);

        return [
            'order_ref' => 'pos-'.$posOrderId,
            'pos_order_id' => $posOrderId,
            'delivery_user_id' => null,
            'status' => 'pending',
            'order_type' => 'delivery',
            'customer_name' => fake()->name(),
            'customer_phone' => '010'.fake()->numerify('########'),
            'delivery_address' => fake()->address(),
            'order_notes' => null,
            'subtotal' => 120,
            'discount_amount' => 0,
            'delivery_fee' => 20,
            'total_amount' => 140,
            'cash_to_collect' => 140,
            'payment_method' => 'cash',
            'items' => [
                ['name' => 'وجبة تجربة', 'quantity' => 1, 'unit_price' => 120, 'subtotal' => 120, 'notes' => null],
            ],
            'ordered_at' => now(),
        ];
    }
}
