<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportProductsRequest;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Http\Requests\Admin\UpdateProductRequest;
use App\Http\Requests\Admin\UpdateProductStockRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ActivityLogger;
use App\Services\ProductImportService;
use App\Services\StockService;
use App\Support\MediaUrl;
use App\Support\ProductPricing;
use App\Support\SimpleXlsx;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Products/Index', [
            'products' => Product::query()
                ->with('category')
                ->orderBy('name')
                ->get()
                ->map(fn (Product $product): array => $this->formatProductForList($product)),
        ]);
    }

    public function create(Request $request): Response
    {
        $defaultCategoryId = Category::query()
            ->where('is_active', true)
            ->whereKey($request->integer('category_id'))
            ->value('id');

        return Inertia::render('Admin/Products/Form', [
            'product' => null,
            'categories' => $this->categoryOptions(),
            'defaultCategoryId' => $defaultCategoryId,
        ]);
    }

    public function importTemplate(ProductImportService $imports): HttpResponse
    {
        $binary = SimpleXlsx::binary($imports->templateRows());

        return response($binary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="products-template.xlsx"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function import(ImportProductsRequest $request, ProductImportService $imports): RedirectResponse
    {
        $result = $imports->import($request->file('file'));
        $created = $result['created'];
        $updated = $result['updated'];
        $errors = $result['errors'];

        if ($created === 0 && $updated === 0) {
            return back()->withErrors([
                'file' => $this->importErrorMessage($errors),
            ]);
        }

        app(ActivityLogger::class)->log(
            action: 'product.imported',
            description: "Products imported from spreadsheet: {$created} created, {$updated} updated",
            properties: [
                'created' => $created,
                'updated' => $updated,
                'errors' => count($errors),
            ],
        );

        Inertia::flash('toast', [
            'type' => $errors === [] ? 'success' : 'warning',
            'message' => $this->importSummary($created, $updated),
        ]);

        $redirect = redirect()->route('admin.products.index');

        if ($errors !== []) {
            $redirect->withErrors([
                'file' => $this->importErrorMessage($errors),
            ]);
        }

        return $redirect;
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        $data = $this->productAttributes($request);

        $product = Product::query()->create($data);

        $this->storeUploadedImages($product, $request->file('images', []));
        $product->syncCoverImage();

        app(StockService::class)->syncAfterManualUpdate($product);

        app(ActivityLogger::class)->log(
            action: 'product.created',
            description: "Product created: {$product->name}",
            subject: $product,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Product created successfully.',
        ]);

        return redirect()->route('admin.products.index');
    }

    public function edit(Product $product): Response
    {
        $product->load('images');

        return Inertia::render('Admin/Products/Form', [
            'product' => $this->formatProductForForm($product),
            'categories' => $this->categoryOptions(),
            'defaultCategoryId' => null,
        ]);
    }

    public function update(UpdateProductRequest $request, Product $product): RedirectResponse
    {
        $data = $this->productAttributes($request);

        $previousStock = (float) $product->stock_quantity;

        $product->update($data);

        $this->removeImages($product, $request->input('remove_image_ids', []));
        $this->storeUploadedImages($product, $request->file('images', []));
        $product->syncCoverImage();

        app(StockService::class)->syncAfterManualUpdate($product->fresh(), $previousStock);

        app(ActivityLogger::class)->log(
            action: 'product.updated',
            description: "Product updated: {$product->name}",
            subject: $product,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Product updated successfully.',
        ]);

        return redirect()->route('admin.products.index');
    }

    public function updateStock(UpdateProductStockRequest $request, Product $product): RedirectResponse
    {
        $previousStock = (float) $product->stock_quantity;

        $product->update([
            'stock_quantity' => $request->validated('stock_quantity'),
        ]);

        app(StockService::class)->syncAfterManualUpdate($product->fresh(), $previousStock);

        app(ActivityLogger::class)->log(
            action: 'product.stock_updated',
            description: "Product stock updated: {$product->name} ({$previousStock} -> {$product->stock_quantity})",
            subject: $product,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Stock quantity updated successfully.',
        ]);

        return redirect()->route('admin.products.index');
    }

    public function toggleAvailability(Product $product): RedirectResponse
    {
        $product->update([
            'is_available' => ! $product->is_available,
        ]);

        $status = $product->is_available ? 'available' : 'unavailable';

        app(ActivityLogger::class)->log(
            action: 'product.availability_toggled',
            description: "Product availability toggled: {$product->name} -> {$status}",
            subject: $product,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $product->is_available
                ? 'Product is now available.'
                : 'Product is now unavailable.',
        ]);

        return redirect()->route('admin.products.index');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            Inertia::flash('toast', [
                'type' => 'error',
                'message' => 'Cannot delete a product that has been ordered.',
            ]);

            return redirect()->route('admin.products.index');
        }

        $name = $product->name;

        $this->deleteAllImages($product);
        $product->delete();

        app(ActivityLogger::class)->log(
            action: 'product.deleted',
            description: "Product deleted: {$name}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Product deleted successfully.',
        ]);

        return redirect()->route('admin.products.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProductForList(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'category' => $product->category ? [
                'id' => $product->category->id,
                'name' => $product->category->name,
            ] : null,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'image' => MediaUrl::resolve($product->image),
            'is_available' => $product->is_available,
            'stock_quantity' => $product->stock_quantity,
            'low_stock_threshold' => $product->low_stock_threshold,
            'is_low_stock' => $product->isLowStock(),
            'is_out_of_stock' => $product->isOutOfStock(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function formatProductForForm(Product $product): array
    {
        return [
            'id' => $product->id,
            'category_id' => $product->category_id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'sizes' => app(ProductPricing::class)->normalizedSizes($product),
            'image' => MediaUrl::resolve($product->image),
            'images' => $product->images->map(fn (ProductImage $image): array => [
                'id' => $image->id,
                'url' => MediaUrl::resolve($image->path),
            ])->values()->all(),
            'is_available' => $product->is_available,
        ];
    }

    /**
     * Sizes are always sent in full by the admin form, so a missing list clears them.
     *
     * @return array<string, mixed>
     */
    private function productAttributes(StoreProductRequest|UpdateProductRequest $request): array
    {
        $attributes = $request->safe()->except(['images', 'remove_image_ids']);

        $attributes['sizes'] = collect($attributes['sizes'] ?? [])
            ->map(fn (array $size): array => [
                'id' => (string) $size['id'],
                'label' => trim((string) $size['label']),
                'price' => round((float) $size['price'], 2),
            ])
            ->values()
            ->all();

        return $attributes;
    }

    /**
     * @param  list<UploadedFile>|null  $files
     */
    private function storeUploadedImages(Product $product, ?array $files): void
    {
        if ($files === null || $files === []) {
            return;
        }

        $nextSortOrder = (int) $product->images()->max('sort_order') + 1;

        foreach ($files as $file) {
            if (! $file instanceof UploadedFile) {
                continue;
            }

            $product->images()->create([
                'path' => $file->store('products', 'public'),
                'sort_order' => $nextSortOrder++,
            ]);
        }
    }

    /**
     * @param  list<int|string>|null  $imageIds
     */
    private function removeImages(Product $product, ?array $imageIds): void
    {
        if ($imageIds === null || $imageIds === []) {
            return;
        }

        $product->images()
            ->whereIn('id', $imageIds)
            ->get()
            ->each(function (ProductImage $image): void {
                Storage::disk('public')->delete($image->path);
                $image->delete();
            });
    }

    private function deleteAllImages(Product $product): void
    {
        $product->load('images');

        foreach ($product->images as $image) {
            Storage::disk('public')->delete($image->path);
        }

        if ($product->image && ! $product->images->contains('path', $product->image)) {
            Storage::disk('public')->delete($product->image);
        }
    }

    /**
     * @param  list<string>  $errors
     */
    private function importErrorMessage(array $errors): string
    {
        if ($errors === []) {
            return 'لم يتم استيراد أي منتج.';
        }

        $shown = array_slice($errors, 0, 12);
        $message = implode("\n", $shown);
        $remaining = count($errors) - count($shown);

        if ($remaining > 0) {
            $message .= "\nو{$remaining} صفوف أخرى فيها أخطاء.";
        }

        return $message;
    }

    private function importSummary(int $created, int $updated): string
    {
        if ($created > 0 && $updated > 0) {
            return "تم استيراد الشيت: {$created} منتجات جديدة و {$updated} تحديث.";
        }

        if ($created > 0) {
            return "تم إضافة {$created} منتجات من الشيت.";
        }

        return "تم تحديث {$updated} منتجات من الشيت.";
    }

    /**
     * @return list<array{id: int, name: string}>
     */
    private function categoryOptions(): array
    {
        return Category::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Category $category): array => [
                'id' => $category->id,
                'name' => $category->name,
            ])
            ->values()
            ->all();
    }
}
