<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $delivery_fee
 * @property string|null $announcement_text
 * @property string|null $announcement_link_text
 * @property string|null $hotline_phone
 * @property string|null $opening_hours
 * @property string|null $contact_email
 * @property string|null $header_subtitle
 * @property string|null $hero_badge_text
 * @property string|null $hero_title_1
 * @property string|null $hero_title_2
 * @property string|null $hero_description
 * @property string|null $hero_search_placeholder
 * @property string|null $storefront_title
 * @property string|null $storefront_subtitle
 * @property string|null $footer_about_text
 * @property string|null $hero_image
 * @property string|null $hero_cta_menu_text
 * @property string|null $hero_cta_offers_text
 * @property string|null $hero_cta_register_text
 * @property list<array{value: string, label: string}>|null $hero_stats
 * @property list<array{title: string, desc: string}>|null $features
 * @property string|null $testimonials_eyebrow
 * @property string|null $testimonials_title
 * @property list<array{name: string, role: string, text: string, rating: int}>|null $testimonials
 * @property list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>|null $payment_methods
 * @property string|null $footer_brand_subtitle
 * @property string|null $footer_branches_title
 * @property string|null $footer_contact_title
 * @property string|null $copyright_text
 * @property bool $is_service_paused
 * @property bool $auto_close_outside_hours
 * @property string|null $closed_message
 * @property string|null $opens_at
 * @property string|null $closes_at
 * @property-read string $hero_image_url
 * @property-read bool $is_service_closed
 * @property-read bool $is_within_working_hours
 * @property-read string $formatted_working_hours
 */
class ShopSetting extends Model
{
    public const DEFAULT_HERO_IMAGE = '/images/hero_feteer_spread_1795352552586.jpg';

    public const BUSINESS_TIMEZONE = 'Africa/Cairo';

    public const DEFAULT_CLOSED_MESSAGE = 'عذراً، الموقع مغلق حالياً وخدمة الطلبات متوقفة. نرحب بكم مجدداً خلال مواعيد العمل.';

    public const DEFAULT_OPENS_AT = '09:00:00';

    public const DEFAULT_CLOSES_AT = '23:00:00';

    public const HERO_STAT_BRANCHES_INDEX = 3;

    /**
     * @var list<array{value: string, label: string}>
     */
    public const DEFAULT_HERO_STATS = [
        ['value' => '٣٢+ طبقة', 'label' => 'فرد يدوي تقليدي'],
        ['value' => '٣٥ دقيقة', 'label' => 'متوسط التوصيل'],
        ['value' => '١٠٠٪', 'label' => 'سمن بلدي طبيعي'],
    ];

    /**
     * @var list<array{title: string, desc: string}>
     */
    public const DEFAULT_FEATURES = [
        ['title' => 'مكونات طازجة يومياً', 'desc' => 'دقيق فاخر، سمن بلدي صافي ١٠٠٪، وخضروات وأجبان كل صباح'],
        ['title' => 'طعم مصري أصيل', 'desc' => 'فرد يدوي تقليدي وخبز في أفران حجرية بقرمشة ذهبية'],
        ['title' => 'يُصنع بحب وشغف', 'desc' => 'كل فطيرة تُفرد وتُحشى عند الطلب خصيصاً لتصلك طازجة'],
        ['title' => 'توصيل سريع وساخن', 'desc' => 'عبوات حرارية تحافظ على القرمشة والحرارة خلال ٣٥-٤٥ دقيقة'],
    ];

    /**
     * @var list<array{name: string, role: string, text: string, rating: int}>
     */
    public const DEFAULT_TESTIMONIALS = [
        [
            'name' => 'أحمد محمود',
            'role' => 'عميل دائم',
            'text' => 'بطلب من موقع عم مدبولي من فترة، والمنيو واضح وسهل أختار منه. الفطير طعمه زي زمان والتوصيل وصل ساخن.',
            'rating' => 5,
        ],
        [
            'name' => 'سارة حسن',
            'role' => 'عميلة',
            'text' => 'الطلب من الموقع سهل جداً ومن غير ما أتصل، والتغليف محترم والأكل وصل طازج. تجربة مريحة من أول مرة.',
            'rating' => 5,
        ],
        [
            'name' => 'محمد مصطفى',
            'role' => 'عميل',
            'text' => 'كل الأصناف في مكان واحد: فطير ومشلتت ومخبوزات. بطلب من الموقع للعيلة كل أسبوع والخدمة محترمة جداً.',
            'rating' => 5,
        ],
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'delivery_fee',
        'announcement_text',
        'announcement_link_text',
        'hotline_phone',
        'opening_hours',
        'contact_email',
        'header_subtitle',
        'hero_badge_text',
        'hero_title_1',
        'hero_title_2',
        'hero_description',
        'hero_search_placeholder',
        'storefront_title',
        'storefront_subtitle',
        'footer_about_text',
        'hero_image',
        'hero_cta_menu_text',
        'hero_cta_offers_text',
        'hero_cta_register_text',
        'hero_stats',
        'features',
        'testimonials_eyebrow',
        'testimonials_title',
        'testimonials',
        'payment_methods',
        'footer_brand_subtitle',
        'footer_branches_title',
        'footer_contact_title',
        'copyright_text',
        'is_service_paused',
        'auto_close_outside_hours',
        'closed_message',
        'opens_at',
        'closes_at',
    ];

    /**
     * @var list<string>
     */
    protected $appends = [
        'hero_image_url',
        'is_service_closed',
        'is_within_working_hours',
        'formatted_working_hours',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_service_paused' => false,
        'auto_close_outside_hours' => false,
        'closed_message' => self::DEFAULT_CLOSED_MESSAGE,
        'opens_at' => self::DEFAULT_OPENS_AT,
        'closes_at' => self::DEFAULT_CLOSES_AT,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'delivery_fee' => 'decimal:2',
            'hero_stats' => 'array',
            'features' => 'array',
            'testimonials' => 'array',
            'payment_methods' => 'array',
            'is_service_paused' => 'boolean',
            'auto_close_outside_hours' => 'boolean',
        ];
    }

    /**
     * @return list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>
     */
    public function resolvedPaymentMethods(): array
    {
        return self::normalizePaymentMethods($this->payment_methods);
    }

    /**
     * @return list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>
     */
    public function enabledPaymentMethods(): array
    {
        return array_values(array_filter(
            $this->resolvedPaymentMethods(),
            fn (array $method): bool => $method['is_enabled'] === true,
        ));
    }

    /**
     * @param  list<array{key?: string, label?: string, account_number?: string|null, is_enabled?: bool|int|string}>|null  $methods
     * @return list<array{key: string, label: string, account_number: string|null, is_enabled: bool}>
     */
    public static function normalizePaymentMethods(?array $methods): array
    {
        if ($methods === null || $methods === []) {
            return PaymentMethod::defaultSettings();
        }

        $normalized = [];
        $usedKeys = [];

        foreach (array_values($methods) as $index => $method) {
            if (! is_array($method)) {
                continue;
            }

            $label = trim((string) ($method['label'] ?? ''));

            if ($label === '') {
                continue;
            }

            $key = trim((string) ($method['key'] ?? ''));

            if ($key === '') {
                $key = Str::slug($label, '_');
            }

            if ($key === '') {
                $key = 'method_'.($index + 1);
            }

            $baseKey = $key;
            $suffix = 2;

            while (isset($usedKeys[$key])) {
                $key = $baseKey.'_'.$suffix;
                $suffix++;
            }

            $usedKeys[$key] = true;

            $account = $method['account_number'] ?? null;
            $account = is_string($account) ? trim($account) : null;

            $normalized[] = [
                'key' => $key,
                'label' => $label,
                'account_number' => $account === '' ? null : $account,
                'is_enabled' => filter_var($method['is_enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            ];
        }

        return $normalized === [] ? PaymentMethod::defaultSettings() : $normalized;
    }

    /**
     * @return array{key: string, label: string, account_number: string|null, is_enabled: bool}|null
     */
    public function findPaymentMethod(string $key): ?array
    {
        foreach ($this->resolvedPaymentMethods() as $method) {
            if ($method['key'] === $key) {
                return $method;
            }
        }

        return null;
    }

    /**
     * @return Attribute<string, never>
     */
    protected function heroImageUrl(): Attribute
    {
        return Attribute::get(function (): string {
            if (filled($this->hero_image)) {
                return Storage::disk('public')->url($this->hero_image);
            }

            return self::DEFAULT_HERO_IMAGE;
        });
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isServiceClosed(): Attribute
    {
        return Attribute::get(fn (): bool => $this->serviceIsClosed());
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isWithinWorkingHours(): Attribute
    {
        return Attribute::get(fn (): bool => $this->withinWorkingHours());
    }

    public function serviceIsClosed(?CarbonInterface $at = null): bool
    {
        if ($this->is_service_paused) {
            return true;
        }

        if (! $this->auto_close_outside_hours) {
            return false;
        }

        return ! $this->withinWorkingHours($at);
    }

    public function withinWorkingHours(?CarbonInterface $at = null): bool
    {
        $opens = $this->normalizedClock($this->opens_at);
        $closes = $this->normalizedClock($this->closes_at);

        if ($opens === null || $closes === null) {
            return true;
        }

        if ($opens === $closes) {
            return true;
        }

        $current = ($at ?? now())->timezone(self::BUSINESS_TIMEZONE)->format('H:i:s');

        if ($opens < $closes) {
            return $current >= $opens && $current < $closes;
        }

        return $current >= $opens || $current < $closes;
    }

    public function orderingUnavailableMessage(): string
    {
        return filled($this->closed_message)
            ? $this->closed_message
            : self::DEFAULT_CLOSED_MESSAGE;
    }

    /**
     * @return Attribute<string, never>
     */
    protected function formattedWorkingHours(): Attribute
    {
        return Attribute::get(fn (): string => $this->workingHoursDisplay());
    }

    public function workingHoursDisplay(): string
    {
        if (filled($this->opening_hours)) {
            return $this->opening_hours;
        }

        return self::workingHoursLabel($this->opens_at, $this->closes_at);
    }

    public static function workingHoursLabel(mixed $opensAt, mixed $closesAt): string
    {
        $opens = self::arabicClockLabel($opensAt);
        $closes = self::arabicClockLabel($closesAt);

        if ($opens === null || $closes === null) {
            return 'يومياً من 9 صباحاً إلى 11 مساءً';
        }

        return "من الساعة {$opens} حتى {$closes}";
    }

    public static function arabicClockLabel(mixed $value): ?string
    {
        $clock = (new self)->normalizedClock($value);

        if ($clock === null) {
            return null;
        }

        [$hour, $minute] = array_map(intval(...), explode(':', $clock));
        $suffix = $hour >= 12 ? 'مساءً' : 'صباحاً';
        $hour12 = $hour % 12;

        if ($hour12 === 0) {
            $hour12 = 12;
        }

        return sprintf('%d:%02d %s', $hour12, $minute, $suffix);
    }

    private function normalizedClock(mixed $value): ?string
    {
        if ($value instanceof CarbonInterface) {
            return $value->format('H:i:s');
        }

        if (! is_string($value) || $value === '') {
            return null;
        }

        if (preg_match('/^\d{2}:\d{2}$/', $value) === 1) {
            return $value.':00';
        }

        if (preg_match('/^\d{2}:\d{2}:\d{2}$/', $value) === 1) {
            return $value;
        }

        return null;
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::forgetCache());
        static::deleted(fn () => static::forgetCache());
    }

    public const CACHE_KEY = 'shop_settings.current';

    public static function current(): self
    {
        /** @var array<string, mixed> $attributes */
        $attributes = Cache::rememberForever(self::CACHE_KEY, function (): array {
            $settings = static::query()->firstOrCreate([], [
                'delivery_fee' => 0,
                'announcement_text' => 'تصفّح باقاتنا المختارة واطلب أكثر من صنف بسعر مميز',
                'announcement_link_text' => 'شاهد العروض',
                'hotline_phone' => '19850',
                'opening_hours' => 'من الساعة 9:00 صباحاً حتى 11:00 مساءً',
                'contact_email' => 'orders@feteerhouse.eg',
                'header_subtitle' => 'طعم زمان.. على كيف كيفك',
                'hero_badge_text' => 'مخبز وفطاطري مصري فاخر · سمن بلدي صافي',
                'hero_title_1' => 'فطير مصري أصيل...',
                'hero_title_2' => 'طبقات من السمن البلدي والقرمشة الذهبية',
                'hero_description' => 'فطير مشلتت، فطير شرقي حادق وحلو، وبيتزا مخبوزة على الحجر تُحضر طازجة عند الطلب وتصلك ساخنة لحد باب بيتك.',
                'hero_search_placeholder' => 'ابحث عن فطير، مشلتت، بيتزا...',
                'storefront_title' => 'منيو عم مدبولي',
                'storefront_subtitle' => 'استكشف أصناف الفطير والمخبوزات الطازجة',
                'footer_about_text' => 'طعم زمان.. على كيف كيفك — فطير مشلتت ومخبوزات مصرية أصيلة تُفرد وتُخبز طازجة عند الطلب.',
                'hero_cta_menu_text' => 'اطلب الآن',
                'hero_cta_offers_text' => 'تصفح المنيو',
                'hero_cta_register_text' => 'إنشاء حساب',
                'hero_stats' => self::DEFAULT_HERO_STATS,
                'features' => self::DEFAULT_FEATURES,
                'testimonials_eyebrow' => 'آراء عملائنا',
                'testimonials_title' => 'كلمات نسعد بها كل يوم',
                'testimonials' => self::DEFAULT_TESTIMONIALS,
                'payment_methods' => PaymentMethod::defaultSettings(),
                'footer_brand_subtitle' => 'طعم زمان.. على كيف كيفك',
                'footer_branches_title' => 'فروعنا',
                'footer_contact_title' => 'تواصل معنا',
                'copyright_text' => 'عم مدبولي · جميع الحقوق محفوظة',
                'hotline_phone' => '01125300373',
                'opening_hours' => 'يومياً من ١٠:٠٠ صباحاً حتى ٢:٠٠ بعد منتصف الليل',
                'is_service_paused' => false,
                'auto_close_outside_hours' => false,
                'closed_message' => self::DEFAULT_CLOSED_MESSAGE,
                'opens_at' => self::DEFAULT_OPENS_AT,
                'closes_at' => self::DEFAULT_CLOSES_AT,
            ]);

            return $settings->getAttributes();
        });

        return (new static)->newFromBuilder($attributes);
    }

    public static function forgetCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function activeBranchCount(): int
    {
        return Branch::query()->where('is_active', true)->count();
    }

    /**
     * @param  list<array{value: string, label: string}>|null  $stats
     * @return list<array{value: string, label: string}>
     */
    public static function heroStatsWithLiveBranchCount(?array $stats = null): array
    {
        $stats = array_values($stats ?: self::DEFAULT_HERO_STATS);
        $index = self::HERO_STAT_BRANCHES_INDEX;

        if (! isset($stats[$index])) {
            return $stats;
        }

        $stats[$index]['value'] = (string) self::activeBranchCount();

        return $stats;
    }

    public function applyLiveHeroStats(): self
    {
        $this->setAttribute(
            'hero_stats',
            self::heroStatsWithLiveBranchCount($this->hero_stats),
        );

        return $this;
    }
}
