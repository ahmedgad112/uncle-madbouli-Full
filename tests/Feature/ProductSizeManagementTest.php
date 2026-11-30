<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;

function productSizePayload(Category $category, array $overrides = []): array
{
    return array_merge([
        'category_id' => $category->id,
        'name' => 'سجق',
        'price' => 175,
        'unit_type' => 'piece',
        'is_available' => true,
        'stock_quantity' => 10,
        'sizes' => [
            ['id' => 'roll', 'label' => ' رول ', 'price' => '175'],
            ['id' => 'large', 'label' => 'كبير', 'price' => 380],
        ],
    ], $overrides);
}

test('admin can create a product with sizes', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), productSizePayload($category))
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->where('name', 'سجق')->firstOrFail();

    expect($product->sizes)->toEqual([
        ['id' => 'roll', 'label' => 'رول', 'price' => 175.0],
        ['id' => 'large', 'label' => 'كبير', 'price' => 380.0],
    ]);
});

test('admin can replace and clear product sizes on update', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'sizes' => [['id' => 'old', 'label' => 'قديم', 'price' => 100]],
    ]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), productSizePayload($category, [
            'name' => $product->name,
            'sizes' => [['id' => 'medium', 'label' => 'وسط', 'price' => 240]],
        ]))
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->sizes)->toEqual([
        ['id' => 'medium', 'label' => 'وسط', 'price' => 240.0],
    ]);

    $this->actingAs($admin)
        ->put(route('admin.products.update', $product), productSizePayload($category, [
            'name' => $product->name,
            'sizes' => [],
        ]))
        ->assertRedirect(route('admin.products.index'));

    expect($product->fresh()->sizes)->toEqual([]);
});

test('product sizes require a label and a positive price', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), productSizePayload($category, [
            'sizes' => [
                ['id' => 'roll', 'label' => '', 'price' => 175],
                ['id' => 'large', 'label' => 'كبير', 'price' => 0],
            ],
        ]))
        ->assertSessionHasErrors(['sizes.0.label', 'sizes.1.price']);

    expect(Product::query()->where('name', 'سجق')->exists())->toBeFalse();
});

test('product size ids must be unique', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.store'), productSizePayload($category, [
            'sizes' => [
                ['id' => 'roll', 'label' => 'رول', 'price' => 175],
                ['id' => 'roll', 'label' => 'رول تاني', 'price' => 200],
            ],
        ]))
        ->assertSessionHasErrors('sizes.1.id');
});

test('admin edit form receives the saved sizes', function () {
    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create([
        'sizes' => [['id' => 'large', 'label' => 'كبير', 'price' => 380]],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.products.edit', $product))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Products/Form')
            ->where('product.sizes.0.id', 'large')
            ->where('product.sizes.0.label', 'كبير')
            ->where('product.sizes.0.price', 380));
});
