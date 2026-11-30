<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

test('admin can create a product with multiple images', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $response = $this->actingAs($admin)->post(route('admin.products.store'), [
        'category_id' => $category->id,
        'name' => 'كنافة بالمكسرات',
        'description' => 'كنافة طازة',
        'price' => 250,
        'unit_type' => 'kg',
        'is_available' => true,
        'stock_quantity' => 10,
        'images' => [
            UploadedFile::fake()->image('product-1.jpg'),
            UploadedFile::fake()->image('product-2.jpg'),
        ],
    ]);

    $response->assertRedirect(route('admin.products.index'));

    $product = Product::query()->where('name', 'كنافة بالمكسرات')->first();

    expect($product)->not->toBeNull()
        ->and($product->images)->toHaveCount(2)
        ->and($product->image)->not->toBeNull();

    Storage::disk('public')->assertExists($product->images->first()->path);
});

test('admin can remove existing product images on update', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create();
    $product = Product::factory()->create();

    $firstImage = ProductImage::factory()->create([
        'product_id' => $product->id,
        'path' => 'products/first.jpg',
        'sort_order' => 0,
    ]);

    $secondImage = ProductImage::factory()->create([
        'product_id' => $product->id,
        'path' => 'products/second.jpg',
        'sort_order' => 1,
    ]);

    Storage::disk('public')->put('products/first.jpg', 'first');
    Storage::disk('public')->put('products/second.jpg', 'second');

    $product->update(['image' => $firstImage->path]);

    $response = $this->actingAs($admin)->put(route('admin.products.update', $product), [
        'category_id' => $product->category_id,
        'name' => $product->name,
        'description' => $product->description,
        'price' => $product->price,
        'unit_type' => $product->unit_type->value,
        'is_available' => true,
        'stock_quantity' => $product->stock_quantity,
        'remove_image_ids' => [$firstImage->id],
        'images' => [
            UploadedFile::fake()->image('product-3.jpg'),
        ],
    ]);

    $response->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect($product->images)->toHaveCount(2)
        ->and(ProductImage::query()->find($firstImage->id))->toBeNull()
        ->and($product->image)->toBe($secondImage->path);

    Storage::disk('public')->assertMissing('products/first.jpg');
});

test('product detail page returns all product images', function () {
    Storage::fake('public');

    $product = Product::factory()->create();

    ProductImage::factory()->create([
        'product_id' => $product->id,
        'path' => 'products/a.jpg',
        'sort_order' => 0,
    ]);

    ProductImage::factory()->create([
        'product_id' => $product->id,
        'path' => 'products/b.jpg',
        'sort_order' => 1,
    ]);

    $product->syncCoverImage();

    $this->get(route('storefront.products.show', $product))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/ProductDetail')
            ->has('product.images', 2));
});

test('a product created without an image uses the brand logo', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();

    $this->actingAs($admin)->post(route('admin.products.store'), [
        'category_id' => $category->id,
        'name' => 'منتج بدون صورة',
        'price' => 40,
        'unit_type' => 'piece',
        'is_available' => true,
    ])->assertRedirect(route('admin.products.index'));

    $product = Product::query()->where('name', 'منتج بدون صورة')->first();

    expect($product)->not->toBeNull()
        ->and($product->image)->toBeNull()
        ->and($product->displayImageUrl())->toBe(Product::PLACEHOLDER_IMAGE);

    $this->get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->where('products', fn ($products): bool => collect($products)->contains(
                fn (array $item): bool => $item['name'] === 'منتج بدون صورة'
                    && $item['image'] === Product::PLACEHOLDER_IMAGE,
            )));
});
