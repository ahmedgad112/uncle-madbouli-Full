<?php

namespace App\Services;

use App\Models\Offer;
use App\Models\Product;
use App\Support\MediaUrl;
use App\Support\ProductPricing;
use Illuminate\Contracts\Session\Session;
use Illuminate\Validation\ValidationException;

class CartService
{
    private const SESSION_KEY = 'cart';

    private const OFFERS_SESSION_KEY = 'cart_offers';

    public function __construct(
        private Session $session,
        private ProductPricing $pricing,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function items(): array
    {
        return [
            ...$this->productItems(),
            ...$this->offerItems(),
        ];
    }

    /**
     * @return array{count: int, subtotal: float, items: list<array<string, mixed>>}
     */
    public function summary(): array
    {
        $items = $this->items();

        return [
            'count' => (int) collect($items)->sum('quantity'),
            'subtotal' => round(collect($items)->sum('total_price'), 2),
            'items' => $items,
        ];
    }

    /**
     * @param  list<int>  $addonIds
     */
    public function add(
        int $productId,
        float $quantity,
        ?string $sizeId = null,
        array $addonIds = [],
        string $notes = '',
    ): void {
        $product = Product::query()->with('category')->findOrFail($productId);
        $pricing = $this->pricing->resolve($product, $sizeId, $addonIds);
        $notes = trim($notes);
        $lineKey = $this->pricing->lineKey(
            $product->id,
            $pricing['size_id'],
            collect($pricing['addons'])->pluck('id')->all(),
            $notes,
        );

        $cart = $this->rawProductLines();
        $current = (float) ($cart[$lineKey]['quantity'] ?? 0);

        app(StockService::class)->validateCartQuantity($product, $quantity, $current);

        $cart[$lineKey] = [
            'product_id' => $product->id,
            'quantity' => $current + $quantity,
            'size_id' => $pricing['size_id'],
            'addon_ids' => collect($pricing['addons'])->pluck('id')->values()->all(),
            'notes' => $notes,
        ];

        $this->session->put(self::SESSION_KEY, $cart);
    }

    public function addOffer(int $offerId, int $quantity = 1): void
    {
        $offer = Offer::query()
            ->currentlyActive()
            ->with(['products' => fn ($query) => $query->where('is_available', true)->where('stock_quantity', '>', 0)])
            ->findOrFail($offerId);

        if ($offer->products->count() < 2) {
            throw ValidationException::withMessages([
                'offer_id' => 'هذا العرض غير متاح حالياً.',
            ]);
        }

        $offers = $this->rawOfferItems();
        $current = (int) ($offers[$offerId] ?? 0);
        $nextQuantity = $current + max(1, $quantity);

        foreach ($offer->products as $product) {
            app(StockService::class)->validateCartQuantity(
                $product,
                $nextQuantity * $offer->productQuantity($product),
                0,
            );
        }

        $offers[$offerId] = $nextQuantity;
        $this->session->put(self::OFFERS_SESSION_KEY, $offers);
    }

    public function update(string $lineKey, float $quantity): void
    {
        $cart = $this->rawProductLines();

        if (! isset($cart[$lineKey])) {
            throw ValidationException::withMessages([
                'line_key' => 'العنصر غير موجود في السلة.',
            ]);
        }

        if ($quantity <= 0) {
            unset($cart[$lineKey]);
            $this->session->put(self::SESSION_KEY, $cart);

            return;
        }

        $product = Product::query()->findOrFail((int) $cart[$lineKey]['product_id']);
        app(StockService::class)->validateCartQuantity($product, $quantity, 0);

        $cart[$lineKey]['quantity'] = $quantity;
        $this->session->put(self::SESSION_KEY, $cart);
    }

    /**
     * @deprecated Prefer update() with line_key. Kept for simple product lines.
     */
    public function updateByProductId(int $productId, float $quantity): void
    {
        $this->update((string) $productId, $quantity);
    }

    public function updateOffer(int $offerId, int $quantity): void
    {
        $offers = $this->rawOfferItems();

        if ($quantity <= 0) {
            unset($offers[$offerId]);
            $this->session->put(self::OFFERS_SESSION_KEY, $offers);

            return;
        }

        $offer = Offer::query()
            ->currentlyActive()
            ->with('products')
            ->findOrFail($offerId);

        foreach ($offer->products as $product) {
            app(StockService::class)->validateCartQuantity(
                $product,
                $quantity * $offer->productQuantity($product),
                0,
            );
        }

        $offers[$offerId] = $quantity;
        $this->session->put(self::OFFERS_SESSION_KEY, $offers);
    }

    public function remove(string $lineKey): void
    {
        $cart = $this->rawProductLines();
        unset($cart[$lineKey]);

        $this->session->put(self::SESSION_KEY, $cart);
    }

    /**
     * @deprecated Prefer remove() with line_key. Kept for simple product lines.
     */
    public function removeByProductId(int $productId): void
    {
        $this->remove((string) $productId);
    }

    public function removeOffer(int $offerId): void
    {
        $offers = $this->rawOfferItems();
        unset($offers[$offerId]);

        $this->session->put(self::OFFERS_SESSION_KEY, $offers);
    }

    public function clear(): void
    {
        $this->session->forget(self::SESSION_KEY);
        $this->session->forget(self::OFFERS_SESSION_KEY);
    }

    public function isEmpty(): bool
    {
        return $this->items() === [];
    }

    /**
     * @return list<array{
     *     product: Product,
     *     quantity: float,
     *     unit_price: float,
     *     total_price: float,
     *     size_id: string|null,
     *     size_label: string|null,
     *     addons: list<array{id: int, name: string, price: float}>,
     *     notes: string|null
     * }>
     */
    public function validatedItems(): array
    {
        $items = [];

        foreach ($this->productItems() as $item) {
            $product = Product::query()->with('category')->findOrFail($item['product_id']);
            $quantity = (float) $item['quantity'];
            $unitPrice = (float) $item['unit_price'];

            $items[] = [
                'product' => $product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total_price' => round($quantity * $unitPrice, 2),
                'size_id' => $item['size_id'],
                'size_label' => $item['size_label'],
                'addons' => $item['addons'],
                'notes' => $item['notes'] !== '' ? $item['notes'] : null,
            ];
        }

        foreach ($this->expandOffersForCheckout() as $item) {
            $items[] = [
                ...$item,
                'size_id' => null,
                'size_label' => null,
                'addons' => [],
                'notes' => null,
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function productItems(): array
    {
        $cart = $this->rawProductLines();

        if ($cart === []) {
            return [];
        }

        $productIds = collect($cart)->pluck('product_id')->unique()->values()->all();

        $products = Product::query()
            ->with('category')
            ->whereIn('id', $productIds)
            ->where('is_available', true)
            ->where('stock_quantity', '>', 0)
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($cart as $lineKey => $line) {
            $product = $products->get($line['product_id']);

            if ($product === null) {
                continue;
            }

            try {
                $pricing = $this->pricing->resolve(
                    $product,
                    $line['size_id'],
                    $line['addon_ids'],
                );
            } catch (ValidationException) {
                continue;
            }

            $qty = (float) $line['quantity'];
            $unitPrice = $pricing['unit_price'];
            $addonNames = collect($pricing['addons'])->pluck('name')->all();

            $items[] = [
                'type' => 'product',
                'line_key' => (string) $lineKey,
                'product_id' => $product->id,
                'offer_id' => null,
                'name' => $product->name,
                'unit_type' => $product->unit_type->value,
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'total_price' => round($qty * $unitPrice, 2),
                'image' => MediaUrl::resolve($product->image),
                'max_quantity' => (float) $product->stock_quantity,
                'products' => [],
                'original_total' => null,
                'size_id' => $pricing['size_id'],
                'size_label' => $pricing['size_label'],
                'addons' => $pricing['addons'],
                'addon_names' => $addonNames,
                'notes' => $line['notes'],
            ];
        }

        return $items;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function offerItems(): array
    {
        $offersCart = $this->rawOfferItems();

        if ($offersCart === []) {
            return [];
        }

        $offers = Offer::query()
            ->currentlyActive()
            ->with(['products' => fn ($query) => $query->where('is_available', true)->where('stock_quantity', '>', 0)])
            ->whereIn('id', array_keys($offersCart))
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($offersCart as $offerId => $quantity) {
            $offer = $offers->get($offerId);

            if ($offer === null || $offer->products->count() < 2) {
                continue;
            }

            $qty = (int) $quantity;
            $unitPrice = (float) $offer->price;

            $items[] = [
                'type' => 'offer',
                'line_key' => 'offer:'.$offer->id,
                'product_id' => null,
                'offer_id' => $offer->id,
                'name' => $offer->title,
                'unit_type' => 'offer',
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'total_price' => round($qty * $unitPrice, 2),
                'image' => MediaUrl::resolve($offer->products->first()?->image),
                'max_quantity' => max(1, $offer->maxAvailablePackages()),
                'products' => $offer->products->map(fn (Product $product): array => [
                    'id' => $product->id,
                    'name' => $product->name,
                    'quantity' => $offer->productQuantity($product),
                    'unit_type' => $product->unit_type->value,
                ])->values()->all(),
                'original_total' => $offer->productsOriginalTotal(),
                'size_id' => null,
                'size_label' => null,
                'addons' => [],
                'addon_names' => [],
                'notes' => '',
            ];
        }

        return $items;
    }

    /**
     * @return list<array{product: Product, quantity: float, unit_price: float, total_price: float}>
     */
    private function expandOffersForCheckout(): array
    {
        $offersCart = $this->rawOfferItems();

        if ($offersCart === []) {
            return [];
        }

        $offers = Offer::query()
            ->currentlyActive()
            ->with(['products' => fn ($query) => $query->where('is_available', true)->where('stock_quantity', '>', 0)])
            ->whereIn('id', array_keys($offersCart))
            ->get()
            ->keyBy('id');

        $items = [];

        foreach ($offersCart as $offerId => $quantity) {
            $offer = $offers->get($offerId);

            if ($offer === null || $offer->products->count() < 2) {
                continue;
            }

            $packageQty = (int) $quantity;
            $products = $offer->products;
            $originalTotal = $offer->productsOriginalTotal();
            $offerPrice = (float) $offer->price;
            $allocated = 0.0;
            $lastIndex = $products->count() - 1;

            foreach ($products->values() as $index => $product) {
                $productQty = $offer->productQuantity($product);
                $lineQty = $packageQty * $productQty;
                $lineOriginal = (float) $product->price * $productQty;

                if ($index === $lastIndex) {
                    $lineTotal = round(($offerPrice * $packageQty) - $allocated, 2);
                } else {
                    $share = $originalTotal > 0
                        ? ($lineOriginal / $originalTotal)
                        : (1 / $products->count());
                    $lineTotal = round($offerPrice * $packageQty * $share, 2);
                    $allocated += $lineTotal;
                }

                $unitPrice = $lineQty > 0 ? round($lineTotal / $lineQty, 2) : 0.0;

                $items[] = [
                    'product' => $product,
                    'quantity' => $lineQty,
                    'unit_price' => $unitPrice,
                    'total_price' => $lineTotal,
                ];
            }
        }

        return $items;
    }

    /**
     * @return array<string, array{product_id: int, quantity: float, size_id: string|null, addon_ids: list<int>, notes: string}>
     */
    private function rawProductLines(): array
    {
        /** @var mixed $cart */
        $cart = $this->session->get(self::SESSION_KEY);

        if (! is_array($cart) || $cart === []) {
            return [];
        }

        $normalized = [];

        foreach ($cart as $key => $value) {
            if (is_array($value) && isset($value['product_id'], $value['quantity'])) {
                $normalized[(string) $key] = [
                    'product_id' => (int) $value['product_id'],
                    'quantity' => (float) $value['quantity'],
                    'size_id' => isset($value['size_id']) && $value['size_id'] !== ''
                        ? (string) $value['size_id']
                        : null,
                    'addon_ids' => collect($value['addon_ids'] ?? [])
                        ->map(fn ($id): int => (int) $id)
                        ->filter()
                        ->values()
                        ->all(),
                    'notes' => trim((string) ($value['notes'] ?? '')),
                ];

                continue;
            }

            // Legacy format: product_id => quantity
            if (is_numeric($key) && (is_numeric($value) || is_int($value) || is_float($value))) {
                $productId = (int) $key;
                $normalized[(string) $productId] = [
                    'product_id' => $productId,
                    'quantity' => (float) $value,
                    'size_id' => null,
                    'addon_ids' => [],
                    'notes' => '',
                ];
            }
        }

        return $normalized;
    }

    /**
     * @return array<int, int>
     */
    private function rawOfferItems(): array
    {
        /** @var array<int, int>|null $offers */
        $offers = $this->session->get(self::OFFERS_SESSION_KEY);

        return is_array($offers) ? $offers : [];
    }
}
