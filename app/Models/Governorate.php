<?php

namespace App\Models;

use Database\Factories\GovernorateFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $name
 * @property string $delivery_fee
 * @property bool $is_active
 * @property int $sort_order
 */
class Governorate extends Model
{
    /** @use HasFactory<GovernorateFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'delivery_fee',
        'is_active',
        'sort_order',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'delivery_fee' => 0,
        'is_active' => true,
        'sort_order' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('name');
    }

    /**
     * @return HasMany<Customer, $this>
     */
    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    /**
     * @return HasMany<Branch, $this>
     */
    public function branches(): HasMany
    {
        return $this->hasMany(Branch::class);
    }

    /**
     * @return HasMany<Area, $this>
     */
    public function areas(): HasMany
    {
        return $this->hasMany(Area::class);
    }

    /**
     * @return list<array{id: int, name: string, delivery_fee: float, is_active: bool, areas: list<array{id: int, name: string, delivery_fee: float, is_active: bool}>}>
     */
    public static function toOptions(bool $activeOnly = true): array
    {
        return static::query()
            ->when($activeOnly, fn (Builder $query): Builder => $query->active())
            ->with(['areas' => fn ($query) => $query
                ->when($activeOnly, fn ($areaQuery) => $areaQuery->active())
                ->ordered()])
            ->ordered()
            ->get(['id', 'name', 'delivery_fee', 'is_active'])
            ->map(fn (self $governorate): array => [
                'id' => $governorate->id,
                'name' => $governorate->name,
                'delivery_fee' => (float) $governorate->delivery_fee,
                'is_active' => $governorate->is_active,
                'areas' => $governorate->areas
                    ->map(fn (Area $area): array => [
                        'id' => $area->id,
                        'name' => $area->name,
                        'delivery_fee' => (float) $area->delivery_fee,
                        'is_active' => $area->is_active,
                    ])
                    ->values()
                    ->all(),
            ])
            ->all();
    }
}
