<?php

use App\Models\Customer;
use App\Models\Product;

test('guest checkout login returns the customer to checkout with the cart intact', function () {
    $product = Product::factory()->create([
        'is_available' => true,
        'stock_quantity' => 10,
    ]);

    $customer = Customer::factory()->create([
        'phone' => '01099887766',
        'password' => 'password123',
    ]);

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ])->assertRedirect();

    $this->get(route('checkout.show'))
        ->assertRedirect(route('customer.login'));

    $this->post(route('customer.login.store'), [
        'phone' => '01099887766',
        'password' => 'password123',
    ])->assertRedirect(route('checkout.show'));

    $this->assertAuthenticatedAs($customer, 'customer');

    $this->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Checkout')
            ->has('cart.items', 1)
            ->where('cart.items.0.product_id', $product->id)
            ->where('cart.items.0.quantity', 2));
});

test('customer login redirect query returns to the cart page', function () {
    $customer = Customer::factory()->create([
        'phone' => '01011223344',
        'password' => 'password123',
    ]);

    $this->get(route('customer.login', ['redirect' => '/cart']))
        ->assertSuccessful();

    $this->post(route('customer.login.store'), [
        'phone' => '01011223344',
        'password' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticatedAs($customer, 'customer');
});

test('customer login ignores unsafe redirect targets', function () {
    $customer = Customer::factory()->create([
        'phone' => '01055667788',
        'password' => 'password123',
    ]);

    $this->get(route('customer.login', ['redirect' => 'https://evil.example/phish']))
        ->assertSuccessful();

    $this->post(route('customer.login.store'), [
        'phone' => '01055667788',
        'password' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticatedAs($customer, 'customer');
});
