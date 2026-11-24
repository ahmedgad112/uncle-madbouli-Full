<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;

test('admin can delete a delivered order', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->delivered()->create();

    $this->actingAs($admin)
        ->from(route('admin.orders.show', $order))
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'));

    expect(Order::query()->find($order->id))->toBeNull();

    $this->assertDatabaseHas('activity_logs', [
        'action' => 'order.deleted',
        'user_id' => $admin->id,
    ]);
});

test('admin can delete a pending order and stock is restored', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'price' => 150,
        'stock_quantity' => 10,
    ]);
    $order = Order::factory()->pending()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => 150,
        'total_price' => 300,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'));

    expect(Order::query()->find($order->id))->toBeNull()
        ->and((float) $product->fresh()->stock_quantity)->toBe(12.0);
});

test('admin can delete a delivered order and stock is restored', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'price' => 80,
        'stock_quantity' => 5,
    ]);
    $order = Order::factory()->delivered()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1.5',
        'unit_price' => 80,
        'total_price' => 120,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'));

    expect(Order::query()->find($order->id))->toBeNull()
        ->and((float) $product->fresh()->stock_quantity)->toBe(6.5);
});

test('admin can delete a delivered order that has reviews', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->delivered()->create();
    $product = Product::factory()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);
    $review = ProductReview::factory()->create([
        'order_id' => $order->id,
        'customer_id' => $order->customer_id,
        'product_id' => $product->id,
    ]);

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order))
        ->assertRedirect(route('admin.orders.index'));

    expect(Order::query()->find($order->id))->toBeNull();
    $this->assertModelMissing($review);
});

test('admin order delete preserves list filters on redirect', function () {
    $admin = User::factory()->admin()->create();
    $order = Order::factory()->delivered()->create();

    $this->actingAs($admin)
        ->delete(route('admin.orders.destroy', $order).'?status='.OrderStatus::Delivered->value)
        ->assertRedirect(route('admin.orders.index', [
            'status' => OrderStatus::Delivered->value,
        ]));
});

test('cashier cannot delete an order', function () {
    $cashier = User::factory()->cashier()->create();
    $order = Order::factory()->delivered()->create();

    $this->actingAs($cashier)
        ->delete(route('admin.orders.destroy', $order))
        ->assertForbidden();

    $this->assertModelExists($order);
});
