<?php

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Category;
use App\Models\DiscountCode;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

test('admin orders index includes order summary without loading items', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'كيك شوكولاتة']);
    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => 150,
        'total_price' => 300,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Index')
            ->where('orders.data.0.items_count', 1)
            ->where('orders.data.0.customer.name', $order->customer->name)
            ->where('orders.data.0.fulfillment_type', 'delivery')
            ->missing('orders.data.0.items'));
});

test('admin can view order details on dedicated page', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['name' => 'كيك شوكولاتة']);
    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '2',
        'unit_price' => 150,
        'total_price' => 300,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Show')
            ->where('order.id', $order->id)
            ->where('order.order_number', $order->order_number)
            ->where('order.fulfillment_type', 'delivery')
            ->has('order.items', 1)
            ->where('order.items.0.product_name', 'كيك شوكولاتة')
            ->where('order.items.0.quantity_or_weight', '2')
            ->where('order.customer.address', $order->customer->address));
});

test('admin can filter orders by specific date', function () {
    $admin = User::factory()->admin()->create();
    $date = today()->subDay()->toDateString();

    $matchingOrder = Order::factory()->create(['created_at' => today()->subDay()->setTime(14, 30)]);
    Order::factory()->create(['created_at' => today()]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['date' => $date]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Index')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $matchingOrder->id)
            ->where('filters.date', $date));
});

test('admin can filter orders by today and category', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $otherCategory = Category::factory()->create();

    $matchingProduct = Product::factory()->create(['category_id' => $category->id]);
    $otherProduct = Product::factory()->create(['category_id' => $otherCategory->id]);

    $matchingOrder = Order::factory()->create(['created_at' => now()]);
    $matchingOrder->items()->create([
        'product_id' => $matchingProduct->id,
        'quantity_or_weight' => '1',
        'unit_price' => 100,
        'total_price' => 100,
    ]);

    $otherOrder = Order::factory()->create(['created_at' => now()->subDays(2)]);
    $otherOrder->items()->create([
        'product_id' => $otherProduct->id,
        'quantity_or_weight' => '1',
        'unit_price' => 50,
        'total_price' => 50,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index', [
            'date_preset' => 'today',
            'category_id' => $category->id,
        ]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Index')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $matchingOrder->id)
            ->where('filters.date_preset', 'today')
            ->where('filters.category_id', $category->id));
});

test('admin can view reports page with summary', function () {
    $admin = User::factory()->admin()->create();

    Order::factory()->create([
        'status' => OrderStatus::Delivered,
        'total_amount' => 200,
        'created_at' => now(),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.reports.index', ['date_preset' => 'today']))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Reports/Index')
            ->where('summary.orders_count', 1)
            ->where('summary.sales_total', 200)
            ->where('filters.date_preset', 'today'));
});

test('cashier cannot access reports page', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('admin.reports.index'))
        ->assertForbidden();
});

test('admin can filter orders by branch', function () {
    $admin = User::factory()->admin()->create();
    $branch = Branch::factory()->create();
    $matchingOrder = Order::factory()->create(['branch_id' => $branch->id]);
    Order::factory()->create();

    $this->actingAs($admin)
        ->get(route('admin.orders.index', ['branch_id' => $branch->id]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Index')
            ->has('orders.data', 1)
            ->where('orders.data.0.id', $matchingOrder->id)
            ->where('filters.branch_id', $branch->id));
});

test('admin orders index includes discount code details', function () {
    $admin = User::factory()->admin()->create();
    $code = DiscountCode::factory()->create([
        'code' => 'SAVE10',
        'discount_percentage' => 10,
    ]);

    $order = Order::factory()->create([
        'subtotal' => 200,
        'discount_code_id' => $code->id,
        'discount_code' => 'SAVE10',
        'discount_amount' => 20,
        'delivery_fee' => 0,
        'total_amount' => 180,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.orders.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Index')
            ->where('orders.data.0.id', $order->id)
            ->where('orders.data.0.discount_code', 'SAVE10')
            ->where('orders.data.0.discount_amount', '20.00'));
});
