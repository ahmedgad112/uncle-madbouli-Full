<?php

use App\Models\Customer;
use App\Models\Order;

beforeEach(function (): void {
    config(['services.desktop.token' => 'test-desktop-token']);
});

it('rejects requests without a desktop token', function (): void {
    $this->getJson('/api/desktop/feed')->assertUnauthorized();
});

it('rejects requests with an invalid desktop token', function (): void {
    $this->withToken('wrong-token')
        ->getJson('/api/desktop/feed')
        ->assertUnauthorized();
});

it('returns new website orders and customers for the desktop app', function (): void {
    $olderCustomer = Customer::factory()->create(['name' => 'قديم']);
    $newerCustomer = Customer::factory()->create(['name' => 'جديد']);

    $olderOrder = Order::factory()->pending()->create([
        'customer_id' => $olderCustomer->id,
        'created_by_id' => null,
    ]);
    $newerOrder = Order::factory()->pending()->create([
        'customer_id' => $newerCustomer->id,
        'created_by_id' => null,
    ]);

    $response = $this->withToken('test-desktop-token')
        ->getJson('/api/desktop/feed?'.http_build_query([
            'after_order_id' => $olderOrder->id,
            'after_customer_id' => $olderCustomer->id,
        ]))
        ->assertOk()
        ->assertJsonPath('cursors.order_id', $newerOrder->id)
        ->assertJsonPath('cursors.customer_id', $newerCustomer->id);

    $response->assertJsonCount(1, 'orders')
        ->assertJsonCount(1, 'customers')
        ->assertJsonPath('orders.0.id', $newerOrder->id)
        ->assertJsonPath('orders.0.order_number', $newerOrder->order_number)
        ->assertJsonPath('customers.0.id', $newerCustomer->id)
        ->assertJsonPath('customers.0.name', 'جديد');
});

it('only returns orders created today, but customers from any date', function (): void {
    $oldCustomer = Customer::factory()->create([
        'name' => 'قديم',
        'created_at' => now()->subDay(),
    ]);
    $todayCustomer = Customer::factory()->create(['name' => 'اليوم']);

    Order::factory()->pending()->create([
        'customer_id' => $oldCustomer->id,
        'created_by_id' => null,
        'created_at' => now()->subDay(),
    ]);
    $todayOrder = Order::factory()->pending()->create([
        'customer_id' => $todayCustomer->id,
        'created_by_id' => null,
    ]);

    $this->withToken('test-desktop-token')
        ->getJson('/api/desktop/feed')
        ->assertOk()
        ->assertJsonCount(1, 'orders')
        ->assertJsonCount(2, 'customers')
        ->assertJsonPath('orders.0.id', $todayOrder->id)
        ->assertJsonPath('customers.0.name', 'قديم')
        ->assertJsonPath('customers.1.name', 'اليوم');
});

it('returns an empty feed when there is nothing new', function (): void {
    $customer = Customer::factory()->create();
    $order = Order::factory()->pending()->create([
        'customer_id' => $customer->id,
        'created_by_id' => null,
    ]);

    $this->withToken('test-desktop-token')
        ->getJson('/api/desktop/feed?'.http_build_query([
            'after_order_id' => $order->id,
            'after_customer_id' => $customer->id,
        ]))
        ->assertOk()
        ->assertJsonPath('orders', [])
        ->assertJsonPath('customers', [])
        ->assertJsonPath('cursors.order_id', $order->id)
        ->assertJsonPath('cursors.customer_id', $customer->id);
});

it('updates website order status to preparing from the desktop', function (): void {
    $order = Order::factory()->pending()->create([
        'created_by_id' => null,
    ]);

    $this->withToken('test-desktop-token')
        ->patchJson('/api/desktop/orders/'.$order->order_number.'/status', [
            'status' => 'preparing',
        ])
        ->assertOk()
        ->assertJsonPath('order.status', 'preparing');

    expect($order->fresh()->status->value)->toBe('preparing');
});

it('updates website order status to out_for_delivery from the desktop', function (): void {
    $order = Order::factory()->preparing()->create([
        'created_by_id' => null,
    ]);

    $this->withToken('test-desktop-token')
        ->patchJson('/api/desktop/orders/'.$order->order_number.'/status', [
            'status' => 'out_for_delivery',
        ])
        ->assertOk()
        ->assertJsonPath('order.status', 'out_for_delivery');

    expect($order->fresh()->status->value)->toBe('out_for_delivery');
});

it('rejects unauthorized desktop status updates', function (): void {
    $order = Order::factory()->pending()->create([
        'created_by_id' => null,
    ]);

    $this->patchJson('/api/desktop/orders/'.$order->order_number.'/status', [
        'status' => 'preparing',
    ])->assertUnauthorized();
});
