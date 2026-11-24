<?php

use App\Enums\Permission;
use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\User;
use App\Services\PermissionService;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\get;

test('admin can view products inside a category', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'كنافة']);
    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'كنافة سادة',
        'price' => 120,
    ]);
    Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'كنافة نوتيلا',
        'price' => 170,
    ]);

    actingAs($admin)
        ->get(route('admin.categories.show', $category))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Categories/Show')
            ->where('category.name', 'كنافة')
            ->where('category.products_count', 2)
            ->has('products', 2)
            ->where('products.0.name', 'كنافة سادة')
            ->where('products.1.name', 'كنافة نوتيلا'));
});

test('admin can create and list categories', function () {
    $admin = User::factory()->admin()->create();

    actingAs($admin)
        ->post(route('admin.categories.store'), [
            'name' => 'كنافة',
            'description' => 'أشهر أنواع الكنافة',
            'sort_order' => 1,
            'is_active' => true,
        ])
        ->assertRedirect(route('admin.categories.index'));

    $category = Category::query()->where('name', 'كنافة')->first();

    expect($category)->not->toBeNull()
        ->and($category->sort_order)->toBe(1)
        ->and($category->is_active)->toBeTrue();

    actingAs($admin)
        ->get(route('admin.categories.index'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Categories/Index')
            ->has('categories', 1)
            ->where('categories.0.name', 'كنافة'));
});

test('admin can assign a product to a category', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'تورتات']);

    actingAs($admin)
        ->post(route('admin.products.store'), [
            'category_id' => $category->id,
            'name' => 'تورتة شوكولاتة',
            'description' => 'تورتة فاخرة',
            'price' => 350,
            'unit_type' => 'piece',
            'is_available' => true,
            'stock_quantity' => 10,
            'low_stock_threshold' => 5,
        ])
        ->assertRedirect(route('admin.products.index'));

    $product = Product::query()->where('name', 'تورتة شوكولاتة')->first();

    expect($product)->not->toBeNull()
        ->and($product->category_id)->toBe($category->id);
});

test('admin cannot delete a category that has products', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create();
    Product::factory()->create(['category_id' => $category->id]);

    actingAs($admin)
        ->delete(route('admin.categories.destroy', $category))
        ->assertRedirect(route('admin.categories.index'));

    assertModelExists($category);
});

test('staff without product permissions cannot mutate products from a category', function () {
    Role::factory()->create([
        'key' => 'category_viewer',
        'label' => 'عارض أقسام',
        'dashboard_route' => 'admin.dashboard',
    ]);

    app(PermissionService::class)->syncRole('category_viewer', [
        Permission::CategoriesView->value,
        Permission::DashboardView->value,
    ]);

    /** @var User $user */
    $user = User::factory()->create(['role' => 'category_viewer']);
    $category = Category::factory()->create();
    $product = Product::factory()->create(['category_id' => $category->id]);

    actingAs($user)
        ->get(route('admin.categories.show', $category))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Admin/Categories/Show')
            ->has('products', 0));

    actingAs($user)
        ->get(route('admin.products.create', ['category_id' => $category->id]))
        ->assertForbidden();

    actingAs($user)
        ->get(route('admin.products.edit', $product))
        ->assertForbidden();

    actingAs($user)
        ->delete(route('admin.products.destroy', $product))
        ->assertForbidden();
});

test('staff with product create can open create form for a category', function () {
    Role::factory()->create([
        'key' => 'category_editor',
        'label' => 'محرر أقسام',
        'dashboard_route' => 'admin.dashboard',
    ]);

    app(PermissionService::class)->syncRole('category_editor', [
        Permission::CategoriesView->value,
        Permission::ProductsView->value,
        Permission::ProductsCreate->value,
        Permission::DashboardView->value,
    ]);

    /** @var User $user */
    $user = User::factory()->create(['role' => 'category_editor']);
    $category = Category::factory()->create();

    actingAs($user)
        ->get(route('admin.products.create', ['category_id' => $category->id]))
        ->assertSuccessful();
});

test('storefront menu groups products by category', function () {
    $knafa = Category::factory()->create(['name' => 'كنافة', 'is_active' => true, 'sort_order' => 1]);
    $cakes = Category::factory()->create(['name' => 'تورتات', 'is_active' => true, 'sort_order' => 2]);

    Product::factory()->create([
        'name' => 'كنافة بالمكسرات',
        'category_id' => $knafa->id,
        'is_available' => true,
    ]);

    Product::factory()->create([
        'name' => 'تورتة فانيليا',
        'category_id' => $cakes->id,
        'is_available' => true,
    ]);

    get(route('storefront.menu'))
        ->assertSuccessful()
        ->assertInertia(fn ($page) => $page
            ->component('Storefront/Menu')
            ->has('products', 2)
            ->has('categories', 2)
            ->where('categories.0.label', 'كنافة')
            ->where('categories.1.label', 'تورتات'));
});
