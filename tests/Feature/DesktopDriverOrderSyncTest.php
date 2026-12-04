<?php

use App\Enums\OrderStatus;
use App\Models\DeliveryDriverUpdate;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;

beforeEach(function () {
    config(['services.desktop.token' => 'test-desktop-token']);
});

/**
 * @param  array<string, mixed>  $overrides
 * @return array<string, mixed>
 */
function posOrderPayload(int $driverId, array $overrides = []): array
{
    return array_merge([
        'driver_id' => $driverId,
        'driver_name' => 'Driver',
        'order_number' => 12,
        'order_type' => 'delivery',
        'status' => 'pending',
        'customer_name' => 'Customer One',
        'customer_phone' => '01099998888',
        'delivery_address' => '15 Test Street, Maadi',
        'notes' => 'Ring twice',
        'subtotal' => 120,
        'discount' => 0,
        'delivery_fee' => 20,
        'total' => 140,
        'payment_method' => 'visa',
        'cash_to_collect' => 0,
        'created_at' => '2026-12-04T15:00:00',
        'items' => [
            ['name' => 'Test Meal', 'quantity' => 2, 'unit_price' => 60, 'subtotal' => 120, 'notes' => 'No onions'],
        ],
    ], $overrides);
}

function pushDriverOrder(string $orderRef, array $payload)
{
    return test()->withToken('test-desktop-token')
        ->putJson(route('api.desktop.driver-orders.upsert', $orderRef), $payload);
}

test('driver order endpoints reject requests without the desktop token', function () {
    $this->putJson(route('api.desktop.driver-orders.upsert', 'pos-1'), [])->assertUnauthorized();
    $this->getJson(route('api.desktop.driver-updates.index'))->assertUnauthorized();
});

test('a POS order assigned to a driver shows on that driver delivery screen with full details', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);

    pushDriverOrder('pos-12', posOrderPayload(5))
        ->assertOk()
        ->assertJsonPath('assigned', true)
        ->assertJsonPath('delivery_user_id', $driver->id);

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page
            ->component('Delivery/Index')
            ->has('orders', 1)
            ->where('orders.0.kind', 'pos')
            ->where('orders.0.customer.address', '15 Test Street, Maadi')
            ->where('orders.0.customer.phone', '01099998888')
            ->where('orders.0.subtotal', '120.00')
            ->where('orders.0.delivery_fee', '20.00')
            ->where('orders.0.total_amount', '140.00')
            ->where('orders.0.payment_method_label', 'فيزا')
            ->where('orders.0.collect_cash', false)
            ->where('orders.0.items.0.product_name', 'Test Meal')
            ->where('orders.0.items.0.total_price', '120')
            ->where('orders.0.can_complete', true));
});

test('an unpaid POS order is shown as cash on delivery', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);

    pushDriverOrder('pos-13', posOrderPayload(5, [
        'order_number' => 13,
        'payment_method' => null,
        'cash_to_collect' => 140,
    ]))->assertOk();

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page
            ->where('orders.0.payment_method_label', 'كاش عند الاستلام')
            ->where('orders.0.collect_cash', true));
});

test('a driver only sees POS orders assigned to them', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    User::factory()->delivery()->create(['desktop_driver_id' => 6]);

    pushDriverOrder('pos-20', posOrderPayload(6, ['order_number' => 20]))->assertOk();

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page->has('orders', 0));
});

test('pushing the same POS order again updates it and moving it to another driver resets the driver step', function () {
    $first = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    $second = User::factory()->delivery()->create(['desktop_driver_id' => 6]);

    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    pushDriverOrder('pos-12', posOrderPayload(5, ['status' => 'preparing']))->assertOk();

    expect(DesktopDeliveryOrder::query()->count())->toBe(1)
        ->and(DesktopDeliveryOrder::query()->first()->status)->toBe('preparing');

    pushDriverOrder('pos-12', posOrderPayload(6))->assertOk();

    expect(DesktopDeliveryOrder::query()->first()->delivery_user_id)->toBe($second->id)
        ->and($first->id)->not->toBe($second->id);
});

test('pushing an order without a driver takes it off the driver list', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);

    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    pushDriverOrder('pos-12', posOrderPayload(5, ['driver_id' => null]))
        ->assertOk()
        ->assertJsonPath('assigned', false);

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page->has('orders', 0));
});

test('an order without a driver that was never stored is ignored', function () {
    pushDriverOrder('pos-99', posOrderPayload(5, ['driver_id' => null]))
        ->assertOk()
        ->assertJsonPath('assigned', false);

    expect(DesktopDeliveryOrder::query()->count())->toBe(0);
});

test('cancelled and completed POS orders leave the active list', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);

    pushDriverOrder('pos-12', posOrderPayload(5, ['status' => 'cancelled']))->assertOk();

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page->has('orders', 0));
});

test('assigning a website order from the desktop gives it to the driver account', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    $order = Order::factory()->preparing()->create(['delivery_user_id' => null]);

    pushDriverOrder($order->order_number, posOrderPayload(5, ['status' => 'preparing']))
        ->assertOk()
        ->assertJsonPath('assigned', true);

    expect($order->refresh()->delivery_user_id)->toBe($driver->id);

    pushDriverOrder($order->order_number, posOrderPayload(5, ['driver_id' => null]))->assertOk();

    expect($order->refresh()->delivery_user_id)->toBeNull();
});

test('pushing an unknown website order number returns not found', function () {
    User::factory()->delivery()->create(['desktop_driver_id' => 5]);

    pushDriverOrder('NOPE-123', posOrderPayload(5))->assertNotFound();
});

test('driver delivered tap on a POS order is queued for the desktop and closes the order', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    $order = DesktopDeliveryOrder::query()->firstOrFail();

    $this->actingAs($driver)
        ->patch(route('delivery.pos-orders.complete', $order))
        ->assertRedirect();

    expect($order->refresh()->driver_status)->toBe('delivered');

    $this->actingAs($driver)
        ->get(route('delivery.orders'))
        ->assertInertia(fn ($page) => $page
            ->where('orders.0.status', 'delivered')
            ->where('orders.0.can_complete', false));

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.driver-updates.index'))
        ->assertOk()
        ->assertJsonCount(1, 'updates')
        ->assertJsonPath('updates.0.order_ref', 'pos-12')
        ->assertJsonPath('updates.0.status', 'delivered');
});

test('another driver cannot complete a POS order that is not theirs', function () {
    User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    $other = User::factory()->delivery()->create(['desktop_driver_id' => 6]);
    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    $order = DesktopDeliveryOrder::query()->firstOrFail();

    $this->actingAs($other)
        ->patch(route('delivery.pos-orders.complete', $order))
        ->assertForbidden();

    expect($order->refresh()->driver_status)->toBeNull()
        ->and(DeliveryDriverUpdate::query()->count())->toBe(0);
});

test('a POS order cannot be completed twice', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    $order = DesktopDeliveryOrder::query()->firstOrFail();

    $this->actingAs($driver)->patch(route('delivery.pos-orders.complete', $order));
    $this->actingAs($driver)->patch(route('delivery.pos-orders.complete', $order));

    expect(DeliveryDriverUpdate::query()->count())->toBe(1);
});

test('delivered tap on a website order is queued for the desktop by order number', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5]);
    $order = Order::factory()->preparing()->create(['delivery_user_id' => $driver->id]);

    $this->actingAs($driver)
        ->patch(route('delivery.orders.complete', $order))
        ->assertRedirect();

    expect($order->refresh()->status)->toBe(OrderStatus::Delivered);

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.driver-updates.index'))
        ->assertJsonPath('updates.0.order_ref', $order->order_number)
        ->assertJsonPath('updates.0.status', 'delivered');
});

test('driver updates are returned oldest first after the cursor', function () {
    $first = DeliveryDriverUpdate::query()->create(['order_ref' => 'pos-1', 'status' => 'delivered']);
    $second = DeliveryDriverUpdate::query()->create(['order_ref' => 'pos-2', 'status' => 'delivered']);

    $this->withToken('test-desktop-token')
        ->getJson(route('api.desktop.driver-updates.index', ['after_id' => $first->id]))
        ->assertOk()
        ->assertJsonCount(1, 'updates')
        ->assertJsonPath('updates.0.id', $second->id);
});

test('the delivery API lists POS orders and lets the driver complete them', function () {
    $driver = User::factory()->delivery()->create(['desktop_driver_id' => 5, 'username' => 'driver_five']);
    pushDriverOrder('pos-12', posOrderPayload(5))->assertOk();
    $order = DesktopDeliveryOrder::query()->firstOrFail();

    $token = $this->postJson(route('api.delivery.login'), [
        'login' => 'driver_five',
        'password' => 'password',
    ])->assertOk()->json('token');

    $this->withToken($token)
        ->getJson(route('api.delivery.orders.index'))
        ->assertOk()
        ->assertJsonPath('orders.0.kind', 'pos')
        ->assertJsonPath('orders.0.payment_method_label', 'فيزا');

    $this->withToken($token)
        ->patchJson(route('api.delivery.pos-orders.complete', $order))
        ->assertOk()
        ->assertJsonPath('order.status', 'delivered');

    expect($driver->id)->toBe($order->refresh()->delivery_user_id);
});
