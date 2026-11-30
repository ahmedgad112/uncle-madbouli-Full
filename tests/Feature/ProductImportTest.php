<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Support\SimpleXlsx;
use Illuminate\Http\UploadedFile;

test('admin can download the product spreadsheet template', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)->get(route('admin.products.import.template'));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    $path = tempnam(sys_get_temp_dir(), 'xlsx');
    file_put_contents($path, $response->getContent());

    $rows = SimpleXlsx::read($path);
    unlink($path);

    expect($rows[0])->toBe(['القسم', 'اسم المنتج', 'وصف المنتج', 'السعر', 'وحدة البيع', 'الحجم', 'سعر الحجم', 'الحجم', 'سعر الحجم'])
        ->and($rows[2][1])->toBe('فطير سجق')
        ->and($rows[2][5])->toBe('رول')
        ->and($rows[2][6])->toBe('175')
        ->and($rows[2][7])->toBe('كبير')
        ->and($rows[2][8])->toBe('380')
        ->and($rows)->toHaveCount(3);
});

test('admin can import products from an excel sheet', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.products.import'), [
            'file' => spreadsheet([
                ['القسم', 'اسم المنتج', 'وصف المنتج', 'السعر', 'وحدة البيع', 'الحجم', 'سعر الحجم', 'الحجم', 'سعر الحجم'],
                ['فطائر الحلو', 'فطير عسل', 'محشي عسل', '45', 'قطعة', '', '', '', ''],
                ['فطائر اللحوم', 'فطير سجق', '', '175', 'كجم', 'رول', '175', 'كبير', '380'],
            ]),
        ])
        ->assertRedirect(route('admin.products.index'))
        ->assertSessionHasNoErrors();

    $honey = Product::query()->where('name', 'فطير عسل')->firstOrFail();
    $sausage = Product::query()->where('name', 'فطير سجق')->firstOrFail();

    expect($honey->category?->name)->toBe('فطائر الحلو')
        ->and($honey->description)->toBe('محشي عسل')
        ->and((float) $honey->price)->toBe(45.0)
        ->and($honey->unit_type->value)->toBe('piece')
        ->and($honey->sizes)->toBe([])
        ->and($honey->is_available)->toBeTrue();

    expect($sausage->unit_type->value)->toBe('kg')
        ->and($sausage->sizes)->toHaveCount(2)
        ->and($sausage->sizes[0]['label'])->toBe('رول')
        ->and((float) $sausage->sizes[0]['price'])->toBe(175.0)
        ->and($sausage->sizes[1]['label'])->toBe('كبير')
        ->and((float) $sausage->sizes[1]['price'])->toBe(380.0);

    expect(Category::query()->where('name', 'فطائر الحلو')->exists())->toBeTrue();
});

test('uploading the same product name updates its price and keeps its stock', function () {
    $admin = User::factory()->admin()->create();
    $category = Category::factory()->create(['name' => 'فطائر اللحوم']);
    $product = Product::factory()->create([
        'category_id' => $category->id,
        'name' => 'فطير سجق',
        'price' => 100,
        'stock_quantity' => 12,
        'is_available' => false,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.products.import'), [
            'file' => spreadsheet([
                ['القسم', 'اسم المنتج', 'وصف المنتج', 'السعر', 'وحدة البيع', 'الحجم', 'سعر الحجم'],
                ['فطائر اللحوم', 'فطير سجق', 'محدث', '220', 'قطعة', '', ''],
            ]),
        ])
        ->assertRedirect(route('admin.products.index'));

    $product->refresh();

    expect((float) $product->price)->toBe(220.0)
        ->and($product->description)->toBe('محدث')
        ->and((float) $product->stock_quantity)->toBe(12.0)
        ->and($product->is_available)->toBeFalse()
        ->and(Product::query()->where('name', 'فطير سجق')->count())->toBe(1);
});

test('a row with an unknown unit is reported and the valid rows are still imported', function () {
    $admin = User::factory()->admin()->create();

    $response = $this->actingAs($admin)
        ->post(route('admin.products.import'), [
            'file' => spreadsheet([
                ['القسم', 'اسم المنتج', 'وصف المنتج', 'السعر', 'وحدة البيع', 'الحجم', 'سعر الحجم'],
                ['فطائر الحلو', 'فطير عسل', '', '45', 'قطعة', '', ''],
                ['فطائر الحلو', 'فطير غلط', '', '30', 'حبة', '', ''],
            ]),
        ]);

    $response->assertRedirect(route('admin.products.index'));
    $response->assertSessionHasErrors('file');

    expect(session('errors')->get('file')[0])->toContain('وحدة البيع غير معروفة')
        ->and(Product::query()->where('name', 'فطير عسل')->exists())->toBeTrue()
        ->and(Product::query()->where('name', 'فطير غلط')->exists())->toBeFalse();
});

test('guests cannot import products', function () {
    $this->post(route('admin.products.import'), [
        'file' => spreadsheet([
            ['القسم', 'اسم المنتج', 'السعر', 'وحدة البيع'],
            ['حلويات', 'عسل', '10', 'قطعة'],
        ]),
    ])->assertRedirect(route('login'));
});

test('users without product permission cannot import products', function () {
    $user = User::factory()->callCenter()->create();

    $this->actingAs($user)
        ->post(route('admin.products.import'), [
            'file' => spreadsheet([
                ['القسم', 'اسم المنتج', 'السعر', 'وحدة البيع'],
                ['حلويات', 'عسل', '10', 'قطعة'],
            ]),
        ])
        ->assertForbidden();

    expect(Product::query()->where('name', 'عسل')->exists())->toBeFalse();
});

/**
 * @param  list<list<string>>  $rows
 */
function spreadsheet(array $rows): UploadedFile
{
    return UploadedFile::fake()->createWithContent(
        'menu.xlsx',
        SimpleXlsx::binary($rows),
    );
}
