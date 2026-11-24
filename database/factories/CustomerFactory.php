<?php

namespace Database\Factories;

use App\Models\Customer;
use App\Models\Governorate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'phone' => fake()->unique()->numerify('01#########'),
            'secondary_phone' => fake()->optional()->numerify('01#########'),
            'address' => fake()->address(),
            'governorate_id' => Governorate::factory(),
            'notes' => fake()->optional()->sentence(),
            'email' => fake()->optional()->safeEmail(),
            'password' => 'password',
        ];
    }
}
