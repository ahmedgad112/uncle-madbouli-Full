<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Addon;
use App\Models\Branch;
use App\Models\Category;
use App\Models\Governorate;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductReview;
use App\Support\MediaUrl;
use App\Support\ProductPricing;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Inertia\Response;

class StorefrontController extends Controller
{
    public const HOME_TESTIMONIALS_CACHE_KEY = 'storefront.home.testimonials';

    /**
     * @var list<array{name: string, category: string}>
     */
    private const BEST_SELLERS = [
        ['name' => 'سجق', 'category' => 'فطائر اللحوم'],
        ['name' => 'ميكس جبن', 'category' => 'فطائر الجبن'],
        ['name' => 'نوتيلا', 'category' => 'فطائر الحلو'],
        ['name' => 'فطير مشلتت', 'category' => 'فطير مشلتت'],
    ];

    public function home(): Response
    {
        $catalog = $this->rememberStorefront('storefront.home.catalog', function (): array {
            $categories = Category::query()
                ->where('is_active', true)
                ->whereHas('products', fn ($query) => $query->where('is_available', true))
                ->withCount(['products' => fn ($query) => $query->where('is_available', true)])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'image'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'label' => $category->name,
                    'image' => $category->image_url,
                    'products_count' => $category->products_count,
                ])
                ->values()
                ->all();

            $featuredProducts = $this->featuredBestSellers();

            $featuredOffers = Offer::query()
                ->currentlyActive()
                ->with(['products' => fn ($query) => $query->where('is_available', true)->orderBy('name')])
                ->orderByDesc('created_at')
                ->limit(4)
                ->get()
                ->map(function (Offer $offer): array {
                    $formatted = $this->formatOffer($offer);

                    return [
                        'id' => $formatted['id'],
                        'title' => $formatted['title'],
                        'description' => $formatted['description'],
                        'price' => $formatted['price'],
                        'original_total' => $formatted['original_total'],
                        'image_url' => $formatted['image'],
                    ];
                })
                ->values()
                ->all();

            return [
                'categories' => $categories,
                'featuredProducts' => $featuredProducts,
                'featuredOffers' => $featuredOffers,
            ];
        });

        return Inertia::render('Storefront/Home', [
            'testimonials' => $this->storefrontTestimonials(),
            'categories' => $catalog['categories'],
            'featuredProducts' => $catalog['featuredProducts'],
            'featuredOffers' => $catalog['featuredOffers'],
        ]);
    }

    public function about(): Response
    {
        return Inertia::render('Storefront/About');
    }

    public function contact(): Response
    {
        return Inertia::render('Storefront/Contact');
    }

    public function track(Request $request): Response
    {
        $orderNumber = $request->string('order')->trim()->toString();

        return Inertia::render('Storefront/Track', [
            'orderNumber' => $orderNumber !== '' ? $orderNumber : null,
            'lookupUrl' => route('customer.orders.index'),
            'loginUrl' => route('customer.login'),
            'isAuthenticated' => auth('customer')->check(),
        ]);
    }

    public function menu(Request $request): Response
    {
        $catalog = $this->rememberStorefront('storefront.menu.catalog', function (): array {
            $products = Product::query()
                ->where('is_available', true)
                ->with(['category:id,name', 'images:id,product_id,path,sort_order'])
                ->withAvg('reviews as average_rating', 'rating')
                ->withCount('reviews as reviews_count')
                ->orderBy('name')
                ->get()
                ->map(fn (Product $product): array => $this->formatProduct($product, withGallery: false))
                ->values()
                ->all();

            $categories = Category::query()
                ->where('is_active', true)
                ->whereHas('products', fn ($query) => $query->where('is_available', true))
                ->orderBy('sort_order')
                ->orderBy('name')
                ->get(['id', 'name', 'image'])
                ->map(fn (Category $category): array => [
                    'id' => $category->id,
                    'label' => $category->name,
                    'image' => $category->image_url,
                ])
                ->values()
                ->all();

            return [
                'products' => $products,
                'categories' => $categories,
            ];
        });

        return Inertia::render('Storefront/Menu', [
            'products' => $catalog['products'],
            'categories' => $catalog['categories'],
            'filters' => [
                'q' => $request->string('q')->trim()->toString(),
                'category' => $request->integer('category') ?: null,
            ],
        ]);
    }

    public function branches(): Response
    {
        return Inertia::render('Storefront/Branches', [
            'groups' => $this->storefrontBranchGroups(),
        ]);
    }

    public function offers(): Response
    {
        $offers = $this->rememberStorefront('storefront.offers', function (): array {
            return Offer::query()
                ->currentlyActive()
                ->with(['products' => fn ($query) => $query->where('is_available', true)->orderBy('name')])
                ->whereHas('products', fn ($query) => $query->where('is_available', true), '>=', 2)
                ->orderByDesc('created_at')
                ->get()
                ->map(fn (Offer $offer): array => $this->formatOffer($offer))
                ->values()
                ->all();
        });

        return Inertia::render('Storefront/Offers', [
            'offers' => $offers,
        ]);
    }

    public function show(Product $product): Response
    {
        abort_unless($product->is_available, 404);

        $product->load(['images', 'category:id,name']);
        $product->loadCount(['reviews as reviews_count']);
        $product->loadAvg(['reviews as average_rating'], 'rating');

        $bestSellers = $this->bestSellerProducts($product);
        $excludeIds = $bestSellers->pluck('id')->push($product->id);

        $reviews = $product->reviews()
            ->with('customer:id,name')
            ->latest()
            ->limit(20)
            ->get()
            ->map(fn ($review): array => [
                'id' => $review->id,
                'rating' => $review->rating,
                'comment' => $review->comment,
                'customer_name' => $review->customer?->name ?? 'عميل',
                'created_at' => $review->created_at?->toIso8601String(),
            ])
            ->values()
            ->all();

        $otherProducts = Product::query()
            ->where('is_available', true)
            ->whereKeyNot($excludeIds)
            ->with(['images:id,product_id,path,sort_order'])
            ->withAvg('reviews as average_rating', 'rating')
            ->withCount('reviews as reviews_count')
            ->orderBy('name')
            ->limit(8)
            ->get()
            ->map(fn (Product $item): array => $this->formatProduct($item, withGallery: false))
            ->values()
            ->all();

        $formattedProduct = $this->formatProduct($product, withGallery: true);
        $formattedProduct['addons'] = $formattedProduct['allows_addons']
            ? $this->activeAddons()
            : [];

        return Inertia::render('Storefront/ProductDetail', [
            'product' => $formattedProduct,
            'reviews' => $reviews,
            'bestSellers' => $bestSellers
                ->map(fn (Product $item): array => $this->formatProduct($item, withSalesCount: true, withGallery: false))
                ->values()
                ->all(),
            'otherProducts' => $otherProducts,
        ]);
    }

    /**
     * @return list<array{id: int|null, name: string, branches: list<array{id: int, name: string, phone: string|null, address: string|null, map_url: string|null}>}>
     */
    private function storefrontBranchGroups(): array
    {
        $groups = Governorate::query()
            ->whereHas('branches', fn ($query) => $query->where('is_active', true))
            ->with(['branches' => fn ($query) => $query->where('is_active', true)->orderBy('name')])
            ->ordered()
            ->get()
            ->map(fn (Governorate $governorate): array => [
                'id' => $governorate->id,
                'name' => $governorate->name,
                'branches' => $governorate->branches
                    ->map(fn (Branch $branch): array => $this->formatStorefrontBranch($branch))
                    ->values()
                    ->all(),
            ]);

        $ungrouped = Branch::query()
            ->where('is_active', true)
            ->whereNull('governorate_id')
            ->orderBy('name')
            ->get()
            ->map(fn (Branch $branch): array => $this->formatStorefrontBranch($branch))
            ->values()
            ->all();

        if ($ungrouped !== []) {
            $groups->push([
                'id' => null,
                'name' => 'فروع أخرى',
                'branches' => $ungrouped,
            ]);
        }

        return $groups->values()->all();
    }

    /**
     * @return array{id: int, name: string, phone: string|null, address: string|null, map_url: string|null}
     */
    private function formatStorefrontBranch(Branch $branch): array
    {
        return [
            'id' => $branch->id,
            'name' => $branch->name,
            'phone' => $branch->phone,
            'address' => $branch->address,
            'map_url' => $branch->map_url,
        ];
    }

    /**
     * @return list<array{name: string, role: string, text: string, rating: int}>
     */
    private function storefrontTestimonials(): array
    {
        return $this->rememberStorefront(self::HOME_TESTIMONIALS_CACHE_KEY, function (): array {
            return ProductReview::query()
                ->forStorefront()
                ->with(['customer:id,name', 'product:id,name'])
                ->latest()
                ->limit(6)
                ->get()
                ->map(fn (ProductReview $review): array => [
                    'name' => $review->customer?->name ?? 'عميل',
                    'role' => $review->product?->name
                        ? 'تقييم '.$review->product->name
                        : 'عميل',
                    'text' => (string) $review->comment,
                    'rating' => $review->rating,
                ])
                ->values()
                ->all();
        });
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function rememberStorefront(string $key, callable $callback): mixed
    {
        if (app()->runningUnitTests()) {
            return $callback();
        }

        return Cache::flexible($key, [30, 90], $callback);
    }

    /**
     * @return Collection<int, Product>
     */
    private function bestSellerProducts(Product $product): Collection
    {
        return Product::query()
            ->where('is_available', true)
            ->where('id', '!=', $product->id)
            ->whereHas('orderItems')
            ->with(['images:id,product_id,path,sort_order'])
            ->withCount('orderItems as sales_count')
            ->withAvg('reviews as average_rating', 'rating')
            ->withCount('reviews as reviews_count')
            ->orderByDesc('sales_count')
            ->limit(4)
            ->get();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function featuredBestSellers(): array
    {
        $products = [];

        foreach (self::BEST_SELLERS as $bestSeller) {
            $product = Product::query()
                ->where('is_available', true)
                ->where('name', $bestSeller['name'])
                ->whereHas('category', fn ($query) => $query->where('name', $bestSeller['category']))
                ->with(['images:id,product_id,path,sort_order', 'category:id,name'])
                ->orderBy('id')
                ->first();

            if ($product === null) {
                continue;
            }

            $products[] = $this->formatProduct($product, withGallery: false, isBestSeller: true);
        }

        return $products;
    }

    /**
     * @return array{
     *     id: int,
     *     name: string,
     *     description: string|null,
     *     price: string,
     *     unit_type: string,
     *     category_id: int|null,
     *     category_name: string|null,
     *     is_best_seller: bool,
     *     image: string|null,
     *     images?: list<string>,
     *     stock_quantity: float,
     *     is_low_stock: bool,
     *     is_out_of_stock: bool,
     *     low_stock_threshold: int,
     *     average_rating: float|null,
     *     reviews_count: int,
     *     sales_count?: int,
     *     sizes: list<array{id: string, label: string, price: float}>,
     *     allows_addons: bool
     * }
     */
    private function formatProduct(Product $product, bool $withSalesCount = false, bool $withGallery = true, bool $isBestSeller = false): array
    {
        $product->loadMissing(['images', 'category']);

        $imageUrls = $product->imageUrls();
        $pricing = app(ProductPricing::class);

        $data = [
            'id' => $product->id,
            'name' => $product->name,
            'description' => $product->description,
            'price' => $product->price,
            'unit_type' => $product->unit_type->value,
            'category_id' => $product->category_id,
            'category_name' => $product->category?->name,
            'is_best_seller' => $isBestSeller || collect(self::BEST_SELLERS)->contains(
                fn (array $item): bool => $item['name'] === $product->name
                    && $item['category'] === $product->category?->name
            ),
            'image' => $imageUrls[0] ?? null,
            'stock_quantity' => (float) $product->stock_quantity,
            'is_low_stock' => $product->isLowStock(),
            'is_out_of_stock' => $product->isOutOfStock(),
            'low_stock_threshold' => $product->low_stock_threshold,
            'average_rating' => $product->average_rating !== null
                ? round((float) $product->average_rating, 1)
                : null,
            'reviews_count' => (int) ($product->reviews_count ?? 0),
            'sizes' => $pricing->normalizedSizes($product),
            'allows_addons' => $pricing->allowsAddons($product),
        ];

        if ($withGallery) {
            $data['images'] = $imageUrls;
        }

        if ($withSalesCount) {
            $data['sales_count'] = (int) ($product->sales_count ?? 0);
        }

        return $data;
    }

    /**
     * @return list<array{id: int, name: string, price: float}>
     */
    private function activeAddons(): array
    {
        return Addon::query()
            ->active()
            ->get(['id', 'name', 'price'])
            ->map(fn (Addon $addon): array => [
                'id' => $addon->id,
                'name' => $addon->name,
                'price' => (float) $addon->price,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     id: int,
     *     title: string,
     *     description: string|null,
     *     price: string,
     *     original_total: float,
     *     image: string|null,
     *     products: list<array{id: int, name: string, price: string, image: string|null, quantity: float, unit_type: string}>
     * }
     */
    private function formatOffer(Offer $offer): array
    {
        $products = $offer->products->map(fn (Product $product): array => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => $product->price,
            'image' => MediaUrl::resolve($product->image),
            'quantity' => $offer->productQuantity($product),
            'unit_type' => $product->unit_type->value,
        ])->values()->all();

        return [
            'id' => $offer->id,
            'title' => $offer->title,
            'description' => $offer->description,
            'price' => $offer->price,
            'original_total' => $offer->productsOriginalTotal(),
            'image' => MediaUrl::resolve($offer->coverImagePath()),
            'products' => $products,
        ];
    }
}
