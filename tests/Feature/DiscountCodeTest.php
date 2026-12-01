<?php

use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\User;

test('admin can create and list discount codes', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.codes.store'), [
            'code' => 'save10',
            'discount_percentage' => 10,
            'is_active' => true,
            'max_uses' => 100,
            'expires_at' => now()->addMonth()->toDateTimeString(),
        ])
        ->assertRedirect(route('admin.codes.index'));

    $this->assertDatabaseHas('discount_codes', [
        'code' => 'SAVE10',
        'discount_percentage' => 10,
        'is_active' => true,
        'max_uses' => 100,
    ]);

    $this->actingAs($admin)
        ->get(route('admin.codes.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Codes/Index')
            ->has('codes', 1)
            ->where('codes.0.code', 'SAVE10'));
});

test('customer can apply discount code at checkout', function () {
    $governorate = Governorate::factory()->create([
        'delivery_fee' => 25,
        'is_active' => true,
    ]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 200, 'is_available' => true]);
    DiscountCode::factory()->create([
        'code' => 'HALF20',
        'discount_percentage' => 20,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $this->post(route('checkout.discount.apply'), [
        'code' => 'HALF20',
    ])->assertRedirect(route('checkout.show'));

    $this->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('discount.code', 'HALF20')
            ->where('discount.discount_amount', 80)
            ->where('discount.total', 345));
});

test('checkout creates order with discount applied', function () {
    $governorate = Governorate::factory()->create([
        'delivery_fee' => 25,
        'is_active' => true,
    ]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);
    $code = DiscountCode::factory()->create([
        'code' => 'SAVE15',
        'discount_percentage' => 15,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    $this->post(route('checkout.discount.apply'), ['code' => 'SAVE15']);

    $this->post(route('checkout.store'), ['fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery'])->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'subtotal' => 200,
        'discount_code' => 'SAVE15',
        'discount_amount' => 30,
        'delivery_fee' => 25,
        'total_amount' => 195,
    ]);

    expect($code->fresh()->times_used)->toBe(1);
});

test('discount code cannot be applied for pickup checkout', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
    ]);
    $product = Product::factory()->create(['price' => 200, 'is_available' => true]);
    DiscountCode::factory()->create([
        'code' => 'HALF20',
        'discount_percentage' => 20,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.discount.apply'), [
        'code' => 'HALF20',
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
    ])->assertSessionHasErrors('code');
});

test('invalid discount code is rejected', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.discount.apply'), [
        'code' => 'INVALID',
    ])->assertSessionHasErrors('code');
});

test('expired discount code cannot be applied', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);
    DiscountCode::factory()->expired()->create(['code' => 'OLD10']);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.discount.apply'), [
        'code' => 'OLD10',
    ])->assertSessionHasErrors('code');
});

test('admin can delete discount code', function () {
    $admin = User::factory()->admin()->create();
    $code = DiscountCode::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.codes.destroy', $code))
        ->assertRedirect(route('admin.codes.index'));

    $this->assertDatabaseMissing('discount_codes', ['id' => $code->id]);
});

test('admin can bulk create discount codes manually', function () {
    $admin = User::factory()->admin()->create();
    $expiresAt = now()->addDays(10)->toDateTimeString();

    $this->actingAs($admin)
        ->post(route('admin.codes.bulk-store'), [
            'mode' => 'manual',
            'codes' => ['eid01', 'eid02', 'eid03'],
            'discount_percentage' => 15,
            'is_active' => true,
            'max_uses' => 1,
            'expires_at' => $expiresAt,
        ])
        ->assertRedirect(route('admin.codes.index'));

    expect(DiscountCode::query()->count())->toBe(3);

    $this->assertDatabaseHas('discount_codes', [
        'code' => 'EID01',
        'discount_percentage' => 15,
        'max_uses' => 1,
        'is_active' => true,
    ]);

    $this->assertDatabaseHas('discount_codes', [
        'code' => 'EID02',
        'discount_percentage' => 15,
        'max_uses' => 1,
    ]);

    $this->assertDatabaseHas('discount_codes', [
        'code' => 'EID03',
        'discount_percentage' => 15,
        'max_uses' => 1,
    ]);
});

test('admin can bulk generate discount codes with shared limits', function () {
    $admin = User::factory()->admin()->create();
    $expiresAt = now()->addWeek()->toDateTimeString();

    $this->actingAs($admin)
        ->post(route('admin.codes.bulk-store'), [
            'mode' => 'generate',
            'quantity' => 4,
            'prefix' => 'ramadan',
            'discount_percentage' => 20,
            'is_active' => true,
            'max_uses' => 5,
            'expires_at' => $expiresAt,
        ])
        ->assertRedirect(route('admin.codes.index'));

    $codes = DiscountCode::query()->orderBy('code')->get();

    expect($codes)->toHaveCount(4);
    expect($codes->every(fn (DiscountCode $code): bool => str_starts_with($code->code, 'RAMADAN-')))->toBeTrue();
    expect($codes->every(fn (DiscountCode $code): bool => (float) $code->discount_percentage === 20.0))->toBeTrue();
    expect($codes->every(fn (DiscountCode $code): bool => $code->max_uses === 5))->toBeTrue();
    expect($codes->pluck('code')->unique())->toHaveCount(4);
});

test('bulk create rejects duplicate discount codes', function () {
    $admin = User::factory()->admin()->create();
    DiscountCode::factory()->create(['code' => 'TAKEN10']);

    $this->actingAs($admin)
        ->post(route('admin.codes.bulk-store'), [
            'mode' => 'manual',
            'codes' => ['NEW11', 'TAKEN10'],
            'discount_percentage' => 10,
            'is_active' => true,
        ])
        ->assertSessionHasErrors('codes.1');

    expect(DiscountCode::query()->where('code', 'NEW11')->exists())->toBeFalse();
});

test('cashier cannot bulk create discount codes', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->post(route('admin.codes.bulk-store'), [
            'mode' => 'generate',
            'quantity' => 3,
            'discount_percentage' => 10,
            'is_active' => true,
        ])
        ->assertForbidden();
});

test('cashier cannot access admin codes page', function () {
    $cashier = User::factory()->cashier()->create();

    $this->actingAs($cashier)
        ->get(route('admin.codes.index'))
        ->assertForbidden();
});
