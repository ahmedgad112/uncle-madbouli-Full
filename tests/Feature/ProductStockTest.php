<?php

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Support\Facades\Notification;

test('admin can set product stock quantity', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['stock_quantity' => 50]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'is_available' => true,
            'stock_quantity' => 25,
            'low_stock_threshold' => 10,
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->stock_quantity)->toBe('25.00');
});

test('admin can update product stock from products list', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create(['stock_quantity' => 50]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update-stock', $product), [
            'stock_quantity' => 25,
        ])
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->stock_quantity)->toBe('25.00');
});

test('user without products update permission cannot update stock from list', function () {
    $user = User::factory()->create();
    $product = Product::factory()->create(['stock_quantity' => 50]);

    $this->actingAs($user)
        ->patch(route('admin.products.update-stock', $product), [
            'stock_quantity' => 25,
        ])
        ->assertForbidden();

    expect($product->fresh()->stock_quantity)->toBe('50.00');
});

test('inline stock update sends low stock notification when threshold reached', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'stock_quantity' => 15,
        'low_stock_threshold' => 10,
    ]);

    $this->actingAs($admin)
        ->patch(route('admin.products.update-stock', $product), [
            'stock_quantity' => 8,
        ])
        ->assertRedirect(route('admin.products.index'));

    Notification::assertSentTo($admin, LowStockNotification::class);
    expect($product->fresh()->low_stock_notified_at)->not->toBeNull();
});

test('low stock notification is sent to admin when stock reaches threshold', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'stock_quantity' => 15,
        'low_stock_threshold' => 10,
    ]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'is_available' => true,
            'stock_quantity' => 8,
            'low_stock_threshold' => 10,
        ])
        ->assertRedirect(route('admin.products.index'));

    Notification::assertSentTo($admin, LowStockNotification::class);
    expect($product->fresh()->low_stock_notified_at)->not->toBeNull();
});

test('duplicate low stock notification is not sent until restocked', function () {
    Notification::fake();

    $admin = User::factory()->admin()->create();
    $product = Product::factory()->lowStock()->create([
        'low_stock_notified_at' => now(),
    ]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), [
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'is_available' => true,
            'stock_quantity' => 5,
            'low_stock_threshold' => 10,
        ])
        ->assertRedirect(route('admin.products.index'));

    Notification::assertNothingSent();
});

test('stock is decremented when customer checks out', function () {
    $customer = Customer::factory()->create([
        'phone' => '01011112222',
        'password' => 'password',
        'address' => 'القاهرة، مصر',
    ]);
    $product = Product::factory()->create([
        'price' => 200,
        'is_available' => true,
        'stock_quantity' => 20,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $this->post(route('checkout.store'), ['fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery'])->assertRedirect(route('customer.orders.index'));

    expect($product->fresh()->stock_quantity)->toBe('18.00');
});

test('low stock notification is sent after checkout reduces stock below threshold', function () {
    Notification::fake();

    User::factory()->admin()->create();
    $customer = Customer::factory()->create([
        'phone' => '01033334444',
        'password' => 'password',
        'address' => 'الجيزة',
    ]);
    $product = Product::factory()->create([
        'price' => 100,
        'is_available' => true,
        'stock_quantity' => 12,
        'low_stock_threshold' => 10,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 3,
    ]);

    $this->post(route('checkout.store'), ['fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery'])->assertRedirect(route('customer.orders.index'));

    Notification::assertSentTimes(LowStockNotification::class, 1);
    expect($product->fresh()->stock_quantity)->toBe('9.00');
});

test('cart rejects quantity exceeding available stock', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create([
        'is_available' => true,
        'stock_quantity' => 2,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 5,
        ])->assertSessionHasErrors('quantity');
});

test('storefront shows low stock flag on product', function () {
    $product = Product::factory()->lowStock()->create([
        'name' => 'كنافة',
        'is_available' => true,
    ]);

    $this->get(route('storefront.products.show', $product))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/ProductDetail')
            ->where('product.is_low_stock', true)
            ->where('product.stock_quantity', (float) $product->stock_quantity));
});

test('out of stock products remain visible on storefront with flag', function () {
    Product::factory()->outOfStock()->create(['name' => 'نفد']);
    Product::factory()->create(['name' => 'متاح', 'stock_quantity' => 50, 'is_available' => true]);

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->has('products', 2)
            ->where('products', fn ($products) => collect($products)->contains(
                fn ($product) => $product['name'] === 'نفد' && $product['is_out_of_stock'] === true,
            )));

    $outOfStock = Product::query()->where('name', 'نفد')->first();

    $this->get(route('storefront.products.show', $outOfStock))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('product.is_out_of_stock', true));
});

test('admin dashboard includes low stock count', function () {
    $admin = User::factory()->admin()->create();
    $lowStock = Product::factory()->lowStock()->create(['is_available' => true]);
    Product::factory()->create(['stock_quantity' => 50, 'is_available' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('stats.low_stock_products', 1)
            ->has('lowStockAlerts', 1)
            ->where('lowStockAlerts.0.id', $lowStock->id)
            ->where('lowStockAlerts.0.stock_quantity', (float) $lowStock->stock_quantity));
});
