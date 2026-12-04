<?php

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Models\DeliveryApiToken;
use App\Models\Order;
use App\Models\User;

function loginDeliveryApi(string $login, string $password = 'password'): string
{
    return test()->postJson(route('api.delivery.login'), [
        'login' => $login,
        'password' => $password,
    ])->assertOk()->json('token');
}

test('delivery account logs in with email or username and gets a bearer token', function () {
    $delivery = User::factory()->delivery()->create(['username' => 'driver_one']);

    $this->postJson(route('api.delivery.login'), ['login' => $delivery->email, 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('token_type', 'Bearer')
        ->assertJsonPath('user.id', $delivery->id);

    $this->postJson(route('api.delivery.login'), ['login' => 'DRIVER_ONE', 'password' => 'password'])
        ->assertOk()
        ->assertJsonPath('user.id', $delivery->id);
});

test('tokens are stored hashed, never in plain text', function () {
    $delivery = User::factory()->delivery()->create();

    $token = loginDeliveryApi($delivery->email);

    $this->assertDatabaseMissing('delivery_api_tokens', ['token_hash' => $token]);
    $this->assertDatabaseHas('delivery_api_tokens', [
        'user_id' => $delivery->id,
        'token_hash' => DeliveryApiToken::hash($token),
    ]);
});

test('login rejects a wrong password', function () {
    $delivery = User::factory()->delivery()->create();

    $this->postJson(route('api.delivery.login'), ['login' => $delivery->email, 'password' => 'wrong-password'])
        ->assertUnauthorized();
});

test('login rejects staff accounts that are not delivery accounts', function () {
    $cashier = User::factory()->cashier()->create();
    $admin = User::factory()->admin()->create();

    $this->postJson(route('api.delivery.login'), ['login' => $cashier->email, 'password' => 'password'])
        ->assertForbidden();
    $this->postJson(route('api.delivery.login'), ['login' => $admin->email, 'password' => 'password'])
        ->assertForbidden();
});

test('login refuses delivery accounts that have two-factor authentication enabled', function () {
    $delivery = User::factory()->delivery()->withTwoFactor()->create();

    $this->postJson(route('api.delivery.login'), ['login' => $delivery->email, 'password' => 'password'])
        ->assertForbidden();
});

test('delivery endpoints require a valid bearer token', function () {
    Order::factory()->preparing()->create();

    $this->getJson(route('api.delivery.orders.index'))->assertUnauthorized();
    $this->getJson(route('api.delivery.orders.index'), ['Authorization' => 'Bearer not-a-real-token'])
        ->assertUnauthorized();
});

test('delivery account sees only its own active orders', function () {
    $delivery = User::factory()->delivery()->create();
    $otherDelivery = User::factory()->delivery()->create();

    $mine = Order::factory()->preparing()->create(['delivery_user_id' => $delivery->id]);
    Order::factory()->preparing()->create(['delivery_user_id' => $otherDelivery->id]);
    Order::factory()->preparing()->create(['delivery_user_id' => null]);

    $token = loginDeliveryApi($delivery->email);

    $this->getJson(route('api.delivery.orders.index'), ['Authorization' => "Bearer {$token}"])
        ->assertOk()
        ->assertJsonCount(1, 'orders')
        ->assertJsonPath('orders.0.id', $mine->id)
        ->assertJsonPath('orders.0.can_complete', true)
        ->assertJsonMissingPath('orders.0.payment_account');
});

test('delivery account can open its own order but not someone else\'s', function () {
    $delivery = User::factory()->delivery()->create();
    $otherDelivery = User::factory()->delivery()->create();
    $mine = Order::factory()->preparing()->create(['delivery_user_id' => $delivery->id]);
    $theirs = Order::factory()->preparing()->create(['delivery_user_id' => $otherDelivery->id]);

    $token = loginDeliveryApi($delivery->email);
    $headers = ['Authorization' => "Bearer {$token}"];

    $this->getJson(route('api.delivery.orders.show', $mine), $headers)
        ->assertOk()
        ->assertJsonPath('order.order_number', $mine->order_number);

    $this->getJson(route('api.delivery.orders.show', $theirs), $headers)
        ->assertNotFound();
});

test('delivery account marks its own order as delivered through the API', function () {
    $delivery = User::factory()->delivery()->create();
    $order = Order::factory()->create([
        'status' => OrderStatus::OutForDelivery,
        'delivery_user_id' => $delivery->id,
    ]);

    $token = loginDeliveryApi($delivery->email);

    $this->patchJson(route('api.delivery.orders.complete', $order), [], ['Authorization' => "Bearer {$token}"])
        ->assertOk()
        ->assertJsonPath('order.status', OrderStatus::Delivered->value);

    expect($order->fresh()->status)->toBe(OrderStatus::Delivered);
    $this->assertDatabaseHas('activity_logs', [
        'action' => 'order.delivered',
        'user_id' => $delivery->id,
    ]);
});

test('delivery account cannot complete an order assigned to someone else or not ready yet', function () {
    $delivery = User::factory()->delivery()->create();
    $otherDelivery = User::factory()->delivery()->create();
    $theirs = Order::factory()->create([
        'status' => OrderStatus::OutForDelivery,
        'delivery_user_id' => $otherDelivery->id,
    ]);
    $notReady = Order::factory()->create([
        'status' => OrderStatus::Assigned,
        'delivery_user_id' => $delivery->id,
    ]);

    $token = loginDeliveryApi($delivery->email);
    $headers = ['Authorization' => "Bearer {$token}"];

    $this->patchJson(route('api.delivery.orders.complete', $theirs), [], $headers)->assertForbidden();
    $this->patchJson(route('api.delivery.orders.complete', $notReady), [], $headers)->assertUnprocessable();

    expect($theirs->fresh()->status)->toBe(OrderStatus::OutForDelivery)
        ->and($notReady->fresh()->status)->toBe(OrderStatus::Assigned);
});

test('pickup orders are never shown to delivery accounts as deliveries', function () {
    $delivery = User::factory()->delivery()->create();
    Order::factory()->preparing()->create([
        'delivery_user_id' => $delivery->id,
        'fulfillment_type' => FulfillmentType::Pickup,
    ]);

    $token = loginDeliveryApi($delivery->email);

    $this->getJson(route('api.delivery.orders.index'), ['Authorization' => "Bearer {$token}"])
        ->assertOk()
        ->assertJsonCount(1, 'orders');
});

test('logout revokes the token', function () {
    $delivery = User::factory()->delivery()->create();
    $token = loginDeliveryApi($delivery->email);
    $headers = ['Authorization' => "Bearer {$token}"];

    $this->postJson(route('api.delivery.logout'), [], $headers)->assertOk();

    $this->getJson(route('api.delivery.orders.index'), $headers)->assertUnauthorized();
});

test('a delivery account loses API access as soon as its role or active flag changes', function () {
    $delivery = User::factory()->delivery()->create();
    $token = loginDeliveryApi($delivery->email);
    $headers = ['Authorization' => "Bearer {$token}"];

    $delivery->update(['role' => 'cashier']);
    $this->getJson(route('api.delivery.orders.index'), $headers)->assertUnauthorized();

    $delivery->update(['role' => 'delivery', 'is_active' => false]);
    $this->getJson(route('api.delivery.orders.index'), $headers)->assertUnauthorized();
});

test('deactivated delivery accounts cannot log in', function () {
    $delivery = User::factory()->delivery()->create(['is_active' => false]);

    $this->postJson(route('api.delivery.login'), ['login' => $delivery->email, 'password' => 'password'])
        ->assertForbidden();
});
