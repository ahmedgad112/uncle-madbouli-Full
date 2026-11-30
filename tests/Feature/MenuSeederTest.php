<?php

use App\Enums\UnitType;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\MenuSeeder;

test('menu seeder imports feteer categories and products with menu images', function () {
    $this->seed(MenuSeeder::class);

    expect(Category::query()->count())->toBe(10)
        ->and(Product::query()->count())->toBe(84);

    $savory = Category::query()->where('name', 'فطائر اللحوم')->first();

    expect($savory)->not->toBeNull()
        ->and($savory->image)->toBe('/images/feteer_savory_sausage_1795352551694.jpg')
        ->and(Product::query()->where('category_id', $savory->id)->count())->toBe(10)
        ->and(Product::query()->where('name', 'سجق')->where('category_id', $savory->id)->value('price'))->toBe('175.00')
        ->and(Product::query()->where('name', 'سجق')->where('category_id', $savory->id)->value('image'))
        ->toBe('/images/feteer_savory_sausage_1795352551694.jpg')
        ->and(Product::query()->where('name', 'نوتيلا')->value('unit_type'))->toBe(UnitType::Piece)
        ->and(collect(Product::query()->where('name', 'سجق')->where('category_id', $savory->id)->value('sizes'))->pluck('label')->all())
        ->toBe(['صغير', 'وسط', 'كبير'])
        ->and(collect(Product::query()->where('name', 'فطير مشلتت')->value('sizes'))->pluck('label')->all())
        ->toBe(['وسط', 'كبير']);
});
