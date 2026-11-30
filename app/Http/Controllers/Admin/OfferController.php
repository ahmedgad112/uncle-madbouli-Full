<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreOfferRequest;
use App\Http\Requests\Admin\UpdateOfferRequest;
use App\Models\Offer;
use App\Models\Product;
use App\Services\ActivityLogger;
use App\Support\MediaUrl;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OfferController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Admin/Offers/Index', [
            'offers' => Offer::query()
                ->with(['products' => fn ($query) => $query->select('products.id', 'name', 'price', 'unit_type')->orderBy('name')])
                ->withCount('products')
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Offer $offer): array => $this->formatOffer($offer)),
            'products' => Product::query()
                ->orderBy('name')
                ->get(['id', 'name', 'price', 'unit_type'])
                ->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'price' => $product->price,
                    'unit_type' => $product->unit_type->value,
                ]),
        ]);
    }

    public function store(StoreOfferRequest $request): RedirectResponse
    {
        $validated = $request->validated();

        $offer = DB::transaction(function () use ($validated): Offer {
            $offer = Offer::query()->create([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'image' => $this->storedImagePath($validated['image'] ?? null),
                'is_active' => $validated['is_active'],
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
            ]);

            $offer->syncProducts($validated['products']);

            return $offer;
        });

        $this->forgetStorefrontOffers();

        app(ActivityLogger::class)->log(
            action: 'offer.created',
            description: "Offer created: {$offer->title}",
            subject: $offer,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم إنشاء العرض بنجاح.',
        ]);

        return redirect()->route('admin.offers.index');
    }

    public function update(UpdateOfferRequest $request, Offer $offer): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($offer, $validated): void {
            $offer->update([
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'image' => $this->replaceImage($offer, $validated),
                'is_active' => $validated['is_active'],
                'starts_at' => $validated['starts_at'] ?? null,
                'ends_at' => $validated['ends_at'] ?? null,
            ]);

            $offer->syncProducts($validated['products']);
        });

        $this->forgetStorefrontOffers();

        app(ActivityLogger::class)->log(
            action: 'offer.updated',
            description: "Offer updated: {$offer->title}",
            subject: $offer,
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم تحديث العرض بنجاح.',
        ]);

        return redirect()->route('admin.offers.index');
    }

    public function destroy(Offer $offer): RedirectResponse
    {
        $title = $offer->title;
        $image = $offer->image;

        $offer->delete();
        $this->deleteStoredImage($image);
        $this->forgetStorefrontOffers();

        app(ActivityLogger::class)->log(
            action: 'offer.deleted',
            description: "Offer deleted: {$title}",
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'تم حذف العرض بنجاح.',
        ]);

        return redirect()->route('admin.offers.index');
    }

    /**
     * @return array{
     *     id: int,
     *     title: string,
     *     description: string|null,
     *     price: string,
     *     is_active: bool,
     *     starts_at: string|null,
     *     ends_at: string|null,
     *     is_currently_active: bool,
     *     products_count: int,
     *     image: string|null,
     *     original_total: float,
     *     products: list<array{id: int, name: string, price: string, unit_type: string, quantity: float}>
     * }
     */
    private function formatOffer(Offer $offer): array
    {
        return [
            'id' => $offer->id,
            'title' => $offer->title,
            'description' => $offer->description,
            'price' => $offer->price,
            'image' => MediaUrl::resolve($offer->image),
            'is_active' => $offer->is_active,
            'starts_at' => $offer->starts_at?->toIso8601String(),
            'ends_at' => $offer->ends_at?->toIso8601String(),
            'is_currently_active' => $offer->isCurrentlyActive(),
            'products_count' => $offer->products_count,
            'original_total' => $offer->productsOriginalTotal(),
            'products' => $offer->products->map(fn (Product $product): array => [
                'id' => $product->id,
                'name' => $product->name,
                'price' => $product->price,
                'unit_type' => $product->unit_type->value,
                'quantity' => $offer->productQuantity($product),
            ])->values()->all(),
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function replaceImage(Offer $offer, array $validated): ?string
    {
        $current = $offer->image;
        $uploaded = $validated['image'] ?? null;

        if ($uploaded instanceof UploadedFile) {
            $this->deleteStoredImage($current);

            return $uploaded->store('offers', 'public');
        }

        if (($validated['remove_image'] ?? false) === true) {
            $this->deleteStoredImage($current);

            return null;
        }

        return $current;
    }

    private function storedImagePath(mixed $image): ?string
    {
        if (! $image instanceof UploadedFile) {
            return null;
        }

        return $image->store('offers', 'public');
    }

    private function deleteStoredImage(?string $path): void
    {
        if ($path === null || $path === '') {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function forgetStorefrontOffers(): void
    {
        Cache::forget('storefront.offers');
        Cache::forget('storefront.home.catalog');
    }
}
