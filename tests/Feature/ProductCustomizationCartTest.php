<?php

use App\Models\Addon;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopSetting;

test('product detail exposes selectable sizes and addons', function () {
    $category = Category::factory()->create(['name' => 'فطائر اللحوم']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'سجق',
        'price' => 175,
        'sizes' => [
            ['id' => 'roll', 'label' => 'رول', 'price' => 175],
            ['id' => 'medium', 'label' => 'وسط', 'price' => 240],
            ['id' => 'large', 'label' => 'كبير', 'price' => 380],
        ],
        'is_available' => true,
    ]);

    $addon = Addon::query()->create([
        'name' => 'جبنة موتزاريلا إضافية',
        'price' => 30,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->get(route('storefront.products.show', $product))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/ProductDetail')
            ->where('product.sizes.0.id', 'roll')
            ->where('product.sizes.2.price', 380)
            ->where('product.allows_addons', true)
            ->where('product.addons.0.id', $addon->id)
            ->where('product.addons.0.price', 30)
            ->where('storefrontAddons.0.id', $addon->id));
});

test('menu products include sizes for quick order popup', function () {
    $category = Category::factory()->create(['name' => 'فطائر اللحوم']);
    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'سجق',
        'price' => 175,
        'sizes' => [
            ['id' => 'roll', 'label' => 'رول', 'price' => 175],
            ['id' => 'medium', 'label' => 'وسط', 'price' => 240],
            ['id' => 'large', 'label' => 'كبير', 'price' => 380],
        ],
        'is_available' => true,
    ]);

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->where('products.0.sizes.0.id', 'roll')
            ->where('products.0.allows_addons', true)
            ->has('storefrontAddons'));
});

test('customer can add sized product with addons and checkout at computed price', function () {
    ShopSetting::current()->update(['delivery_fee' => 0]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'phone' => '01055556666',
        'password' => 'password',
        'address' => 'القاهرة، مصر',
        'governorate_id' => $governorate->id,
    ]);

    $category = Category::factory()->create(['name' => 'فطائر اللحوم']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 175,
        'sizes' => [
            ['id' => 'roll', 'label' => 'رول', 'price' => 175],
            ['id' => 'medium', 'label' => 'وسط', 'price' => 240],
            ['id' => 'large', 'label' => 'كبير', 'price' => 380],
        ],
        'is_available' => true,
        'stock_quantity' => 20,
    ]);

    $addon = Addon::query()->create([
        'name' => 'سجق بلدي إضافي',
        'price' => 40,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
            'size_id' => 'large',
            'addon_ids' => [$addon->id],
            'notes' => 'زيادة صوص',
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Cart')
            ->has('cart.items', 1)
            ->where('cart.items.0.size_label', 'كبير')
            ->where('cart.items.0.unit_price', 420)
            ->where('cart.items.0.total_price', 840)
            ->where('cart.items.0.notes', 'زيادة صوص')
            ->where('cart.subtotal', 840));

    $this->actingAs($customer, 'customer')
        ->post(route('checkout.store'), [
            'fulfillment_type' => 'delivery',
            'payment_method' => 'cash_on_delivery',
            'order_notes' => null,
        ])
        ->assertRedirect(route('customer.orders.index'));

    $order = Order::query()->latest('id')->first();

    expect($order)->not->toBeNull()
        ->and((float) $order->subtotal)->toBe(840.0)
        ->and($order->items)->toHaveCount(1)
        ->and($order->items->first()->size_id)->toBe('large')
        ->and($order->items->first()->size_label)->toBe('كبير')
        ->and($order->items->first()->notes)->toBe('زيادة صوص')
        ->and((float) $order->items->first()->unit_price)->toBe(420.0)
        ->and($order->items->first()->addons)->toHaveCount(1);
});

test('different sizes create separate cart lines', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $category = Category::factory()->create(['name' => 'بيتزا']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 150,
        'sizes' => [
            ['id' => 'medium', 'label' => 'وسط', 'price' => 150],
            ['id' => 'large', 'label' => 'كبير', 'price' => 250],
        ],
        'is_available' => true,
        'stock_quantity' => 20,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'size_id' => 'medium',
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'size_id' => 'large',
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Cart')
            ->has('cart.items', 2)
            ->where('cart.subtotal', 400));
});

test('drinks category cannot receive addons', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $category = Category::factory()->create(['name' => 'المشروبات']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'price' => 25,
        'is_available' => true,
    ]);

    $addon = Addon::query()->create([
        'name' => 'جبنة موتزاريلا إضافية',
        'price' => 30,
        'sort_order' => 1,
        'is_active' => true,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
            'addon_ids' => [$addon->id],
        ])
        ->assertSessionHasErrors('addon_ids');
});
