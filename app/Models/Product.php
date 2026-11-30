<?php

namespace App\Models;

use App\Enums\UnitType;
use App\Support\MediaUrl;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $category_id
 * @property string $name
 * @property string|null $description
 * @property string $price
 * @property list<array{id: string, label: string, price: float|int}>|null $sizes
 * @property UnitType $unit_type
 * @property string|null $image
 * @property bool $is_available
 * @property string $stock_quantity
 * @property int $low_stock_threshold
 * @property Carbon|null $low_stock_notified_at
 */
class Product extends Model
{
    public const PLACEHOLDER_IMAGE = '/images/brand-logo.png';

    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'description',
        'price',
        'sizes',
        'unit_type',
        'image',
        'is_available',
        'stock_quantity',
        'low_stock_threshold',
        'low_stock_notified_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'sizes' => 'array',
            'unit_type' => UnitType::class,
            'is_available' => 'boolean',
            'stock_quantity' => 'decimal:2',
            'low_stock_threshold' => 'integer',
            'low_stock_notified_at' => 'datetime',
        ];
    }

    public function isInStock(): bool
    {
        return (float) $this->stock_quantity > 0;
    }

    public function isLowStock(): bool
    {
        return $this->isInStock()
            && (float) $this->stock_quantity <= $this->low_stock_threshold;
    }

    public function isOutOfStock(): bool
    {
        return ! $this->isInStock();
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsToMany<Offer, $this>
     */
    public function offers(): BelongsToMany
    {
        return $this->belongsToMany(Offer::class)->withPivot('quantity');
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    public function syncCoverImage(): void
    {
        $coverPath = $this->images()->value('path');

        $this->updateQuietly(['image' => $coverPath]);
    }

    /**
     * @return list<string>
     */
    public function imageUrls(): array
    {
        $urls = $this->images
            ->map(fn (ProductImage $image): ?string => MediaUrl::resolve($image->path))
            ->filter()
            ->values()
            ->all();

        if ($urls !== []) {
            return $urls;
        }

        return [$this->displayImageUrl()];
    }

    public function displayImageUrl(): string
    {
        if ($this->relationLoaded('images') && $this->images->isNotEmpty()) {
            $fromGallery = MediaUrl::resolve($this->images->first()?->path);

            if ($fromGallery !== null) {
                return $fromGallery;
            }
        }

        return MediaUrl::resolve($this->image) ?? self::PLACEHOLDER_IMAGE;
    }
}
