<?php

use App\Enums\OrderStatus;
use App\Models\DeliveryCompletion;
use App\Models\DesktopDeliveryOrder;
use App\Models\Order;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('delivering a website order records it with its delivery fee in the driver log', function () {
    $driver = User::factory()->delivery()->create(['name' => 'Sayed Driver']);
    $order = Order::factory()->create([
        'status' => OrderStatus::OutForDelivery,
        'delivery_user_id' => $driver->id,
        'delivery_fee' => 25,
        'total_amount' => 185,
    ]);

    $this->actingAs($driver)->patch(route('delivery.orders.complete', $order))->assertRedirect();

    $this->assertDatabaseHas('delivery_completions', [
        'user_id' => $driver->id,
        'driver_name' => 'Sayed Driver',
        'order_kind' => 'web',
        'order_ref' => $order->order_number,
        'delivery_fee' => '25.00',
        'order_total' => '185.00',
    ]);
});

test('delivering a POS order records it in the driver log', function () {
    $driver = User::factory()->delivery()->create();
    $posOrder = DesktopDeliveryOrder::factory()->create([
        'delivery_user_id' => $driver->id,
        'delivery_fee' => 15,
        'total_amount' => 135,
    ]);

    $this->actingAs($driver)->patch(route('delivery.pos-orders.complete', $posOrder))->assertRedirect();

    $this->assertDatabaseHas('delivery_completions', [
        'user_id' => $driver->id,
        'order_kind' => 'pos',
        'order_ref' => $posOrder->order_ref,
        'delivery_fee' => '15.00',
    ]);
});

test('an order is never counted twice in the driver log', function () {
    $driver = User::factory()->delivery()->create();
    $posOrder = DesktopDeliveryOrder::factory()->create(['delivery_user_id' => $driver->id]);

    $this->actingAs($driver)->patch(route('delivery.pos-orders.complete', $posOrder));
    $this->actingAs($driver)->patch(route('delivery.pos-orders.complete', $posOrder));

    expect(DeliveryCompletion::query()->where('order_ref', $posOrder->order_ref)->count())->toBe(1);
});

test('driver profile shows only today delivered count and no money figures', function () {
    $driver = User::factory()->delivery()->create();
    $otherDriver = User::factory()->delivery()->create();

    DeliveryCompletion::factory()->count(2)->create(['user_id' => $driver->id, 'delivery_fee' => 20, 'delivered_at' => now()]);
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivery_fee' => 30, 'delivered_at' => now()->subDay()]);
    DeliveryCompletion::factory()->create(['user_id' => $otherDriver->id, 'delivery_fee' => 99, 'delivered_at' => now()]);

    $this->actingAs($driver)
        ->get(route('delivery.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Delivery/Profile')
            ->where('isOwnerView', false)
            ->where('today.count', 2)
            ->missing('today.earnings')
            ->missing('range')
            ->missing('days')
            ->missing('all_time'));
});

test('owner sees the full driver log with daily, range and all time earnings', function () {
    $driver = User::factory()->delivery()->create();

    DeliveryCompletion::factory()->count(2)->create(['user_id' => $driver->id, 'delivery_fee' => 20, 'delivered_at' => now()]);
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivery_fee' => 30, 'delivered_at' => now()->subDay()]);
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivery_fee' => 50, 'delivered_at' => now()->subDays(60)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.deliveries', $driver))
        ->assertInertia(fn (Assert $page) => $page
            ->where('today.count', 2)
            ->where('today.earnings', '40.00')
            ->where('range.count', 3)
            ->where('range.earnings', '70.00')
            ->where('all_time.count', 4)
            ->where('all_time.earnings', '120.00')
            ->has('days', 2)
            ->where('days.0.earnings', '40.00')
            ->where('days.1.earnings', '30.00'));
});

test('driver profile ignores any date range request and stays count only', function () {
    $driver = User::factory()->delivery()->create();
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivered_at' => now()->subDays(10)]);

    $this->actingAs($driver)
        ->get(route('delivery.profile', ['from' => now()->subDays(20)->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page->where('today.count', 0)->missing('days'));
});

test('owner log respects the requested date range', function () {
    $driver = User::factory()->delivery()->create();

    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivered_at' => now()]);
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivered_at' => now()->subDays(10)]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.deliveries', ['driver' => $driver, 'from' => now()->subDays(2)->toDateString(), 'to' => now()->toDateString()]))
        ->assertInertia(fn (Assert $page) => $page->where('range.count', 1)->has('days', 1));
});
test('staff with user permission can open a driver log and others are blocked', function () {
    $driver = User::factory()->delivery()->create();
    DeliveryCompletion::factory()->create(['user_id' => $driver->id, 'delivery_fee' => 20]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.deliveries', $driver))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Delivery/Profile')
            ->where('isOwnerView', true)
            ->where('driver.id', $driver->id)
            ->where('range.earnings', '20.00'));

    $this->actingAs(User::factory()->delivery()->create())
        ->get(route('admin.users.deliveries', $driver))
        ->assertRedirect(route('delivery.orders'));

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.users.deliveries', User::factory()->admin()->create()))
        ->assertNotFound();
});

test('staff without delivery permission cannot open the driver profile page', function () {
    $this->actingAs(User::factory()->callCenter()->create())
        ->get(route('delivery.profile'))
        ->assertForbidden();
});
