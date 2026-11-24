<?php

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('call center user can access call center dashboard', function () {
    $user = User::factory()->callCenter()->create();

    $this->actingAs($user)
        ->get(route('call-center.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('CallCenter/Index')
            ->has('products')
            ->has('branches')
            ->has('governorates')
            ->has('default_delivery_fee'));
});

test('cashier cannot access call center dashboard', function () {
    $branch = Branch::factory()->create();
    $user = User::factory()->cashier($branch)->create();

    $this->actingAs($user)
        ->get(route('call-center.index'))
        ->assertForbidden();
});

test('cashier can only see orders for their branch', function () {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $cashier = User::factory()->cashier($branch)->create();

    $visibleOrder = Order::factory()->for($branch)->preparing()->create();
    Order::factory()->for($otherBranch)->preparing()->create();

    $this->actingAs($cashier)
        ->get(route('cashier.orders'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Cashier/Index')
            ->has('orders', 1)
            ->where('orders.0.id', $visibleOrder->id));
});

test('customer can be searched by phone', function () {
    $user = User::factory()->callCenter()->create();
    $customer = Customer::factory()->create(['phone' => '01012345678']);

    $this->actingAs($user)
        ->getJson(route('call-center.customers.search', ['phone' => '01012345678']))
        ->assertSuccessful()
        ->assertJsonPath('customer.id', $customer->id);
});

test('call center can create an order with items', function () {
    $user = User::factory()->callCenter()->create();
    $customer = Customer::factory()->create();
    $branch = Branch::factory()->create();
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($user)
        ->post(route('call-center.orders.store'), [
            'customer_id' => $customer->id,
            'fulfillment_type' => 'delivery',
            'branch_id' => $branch->id,
            'delivery_fee' => 25,
            'order_notes' => 'Handle with care',
            'items' => [
                ['product_id' => $product->id, 'quantity_or_weight' => 1.5],
            ],
        ])
        ->assertRedirect(route('call-center.index'));

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->customer_id)->toBe($customer->id)
        ->and($order->branch_id)->toBe($branch->id)
        ->and($order->fulfillment_type->value)->toBe('delivery')
        ->and($order->status)->toBe(OrderStatus::Assigned)
        ->and((float) $order->subtotal)->toBe(150.0)
        ->and((float) $order->total_amount)->toBe(175.0)
        ->and($order->items)->toHaveCount(1);
});

test('call center can create a pickup order for a branch', function () {
    $user = User::factory()->callCenter()->create();
    $customer = Customer::factory()->create();
    $branch = Branch::factory()->create();
    $product = Product::factory()->create(['price' => 80, 'is_available' => true]);

    $this->actingAs($user)
        ->post(route('call-center.orders.store'), [
            'customer_id' => $customer->id,
            'fulfillment_type' => 'pickup',
            'branch_id' => $branch->id,
            'delivery_fee' => 25,
            'items' => [
                ['product_id' => $product->id, 'quantity_or_weight' => 2],
            ],
        ])
        ->assertRedirect(route('call-center.index'));

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->fulfillment_type->value)->toBe('pickup')
        ->and($order->branch_id)->toBe($branch->id)
        ->and($order->status)->toBe(OrderStatus::Assigned)
        ->and((float) $order->delivery_fee)->toBe(0.0)
        ->and((float) $order->total_amount)->toBe(160.0);
});

test('call center pickup order requires a branch', function () {
    $user = User::factory()->callCenter()->create();
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['is_available' => true]);

    $this->actingAs($user)
        ->post(route('call-center.orders.store'), [
            'customer_id' => $customer->id,
            'fulfillment_type' => 'pickup',
            'items' => [
                ['product_id' => $product->id, 'quantity_or_weight' => 1],
            ],
        ])
        ->assertSessionHasErrors('branch_id');
});

test('cashier can advance order status', function () {
    $branch = Branch::factory()->create();
    $cashier = User::factory()->cashier($branch)->create();
    $order = Order::factory()->for($branch)->preparing()->create();

    $this->actingAs($cashier)
        ->patch(route('cashier.orders.update-status', $order), [
            'status' => OrderStatus::OutForDelivery->value,
        ])
        ->assertRedirect(route('cashier.orders'));

    expect($order->fresh()->status)->toBe(OrderStatus::OutForDelivery);
});

test('cashier cannot update order from another branch', function () {
    $branch = Branch::factory()->create();
    $otherBranch = Branch::factory()->create();
    $cashier = User::factory()->cashier($branch)->create();
    $order = Order::factory()->for($otherBranch)->preparing()->create();

    $this->actingAs($cashier)
        ->patch(route('cashier.orders.update-status', $order), [
            'status' => OrderStatus::OutForDelivery->value,
        ])
        ->assertForbidden();
});

test('admin order update redirects to order show page with new status filter', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->pending()->create();

    $this->actingAs($admin)
        ->from(route('admin.orders.show', ['order' => $order, 'status' => OrderStatus::Pending->value]))
        ->patch(route('admin.orders.update', $order).'?status='.OrderStatus::Pending->value, [
            'status' => OrderStatus::Preparing->value,
            'branch_id' => '',
        ])
        ->assertRedirect(route('admin.orders.show', [
            'order' => $order,
            'status' => OrderStatus::Preparing->value,
        ]));

    expect($order->fresh()->status)->toBe(OrderStatus::Preparing);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', ['order' => $order, 'status' => OrderStatus::Preparing->value]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Show')
            ->where('order.id', $order->id)
            ->where('order.status', OrderStatus::Preparing->value));
});

test('admin can assign order to branch', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create();
    $order = Order::factory()->pending()->create();

    $this->actingAs($admin)
        ->from(route('call-center.index'))
        ->patch(route('orders.assign-branch', $order), [
            'branch_id' => $branch->id,
        ])
        ->assertRedirect(route('call-center.index'));

    $order->refresh();

    expect($order->branch_id)->toBe($branch->id)
        ->and($order->status)->toBe(OrderStatus::Assigned);
});

test('users are redirected to role dashboard after login', function () {
    $cashier = User::factory()->cashier()->create([
        'email' => 'cashier@example.com',
    ]);

    $this->post(route('login.store'), [
        'email' => 'cashier@example.com',
        'password' => 'password',
    ])->assertRedirect(route('cashier.orders'));

    $this->assertAuthenticatedAs($cashier);
});

test('dashboard requires admin role', function () {
    $this->actingAs(User::factory()->callCenter()->create())
        ->get(route('admin.dashboard'))
        ->assertForbidden();
});
