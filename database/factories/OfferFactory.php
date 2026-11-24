<?php

namespace Database\Factories;

use App\Models\Offer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Offer>
 */
class OfferFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->randomElement(['باقة العيد', 'عرض الجمعة', 'باقة الضيافة', 'عرض اليوم']),
            'description' => fake()->optional()->sentence(),
            'price' => fake()->randomFloat(2, 50, 400),
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn (array $attributes): array => [
            'ends_at' => now()->subDay(),
        ]);
    }

    public function withProducts(int $count = 2): static
    {
        return $this->afterCreating(function (Offer $offer) use ($count): void {
            $products = Product::factory()->count($count)->create(['is_available' => true]);

            $offer->syncProducts(
                $products->map(fn (Product $product): array => [
                    'product_id' => $product->id,
                    'quantity' => 1,
                ])->all(),
            );
        });
    }
}
