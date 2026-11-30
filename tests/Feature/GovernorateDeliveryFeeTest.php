<?php

use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\User;

test('admin can update governorate delivery fees', function () {
    $admin = User::factory()->admin()->create();
    $cairo = Governorate::factory()->create(['name' => 'القاهرة', 'delivery_fee' => 20, 'is_active' => true]);
    $giza = Governorate::factory()->create(['name' => 'الجيزة', 'delivery_fee' => 25, 'is_active' => true]);

    $this->actingAs($admin)
        ->get(route('admin.delivery-fee.edit'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/DeliveryFee/Index')
            ->has('governorates', 2));

    $source = file_get_contents(resource_path('js/pages/Admin/DeliveryFee/Index.vue'));

    expect($source)
        ->not->toContain('رسوم التوصيل الافتراضية')
        ->not->toContain('حفظ رسوم التوصيل')
        ->toContain('المحافظات والمناطق وأسعار التوصيل');

    $this->actingAs($admin)
        ->put(route('admin.governorates.update'), [
            'governorates' => [
                ['id' => $cairo->id, 'delivery_fee' => 35, 'is_active' => true],
                ['id' => $giza->id, 'delivery_fee' => 40, 'is_active' => false],
            ],
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    expect((float) $cairo->fresh()->delivery_fee)->toBe(35.0)
        ->and($cairo->fresh()->is_active)->toBeTrue()
        ->and((float) $giza->fresh()->delivery_fee)->toBe(40.0)
        ->and($giza->fresh()->is_active)->toBeFalse();
});

test('customer registration requires a governorate', function () {
    $this->post(route('customer.register.store'), [
        'name' => 'أحمد محمد',
        'phone' => '01098765432',
        'address' => 'المعادي',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('governorate_id');

    $this->assertGuest('customer');
});

test('customer registration rejects inactive governorates', function () {
    $governorate = Governorate::factory()->inactive()->create();

    $this->post(route('customer.register.store'), [
        'name' => 'أحمد محمد',
        'phone' => '01098765432',
        'address' => 'المعادي',
        'governorate_id' => $governorate->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('governorate_id');
});

test('register page lists active governorates', function () {
    Governorate::factory()->create(['name' => 'القاهرة', 'is_active' => true]);
    Governorate::factory()->inactive()->create(['name' => 'مطروح']);

    $this->get(route('customer.register'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Register')
            ->has('governorates', 1)
            ->where('governorates.0.name', 'القاهرة'));
});

test('customer login without governorate redirects to profile', function () {
    $customer = Customer::factory()->create([
        'phone' => '01012345678',
        'password' => 'password123',
        'governorate_id' => null,
    ]);

    $this->post(route('customer.login.store'), [
        'phone' => '01012345678',
        'password' => 'password123',
    ])->assertRedirect(route('customer.profile'));

    $this->assertAuthenticatedAs($customer, 'customer');
});

test('customer can save governorate on profile', function () {
    $governorate = Governorate::factory()->create(['name' => 'الجيزة']);
    $customer = Customer::factory()->create([
        'phone' => '01077778888',
        'password' => 'password',
        'governorate_id' => null,
    ]);

    $this->actingAs($customer, 'customer')
        ->put(route('customer.profile.update'), [
            'name' => $customer->name,
            'phone' => '01077778888',
            'email' => $customer->email,
            'address' => $customer->address,
            'governorate_id' => $governorate->id,
        ])
        ->assertRedirect(route('customer.profile'));

    expect($customer->fresh()->governorate_id)->toBe($governorate->id);
});

test('delivery checkout uses the customer governorate fee', function () {
    ShopSetting::current()->update(['delivery_fee' => 99]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 45]);
    $customer = Customer::factory()->create([
        'phone' => '01011112222',
        'password' => 'password',
        'address' => 'الجيزة، الدقي',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

    $this->actingAs($customer, 'customer')
        ->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Checkout')
            ->where('delivery_fee', 45)
            ->where('customer.governorate', $governorate->name));

    $this->actingAs($customer, 'customer')
        ->post(route('checkout.store'), [
            'fulfillment_type' => 'delivery',
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'delivery_fee' => 45,
        'total_amount' => 145,
    ]);
});

test('delivery checkout requires a governorate', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => null,
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

    $this->actingAs($customer, 'customer')
        ->post(route('checkout.store'), [
            'fulfillment_type' => 'delivery',
            'payment_method' => 'cash_on_delivery',
        ])
        ->assertRedirect(route('customer.profile'));
});
