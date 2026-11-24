<?php

namespace Database\Seeders;

use App\Models\Governorate;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GovernorateSeeder extends Seeder
{
    /**
     * @var list<string>
     */
    private const NAMES = [
        'القاهرة',
        'الجيزة',
        'القليوبية',
        'الإسكندرية',
        'البحيرة',
        'كفر الشيخ',
        'الغربية',
        'المنوفية',
        'الدقهلية',
        'دمياط',
        'الشرقية',
        'بورسعيد',
        'الإسماعيلية',
        'السويس',
        'شمال سيناء',
        'جنوب سيناء',
        'الفيوم',
        'بني سويف',
        'المنيا',
        'أسيوط',
        'سوهاج',
        'قنا',
        'الأقصر',
        'أسوان',
        'البحر الأحمر',
        'الوادي الجديد',
        'مطروح',
    ];

    public function run(): void
    {
        $defaultFee = round((float) (DB::table('shop_settings')->value('delivery_fee') ?? 0), 2);

        foreach (self::NAMES as $index => $name) {
            Governorate::query()->firstOrCreate(
                ['name' => $name],
                [
                    'delivery_fee' => $defaultFee,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );
        }
    }
}
