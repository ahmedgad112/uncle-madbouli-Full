<?php

use App\Enums\UnitType;
use App\Models\Offer;
use App\Models\Product;

test('storefront landing page is separate from menu and offers', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Storefront/Home'));

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Storefront/Menu'));

    $this->get(route('storefront.offers'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Storefront/Offers'));
});

test('storefront menu accepts search query filter', function () {
    Product::factory()->create(['name' => 'كنافة', 'is_available' => true]);

    $this->get(route('storefront.menu', ['q' => 'كنافة']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->where('filters.q', 'كنافة'));
});

test('storefront offers page hides inactive offers', function () {
    $products = Product::factory()->count(2)->create([
        'is_available' => true,
        'unit_type' => UnitType::Piece,
        'stock_quantity' => 10,
    ]);

    $active = Offer::factory()->create(['title' => 'عرض نشط', 'is_active' => true]);
    $active->syncProducts([
        ['product_id' => $products[0]->id, 'quantity' => 1],
        ['product_id' => $products[1]->id, 'quantity' => 1],
    ]);

    $inactive = Offer::factory()->inactive()->create(['title' => 'عرض متوقف']);
    $inactive->syncProducts([
        ['product_id' => $products[0]->id, 'quantity' => 1],
        ['product_id' => $products[1]->id, 'quantity' => 1],
    ]);

    $this->get(route('storefront.offers'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Offers')
            ->has('offers', 1)
            ->where('offers.0.title', 'عرض نشط'));
});
