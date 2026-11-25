<?php

use App\Enums\PaymentMethod;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Product;
use App\Models\ShopSetting;
use App\Models\User;
use App\Services\ShopSettingService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can view and update delivery fee', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->get(route('admin.delivery-fee.edit'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/DeliveryFee/Index')
            ->missing('delivery_fee'));

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
            'delivery_fee' => 30,
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    expect(app(ShopSettingService::class)->deliveryFee())->toBe(30.0);
});

test('admin can update a shop settings section without overwriting other fields', function () {
    $admin = User::factory()->admin()->create();

    ShopSetting::current()->update([
        'delivery_fee' => 40,
        'hero_title_1' => 'العنوان الأصلي',
        'footer_about_text' => 'نبذة أصلية',
    ]);

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
            'hero_title_1' => 'عنوان جديد',
            'hero_title_2' => 'سطر ثاني جديد',
            'hero_badge_text' => 'بادج جديد',
            'hero_description' => 'وصف جديد',
            'hero_search_placeholder' => 'ابحث...',
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $settings = ShopSetting::current();

    expect((float) $settings->delivery_fee)->toBe(40.0)
        ->and($settings->hero_title_1)->toBe('عنوان جديد')
        ->and($settings->hero_title_2)->toBe('سطر ثاني جديد')
        ->and($settings->footer_about_text)->toBe('نبذة أصلية');
});

test('admin can update hero stats and upload hero image', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $image = UploadedFile::fake()->image('hero.jpg', 1600, 900);
    Branch::factory()->count(2)->create(['is_active' => true]);
    Branch::factory()->inactive()->create();

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
            'hero_image' => $image,
            'hero_cta_menu_text' => 'تصفح الآن',
            'hero_stats' => [
                ['value' => '+40', 'label' => 'سنة خبرة'],
                ['value' => '100%', 'label' => 'طبيعي'],
                ['value' => '+60K', 'label' => 'عميل'],
                ['value' => '5', 'label' => 'فروع'],
            ],
        ], [
            'Content-Type' => 'multipart/form-data',
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $settings = ShopSetting::current();

    expect($settings->hero_image)->not->toBeNull()
        ->and($settings->hero_cta_menu_text)->toBe('تصفح الآن')
        ->and($settings->hero_stats[0]['value'])->toBe('+40')
        ->and($settings->hero_stats[0]['label'])->toBe('سنة خبرة')
        ->and($settings->hero_stats[3]['value'])->toBe('2')
        ->and($settings->hero_stats[3]['label'])->toBe('فروع');

    Storage::disk('public')->assertExists($settings->hero_image);
});

test('home page hero stats branch count follows active branches', function () {
    Branch::factory()->count(4)->create(['is_active' => true]);
    Branch::factory()->inactive()->create();

    ShopSetting::current()->update([
        'hero_stats' => [
            ['value' => '+35', 'label' => 'سنة من الجودة والخبرة'],
            ['value' => '100%', 'label' => 'مكونات طبيعية طازجة'],
            ['value' => '+50K', 'label' => 'عميل سعيد في القاهرة'],
            ['value' => '99', 'label' => 'فروع لخدمتكم يومياً'],
        ],
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->where('shopSettings.hero_stats.3.value', '4')
            ->where('shopSettings.hero_stats.3.label', 'فروع لخدمتكم يومياً'));
});

test('admin can update footer texts independently', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
            'footer_about_text' => 'نبذة محدثة',
            'footer_brand_subtitle' => 'منذ 1990',
            'footer_branches_title' => 'فروعنا',
            'footer_contact_title' => 'تواصل معنا',
            'copyright_text' => 'حقوق محفوظة',
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $settings = ShopSetting::current();

    expect($settings->footer_about_text)->toBe('نبذة محدثة')
        ->and($settings->footer_brand_subtitle)->toBe('منذ 1990')
        ->and($settings->copyright_text)->toBe('حقوق محفوظة');
});

test('checkout page shows customer governorate delivery fee', function () {
    ShopSetting::current()->update(['delivery_fee' => 99]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 25]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة، مصر',
        'governorate_id' => $governorate->id,
    ]);

    $product = Product::factory()->create(['price' => 100, 'is_available' => true]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 2,
        ]);

    $this->actingAs($customer, 'customer')
        ->get(route('checkout.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Checkout')
            ->where('delivery_fee', 25)
            ->where('cart.subtotal', 200));
});

test('checkout applies governorate delivery fee to order total', function () {
    ShopSetting::current()->update(['delivery_fee' => 99]);

    $governorate = Governorate::factory()->create(['delivery_fee' => 25]);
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

    $this->post(route('checkout.store'), [
        'fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery',
    ])->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'status' => 'pending',
        'subtotal' => 400,
        'delivery_fee' => 25,
        'total_amount' => 425,
        'customer_id' => $customer->id,
    ]);
});

test('admin can pause storefront service and set working hours', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
            'is_service_paused' => true,
            'auto_close_outside_hours' => true,
            'closed_message' => 'المحل مغلق للصيانة',
            'opens_at' => '10:00',
            'closes_at' => '22:00',
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $settings = ShopSetting::current();

    expect($settings->is_service_paused)->toBeTrue()
        ->and($settings->auto_close_outside_hours)->toBeTrue()
        ->and($settings->closed_message)->toBe('المحل مغلق للصيانة')
        ->and($settings->is_service_closed)->toBeTrue();

    expect((string) $settings->opens_at)->toStartWith('10:00')
        ->and((string) $settings->closes_at)->toStartWith('22:00')
        ->and($settings->opening_hours)->toBe('من الساعة 10:00 صباحاً حتى 10:00 مساءً');
});

test('paused storefront still loads and blocks customer orders', function () {
    ShopSetting::current()->update([
        'is_service_paused' => true,
        'closed_message' => 'الموقع مغلق اليوم',
    ]);

    $this->get(route('home'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Home')
            ->where('shopSettings.is_service_closed', true)
            ->where('shopSettings.closed_message', 'الموقع مغلق اليوم'));

    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create(['is_available' => true]);

    $this->actingAs($customer, 'customer')
        ->from(route('storefront.menu'))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
        ->assertRedirect(route('storefront.menu'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'الموقع مغلق اليوم',
        ]);
});

test('paused storefront redirects checkout to home', function () {
    ShopSetting::current()->update([
        'is_service_paused' => true,
        'closed_message' => 'الموقع مغلق اليوم',
    ]);

    $customer = Customer::factory()->create(['password' => 'password']);

    $this->actingAs($customer, 'customer')
        ->get(route('checkout.show'))
        ->assertRedirect(route('home'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'الموقع مغلق اليوم',
        ]);
});

test('storefront auto closes outside working hours', function () {
    ShopSetting::current()->update([
        'is_service_paused' => false,
        'auto_close_outside_hours' => true,
        'opens_at' => '09:00:00',
        'closes_at' => '23:00:00',
        'closed_message' => 'خارج مواعيد العمل',
    ]);

    $this->travelTo(now(ShopSetting::BUSINESS_TIMEZONE)->setTime(23, 30));

    expect(ShopSetting::current()->is_service_closed)->toBeTrue()
        ->and(ShopSetting::current()->is_within_working_hours)->toBeFalse();

    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create(['is_available' => true]);

    $this->actingAs($customer, 'customer')
        ->from(route('home'))
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
        ->assertRedirect(route('home'))
        ->assertInertiaFlash('toast', [
            'type' => 'error',
            'message' => 'خارج مواعيد العمل',
        ]);
});

test('storefront accepts orders during working hours when not paused', function () {
    ShopSetting::current()->update([
        'is_service_paused' => false,
        'auto_close_outside_hours' => true,
        'opens_at' => '09:00:00',
        'closes_at' => '23:00:00',
    ]);

    $this->travelTo(now(ShopSetting::BUSINESS_TIMEZONE)->setTime(12, 0));

    expect(ShopSetting::current()->is_service_closed)->toBeFalse();

    $customer = Customer::factory()->create(['password' => 'password']);
    $product = Product::factory()->create([
        'price' => 100,
        'is_available' => true,
        'stock_quantity' => 10,
    ]);

    $this->actingAs($customer, 'customer')
        ->post(route('cart.store'), [
            'product_id' => $product->id,
            'quantity' => 1,
        ])
        ->assertRedirect();

    $this->actingAs($customer, 'customer')
        ->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Cart')
            ->has('cart.items', 1));
});

test('overnight working hours stay open after midnight', function () {
    $settings = ShopSetting::current();
    $settings->forceFill([
        'is_service_paused' => false,
        'auto_close_outside_hours' => true,
        'opens_at' => '22:00:00',
        'closes_at' => '02:00:00',
    ]);

    expect($settings->withinWorkingHours(now(ShopSetting::BUSINESS_TIMEZONE)->setTime(23, 15)))->toBeTrue()
        ->and($settings->withinWorkingHours(now(ShopSetting::BUSINESS_TIMEZONE)->setTime(1, 15)))->toBeTrue()
        ->and($settings->withinWorkingHours(now(ShopSetting::BUSINESS_TIMEZONE)->setTime(10, 0)))->toBeFalse();
});

test('admin can update payment methods with account numbers', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.delivery-fee.update'), [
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
                    'account_number' => '01012345678',
                    'is_enabled' => true,
                ],
                [
                    'key' => 'vodafone_cash',
                    'label' => 'فودافون كاش',
                    'account_number' => '01198765432',
                    'is_enabled' => false,
                ],
            ],
        ])
        ->assertRedirect(route('admin.delivery-fee.edit'));

    $methods = ShopSetting::current()->resolvedPaymentMethods();

    expect($methods)->toHaveCount(3)
        ->and($methods[1]['account_number'])->toBe('01012345678')
        ->and(ShopSetting::current()->enabledPaymentMethods())->toHaveCount(2)
        ->and(PaymentMethod::Instapay->value)->toBe('instapay');
});
