<?php

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;

test('delivery account lands on the delivery screen after login', function () {
    $delivery = User::factory()->delivery()->create();

    expect($delivery->dashboardRoute())->toBe('delivery.orders');
});

test('delivery login ignores an intended admin url so permission middleware does not 403', function () {
    $delivery = User::factory()->delivery()->create();

    $this->get(route('admin.dashboard'));

    $this->post(route('login.store'), [
        'email' => $delivery->email,
        'password' => 'password',
    ])->assertRedirect(route('delivery.orders', absolute: false));

    $this->assertAuthenticatedAs($delivery);
    $this->get(route('delivery.orders'))->assertSuccessful();
});

test('delivery account only sees orders assigned to them', function () {
    $delivery = User::factory()->delivery()->create();
    $otherDelivery = User::factory()->delivery()->create();

    $mine = Order::factory()->preparing()->create(['delivery_user_id' => $delivery->id]);
    Order::factory()->preparing()->create(['delivery_user_id' => $otherDelivery->id]);
    Order::factory()->preparing()->create(['delivery_user_id' => null]);

    $this->actingAs($delivery)
        ->get(route('delivery.orders'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Delivery/Index')
            ->has('orders', 1)
            ->where('orders.0.id', $mine->id)
            ->where('orders.0.can_complete', true));
});

test('delivery screen does not expose payment transfer details', function () {
    $delivery = User::factory()->delivery()->create();

    Order::factory()->preparing()->create([
        'delivery_user_id' => $delivery->id,
        'payment_method' => 'instapay',
        'payment_method_label' => 'إنستا باي',
        'payment_account' => '01000000000',
        'payment_reference' => 'REF-123',
    ]);

    $this->actingAs($delivery)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page
            ->where('orders.0.collect_cash', false)
            ->missing('orders.0.payment_account')
            ->missing('orders.0.payment_reference')
            ->missing('orders.0.payment_proof_url'));
});

test('delivery account cannot open admin, cashier or call center areas', function () {
    $delivery = User::factory()->delivery()->create();

    $this->actingAs($delivery)->get(route('admin.orders.index'))->assertRedirect(route('delivery.orders'));
    $this->actingAs($delivery)->get(route('admin.dashboard'))->assertRedirect(route('delivery.orders'));
    $this->actingAs($delivery)->get(route('cashier.orders'))->assertRedirect(route('delivery.orders'));
    $this->actingAs($delivery)->get(route('call-center.index'))->assertRedirect(route('delivery.orders'));
});

test('staff without delivery permission cannot open the delivery screen', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)->get(route('delivery.orders'))->assertForbidden();
});

test('dashboard route sends delivery accounts to the delivery screen', function () {
    $delivery = User::factory()->delivery()->create();

    $this->actingAs($delivery)
        ->get(route('dashboard'))
        ->assertRedirect(route('delivery.orders'));
});

test('already authenticated delivery staff visiting login land on delivery home', function () {
    $delivery = User::factory()->delivery()->create();

    $this->actingAs($delivery)
        ->get(route('login'))
        ->assertRedirect(route('delivery.orders'));
});

test('delivery can mark their own order as delivered', function () {
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->create([
        'status' => OrderStatus::OutForDelivery,
        'delivery_user_id' => $delivery->id,
    ]);

    $this->actingAs($delivery)
        ->patch(route('delivery.orders.complete', $order))
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'order.delivered',
        'subject_id' => $order->id,
        'user_id' => $delivery->id,
    ]);
});

test('delivery cannot complete an order assigned to someone else', function () {
    $delivery = User::factory()->delivery()->create();
    $otherDelivery = User::factory()->delivery()->create();
    $order = Order::factory()->create([
        'status' => OrderStatus::OutForDelivery,
        'delivery_user_id' => $otherDelivery->id,
    ]);

    $this->actingAs($delivery)
        ->patch(route('delivery.orders.complete', $order))
        ->assertForbidden();

    expect($order->fresh()->status)->toBe(OrderStatus::OutForDelivery);
});

test('delivery cannot complete an order that is not ready yet', function () {
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->create([
        'status' => OrderStatus::Assigned,
        'delivery_user_id' => $delivery->id,
    ]);

    $this->actingAs($delivery)
        ->patch(route('delivery.orders.complete', $order))
        ->assertRedirect();

    expect($order->fresh()->status)->toBe(OrderStatus::Assigned);
});

test('admin can assign a delivery account to a delivery order', function () {
    $admin = User::factory()->admin()->create();
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->preparing()->create();

    $this->actingAs($admin)
        ->patch(route('orders.assign-delivery', $order), ['delivery_user_id' => $delivery->id])
        ->assertRedirect();

    expect($order->fresh()->delivery_user_id)->toBe($delivery->id);
});

test('admin can unassign the delivery account', function () {
    $admin = User::factory()->admin()->create();
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->preparing()->create(['delivery_user_id' => $delivery->id]);

    $this->actingAs($admin)
        ->patch(route('orders.assign-delivery', $order), ['delivery_user_id' => null])
        ->assertRedirect();

    expect($order->fresh()->delivery_user_id)->toBeNull();
});

test('only delivery accounts can be assigned to an order', function () {
    $admin = User::factory()->admin()->create();
    $cashier = User::factory()->cashier()->create();
    $order = Order::factory()->preparing()->create();

    $this->actingAs($admin)
        ->patch(route('orders.assign-delivery', $order), ['delivery_user_id' => $cashier->id])
        ->assertSessionHasErrors('delivery_user_id');

    expect($order->fresh()->delivery_user_id)->toBeNull();
});

test('delivery cannot be assigned to pickup orders', function () {
    $admin = User::factory()->admin()->create();
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->preparing()->create(['fulfillment_type' => FulfillmentType::Pickup]);

    $this->actingAs($admin)
        ->patch(route('orders.assign-delivery', $order), ['delivery_user_id' => $delivery->id])
        ->assertRedirect();

    expect($order->fresh()->delivery_user_id)->toBeNull();
});

test('staff without the assign permission cannot assign delivery', function () {
    $cashier = User::factory()->cashier()->create();
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->preparing()->create();

    $this->actingAs($cashier)
        ->patch(route('orders.assign-delivery', $order), ['delivery_user_id' => $delivery->id])
        ->assertForbidden();
});

test('admin order page lists delivery accounts and the assigned one', function () {
    $admin = User::factory()->admin()->create();
    $delivery = User::factory()->delivery()->create();
    User::factory()->cashier()->create();
    $order = Order::factory()->preparing()->create(['delivery_user_id' => $delivery->id]);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertInertia(fn ($page) => $page
            ->where('order.delivery_user.id', $delivery->id)
            ->has('deliveryUsers', 1)
            ->where('deliveryUsers.0.id', $delivery->id));
});

test('admin can create a delivery staff account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Driver One',
            'email' => 'driver@example.com',
            'password' => 'secret1234',
            'phone' => '01012345678',
            'role' => 'delivery',
            'branch_id' => null,
        ])
        ->assertRedirect(route('admin.users.index'));

    $this->assertDatabaseHas('users', [
        'email' => 'driver@example.com',
        'role' => 'delivery',
        'phone' => '01012345678',
    ]);
});

test('a delivery staff account cannot be created without a phone number', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Driver One',
            'email' => 'driver@example.com',
            'password' => 'secret1234',
            'role' => 'delivery',
            'branch_id' => null,
        ])
        ->assertSessionHasErrors('phone');

    $this->assertDatabaseMissing('users', ['email' => 'driver@example.com']);
});

test('a phone number is optional for other staff roles', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Call Center Agent',
            'email' => 'agent@example.com',
            'password' => 'secret1234',
            'role' => 'call_center',
            'branch_id' => null,
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('users', ['email' => 'agent@example.com', 'phone' => null]);
});

test('a staff phone number must contain digits only', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Driver One',
            'email' => 'driver@example.com',
            'password' => 'secret1234',
            'phone' => 'call me maybe',
            'role' => 'delivery',
            'branch_id' => null,
        ])
        ->assertSessionHasErrors('phone');
});

test('admin can update a delivery account phone number', function () {
    $admin = User::factory()->admin()->create();
    $driver = User::factory()->delivery()->create(['email' => 'driver@example.com', 'phone' => '01000000000']);

    $this->actingAs($admin)
        ->patch(route('admin.users.update', $driver), [
            'name' => $driver->name,
            'email' => 'driver@example.com',
            'phone' => '01199999999',
            'role' => 'delivery',
            'branch_id' => null,
        ])
        ->assertRedirect(route('admin.users.index'));

    expect($driver->fresh()->phone)->toBe('01199999999');
});

test('admin staff page exposes the phone number of each account', function () {
    $admin = User::factory()->admin()->create();
    User::factory()->delivery()->create(['phone' => '01012345678']);

    $this->actingAs($admin)
        ->get(route('admin.users.index'))
        ->assertInertia(fn ($page) => $page
            ->where('users', fn ($users) => collect($users)->contains(fn ($user) => $user['phone'] === '01012345678')));
});

test('a delivery account created from the desktop logs in to the website with its username', function () {
    $delivery = User::factory()->delivery()->create([
        'email' => null,
        'username' => 'driver_desktop',
        'desktop_driver_id' => 9,
    ]);

    $this->post(route('login.store'), ['email' => 'Driver_Desktop', 'password' => 'password'])
        ->assertRedirect();

    $this->assertAuthenticatedAs($delivery);
});

test('a wrong password does not log a username login in', function () {
    User::factory()->delivery()->create(['email' => null, 'username' => 'driver_desktop']);

    $this->post(route('login.store'), ['email' => 'driver_desktop', 'password' => 'wrong-password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});
