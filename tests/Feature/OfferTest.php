<?php

use App\Enums\UnitType;
use App\Models\Customer;
use App\Models\Governorate;
use App\Models\Offer;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can create and list offers with product quantities', function () {
    $admin = User::factory()->admin()->create();
    $kgProduct = Product::factory()->create([
        'name' => 'كنافة',
        'unit_type' => UnitType::Kg,
        'price' => 200,
        'is_available' => true,
    ]);
    $pieceProduct = Product::factory()->create([
        'name' => 'معمول',
        'unit_type' => UnitType::Piece,
        'price' => 20,
        'is_available' => true,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.offers.store'), [
            'title' => 'باقة الضيافة',
            'description' => 'كنافة ومعمول',
            'price' => 250,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'products' => [
                ['product_id' => $kgProduct->id, 'quantity' => 1.5],
                ['product_id' => $pieceProduct->id, 'quantity' => 2],
            ],
        ])
        ->assertRedirect(route('admin.offers.index'));

    $offer = Offer::query()->first();

    expect($offer)->not->toBeNull();
    expect($offer->products)->toHaveCount(2);
    expect((float) $offer->products->firstWhere('id', $kgProduct->id)->pivot->quantity)->toBe(1.5);
    expect((float) $offer->products->firstWhere('id', $pieceProduct->id)->pivot->quantity)->toBe(2.0);
    expect($offer->productsOriginalTotal())->toBe(340.0);

    $this->actingAs($admin)
        ->get(route('admin.offers.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Offers/Index')
            ->has('offers', 1)
            ->where('offers.0.title', 'باقة الضيافة')
            ->has('offers.0.products', 2)
            ->where('offers.0.original_total', 340)
            ->has('products', 2));
});

test('offer requires at least two products', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.offers.store'), [
            'title' => 'عرض ناقص',
            'price' => 100,
            'is_active' => true,
            'products' => [
                ['product_id' => $product->id, 'quantity' => 1],
            ],
        ])
        ->assertSessionHasErrors('products');
});

test('offer accepts any float quantity greater than zero', function () {
    $admin = User::factory()->admin()->create();
    $kgProduct = Product::factory()->create(['unit_type' => UnitType::Kg]);
    $pieceProduct = Product::factory()->create(['unit_type' => UnitType::Piece]);

    $this->actingAs($admin)
        ->post(route('admin.offers.store'), [
            'title' => 'عرض كميات مرنة',
            'price' => 100,
            'is_active' => true,
            'products' => [
                ['product_id' => $kgProduct->id, 'quantity' => 0.1],
                ['product_id' => $pieceProduct->id, 'quantity' => 0.5],
            ],
        ])
        ->assertRedirect(route('admin.offers.index'));

    $offer = Offer::query()->first();

    expect((float) $offer->products->firstWhere('id', $kgProduct->id)->pivot->quantity)->toBe(0.1);
    expect((float) $offer->products->firstWhere('id', $pieceProduct->id)->pivot->quantity)->toBe(0.5);
});

test('admin can update and delete offers', function () {
    $admin = User::factory()->admin()->create();
    $products = Product::factory()->count(2)->create(['unit_type' => UnitType::Piece]);
    $extra = Product::factory()->create(['unit_type' => UnitType::Kg]);
    $offer = Offer::factory()->create(['title' => 'عرض قديم', 'price' => 100]);
    $offer->syncProducts([
        ['product_id' => $products[0]->id, 'quantity' => 1],
        ['product_id' => $products[1]->id, 'quantity' => 1],
    ]);

    $this->actingAs($admin)
        ->put(route('admin.offers.update', $offer), [
            'title' => 'عرض محدث',
            'description' => null,
            'price' => 180,
            'is_active' => true,
            'starts_at' => null,
            'ends_at' => null,
            'products' => [
                ['product_id' => $products[0]->id, 'quantity' => 2],
                ['product_id' => $extra->id, 'quantity' => 0.75],
            ],
        ])
        ->assertRedirect(route('admin.offers.index'));

    $offer->refresh()->load('products');

    expect($offer->title)->toBe('عرض محدث');
    expect($offer->products)->toHaveCount(2);
    expect((float) $offer->products->firstWhere('id', $extra->id)->pivot->quantity)->toBe(0.75);

    $this->actingAs($admin)
        ->delete(route('admin.offers.destroy', $offer))
        ->assertRedirect(route('admin.offers.index'));

    $this->assertDatabaseMissing('offers', ['id' => $offer->id]);
});

test('storefront offers page shows currently active offers with quantities', function () {
    $kgProduct = Product::factory()->create([
        'unit_type' => UnitType::Kg,
        'is_available' => true,
        'stock_quantity' => 10,
    ]);
    $pieceProduct = Product::factory()->create([
        'unit_type' => UnitType::Piece,
        'is_available' => true,
        'stock_quantity' => 10,
    ]);
    $hiddenProducts = Product::factory()->count(2)->create(['is_available' => true, 'stock_quantity' => 10]);

    $activeOffer = Offer::factory()->create([
        'title' => 'عرض ظاهر',
        'price' => 150,
        'is_active' => true,
    ]);
    $activeOffer->syncProducts([
        ['product_id' => $kgProduct->id, 'quantity' => 1.25],
        ['product_id' => $pieceProduct->id, 'quantity' => 3],
    ]);

    $hiddenOffer = Offer::factory()->inactive()->create(['title' => 'عرض مخفي']);
    $hiddenOffer->syncProducts([
        ['product_id' => $hiddenProducts[0]->id, 'quantity' => 1],
        ['product_id' => $hiddenProducts[1]->id, 'quantity' => 1],
    ]);

    $this->get(route('storefront.offers'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Offers')
            ->has('offers', 1)
            ->where('offers.0.title', 'عرض ظاهر')
            ->has('offers.0.products', 2)
            ->where('offers.0.products', fn ($products) => collect($products)->contains(
                fn ($product) => (float) $product['quantity'] === 1.25,
            )));
});

test('customer can add weighted offer to cart and checkout at offer price', function () {
    $governorate = Governorate::factory()->create([
        'delivery_fee' => 20,
        'is_active' => true,
    ]);
    $customer = Customer::factory()->create([
        'password' => 'password',
        'address' => 'القاهرة',
        'governorate_id' => $governorate->id,
    ]);
    $kgProduct = Product::factory()->create([
        'price' => 100,
        'unit_type' => UnitType::Kg,
        'is_available' => true,
        'stock_quantity' => 20,
    ]);
    $pieceProduct = Product::factory()->create([
        'price' => 50,
        'unit_type' => UnitType::Piece,
        'is_available' => true,
        'stock_quantity' => 20,
    ]);
    $offer = Offer::factory()->create([
        'title' => 'باقة التوفير',
        'price' => 150,
        'is_active' => true,
    ]);
    $offer->syncProducts([
        ['product_id' => $kgProduct->id, 'quantity' => 1.5],
        ['product_id' => $pieceProduct->id, 'quantity' => 2],
    ]);

    $this->actingAs($customer, 'customer');

    $this->post(route('cart.offers.store'), [
        'offer_id' => $offer->id,
        'quantity' => 1,
    ])->assertRedirect();

    $this->get(route('cart.show'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('cart.subtotal', 150)
            ->has('cart.items', 1)
            ->where('cart.items.0.type', 'offer')
            ->where('cart.items.0.products', fn ($products) => collect($products)->contains(
                fn ($product) => (float) $product['quantity'] === 1.5,
            )));

    $this->post(route('checkout.store'), ['fulfillment_type' => 'delivery',
        'payment_method' => 'cash_on_delivery'])
        ->assertRedirect(route('customer.orders.index'));

    $this->assertDatabaseHas('orders', [
        'customer_id' => $customer->id,
        'subtotal' => 150,
        'delivery_fee' => 20,
        'total_amount' => 170,
    ]);

    $orderItems = $customer->orders()->first()->items;
    expect($orderItems)->toHaveCount(2);
    expect((float) $orderItems->sum('total_price'))->toBe(150.0);
    expect((float) $orderItems->firstWhere('product_id', $kgProduct->id)->quantity_or_weight)->toBe(1.5);
    expect((float) $orderItems->firstWhere('product_id', $pieceProduct->id)->quantity_or_weight)->toBe(2.0);
});

test('admin can upload replace and remove an offer image', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $products = Product::factory()->count(2)->create();

    $this->actingAs($admin)
        ->post(route('admin.offers.store'), [
            'title' => 'عرض بصورة',
            'price' => 120,
            'is_active' => true,
            'products' => [
                ['product_id' => $products[0]->id, 'quantity' => 1],
                ['product_id' => $products[1]->id, 'quantity' => 1],
            ],
            'image' => UploadedFile::fake()->image('offer.jpg'),
        ])
        ->assertRedirect(route('admin.offers.index'));

    $offer = Offer::query()->where('title', 'عرض بصورة')->firstOrFail();

    expect($offer->image)->not->toBeNull();
    Storage::disk('public')->assertExists($offer->image);

    $this->actingAs($admin)
        ->get(route('storefront.offers'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('offers.0.image', Storage::url($offer->image)));

    $original = $offer->image;
    $replacement = UploadedFile::fake()->image('offer-new.jpg');

    $this->actingAs($admin)
        ->put(route('admin.offers.update', $offer), [
            'title' => 'عرض بصورة',
            'price' => 120,
            'is_active' => true,
            'remove_image' => false,
            'products' => [
                ['product_id' => $products[0]->id, 'quantity' => 1],
                ['product_id' => $products[1]->id, 'quantity' => 1],
            ],
            'image' => $replacement,
        ])
        ->assertRedirect(route('admin.offers.index'));

    $offer->refresh();

    expect($offer->image)->not->toBe($original);
    Storage::disk('public')->assertMissing($original);
    Storage::disk('public')->assertExists($offer->image);

    $this->actingAs($admin)
        ->put(route('admin.offers.update', $offer), [
            'title' => 'عرض بصورة',
            'price' => 120,
            'is_active' => true,
            'remove_image' => true,
            'products' => [
                ['product_id' => $products[0]->id, 'quantity' => 1],
                ['product_id' => $products[1]->id, 'quantity' => 1],
            ],
        ])
        ->assertRedirect(route('admin.offers.index'));

    $removed = $offer->image;
    $offer->refresh();

    expect($offer->image)->toBeNull();
    Storage::disk('public')->assertMissing($removed);
});

test('user without permission cannot manage offers', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.offers.index'))
        ->assertForbidden();
});

test('admin offers form builds the description from selected products and quantities', function () {
    $page = file_get_contents(resource_path('js/pages/Admin/Offers/Index.vue'));
    $helper = file_get_contents(resource_path('js/lib/offerDescription.ts'));

    expect($helper)
        ->toContain('export function buildOfferDescription')
        ->toContain('export function formatOfferItemQuantity')
        ->toContain(".join(' + ')")
        ->toContain('ربع كيلو')
        ->toContain('نص كيلو')
        ->toContain('تلات أرباع كيلو')
        ->toContain('كيلو ونص')
        ->toContain('كيلوين');

    expect($page)
        ->toContain('buildOfferDescription')
        ->toContain('syncDescriptionFromProducts')
        ->toContain('توليد من الأصناف')
        ->toContain('يتم توليد الوصف تلقائياً من الأصناف والأوزان المختارة');
});
