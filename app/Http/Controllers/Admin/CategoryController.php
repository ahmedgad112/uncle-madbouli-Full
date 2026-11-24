<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use App\Support\MediaUrl;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Categories/Index', [
            'categories' => Category::query()
                ->withCount('products')
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get()
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'name' => $category->name,
                    'description' => $category->description,
                    'sort_order' => $category->sort_order,
                    'is_active' => $category->is_active,
                    'products_count' => $category->products_count,
                ]),
        ]);
    }

    public function show(Category $category): Response
    {
        $canViewProducts = request()->user()?->can(Permission::ProductsView->value) ?? false;

        if ($canViewProducts) {
            $category->load(['products' => fn ($query) => $query->orderBy('name')]);
        }

        return Inertia::render('Admin/Categories/Show', [
            'category' => [
                'id' => $category->id,
                'name' => $category->name,
                'description' => $category->description,
                'sort_order' => $category->sort_order,
                'is_active' => $category->is_active,
                'products_count' => $canViewProducts
                    ? $category->products->count()
                    : $category->products()->count(),
            ],
            'products' => $canViewProducts
                ? $category->products->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'description' => $product->description,
                    'price' => $product->price,
                    'unit_type' => $product->unit_type->value,
                    'image' => MediaUrl::resolve($product->image),
                    'is_available' => $product->is_available,
                ])->values()->all()
                : [],
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create($request->validated());

        app(ActivityLogger::class)->log(
            action: 'category.created',
            description: "Category created: {$category->name}",
            subject: $category,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Category created successfully.',
        ]);

        return redirect()->route('admin.categories.index');
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        app(ActivityLogger::class)->log(
            action: 'category.updated',
            description: "Category updated: {$category->name}",
            subject: $category,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Category updated successfully.',
        ]);

        return redirect()->route('admin.categories.index');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cannot delete a category that has products.',
            ]);

            return redirect()->route('admin.categories.index');
        }

        $name = $category->name;

        $category->delete();

        app(ActivityLogger::class)->log(
            action: 'category.deleted',
            description: "Category deleted: {$name}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Category deleted successfully.',
        ]);

        return redirect()->route('admin.categories.index');
    }
}
