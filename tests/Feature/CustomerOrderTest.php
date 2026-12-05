<?php

use App\Enums\OrderStatus;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('customer can view their own order details', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $order = Order::factory()->pending()->for($customer)->create();
    $product = Product::factory()->create(['price' => 100]);
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => 100,
        'total_price' => 200,
    ]);

    $this->actingAs($customer, 'customer')
        ->get(route('customer.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/OrderShow')
            ->where('order.id', $order->id)
            ->where('order.can_cancel', true)
            ->where('order.delivery_user', null)
            ->has('order.timeline', 5));
});

test('customer order details include assigned delivery name and phone', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $driver = User::factory()->delivery()->create([
        'name' => 'أحمد الدليفري',
        'phone' => '01098765432',
    ]);
    $order = Order::factory()->preparing()->for($customer)->create([
        'delivery_user_id' => $driver->id,
    ]);

    $this->actingAs($customer, 'customer')
        ->get(route('customer.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/OrderShow')
            ->where('order.delivery_user.name', 'أحمد الدليفري')
            ->where('order.delivery_user.phone', '01098765432'));
});

test('customer cannot view another customers order', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $otherCustomer = Customer::factory()->create();
    $order = Order::factory()->pending()->for($otherCustomer)->create();

    $this->actingAs($customer, 'customer')
        ->get(route('customer.orders.show', $order))
        ->assertForbidden();
});

test('customer can delete pending order and stock is restored', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create([
        'price' => 150,
        'stock_quantity' => 10,
    ]);
    $order = Order::factory()->pending()->for($customer)->create([
        'subtotal' => 300,
        'delivery_fee' => 0,
        'total_amount' => 300,
    ]);
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => 150,
        'total_price' => 300,
    ]);

    $this->actingAs($customer, 'customer')
        ->from(route('customer.orders.show', $order))
        ->delete(route('customer.orders.destroy', $order))
        ->assertRedirect(route('customer.orders.index'));

    expect(Order::query()->find($order->id))->toBeNull()
        ->and((float) $product->fresh()->stock_quantity)->toBe(12.0);
});

test('customer can view their orders list', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $order = Order::factory()->pending()->for($customer)->create();

    $this->actingAs($customer, 'customer')
        ->get(route('customer.orders.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Orders')
            ->has('orders', 1)
            ->where('orders.0.id', $order->id));
});

test('customer cannot delete order that is no longer pending', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $order = Order::factory()->preparing()->for($customer)->create();

    $this->actingAs($customer, 'customer')
        ->from(route('customer.orders.show', $order))
        ->delete(route('customer.orders.destroy', $order))
        ->assertRedirect(route('customer.orders.show', $order));

    expect($order->fresh())->not->toBeNull()
        ->and($order->fresh()->status)->toBe(OrderStatus::Preparing);
});
