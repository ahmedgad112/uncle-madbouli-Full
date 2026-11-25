<?php

use App\Models\Product;

test('json cart add returns updated cart without redirect', function () {
    $product = Product::factory()->create([
        'is_available' => true,
        'stock_quantity' => 10,
        'price' => 25,
    ]);

    $this->postJson(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])
        ->assertSuccessful()
        ->assertJsonPath('cart.count', 1)
        ->assertJsonPath('cart.items.0.product_id', $product->id)
        ->assertJsonPath('message', 'تمت إضافة المنتج إلى السلة.');
});
