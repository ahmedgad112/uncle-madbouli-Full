<?php

namespace Database\Seeders;

use App\Enums\UnitType;
use App\Models\Addon;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAddons();

        $img = [
            'savory' => '/images/feteer_savory_sausage_1795352551694.jpg',
            'cheese' => '/images/feteer_savory_cheese_1795352551616.jpg',
            'sweet' => '/images/feteer_sweet_nutella_1795352552364.jpg',
            'cream' => '/images/feteer_sweet_honey_cream_1795352552362.jpg',
            'meshaltet' => '/images/feteer_meshaltet_classic_1795352553015.jpg',
            'pizza' => '/images/bakery_stone_pizza_1795352552579.jpg',
            'pasta' => '/images/pasta-bake-from-menu.png',
            'drinks' => '/images/egyptian_drinks_craft_1795352551536.jpg',
            'craft' => '/images/bakery_craftsmanship_1795352552875.jpg',
        ];

        $menu = [
            [
                'name' => 'فطائر اللحوم',
                'description' => 'فطائر حادقة باللحوم الشرقية',
                'image' => $img['savory'],
                'sort_order' => 1,
                'products' => [
                    ['name' => 'سجق', 'description' => 'سجق شرقي مع موزاريلا.', 'prices' => [175, 240, 380], 'image' => $img['savory']],
                    ['name' => 'سجق كيري', 'description' => 'سجق ورومي وموزاريلا وجبنة كيري.', 'prices' => [195, 275, 410], 'image' => $img['savory']],
                    ['name' => 'بسطرمة', 'description' => 'بسطرمة مع موزاريلا.', 'prices' => [170, 245, 350], 'image' => $img['savory']],
                    ['name' => 'بسطرمة كيري', 'description' => 'بسطرمة ورومي وموزاريلا وجبنة كيري.', 'prices' => [190, 250, 375], 'image' => $img['savory']],
                    ['name' => 'بسطرمة سجق كيري', 'description' => 'بسطرمة وسجق ورومي وموزاريلا وجبنة كيري.', 'prices' => [225, 290, 475], 'image' => $img['savory']],
                    ['name' => 'مشكل لحوم', 'description' => 'لحم مفروم وبسطرمة وسجق وموزاريلا.', 'prices' => [225, 310, 440], 'image' => $img['savory']],
                    ['name' => 'لحم مفروم', 'description' => 'لحم مفروم مع بسطرمة وموزاريلا.', 'prices' => [175, 240, 350], 'image' => $img['savory']],
                    ['name' => 'بولونى', 'description' => 'لحم مفروم رومي مع موزاريلا.', 'prices' => [185, 250, 340], 'image' => $img['savory']],
                    ['name' => 'بيبروني', 'description' => 'بيبروني رومي مع موزاريلا.', 'prices' => [185, 250, 340], 'image' => $img['savory']],
                    ['name' => 'هوت دوج', 'description' => 'هوت دوج ورومي وموزاريلا.', 'prices' => [160, 210, 320], 'image' => $img['savory']],
                ],
            ],
            [
                'name' => 'فطائر الفراخ',
                'description' => 'فطائر بالفراخ والصوصات',
                'image' => $img['meshaltet'],
                'sort_order' => 2,
                'products' => [
                    ['name' => 'فراخ جريل', 'description' => 'فراخ جريل ورومي وموزاريلا.', 'prices' => [170, 230, 330], 'image' => $img['meshaltet']],
                    ['name' => 'رانش', 'description' => 'فراخ رومي وموزاريلا وصوص رانش.', 'prices' => [190, 245, 360], 'image' => $img['meshaltet']],
                    ['name' => 'باربكيو', 'description' => 'فراخ رومي وموزاريلا وصوص باربكيو.', 'prices' => [180, 230, 350], 'image' => $img['meshaltet']],
                    ['name' => 'تشيلي', 'description' => 'فراخ رومي وموزاريلا وصوص تشيلي.', 'prices' => [185, 250, 360], 'image' => $img['meshaltet']],
                    ['name' => 'فراخ بسطرمة كيري', 'description' => 'فراخ وبسطرمة ورومي وموزاريلا وجبنة كيري.', 'prices' => [210, 280, 390], 'image' => $img['meshaltet']],
                    ['name' => 'ميكس فراخ', 'description' => 'فراخ وكريسبي وكيري وسموك ترك ورومي وموزاريلا.', 'prices' => [225, 350, 450], 'image' => $img['meshaltet']],
                    ['name' => 'كريسبي', 'description' => 'كريسبي وموزاريلا.', 'prices' => [175, 270, 380], 'image' => $img['meshaltet']],
                    ['name' => 'رينجر', 'description' => 'كريسبي وسموك ترك ورومي وموزاريلا وصوص رانش.', 'prices' => [190, 280, 390], 'image' => $img['meshaltet']],
                    ['name' => 'كريسبي تشيلي', 'description' => 'كريسبي وموزاريلا وصوص تشيلي.', 'prices' => [190, 280, 390], 'image' => $img['meshaltet']],
                    ['name' => 'كوردن بلو', 'description' => 'كريسبي ورومي وبيف وموزاريلا.', 'prices' => [210, 300, 430], 'image' => $img['meshaltet']],
                    ['name' => 'سوبر كرانشي', 'description' => 'كريسبي وسموك ترك ورومي وموزاريلا.', 'prices' => [195, 290, 410], 'image' => $img['meshaltet']],
                ],
            ],
            [
                'name' => 'باستا',
                'description' => 'باستا بالوايت صوص والموزاريلا',
                'image' => $img['pasta'],
                'sort_order' => 3,
                'products' => [
                    ['name' => 'لحم مفروم', 'description' => 'وايت صوص ولحم مفروم وموزاريلا.', 'prices' => [170], 'image' => $img['pasta']],
                    ['name' => 'سجق', 'description' => 'وايت صوص وسجق وموزاريلا.', 'prices' => [180], 'image' => $img['pasta']],
                    ['name' => 'بسطرمة', 'description' => 'وايت صوص وبسطرمة وموزاريلا.', 'prices' => [175], 'image' => $img['pasta']],
                    ['name' => 'فراخ شرائح', 'description' => 'وايت صوص وفراخ شرائح وموزاريلا.', 'prices' => [160], 'image' => $img['pasta']],
                    ['name' => 'كريسبي', 'description' => 'وايت صوص وكريسبي وموزاريلا.', 'prices' => [195], 'image' => $img['pasta']],
                    ['name' => 'نجروسكو', 'description' => 'وايت صوص وفراخ ومشروم وموزاريلا.', 'prices' => [175], 'image' => $img['pasta']],
                    ['name' => 'جمبري', 'description' => 'وايت صوص وجمبري وموزاريلا.', 'prices' => [290], 'image' => $img['pasta']],
                    ['name' => 'ميكس جبن', 'description' => 'وايت صوص ورومي وكيري وشيدر وموزاريلا.', 'prices' => [190], 'image' => $img['cheese']],
                    ['name' => 'ميكس لحوم', 'description' => 'وايت صوص ولحم مفروم وبسطرمة وسجق وموزاريلا.', 'prices' => [230], 'image' => $img['pasta']],
                    ['name' => 'سموكي', 'description' => 'وايت صوص وسموك تركي وروز بيف وسلامي وموزاريلا.', 'prices' => [220], 'image' => $img['pasta']],
                ],
            ],
            [
                'name' => 'فطائر الجبن',
                'description' => 'فطائر بالجبن الرومي والكيري',
                'image' => $img['cheese'],
                'sort_order' => 4,
                'products' => [
                    ['name' => 'رومي', 'description' => 'جبنة رومي مع موزاريلا.', 'prices' => [130, 180, 260], 'image' => $img['cheese']],
                    ['name' => 'كيري', 'description' => 'جبنة كيري مع موزاريلا.', 'prices' => [140, 210, 310], 'image' => $img['cheese']],
                    ['name' => 'ميكس جبن', 'description' => 'رومي وكيري وموزاريلا.', 'prices' => [160, 230, 340], 'image' => $img['cheese']],
                ],
            ],
            [
                'name' => 'فطائر السي فود',
                'description' => 'فطائر بالتونة والجمبري',
                'image' => $img['savory'],
                'sort_order' => 5,
                'products' => [
                    ['name' => 'تونة', 'description' => 'تونة ورومي وموزاريلا.', 'prices' => [280], 'image' => $img['savory']],
                    ['name' => 'جمبري', 'description' => 'جمبري ورومي وموزاريلا.', 'prices' => [350], 'image' => $img['savory']],
                    ['name' => 'جمبري رانش', 'description' => 'جمبري ورومي وموزاريلا وصوص رانش.', 'prices' => [380], 'image' => $img['savory']],
                ],
            ],
            [
                'name' => 'فطائر الحلو',
                'description' => 'فطائر حلوة بالكريمة والنوتيلا',
                'image' => $img['sweet'],
                'sort_order' => 6,
                'products' => [
                    ['name' => 'سكر', 'description' => 'سكر ولبن.', 'prices' => [75], 'image' => $img['sweet']],
                    ['name' => 'كاسترد', 'description' => 'كاسترد وسكر ولبن.', 'prices' => [90], 'image' => $img['sweet']],
                    ['name' => 'قشطة وعسل', 'description' => 'كريمة وقشطة وعسل.', 'prices' => [170], 'image' => $img['cream']],
                    ['name' => 'نوتيلا', 'description' => 'كريمة ونوتيلا.', 'prices' => [135], 'image' => $img['sweet']],
                    ['name' => 'نوتيلا بندق', 'description' => 'كريمة ونوتيلا وبندق.', 'prices' => [175], 'image' => $img['sweet']],
                    ['name' => 'لوتس', 'description' => 'كريمة ولوتس وبسكوت مجروش.', 'prices' => [150], 'image' => $img['sweet']],
                    ['name' => 'فستق', 'description' => 'كريمة وفستق وسيرب.', 'prices' => [160], 'image' => $img['sweet']],
                    ['name' => 'فستق سبيشيال', 'description' => 'كريمة وفستق وسيرب وبسكوت مجروش.', 'prices' => [210], 'image' => $img['sweet']],
                    ['name' => 'كيندر', 'description' => 'كريمة وكيندر وسيرب.', 'prices' => [155], 'image' => $img['sweet']],
                    ['name' => 'كيندر بندق', 'description' => 'كريمة وكيندر وبندق وسيرب.', 'prices' => [195], 'image' => $img['sweet']],
                    ['name' => 'نوتيلا لوتس', 'description' => 'كريمة ونوتيلا ولوتس وبسكوت مجروش.', 'prices' => [190], 'image' => $img['sweet']],
                    ['name' => 'نوتيلا فستق', 'description' => 'كريمة ونوتيلا وفستق وسيرب.', 'prices' => [210], 'image' => $img['sweet']],
                    ['name' => 'كرانش', 'description' => 'كريمة وقشطة وصوص كرانش.', 'prices' => [210], 'image' => $img['sweet']],
                    ['name' => 'أوريو', 'description' => 'كريمة وأوريو وبسكوت مجروش وصوص شوكولاتة.', 'prices' => [190], 'image' => $img['sweet']],
                ],
            ],
            [
                'name' => 'فطير مشلتت',
                'description' => 'مشلتت فلاحي بالسمن البلدي',
                'image' => $img['meshaltet'],
                'sort_order' => 7,
                'products' => [
                    ['name' => 'فطير مشلتت', 'description' => 'فطير فلاحي بالسمن البلدي.', 'prices' => [135, 285], 'image' => $img['meshaltet'], 'size_labels' => ['وسط', 'كبير']],
                ],
            ],
            [
                'name' => 'بيتزا',
                'description' => 'بيتزا حجرية طازجة',
                'image' => $img['pizza'],
                'sort_order' => 8,
                'products' => [
                    ['name' => 'مارجريتا', 'description' => 'صوص بيتزا وموزاريلا.', 'prices' => [150, 250], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'ميكس جبن', 'description' => 'رومي وشيدر وكيري وموزاريلا.', 'prices' => [240, 330], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'سجق', 'description' => 'سجق شرقي ورومي وموزاريلا.', 'prices' => [210, 310], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'سجق كيري', 'description' => 'سجق ورومي وموزاريلا وجبنة كيري.', 'prices' => [220, 330], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'بسطرمة', 'description' => 'بسطرمة وموزاريلا.', 'prices' => [210, 310], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'بسطرمة كيري', 'description' => 'بسطرمة ورومي وموزاريلا وجبنة كيري.', 'prices' => [230, 340], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'فراخ شرائح', 'description' => 'فراخ رومي وموزاريلا.', 'prices' => [185, 290], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'رانش', 'description' => 'فراخ رومي وموزاريلا وصوص رانش.', 'prices' => [220, 320], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'باربكيو', 'description' => 'فراخ رومي وموزاريلا وصوص باربكيو.', 'prices' => [210, 310], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'كريسبي', 'description' => 'كريسبي وموزاريلا.', 'prices' => [225, 340], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'كريسبي رانش', 'description' => 'كريسبي وموزاريلا ورانش.', 'prices' => [240, 360], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'كريسبي تشيلي', 'description' => 'كريسبي وموزاريلا وصوص تشيلي.', 'prices' => [240, 360], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'رينجر', 'description' => 'كريسبي وموزاريلا وصوص رانش.', 'prices' => [240, 360], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'كوردن بلو', 'description' => 'كريسبي وموزاريلا ورومي وبيف.', 'prices' => [250, 375], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'هوت دوج', 'description' => 'هوت دوج ورومي وموزاريلا.', 'prices' => [170, 275], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'بيريوني', 'description' => 'بيريوني رومي وموزاريلا.', 'prices' => [215, 325], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'سموكي', 'description' => 'سموك ترك وروز بيف وسلامي وصوص تكساس وموزاريلا.', 'prices' => [215, 325], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                    ['name' => 'تونة', 'description' => 'تونة ورومي وموزاريلا.', 'prices' => [280], 'image' => $img['pizza']],
                    ['name' => 'جمبري', 'description' => 'جمبري ورومي وموزاريلا.', 'prices' => [350], 'image' => $img['pizza']],
                    ['name' => 'جمبري رانش', 'description' => 'جمبري ورومي وموزاريلا وصوص رانش.', 'prices' => [380], 'image' => $img['pizza']],
                    ['name' => 'هوت دوج رومي', 'description' => 'هوت دوج ورومي وموزاريلا.', 'prices' => [210, 320], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                ],
            ],
            [
                'name' => 'المشروبات',
                'description' => 'مياه ومشروبات غازية',
                'image' => $img['drinks'],
                'sort_order' => 9,
                'products' => [
                    ['name' => 'مياه معدنية', 'description' => 'زجاجة مياه معدنية.', 'prices' => [10], 'image' => $img['drinks']],
                    ['name' => 'كانز كولا', 'description' => 'كانز كولا.', 'prices' => [25], 'image' => $img['drinks']],
                    ['name' => 'لتر كولا', 'description' => 'زجاجة كولا لتر.', 'prices' => [45], 'image' => $img['drinks']],
                    ['name' => '٢ لتر كولا', 'description' => 'زجاجة كولا ٢ لتر.', 'prices' => [55], 'image' => $img['drinks']],
                ],
            ],
            [
                'name' => 'الإضافات',
                'description' => 'إضافات وصوصات',
                'image' => $img['craft'],
                'sort_order' => 10,
                'products' => [
                    ['name' => 'بطاطس', 'description' => 'إضافة بطاطس.', 'prices' => [50], 'image' => $img['drinks']],
                    ['name' => 'صوص', 'description' => 'إضافة صوص.', 'prices' => [25], 'image' => $img['drinks']],
                    ['name' => 'جبن', 'description' => 'إضافة جبن.', 'prices' => [30], 'image' => $img['cheese']],
                    ['name' => 'لحوم', 'description' => 'إضافة لحوم.', 'prices' => [35], 'image' => $img['savory']],
                    ['name' => 'فراخ', 'description' => 'إضافة فراخ.', 'prices' => [45], 'image' => $img['savory']],
                    ['name' => 'غموس مستردة', 'description' => 'غموس مستردة.', 'prices' => [25], 'image' => $img['drinks']],
                    ['name' => 'إضافة وش بيتزا', 'description' => 'إضافة وش بيتزا.', 'prices' => [50, 70], 'image' => $img['pizza'], 'size_labels' => ['وسط', 'كبير']],
                ],
            ],
        ];

        $keptCategoryIds = [];

        foreach ($menu as $categoryData) {
            $category = Category::query()->updateOrCreate(
                ['name' => $categoryData['name']],
                [
                    'description' => $categoryData['description'],
                    'image' => $categoryData['image'],
                    'sort_order' => $categoryData['sort_order'],
                    'is_active' => true,
                ],
            );

            $keptCategoryIds[] = $category->id;
            $keptProductIds = [];

            foreach ($categoryData['products'] as $productData) {
                $sizes = $this->buildSizes($productData);

                $product = Product::query()->updateOrCreate(
                    [
                        'category_id' => $category->id,
                        'name' => $productData['name'],
                    ],
                    [
                        'description' => $productData['description'],
                        'price' => min($productData['prices']),
                        'sizes' => $sizes,
                        'unit_type' => UnitType::Piece,
                        'image' => $productData['image'],
                        'is_available' => true,
                        'stock_quantity' => 100,
                    ],
                );

                $keptProductIds[] = $product->id;
            }

            Product::query()
                ->where('category_id', $category->id)
                ->whereNotIn('id', $keptProductIds)
                ->update(['is_available' => false]);
        }

        Category::query()
            ->whereNotIn('id', $keptCategoryIds)
            ->update(['is_active' => false]);
    }

    private function seedAddons(): void
    {
        $addons = [
            ['name' => 'جبنة موتزاريلا إضافية', 'price' => 30, 'sort_order' => 1],
            ['name' => 'سجق بلدي إضافي', 'price' => 40, 'sort_order' => 2],
            ['name' => 'قشطة بلدي طازجة', 'price' => 35, 'sort_order' => 3],
            ['name' => 'عسل نحل صافي', 'price' => 25, 'sort_order' => 4],
            ['name' => 'مكسرات محمصة وفستق', 'price' => 40, 'sort_order' => 5],
            ['name' => 'فلفل هالوبينو وزيتون', 'price' => 15, 'sort_order' => 6],
            ['name' => 'بطاطس', 'price' => 50, 'sort_order' => 7],
            ['name' => 'صوص', 'price' => 25, 'sort_order' => 8],
        ];

        $keptIds = [];

        foreach ($addons as $addon) {
            $model = Addon::query()->updateOrCreate(
                ['name' => $addon['name']],
                [
                    'price' => $addon['price'],
                    'sort_order' => $addon['sort_order'],
                    'is_active' => true,
                ],
            );

            $keptIds[] = $model->id;
        }

        Addon::query()->whereNotIn('id', $keptIds)->update(['is_active' => false]);
    }

    /**
     * @param  array{name: string, description: string, prices: list<int|float>, size_labels?: list<string>}  $productData
     * @return list<array{id: string, label: string, price: float}>|null
     */
    private function buildSizes(array $productData): ?array
    {
        $prices = $productData['prices'];

        if (count($prices) <= 1) {
            return null;
        }

        $labels = $productData['size_labels'] ?? match (count($prices)) {
            2 => ['وسط', 'كبير'],
            default => ['صغير', 'وسط', 'كبير'],
        };

        $ids = match (count($prices)) {
            2 => ['medium', 'large'],
            default => ['small', 'medium', 'large'],
        };

        return collect($prices)
            ->values()
            ->map(fn ($price, int $index): array => [
                'id' => $ids[$index] ?? 'size_'.($index + 1),
                'label' => $labels[$index] ?? (string) ($index + 1),
                'price' => (float) $price,
            ])
            ->all();
    }
}
