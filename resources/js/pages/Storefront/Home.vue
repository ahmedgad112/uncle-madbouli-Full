<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import StorefrontProductCard from '@/components/storefront/StorefrontProductCard.vue';
import type { ProductUnitType } from '@/lib/productQuantity';

type ShopSettings = {
    hero_badge_text?: string;
    hero_title_1?: string;
    hero_title_2?: string;
    hero_description?: string;
    hero_cta_menu_text?: string;
    hero_image_url?: string;
    hero_stats?: Array<{ value: string; label: string }>;
    features?: Array<{ title: string; desc: string }>;
    testimonials_eyebrow?: string;
    testimonials_title?: string;
    testimonials?: Array<{ name: string; role: string; text: string; rating: number }>;
};

type HomeCategory = {
    id: number;
    label: string;
    image?: string | null;
    products_count?: number;
};

type ProductSize = {
    id: string;
    label: string;
    price: number;
};

type FeaturedProduct = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    image: string | null;
    unit_type?: ProductUnitType;
    stock_quantity?: number;
    is_out_of_stock?: boolean;
    category_name?: string | null;
    is_best_seller?: boolean;
    sizes?: ProductSize[];
    allows_addons?: boolean;
};

type FeaturedOffer = {
    id: number;
    title: string;
    description: string | null;
    price: string;
    image_url?: string | null;
    original_total?: number | string | null;
};

type Testimonial = {
    name: string;
    role: string;
    text: string;
    rating: number;
};

const DEFAULT_HERO_IMAGE = '/images/hero_feteer_spread_1795352552586.jpg';

const categoryIconByLabel: Record<string, string> = {
    'فطائر اللحوم': 'fa-fire-burner',
    'فطائر الفراخ': 'fa-drumstick-bite',
    باستا: 'fa-bowl-food',
    'فطائر الجبن': 'fa-cheese',
    'فطائر السي فود': 'fa-fish',
    'فطائر الحلو': 'fa-cookie-bite',
    'فطير مشلتت': 'fa-layer-group',
    بيتزا: 'fa-pizza-slice',
    المشروبات: 'fa-mug-hot',
    الإضافات: 'fa-jar',
};

const pillarIcons = ['fa-wheat-awn', 'fa-fire', 'fa-heart', 'fa-motorcycle'];

const props = withDefaults(
    defineProps<{
        testimonials?: Testimonial[];
        categories?: HomeCategory[];
        featuredProducts?: FeaturedProduct[];
        featuredOffers?: FeaturedOffer[];
    }>(),
    {
        testimonials: () => [],
        categories: () => [],
        featuredProducts: () => [],
        featuredOffers: () => [],
    },
);

const page = usePage();
const shopSettings = computed(() => (page.props.shopSettings ?? {}) as ShopSettings);

const heroImageUrl = computed(
    () => shopSettings.value.hero_image_url || DEFAULT_HERO_IMAGE,
);

const heroKicker = computed(
    () =>
        shopSettings.value.hero_badge_text ||
        'مخبز وفطاطري مصري فاخر · سمن بلدي صافي',
);

const heroTitle = computed(() => {
    const first = shopSettings.value.hero_title_1;
    const second = shopSettings.value.hero_title_2;

    if (first && second) {
        return `${first} ${second}`;
    }

    if (first) {
        return first;
    }

    return 'فطير مصري أصيل... طبقات من السمن البلدي والقرمشة الذهبية';
});

const heroDescription = computed(
    () =>
        shopSettings.value.hero_description ||
        'فطير مشلتت، فطير شرقي حادق وحلو، وبيتزا مخبوزة على الحجر تُحضر طازجة عند الطلب وتصلك ساخنة لحد باب بيتك.',
);

const heroStats = computed(() => {
    if (shopSettings.value.hero_stats?.length) {
        return shopSettings.value.hero_stats;
    }

    return [
        { value: '٣٢+ طبقة', label: 'فرد يدوي تقليدي' },
        { value: '٣٥ دقيقة', label: 'متوسط التوصيل' },
        { value: '١٠٠٪', label: 'سمن بلدي طبيعي' },
    ];
});

const displayCategories = computed(() =>
    props.categories.map((category) => ({
        ...category,
        icon: categoryIconByLabel[category.label] ?? 'fa-utensils',
    })),
);

const features = computed(() => {
    const items = shopSettings.value.features?.length
        ? shopSettings.value.features
        : [
              {
                  title: 'مكونات طازجة يومياً',
                  desc: 'دقيق فاخر، سمن بلدي صافي ١٠٠٪، وخضروات وأجبان يتم تحضيرها كل صباح.',
              },
              {
                  title: 'طعم مصري أصيل',
                  desc: 'فرد يدوي تقليدي وخبز في أفران حجرية يمنحك قرمشة ذهبية وطبقات هشة.',
              },
              {
                  title: 'يُصنع بحب وشغف',
                  desc: 'كل فطيرة تُفرد وتُحشى عند الطلب خصيصاً لتصلك طازجة كما تخرج من الفرن.',
              },
              {
                  title: 'توصيل سريع وساخن',
                  desc: 'عبوات حرارية تحافظ على القرمشة والحرارة لتصل لباب بيتك خلال ٣٥-٤٥ دقيقة.',
              },
          ];

    return items.map((feature, index) => ({
        ...feature,
        icon: pillarIcons[index % pillarIcons.length],
    }));
});

const testimonials = computed(() => {
    if (props.testimonials.length > 0) {
        return props.testimonials;
    }

    if (shopSettings.value.testimonials?.length) {
        return shopSettings.value.testimonials;
    }

    return [
        {
            name: 'سارة عبد الرحمن',
            role: 'سموحة · طلبت مشلتت بالقشطة',
            text: 'أفضل فطير مشلتت أكلته في الإسكندرية من سنين. الطبقات خفيفة جداً والسمن البلدي واضح بدون ما يكون تقيل، ووصل سخن كأنه لسه طالع من الفرن.',
            rating: 5,
        },
        {
            name: 'أحمد حسام الدين',
            role: 'المهندسين · طلب فطير سجق ونوتيلا',
            text: 'الطلب أونلاين سهل جداً وتقدر تختار الحجم والإضافات بوضوح. فطيرة السجق حشوها غني ومظبوط والنوتيلا بالبندق كانت مفاجأة العيلة كلها.',
            rating: 5,
        },
        {
            name: 'منى الشريف',
            role: 'المعادي · طلبت عرض لمة العيلة',
            text: 'التغليف شيك جداً ونضيف والتوصيل التزم بالوقت بالظبط. جودة العجين والأجبان بتفكرك بفطير البيت الأصلي.',
            rating: 5,
        },
    ];
});

function categoryHref(category: HomeCategory): string {
    return category.id > 0 ? `/menu?category=${category.id}` : '/menu';
}

function formatPrice(price: string | number): string {
    return Number(price).toLocaleString('ar-EG');
}

function onImageError(event: Event): void {
    const target = event.target as HTMLImageElement | null;
    const frame = target?.closest('.media-frame');

    if (frame) {
        frame.classList.add('is-broken');
    }
}

function productForCard(product: FeaturedProduct) {
    return {
        id: product.id,
        name: product.name,
        description: product.description,
        price: product.price,
        unit_type: product.unit_type ?? 'piece',
        category_name: product.category_name ?? null,
        image: product.image,
        stock_quantity: product.stock_quantity ?? 99,
        is_out_of_stock: product.is_out_of_stock ?? false,
        is_best_seller: product.is_best_seller ?? true,
        sizes: product.sizes ?? [],
        allows_addons: product.allows_addons ?? false,
    };
}
</script>

<template>
    <Head title="عم مدبولي | فطير مصري أصيل">
        <link rel="preload" as="image" :href="heroImageUrl" fetchpriority="high" />
    </Head>

    <section class="hero">
        <div class="container hero-split">
            <div class="hero-content">
                <p class="hero-kicker">{{ heroKicker }}</p>
                <h1 class="hero-title">{{ heroTitle }}</h1>
                <p class="hero-desc">{{ heroDescription }}</p>

                <div class="hero-actions">
                    <Link href="/menu" prefetch class="btn btn--primary btn--lg">اطلب الآن</Link>
                    <Link href="/menu" prefetch class="btn btn--outline btn--lg">تصفح المنيو</Link>
                </div>

                <div class="hero-highlights">
                    <div v-for="(stat, index) in heroStats" :key="index">
                        <span class="hero-stat__val tabular-nums">{{ stat.value }}</span>
                        <span class="hero-stat__label">{{ stat.label }}</span>
                    </div>
                </div>
            </div>

            <div class="hero-media tilt-3d">
                <img
                    :src="heroImageUrl"
                    alt="فطير مصري طازج من عم مدبولي"
                    width="960"
                    height="720"
                    fetchpriority="high"
                    decoding="async"
                    @error="onImageError"
                />
                <div class="hero-3d-badge" aria-hidden="true">
                    <span class="hero-3d-badge__title">سمن بلدي ١٠٠٪</span>
                    <span class="hero-3d-badge__sub">يُفرد ويُخبز طازجاً</span>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">أقسام المخبز</p>
                    <h2 class="section-title">استكشف أصناف الفطير والمخبوزات</h2>
                </div>
            </header>

            <div class="categories-grid">
                <Link
                    v-for="(category, index) in displayCategories"
                    :key="`${category.label}-${category.id}-${index}`"
                    :href="categoryHref(category)"
                    prefetch
                    class="category-card tilt-3d"
                >
                    <span class="category-card__icon" aria-hidden="true">
                        <i class="fa-solid" :class="category.icon" />
                    </span>
                    <h3 class="category-card__name">{{ category.label }}</h3>
                    <span
                        v-if="category.products_count !== undefined"
                        class="category-card__count tabular-nums"
                    >
                        {{ category.products_count }} صنف
                    </span>
                </Link>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">اختيارات عملائنا</p>
                    <h2 class="section-title">الأكثر مبيعاً عند عم مدبولي</h2>
                </div>
                <Link href="/menu" prefetch class="btn btn--outline">عرض المنيو بالكامل</Link>
            </header>

            <div v-if="featuredProducts.length > 0" class="products-grid">
                <StorefrontProductCard
                    v-for="product in featuredProducts"
                    :key="product.id"
                    :product="productForCard(product)"
                />
            </div>

            <div v-else class="empty-state">
                <div class="empty-state__icon">
                    <i class="fa-solid fa-bread-slice" aria-hidden="true" />
                </div>
                <p class="section-title">القائمة قريباً</p>
                <p class="section-subtitle">نحضّر لكم أطيب الفطائر — تفقدوا المنيو لاحقاً.</p>
                <Link href="/menu" prefetch class="btn btn--primary">تصفح المنيو</Link>
            </div>
        </div>
    </section>

    <section v-if="featuredOffers.length > 0" class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">باقات التوفير</p>
                    <h2 class="section-title">عروض خاصة للعيلة والأصدقاء</h2>
                </div>
            </header>

            <div class="offers-grid">
                <article v-for="offer in featuredOffers" :key="offer.id" class="offer-card">
                    <div class="offer-card__media">
                        <div class="media-frame">
                            <img
                                v-if="offer.image_url"
                                :src="offer.image_url"
                                :alt="offer.title"
                                loading="lazy"
                                decoding="async"
                                @error="onImageError"
                            />
                            <div class="media-fallback" aria-hidden="true">
                                <i class="fa-solid fa-gift" />
                            </div>
                        </div>
                    </div>
                    <div class="offer-card__body">
                        <div>
                            <span class="product-card__meta">عرض خاص</span>
                            <h3 class="offer-card__title">{{ offer.title }}</h3>
                            <p v-if="offer.description" class="product-card__desc">
                                {{ offer.description }}
                            </p>
                        </div>
                        <div class="offer-card__footer">
                            <div class="offer-card__pricing tabular-nums">
                                <span class="offer-card__new">{{ formatPrice(offer.price) }} ج.م</span>
                                <span
                                    v-if="offer.original_total"
                                    class="offer-card__old"
                                >
                                    {{ formatPrice(offer.original_total) }} ج.م
                                </span>
                            </div>
                            <Link href="/offers" prefetch class="btn btn--primary btn--sm">
                                اطلب العرض
                            </Link>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">سر تميزنا</p>
                    <h2 class="section-title">ليه تختار عم مدبولي؟</h2>
                </div>
            </header>

            <div class="pillars-grid">
                <article
                    v-for="(feature, index) in features"
                    :key="index"
                    class="pillar-card tilt-3d"
                >
                    <div class="pillar-card__icon" aria-hidden="true">
                        <i class="fa-solid" :class="feature.icon" />
                    </div>
                    <h3 class="pillar-card__title">{{ feature.title }}</h3>
                    <p class="pillar-card__desc">{{ feature.desc }}</p>
                </article>
            </div>
        </div>
    </section>

    <section class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">
                        {{ shopSettings.testimonials_eyebrow || 'آراء عملائنا' }}
                    </p>
                    <h2 class="section-title">
                        {{ shopSettings.testimonials_title || 'كلمات نسعد بها كل يوم' }}
                    </h2>
                </div>
            </header>

            <div class="reviews-grid">
                <article
                    v-for="(item, index) in testimonials"
                    :key="`${item.name}-${index}`"
                    class="review-card"
                >
                    <p class="review-quote">“{{ item.text }}”</p>
                    <div class="review-author">
                        <p class="review-author__name">{{ item.name }}</p>
                        <p class="review-author__meta">{{ item.role }}</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
