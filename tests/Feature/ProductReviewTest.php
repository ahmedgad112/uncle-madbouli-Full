<?php

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;

test('customer can review a product after order is delivered', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create();
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    $this->actingAs($customer, 'customer')
        ->from(route('customer.orders.show', $order))
        ->post(route('customer.orders.reviews.store', $order), [
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'طعم رائع جداً',
        ])
        ->assertRedirect(route('customer.orders.show', $order));

    $this->assertDatabaseHas('product_reviews', [
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => 'طعم رائع جداً',
    ]);
});

test('customer cannot review before order is delivered', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create();
    $order = Order::factory()->preparing()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('customer.orders.reviews.store', $order), [
            'product_id' => $product->id,
            'rating' => 4,
            'comment' => 'تجربة',
        ])
        ->assertForbidden();

    expect(ProductReview::query()->count())->toBe(0);
});

test('customer cannot review a product not in the order', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $orderedProduct = Product::factory()->create();
    $otherProduct = Product::factory()->create();
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $orderedProduct->id,
        'quantity_or_weight' => '1',
        'unit_price' => $orderedProduct->price,
        'total_price' => $orderedProduct->price,
    ]);

    $this->actingAs($customer, 'customer')
        ->from(route('customer.orders.show', $order))
        ->post(route('customer.orders.reviews.store', $order), [
            'product_id' => $otherProduct->id,
            'rating' => 3,
        ])
        ->assertRedirect(route('customer.orders.show', $order))
        ->assertSessionHasErrors('product_id');

    expect(ProductReview::query()->count())->toBe(0);
});

test('customer cannot review the same product twice for the same order', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create();
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 4,
    ]);

    $this->actingAs($customer, 'customer')
        ->from(route('customer.orders.show', $order))
        ->post(route('customer.orders.reviews.store', $order), [
            'product_id' => $product->id,
            'rating' => 5,
        ])
        ->assertRedirect(route('customer.orders.show', $order))
        ->assertSessionHasErrors('product_id');

    expect(ProductReview::query()->count())->toBe(1);
});

test('delivered order page exposes review state for items', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create();
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    $this->actingAs($customer, 'customer')
        ->get(route('customer.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/OrderShow')
            ->where('order.can_review', true)
            ->where('order.status', OrderStatus::Delivered->value)
            ->where('order.items.0.product_id', $product->id)
            ->where('order.items.0.can_review', true)
            ->where('order.items.0.review', null));
});

test('product detail page shows average rating and reviews', function () {
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['is_available' => true]);
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 4,
        'comment' => 'حلو جداً',
    ]);

    $this->get(route('storefront.products.show', $product))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/ProductDetail')
            ->where('product.average_rating', 4)
            ->where('product.reviews_count', 1)
            ->has('reviews', 1)
            ->where('reviews.0.comment', 'حلو جداً')
            ->where('reviews.0.rating', 4));
});

test('home page testimonials come from customer product reviews', function () {
    $customer = Customer::factory()->create(['name' => 'ليلى حسن']);
    $product = Product::factory()->create(['name' => 'بسبوسة']);
    $order = Order::factory()->delivered()->for($customer)->create();

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => 'السمن البلدي ظاهر في الطعم',
    ]);

    $lowRatedProduct = Product::factory()->create(['name' => 'غريبة']);
    $lowRatedOrder = Order::factory()->delivered()->for($customer)->create();

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $lowRatedProduct->id,
        'order_id' => $lowRatedOrder->id,
        'rating' => 2,
        'comment' => 'مش حلو',
    ]);

    $emptyCommentProduct = Product::factory()->create(['name' => 'كعك']);
    $emptyCommentOrder = Order::factory()->delivered()->for($customer)->create();

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $emptyCommentProduct->id,
        'order_id' => $emptyCommentOrder->id,
        'rating' => 5,
        'comment' => null,
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->has('testimonials', 1)
            ->where('testimonials.0.name', 'ليلى حسن')
            ->where('testimonials.0.text', 'السمن البلدي ظاهر في الطعم')
            ->where('testimonials.0.role', 'تقييم بسبوسة')
            ->where('testimonials.0.rating', 5));
});

test('home page testimonials are empty when no qualifying reviews exist', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->has('testimonials', 0));
});

test('menu page includes product rating summary', function () {
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['is_available' => true]);
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 5,
    ]);

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->has('products', 1)
            ->where('products.0.average_rating', 5)
            ->where('products.0.reviews_count', 1));
});
