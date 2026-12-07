<?php

use App\Models\Branch;
use App\Models\Customer;
use App\Models\DiscountCode;
use App\Models\Governorate;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\PaymentGateway;
use App\Services\Payments\PaymentChargeResult;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('product detail page shows best sellers and other products', function () {
    $featured = Product::factory()->create(['name' => 'كنافة', 'is_available' => true]);
    $bestSeller = Product::factory()->create(['name' => 'بسبوسة', 'is_available' => true]);
    $other = Product::factory()->create(['name' => 'غريبة', 'is_available' => true]);

    $order = Order::factory()->create();
    $order->items()->create([
        'product_id' => $bestSeller->id,
        'quantity_or_weight' => '2',
        'unit_price' => $bestSeller->price,
        'total_price' => $bestSeller->price * 2,
    ]);

    $this->get(route('storefront.products.show', $featured))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/ProductDetail')
            ->where('product.name', 'كنافة')
            ->has('bestSellers', 1)
            ->where('bestSellers.0.name', 'بسبوسة')
            ->has('otherProducts', 1)
            ->where('otherProducts.0.name', 'غريبة'));
});

test('storefront home page renders landing page', function () {
    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->where('auth.customer', null));
});

test('storefront menu page displays available products', function () {
    Product::factory()->create(['name' => 'كنافة', 'is_available' => true]);
    Product::factory()->unavailable()->create(['name' => 'Hidden Item']);

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->has('products', 1)
            ->where('products.0.name', 'كنافة')
            ->has('categories')
            ->where('filters.q', '')
            ->where('filters.category', null));
});

test('storefront menu page accepts search and category filters', function () {
    $product = Product::factory()->create(['name' => 'كنافة', 'is_available' => true]);

    $this->get(route('storefront.menu', ['q' => 'كناف', 'category' => $product->category_id]))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->where('filters.q', 'كناف')
            ->where('filters.category', $product->category_id));
});

test('storefront offers page renders offers component', function () {
    $this->get(route('storefront.offers'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Offers')
            ->has('offers'));
});

test('storefront branches page groups active branches by governorate', function () {
    $cairo = Governorate::factory()->create(['name' => 'القاهرة', 'sort_order' => 1]);
    $giza = Governorate::factory()->create(['name' => 'الجيزة', 'sort_order' => 2]);

    Branch::factory()->create([
        'name' => 'فرع مدينة نصر',
        'governorate_id' => $cairo->id,
        'map_url' => 'https://maps.app.goo.gl/nasr',
        'is_active' => true,
    ]);
    Branch::factory()->create([
        'name' => 'فرع الدقي',
        'governorate_id' => $giza->id,
        'is_active' => true,
    ]);
    Branch::factory()->inactive()->create([
        'name' => 'فرع مغلق',
        'governorate_id' => $cairo->id,
    ]);

    $this->get(route('storefront.branches'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Branches')
            ->has('groups', 2)
            ->where('groups.0.name', 'القاهرة')
            ->has('groups.0.branches', 1)
            ->where('groups.0.branches.0.name', 'فرع مدينة نصر')
            ->where('groups.0.branches.0.map_url', 'https://maps.app.goo.gl/nasr')
            ->where('groups.1.name', 'الجيزة')
            ->where('groups.1.branches.0.name', 'فرع الدقي')
            ->missing('storefrontBranches'));
});

test('authenticated customer is shared on storefront home page', function () {
    $customer = Customer::factory()->create(['name' => 'سارة أحمد']);

    $this->actingAs($customer, 'customer')
        ->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->where('auth.customer.name', 'سارة أحمد'));
});

test('authenticated customer can logout from storefront', function () {
    $customer = Customer::factory()->create();

    $this->actingAs($customer, 'customer')
        ->post(route('customer.logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest('customer');
});

test('customer can register and login', function () {
    $governorate = Governorate::factory()->create(['name' => 'القاهرة']);

    $this->post(route('customer.register.store'), [
        'name' => 'أحمد محمد',
        'phone' => '01098765432',
        'email' => 'ahmed@example.com',
        'address' => 'القاهرة، المعادي، شارع 9',
        'governorate_id' => $governorate->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticated('customer');

    expect(Customer::findByPrimaryPhone('01098765432'))
        ->not->toBeNull()
        ->name->toBe('أحمد محمد')
        ->phone->toBe('01098765432')
        ->email->toBe('ahmed@example.com')
        ->address->toBe('القاهرة، المعادي، شارع 9')
        ->governorate_id->toBe($governorate->id);

    $this->post(route('customer.logout'));
    $this->assertGuest('customer');

    $this->post(route('customer.login.store'), [
        'phone' => '01098765432',
        'password' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticated('customer');
});

test('customer registration requires address', function () {
    $this->post(route('customer.register.store'), [
        'name' => 'أحمد محمد',
        'phone' => '01098765433',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('address');

    $this->assertGuest('customer');
});

test('customer can register without email', function () {
    $governorate = Governorate::factory()->create();

    $this->post(route('customer.register.store'), [
        'name' => 'سارة علي',
        'phone' => '01098765434',
        'email' => '',
        'address' => 'القاهرة، مدينة نصر',
        'governorate_id' => $governorate->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertRedirect(route('cart.show'));

    $this->assertAuthenticated('customer');

    expect(Customer::findByPrimaryPhone('01098765434'))
        ->not->toBeNull()
        ->email->toBeNull();
});

test('customer registration rejects duplicate email', function () {
    Customer::factory()->create([
        'email' => 'taken@example.com',
    ]);

    $this->post(route('customer.register.store'), [
        'name' => 'عميل جديد',
        'phone' => '01098765435',
        'email' => 'taken@example.com',
        'address' => 'القاهرة، الزمالك',
        'governorate_id' => Governorate::factory()->create()->id,
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertSessionHasErrors('email');

    $this->assertGuest('customer');
});

test('authenticated customer can update profile', function () {
    $customer = Customer::factory()->create([
        'phone' => '01077778888',
        'password' => 'password',
        'address' => 'عنوان قديم',
    ]);

    $this->actingAs($customer, 'customer')
        ->put(route('customer.profile.update'), [
            'name' => 'محمد علي',
            'phone' => '01077778888',
            'email' => 'mohamed@example.com',
            'address' => 'الجيزة، الدقي، شارع التحرير',
            'governorate_id' => $customer->governorate_id,
        ])
        ->assertRedirect(route('customer.profile'));

    $customer->refresh();

    expect($customer->name)->toBe('محمد علي')
        ->and($customer->email)->toBe('mohamed@example.com')
        ->and($customer->address)->toBe('الجيزة، الدقي، شارع التحرير');
});

test('guest can add products to cart without logging in', function () {
    $product = Product::factory()->create([
        'is_available' => true,
        'stock_quantity' => 10,
    ]);

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->assertGuest('customer');

    $this->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Cart')
            ->has('cart.items', 1)
            ->where('cart.items.0.product_id', $product->id));
});

test('guest is redirected to login when opening checkout', function () {
    $product = Product::factory()->create([
        'is_available' => true,
        'stock_quantity' => 10,
    ]);

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->get(route('checkout.show'))
        ->assertRedirect(route('customer.login'));

    $this->assertGuest('customer');
});

test('authenticated customer can view cart and manage quantities', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create([
        'price' => 100,
        'is_available' => true,
        'stock_quantity' => 10,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Cart')
            ->has('cart.items', 1)
            ->where('cart.items.0.quantity', 2));

    $this->actingAs($customer, 'customer')
        ->patch(route('cart.update'), [
            'product_id' => $product->id,
            'quantity' => 3,
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->delete(route('cart.destroy', $product))
        ->assertRedirect();
});

test('authenticated customer can checkout and create pending order', function () {
    ShopSetting::current()->update([
        'delivery_fee' => 0,
        'payment_methods' => [
            [
                'key' => 'cash_on_delivery',
                'label' => 'كاش عند التوصيل',
                'account_number' => null,
                'is_enabled' => true,
            ],
            [
                'key' => 'instapay',
                'label' => 'إنستا باي',
                'account_number' => '01055556666',
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'phone' => '01011112222',
        'password' => 'password',
        'address' => 'القاهرة، مصر',
        'governorate_id' => $governorate->id,
    ]);

    $product = Product::factory()->create(['price' => 200, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 2,
    ]);

    Storage::fake('public');

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'instapay',
        'payment_sender_number' => '01099998877',
        'payment_reference' => 'REF-12345',
        'payment_proof' => UploadedFile::fake()->image('transfer.jpg'),
    ])->assertRedirect(route('customer.orders.index'));

    $order = Order::query()->where('customer_id', $customer->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->status->value)->toBe('pending')
        ->and($order->fulfillment_type->value)->toBe('delivery')
        ->and($order->payment_method)->toBe('instapay')
        ->and($order->payment_method_label)->toBe('إنستا باي')
        ->and($order->payment_account)->toBe('01055556666')
        ->and($order->payment_sender_number)->toBe('01099998877')
        ->and($order->payment_reference)->toBe('REF-12345')
        ->and((float) $order->total_amount)->toBe(400.0)
        ->and((float) $order->delivery_fee)->toBe(0.0);

    Storage::disk('public')->assertExists($order->payment_proof);
});

test('authenticated customer can checkout with visa when gateway charge succeeds', function () {
    $this->mock(PaymentGateway::class, function ($mock): void {
        $mock->shouldReceive('charge')
            ->once()
            ->andReturn(PaymentChargeResult::success('txn_test_success'));
    });

    ShopSetting::current()->update([
        'delivery_fee' => 0,
        'payment_methods' => [
            [
                'key' => 'visa',
                'label' => 'دفع فيزا',
                'account_number' => null,
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'الإسكندرية',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 120, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'visa',
        'card_number' => '4111 1111 1111 1111',
        'card_expiry' => '12/30',
        'card_cvv' => '123',
    ])->assertRedirect(route('customer.orders.index'));

    $order = Order::query()->where('customer_id', $customer->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->payment_method)->toBe('visa')
        ->and($order->payment_method_label)->toBe('دفع فيزا')
        ->and($order->payment_reference)->toBe('Visa ****1111')
        ->and($order->payment_status?->value)->toBe('paid')
        ->and($order->payment_transaction_id)->toBe('txn_test_success')
        ->and($order->payment_sender_number)->toBeNull()
        ->and($order->payment_proof)->toBeNull();
});

test('visa checkout does not create order when gateway charge fails', function () {
    $this->mock(PaymentGateway::class, function ($mock): void {
        $mock->shouldReceive('charge')
            ->once()
            ->andReturn(PaymentChargeResult::failure('رفض البنك البطاقة.'));
    });

    ShopSetting::current()->update([
        'delivery_fee' => 0,
        'payment_methods' => [
            [
                'key' => 'visa',
                'label' => 'دفع فيزا',
                'account_number' => null,
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'الإسكندرية',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 90, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->from(route('checkout.show'))
        ->post(route('checkout.store'), [
            'fulfillment_type' => 'delivery',
            'payment_method' => 'visa',
            'card_number' => '4111 1111 1111 0000',
            'card_expiry' => '12/30',
            'card_cvv' => '123',
        ])
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasErrors(['card_number' => 'رفض البنك البطاقة.']);

    expect(Order::query()->where('customer_id', $customer->id)->exists())->toBeFalse();
});

test('visa checkout requires card fields', function () {
    ShopSetting::current()->update([
        'payment_methods' => [
            [
                'key' => 'visa',
                'label' => 'دفع فيزا',
                'account_number' => null,
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'الإسكندرية',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 80, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->from(route('checkout.show'))
        ->post(route('checkout.store'), [
            'fulfillment_type' => 'delivery',
            'payment_method' => 'visa',
        ])
        ->assertRedirect(route('checkout.show'))
        ->assertSessionHasErrors(['card_number', 'card_expiry', 'card_cvv']);
});

test('transfer checkout can omit the reference number', function () {
    ShopSetting::current()->update([
        'delivery_fee' => 0,
        'payment_methods' => [
            [
                'key' => 'vodafone_cash',
                'label' => 'فودافون كاش',
                'account_number' => '01000001111',
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'الجيزة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 50, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    Storage::fake('public');

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'vodafone_cash',
        'payment_sender_number' => '01012344321',
        'payment_proof' => UploadedFile::fake()->image('proof.png'),
    ])->assertRedirect(route('customer.orders.index'));

    $order = Order::query()->where('customer_id', $customer->id)->first();

    expect($order)->not->toBeNull()
        ->and($order->payment_sender_number)->toBe('01012344321')
        ->and($order->payment_reference)->toBeNull();

    Storage::disk('public')->assertExists($order->payment_proof);
});

test('transfer checkout requires the sender number and a proof image', function () {
    ShopSetting::current()->update([
        'payment_methods' => [
            [
                'key' => 'instapay',
                'label' => 'إنستا باي',
                'account_number' => '01055556666',
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 80, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'instapay',
    ])->assertSessionHasErrors([
        'payment_sender_number' => 'يرجى إدخال الرقم الذي حوّلت منه.',
        'payment_proof' => 'يرجى رفع صورة إثبات التحويل.',
    ]);

    expect(Order::query()->count())->toBe(0);
});

test('transfer checkout rejects a non image proof', function () {
    ShopSetting::current()->update([
        'payment_methods' => [
            [
                'key' => 'instapay',
                'label' => 'إنستا باي',
                'account_number' => '01055556666',
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 80, 'is_available' => true]);

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'instapay',
        'payment_sender_number' => '01099998877',
        'payment_proof' => UploadedFile::fake()->create('transfer.pdf', 100, 'application/pdf'),
    ])->assertSessionHasErrors([
        'payment_proof' => 'صورة التحويل يجب أن تكون ملف صورة.',
    ]);
});

test('order details include the transfer proof for the customer and admin', function () {
    ShopSetting::current()->update([
        'delivery_fee' => 0,
        'payment_methods' => [
            [
                'key' => 'instapay',
                'label' => 'إنستا باي',
                'account_number' => '01055556666',
                'is_enabled' => true,
            ],
        ],
    ]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 90, 'is_available' => true]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($customer, 'customer');
    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    Storage::fake('public');

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'instapay',
        'payment_sender_number' => '01088887777',
        'payment_reference' => 'OP-77',
        'payment_proof' => UploadedFile::fake()->image('receipt.webp'),
    ])->assertRedirect(route('customer.orders.index'));

    $order = Order::query()->where('customer_id', $customer->id)->first();
    $proofUrl = $order->paymentProofUrl();

    $this->get(route('customer.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/OrderShow')
            ->where('order.payment_sender_number', '01088887777')
            ->where('order.payment_reference', 'OP-77')
            ->where('order.payment_proof_url', $proofUrl));

    $this->actingAs($admin)
        ->get(route('admin.orders.show', $order))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Orders/Show')
            ->where('order.payment_sender_number', '01088887777')
            ->where('order.payment_reference', 'OP-77')
            ->where('order.payment_proof_url', $proofUrl));
});

test('checkout requires a payment method', function () {
    $governorate = Governorate::factory()->create(['delivery_fee' => 0]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
    ])->assertSessionHasErrors('payment_method');
});

test('authenticated customer can checkout with branch pickup', function () {
    ShopSetting::current()->update(['delivery_fee' => 25]);

    $customer = Customer::factory()->create([
        'phone' => '01033334444',
        'password' => 'password',
        'address' => null,
    ]);

    $branch = Branch::factory()->create(['name' => 'فرع المعادي']);
    $product = Product::factory()->create(['price' => 150, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
        'branch_id' => $branch->id,
    ])->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'status' => 'assigned',
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
        'payment_sender_number' => null,
        'payment_reference' => null,
        'payment_proof' => null,
        'branch_id' => $branch->id,
        'total_amount' => 150,
        'delivery_fee' => 0,
        'customer_id' => $customer->id,
    ]);
});

test('pickup checkout requires branch selection', function () {
    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
    ])->assertSessionHasErrors('branch_id');

    $this->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('checkout_preferences.fulfillment_type', 'pickup'));
});

test('discount persists after failed pickup checkout validation', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
    ]);
    $product = Product::factory()->create(['price' => 200, 'is_available' => true]);
    DiscountCode::factory()->create([
        'code' => 'PICKUP10',
        'discount_percentage' => 10,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.discount.apply'), ['code' => 'PICKUP10']);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
    ])->assertSessionHasErrors('branch_id');

    $this->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('discount.code', 'PICKUP10')
            ->where('checkout_preferences.fulfillment_type', 'pickup'));
});

test('pickup checkout ignores applied discount on order', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => null,
    ]);
    $branch = Branch::factory()->create();
    $product = Product::factory()->create(['price' => 200, 'is_available' => true]);
    $code = DiscountCode::factory()->create([
        'code' => 'BRANCH20',
        'discount_percentage' => 20,
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.discount.apply'), [
        'code' => 'BRANCH20',
        'fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery',
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
        'branch_id' => $branch->id,
    ])->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'fulfillment_type' => 'pickup',
        'payment_method' => 'cash_on_delivery',
        'branch_id' => $branch->id,
        'discount_code' => null,
        'discount_amount' => 0,
        'total_amount' => 200,
        'delivery_fee' => 0,
    ]);

    expect($code->fresh()->times_used)->toBe(0);
});

test('delivery checkout requires customer address', function () {
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => null,
    ]);
    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.store'), [
        'product_id' => $product->id,
        'quantity' => 1,
    ]);

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery',
    ])->assertRedirect(route('customer.profile'));

    $this->assertDatabaseCount('orders', 0);
});

test('admin can access admin dashboard', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page->component('Admin/Dashboard'));
});

test('authenticated customer can view profile', function () {
    $customer = Customer::factory()->create([
        'phone' => '01055556666',
        'password' => 'password',
    ]);

    $this->actingAs($customer, 'customer')
        ->get(route('customer.profile'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Customer/Profile')
            ->has('customer')
            ->missing('orders'));
});
