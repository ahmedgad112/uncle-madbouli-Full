<?php

namespace App\Services;

use App\Enums\UnitType;
use App\Models\Category;
use App\Models\Product;
use App\Support\SimpleXlsx;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;

class ProductImportService
{
    /**
     * @return array{created: int, updated: int, errors: list<string>}
     */
    public function import(UploadedFile $file): array
    {
        $rows = $this->rows($file);

        if (($rows[0][0] ?? '') === '__invalid__') {
            return [
                'created' => 0,
                'updated' => 0,
                'errors' => [$rows[0][1] ?? 'الملف مش شيت إكسل صالح.'],
            ];
        }

        $header = $this->headerMap($rows);

        if ($header === null) {
            return [
                'created' => 0,
                'updated' => 0,
                'errors' => ['الشيت لازم يحتوي على أعمدة: القسم، اسم المنتج، السعر، ووحدة البيع.'],
            ];
        }

        $categories = Category::query()->get()->keyBy(
            fn (Category $category): string => $this->normalizeName($category->name),
        );
        $products = Product::query()->orderBy('id')->get()->keyBy(
            fn (Product $product): string => $this->normalizeName($product->name),
        );

        $created = 0;
        $updated = 0;
        $errors = [];
        $seen = 0;

        foreach ($rows as $index => $row) {
            if ($index <= $header['row']) {
                continue;
            }

            if ($this->rowIsEmpty($row)) {
                continue;
            }

            $seen++;
            $excelRow = $index + 1;
            $parsed = $this->parseRow($row, $header['columns'], $header['sizePairs'], $excelRow);

            if (is_string($parsed)) {
                $errors[] = $parsed;

                continue;
            }

            $productKey = $this->normalizeName($parsed['name']);
            $product = $products->get($productKey);
            $categoryKey = $this->normalizeName($parsed['category']);
            $category = $categories->get($categoryKey);

            if (! $category instanceof Category) {
                $category = Category::query()->create([
                    'name' => $parsed['category'],
                    'sort_order' => ((int) Category::query()->max('sort_order')) + 1,
                    'is_active' => true,
                ]);
                $categories->put($categoryKey, $category);
            }

            if ($product instanceof Product) {
                $product->update([
                    'category_id' => $category->id,
                    'description' => $parsed['description'],
                    'price' => $parsed['price'],
                    'unit_type' => $parsed['unit'],
                    'sizes' => $parsed['sizes'],
                ]);
                $updated++;
            } else {
                $product = Product::query()->create([
                    'category_id' => $category->id,
                    'name' => $parsed['name'],
                    'description' => $parsed['description'],
                    'price' => $parsed['price'],
                    'unit_type' => $parsed['unit'],
                    'sizes' => $parsed['sizes'],
                    'is_available' => true,
                    'stock_quantity' => 999999.99,
                    'low_stock_threshold' => 10,
                ]);
                $products->put($productKey, $product);
                $created++;
            }
        }

        if ($seen === 0) {
            $errors[] = 'الشيت لا يحتوي على منتجات.';
        }

        return [
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
        ];
    }

    /**
     * @return list<list<string>>
     */
    public function templateRows(): array
    {
        return [
            ['القسم', 'اسم المنتج', 'وصف المنتج', 'السعر', 'وحدة البيع', 'الحجم', 'سعر الحجم', 'الحجم', 'سعر الحجم'],
            ['فطائر الحلو', 'فطير عسل', 'فطير محشي عسل وسمن', '45', 'قطعة', '', '', '', ''],
            ['فطائر اللحوم', 'فطير سجق', '', '175', 'قطعة', 'رول', '175', 'كبير', '380'],
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function rows(UploadedFile $file): array
    {
        $extension = strtolower($file->getClientOriginalExtension());

        try {
            return $extension === 'csv'
                ? SimpleXlsx::readCsv($file->getRealPath())
                : SimpleXlsx::read($file->getRealPath());
        } catch (InvalidArgumentException $exception) {
            return [['__invalid__', $exception->getMessage()]];
        }
    }

    /**
     * @param  list<list<string>>  $rows
     * @return array{row: int, columns: array<string, int>, sizePairs: list<array{size: int|null, price: int|null}>}|null
     */
    private function headerMap(array $rows): ?array
    {
        if ($rows !== [] && ($rows[0][0] ?? '') === '__invalid__') {
            return null;
        }

        foreach ($rows as $index => $row) {
            $columns = [];
            /** @var list<array{size: int|null, price: int|null}> $sizePairs */
            $sizePairs = [];
            $priceAssigned = false;

            foreach ($row as $columnIndex => $value) {
                $kind = $this->headerKind($value);

                if ($kind === null) {
                    continue;
                }

                if ($kind === 'price' && ! $priceAssigned) {
                    $columns['price'] = $columnIndex;
                    $priceAssigned = true;

                    continue;
                }

                if ($kind === 'price' || $kind === 'size_price') {
                    $this->attachSizePrice($sizePairs, $columnIndex);

                    continue;
                }

                if ($kind === 'size') {
                    $this->attachSize($sizePairs, $columnIndex);

                    continue;
                }

                $columns[$kind] = $columnIndex;
            }

            if (isset($columns['category'], $columns['name'], $columns['price'], $columns['unit'])) {
                return ['row' => $index, 'columns' => $columns, 'sizePairs' => $sizePairs];
            }
        }

        return null;
    }

    private function headerKind(string $value): ?string
    {
        $normalized = $this->normalizeName($value);
        $normalized = preg_replace('/\s*[0-9٠-٩]+$/u', '', $normalized) ?? $normalized;
        $normalized = trim($normalized);

        return match ($normalized) {
            'القسم', 'القسم التابع له' => 'category',
            'اسم المنتج', 'الاسم' => 'name',
            'وصف المنتج', 'الوصف' => 'description',
            'السعر' => 'price',
            'وحدة البيع', 'وحدة البيع والقياس', 'الوحدة' => 'unit',
            'الحجم', 'حجم' => 'size',
            'سعر الحجم', 'سعر حجم' => 'size_price',
            default => null,
        };
    }

    /**
     * @param  list<array{size: int|null, price: int|null}>  $sizePairs
     */
    private function attachSize(array &$sizePairs, int $columnIndex): void
    {
        $last = array_key_last($sizePairs);

        if ($last !== null && $sizePairs[$last]['size'] === null) {
            $sizePairs[$last]['size'] = $columnIndex;

            return;
        }

        $sizePairs[] = ['size' => $columnIndex, 'price' => null];
    }

    /**
     * @param  list<array{size: int|null, price: int|null}>  $sizePairs
     */
    private function attachSizePrice(array &$sizePairs, int $columnIndex): void
    {
        foreach ($sizePairs as $index => $pair) {
            if ($pair['price'] === null) {
                $sizePairs[$index]['price'] = $columnIndex;

                return;
            }
        }

        $sizePairs[] = ['size' => null, 'price' => $columnIndex];
    }

    /**
     * @param  list<string>  $row
     * @param  array<string, int>  $columns
     * @param  list<array{size: int|null, price: int|null}>  $sizePairs
     * @return array{category: string, name: string, description: ?string, price: float, unit: UnitType, sizes: list<array{id: string, label: string, price: float}>}|string
     */
    private function parseRow(array $row, array $columns, array $sizePairs, int $excelRow): array|string
    {
        $name = $this->cell($row, $columns['name']);
        $category = $this->cell($row, $columns['category']);
        $description = isset($columns['description']) ? $this->cell($row, $columns['description']) : '';
        $sizes = $this->sizes($row, $sizePairs, $excelRow);

        if (is_string($sizes)) {
            return $sizes;
        }

        if ($name === '') {
            return "صف {$excelRow}: اسم المنتج ناقص.";
        }

        if (mb_strlen($name) > 255) {
            return "صف {$excelRow}: اسم المنتج أطول من المسموح.";
        }

        $price = $this->price($this->cell($row, $columns['price']));
        $unit = $this->unit($this->cell($row, $columns['unit']));

        if ($category === '') {
            return "صف {$excelRow}: القسم ناقص.";
        }

        if (mb_strlen($description) > 2000) {
            return "صف {$excelRow}: الوصف أطول من المسموح.";
        }

        if ($price === null) {
            return "صف {$excelRow}: السعر غير صحيح.";
        }

        if (! $unit instanceof UnitType) {
            return "صف {$excelRow}: وحدة البيع غير معروفة. استخدم قطعة أو كجم أو علبة.";
        }

        return [
            'category' => $category,
            'name' => $name,
            'description' => $description !== '' ? $description : null,
            'price' => $price,
            'unit' => $unit,
            'sizes' => $sizes,
        ];
    }

    /**
     * @param  list<string>  $row
     * @param  list<array{size: int|null, price: int|null}>  $sizePairs
     * @return list<array{id: string, label: string, price: float}>|string
     */
    private function sizes(array $row, array $sizePairs, int $excelRow): array|string
    {
        $sizes = [];

        foreach ($sizePairs as $pair) {
            $label = $pair['size'] !== null ? $this->cell($row, $pair['size']) : '';
            $priceCell = $pair['price'] !== null ? $this->cell($row, $pair['price']) : '';

            if ($label === '' && $priceCell === '') {
                continue;
            }

            if ($label === '' || $priceCell === '') {
                return "صف {$excelRow}: اكتب الحجم وسعر الحجم مع بعض.";
            }

            if (mb_strlen($label) > 100) {
                return "صف {$excelRow}: اسم الحجم أطول من المسموح.";
            }

            $price = $this->price($priceCell);

            if ($price === null) {
                return "صف {$excelRow}: سعر الحجم غير صحيح.";
            }

            if (count($sizes) >= 10) {
                return "صف {$excelRow}: الحد الأقصى للأحجام هو 10.";
            }

            $size = [
                'id' => 'size-'.substr(md5($label), 0, 8),
                'label' => $label,
                'price' => $price,
            ];

            $replaced = false;

            foreach ($sizes as $index => $existing) {
                if ($existing['label'] === $label) {
                    $sizes[$index] = $size;
                    $replaced = true;

                    break;
                }
            }

            if (! $replaced) {
                $sizes[] = $size;
            }
        }

        return $sizes;
    }

    private function price(string $value): ?float
    {
        $value = str_replace(['ج.م', 'جنيه', 'جنية', ' '], '', trim($value));
        $value = strtr($value, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);

        if (str_contains($value, ',') && str_contains($value, '.')) {
            $value = str_replace(',', '', $value);
        } elseif (str_contains($value, ',')) {
            $fraction = explode(',', $value)[1] ?? '';
            $value = strlen($fraction) === 3 ? str_replace(',', '', $value) : str_replace(',', '.', $value);
        }

        if (! is_numeric($value)) {
            return null;
        }

        $price = round((float) $value, 2);

        if ($price < 0.01 || $price > 999999.99) {
            return null;
        }

        return $price;
    }

    private function unit(string $value): ?UnitType
    {
        $value = $this->normalizeName($value);
        $value = str_replace(['أ', 'إ', 'آ'], 'ا', $value);

        return match ($value) {
            'kg', 'كجم', 'كيلو', 'كيلوجرام', 'كيلو جرام', 'بالكيلو' => UnitType::Kg,
            'piece', 'قطعة', 'قطعه', 'بالقطعة', 'بالقطعه' => UnitType::Piece,
            'box', 'علبة', 'علبه', 'بالعلبة', 'طبق', 'بالطبق' => UnitType::Box,
            default => null,
        };
    }

    /**
     * @param  list<string>  $row
     */
    private function cell(array $row, int $index): string
    {
        return trim($row[$index] ?? '');
    }

    /**
     * @param  list<string>  $row
     */
    private function rowIsEmpty(array $row): bool
    {
        foreach ($row as $value) {
            if (trim($value) !== '') {
                return false;
            }
        }

        return true;
    }

    private function normalizeName(string $value): string
    {
        $value = str_replace(['*', 'ـ'], '', trim($value));
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_strtolower($value);
    }
}
