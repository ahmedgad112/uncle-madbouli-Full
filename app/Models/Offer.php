<?php

namespace App\Models;

use Database\Factories\OfferFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string $price
 * @property string|null $image
 * @property bool $is_active
 * @property Carbon|null $starts_at
 * @property Carbon|null $ends_at
 */
class Offer extends Model
{
    /** @use HasFactory<OfferFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'description',
        'price',
        'image',
        'is_active',
        'starts_at',
        'ends_at',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsToMany<Product, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)->withPivot('quantity');
    }

    /**
     * @param  list<array{product_id: int, quantity: float|int|string}>  $products
     */
    public function syncProducts(array $products): void
    {
        $sync = [];

        foreach ($products as $item) {
            $sync[(int) $item['product_id']] = [
                'quantity' => round((float) $item['quantity'], 2),
            ];
        }

        $this->products()->sync($sync);
    }

    public function isCurrentlyActive(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at !== null && $this->ends_at->isPast()) {
            return false;
        }

        return true;
    }

    public function coverImagePath(): ?string
    {
        if (filled($this->image)) {
            return $this->image;
        }

        $productImage = $this->products->first()?->image;

        if (filled($productImage)) {
            return $productImage;
        }

        return $this->products->isNotEmpty() ? Product::PLACEHOLDER_IMAGE : null;
    }

    public function productQuantity(Product $product): float
    {
        return (float) ($product->pivot->quantity ?? 1);
    }

    public function productsOriginalTotal(): float
    {
        return round(
            (float) $this->products->sum(
                fn (Product $product): float => (float) $product->price * $this->productQuantity($product),
            ),
            2,
        );
    }

    public function maxAvailablePackages(): int
    {
        if ($this->products->isEmpty()) {
            return 0;
        }

        $limits = $this->products->map(function (Product $product): int {
            $needed = max(0.01, $this->productQuantity($product));

            return (int) floor((float) $product->stock_quantity / $needed);
        });

        return max(0, (int) $limits->min());
    }

    /**
     * @param  Builder<Offer>  $query
     * @return Builder<Offer>
     */
    public function scopeCurrentlyActive(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->where(function (Builder $builder): void {
                $builder->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function (Builder $builder): void {
                $builder->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            });
    }
}
