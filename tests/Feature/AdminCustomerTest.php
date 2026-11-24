<?php

use App\Enums\OrderStatus;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;

test('admin can view customers page', function () {
    $admin = User::factory()->admin()->create();
    Customer::factory()->create(['name' => 'أحمد محمد', 'phone' => '01012345678']);

    $this->actingAs($admin)
        ->get(route('admin.customers.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers/Index')
            ->has('customers', 1)
            ->where('customers.0.name', 'أحمد محمد'));
});

test('admin can create a customer', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.customers.store'), [
            'name' => 'سارة علي',
            'phone' => '01098765432',
            'address' => 'الإسكندرية',
        ])
        ->assertRedirect(route('admin.customers.index'));

    expect(Customer::findByPrimaryPhone('01098765432'))
        ->not->toBeNull()
        ->name->toBe('سارة علي')
        ->phone->toBe('01098765432')
        ->address->toBe('الإسكندرية');
});

test('admin can search customers by phone', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create(['phone' => '01055556666']);

    $this->actingAs($admin)
        ->getJson(route('admin.customers.search', ['phone' => '01055556666']))
        ->assertSuccessful()
        ->assertJsonPath('customer.id', $customer->id);
});

test('admin can create an order from admin panel', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create();
    $branch = Branch::factory()->create();
    $product = Product::factory()->create(['price' => 120, 'is_available' => true]);

    $this->actingAs($admin)
        ->post(route('admin.orders.store'), [
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'delivery_fee' => 30,
            'order_notes' => 'توصيل سريع',
            'items' => [
                ['product_id' => $product->id, 'quantity_or_weight' => 1],
            ],
        ])
        ->assertRedirect(route('admin.orders.index'));

    $order = Order::query()->first();

    expect($order)->not->toBeNull()
        ->and($order->customer_id)->toBe($customer->id)
        ->and($order->created_by_id)->toBe($admin->id)
        ->and($order->status)->toBe(OrderStatus::Assigned)
        ->and((float) $order->total_amount)->toBe(150.0);
});

test('admin can delete a customer without orders', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.customers.destroy', $customer))
        ->assertRedirect(route('admin.customers.index'));

    $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
});

test('admin cannot delete a customer with orders', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create();
    Order::factory()->create(['customer_id' => $customer->id]);

    $this->actingAs($admin)
        ->delete(route('admin.customers.destroy', $customer))
        ->assertRedirect(route('admin.customers.index'));

    $this->assertDatabaseHas('customers', ['id' => $customer->id]);
});

test('admin can view a customer profile with orders and reviews', function () {
    $admin = User::factory()->admin()->create();
    $customer = Customer::factory()->create(['name' => 'أحمد محمد']);
    $product = Product::factory()->create(['name' => 'كنافة']);
    $order = Order::factory()->delivered()->for($customer)->create();
    $order->items()->create([
        'product_id' => $product->id,
        'quantity_or_weight' => '1',
        'unit_price' => $product->price,
        'total_price' => $product->price,
    ]);

    ProductReview::factory()->create([
        'customer_id' => $customer->id,
        'product_id' => $product->id,
        'order_id' => $order->id,
        'rating' => 5,
        'comment' => 'طعم رائع',
    ]);

    $this->actingAs($admin)
        ->get(route('admin.customers.show', $customer))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Customers/Show')
            ->where('customer.name', 'أحمد محمد')
            ->where('customer.orders_count', 1)
            ->where('customer.reviews_count', 1)
            ->has('orders.data', 1)
            ->where('orders.data.0.order_number', $order->order_number)
            ->has('reviews', 1)
            ->where('reviews.0.comment', 'طعم رائع')
            ->where('reviews.0.product_name', 'كنافة')
            ->where('reviews.0.rating', 5));
});

test('cashier cannot view a customer profile', function () {
    $cashier = User::factory()->cashier()->create();
    $customer = Customer::factory()->create();

    $this->actingAs($cashier)
        ->get(route('admin.customers.show', $customer))
        ->assertForbidden();
});

test('admin can access order create page', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.orders.create'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Admin/Orders/Create'));
});
