<?php

namespace App\Support;

use App\Models\Addon;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ProductPricing
{
    /**
     * @param  list<int>  $addonIds
     * @return array{
     *     size_id: string|null,
     *     size_label: string|null,
     *     size_price: float,
     *     addons: list<array{id: int, name: string, price: float}>,
     *     unit_price: float
     * }
     */
    public function resolve(Product $product, ?string $sizeId = null, array $addonIds = []): array
    {
        $size = $this->resolveSize($product, $sizeId);
        $addons = $this->resolveAddons($product, $addonIds);

        $sizePrice = $size['price'];
        $addonsTotal = round(collect($addons)->sum('price'), 2);

        return [
            'size_id' => $size['id'],
            'size_label' => $size['label'],
            'size_price' => $sizePrice,
            'addons' => $addons,
            'unit_price' => round($sizePrice + $addonsTotal, 2),
        ];
    }

    /**
     * @return array{id: string|null, label: string|null, price: float}
     */
    public function resolveSize(Product $product, ?string $sizeId = null): array
    {
        $sizes = $this->normalizedSizes($product);

        if ($sizes === []) {
            return [
                'id' => null,
                'label' => null,
                'price' => (float) $product->price,
            ];
        }

        $selected = null;

        if ($sizeId !== null && $sizeId !== '') {
            $selected = collect($sizes)->firstWhere('id', $sizeId);
        }

        $selected ??= $sizes[0];

        if ($sizeId !== null && $sizeId !== '' && ($selected['id'] ?? null) !== $sizeId) {
            throw ValidationException::withMessages([
                'size_id' => 'الحجم المختار غير متاح لهذا الصنف.',
            ]);
        }

        return [
            'id' => $selected['id'],
            'label' => $selected['label'],
            'price' => (float) $selected['price'],
        ];
    }

    /**
     * @param  list<int>  $addonIds
     * @return list<array{id: int, name: string, price: float}>
     */
    public function resolveAddons(Product $product, array $addonIds): array
    {
        $addonIds = collect($addonIds)
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->unique()
            ->values()
            ->all();

        if ($addonIds === []) {
            return [];
        }

        if (! $this->allowsAddons($product)) {
            throw ValidationException::withMessages([
                'addon_ids' => 'لا يمكن إضافة إضافات لهذا الصنف.',
            ]);
        }

        /** @var Collection<int, Addon> $addons */
        $addons = Addon::query()
            ->active()
            ->whereIn('id', $addonIds)
            ->get()
            ->keyBy('id');

        if ($addons->count() !== count($addonIds)) {
            throw ValidationException::withMessages([
                'addon_ids' => 'بعض الإضافات غير متاحة حالياً.',
            ]);
        }

        return collect($addonIds)
            ->map(fn (int $id): array => [
                'id' => $id,
                'name' => $addons[$id]->name,
                'price' => (float) $addons[$id]->price,
            ])
            ->values()
            ->all();
    }

    /**
     * @return list<array{id: string, label: string, price: float}>
     */
    public function normalizedSizes(Product $product): array
    {
        $sizes = $product->sizes;

        if (! is_array($sizes) || $sizes === []) {
            return [];
        }

        return collect($sizes)
            ->map(function (mixed $size): ?array {
                if (! is_array($size)) {
                    return null;
                }

                $id = isset($size['id']) ? (string) $size['id'] : '';
                $label = isset($size['label']) ? trim((string) $size['label']) : '';
                $price = isset($size['price']) ? (float) $size['price'] : null;

                if ($id === '' || $label === '' || $price === null) {
                    return null;
                }

                return [
                    'id' => $id,
                    'label' => $label,
                    'price' => $price,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    public function allowsAddons(Product $product): bool
    {
        $categoryName = $product->category?->name;

        return ! in_array($categoryName, ['المشروبات', 'الإضافات'], true);
    }

    /**
     * @param  list<int>  $addonIds
     */
    public function lineKey(int $productId, ?string $sizeId, array $addonIds, string $notes = ''): string
    {
        $addonIds = collect($addonIds)->map(fn ($id): int => (int) $id)->filter()->unique()->sort()->values()->all();
        $notes = trim($notes);

        if (($sizeId === null || $sizeId === '') && $addonIds === [] && $notes === '') {
            return (string) $productId;
        }

        return implode('__', [
            (string) $productId,
            $sizeId ?? '',
            implode('-', $addonIds),
            $notes === '' ? '' : md5($notes),
        ]);
    }
}
