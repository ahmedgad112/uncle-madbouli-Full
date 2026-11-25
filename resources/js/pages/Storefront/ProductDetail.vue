<script setup lang="ts">
import {
    ArrowRight,
    Minus,
    Plus,
    ShoppingCart,
} from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import ProductAddToCart from '@/components/storefront/ProductAddToCart.vue';
import StarRating from '@/components/storefront/StarRating.vue';
import { addProductToCart } from '@/lib/cartRequests';
import { triggerFlyToCart } from '@/lib/flyToCart';
import { productCardDescription } from '@/lib/productCardCopy';
import { useStorefrontService } from '@/lib/storefrontService';

type ProductSize = {
    id: string;
    label: string;
    price: number;
};

type ProductAddon = {
    id: number;
    name: string;
    price: number;
};

type Product = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: 'kg' | 'piece' | 'box';
    image: string | null;
    images?: string[];
    sales_count?: number;
    stock_quantity: number;
    is_low_stock: boolean;
    is_out_of_stock: boolean;
    low_stock_threshold: number;
    average_rating: number | null;
    reviews_count: number;
    sizes?: ProductSize[];
    addons?: ProductAddon[];
    allows_addons?: boolean;
};

type Review = {
    id: number;
    rating: number;
    comment: string | null;
    customer_name: string;
    created_at: string | null;
};

const props = withDefaults(defineProps<{
    product: Product;
    reviews?: Review[];
    bestSellers?: Product[];
    otherProducts?: Product[];
}>(), {
    reviews: () => [],
    bestSellers: () => [],
    otherProducts: () => [],
});

const quantity = ref(props.product.unit_type === 'kg' ? 0.5 : 1);
const selectedSizeId = ref(props.product.sizes?.[0]?.id ?? null);
const selectedAddonIds = ref<number[]>([]);
const notes = ref('');
const { isServiceClosed, requireOrderingAvailable } = useStorefrontService();

const galleryImages = computed(() => {
    if (props.product.images?.length) {
        return props.product.images;
    }

    return props.product.image ? [props.product.image] : [];
});

const activeImage = ref(galleryImages.value[0] ?? null);

const ingredientDescription = computed(() => productCardDescription(props.product.description));

const sizes = computed(() => props.product.sizes ?? []);
const hasSizes = computed(() => sizes.value.length > 1);
const addons = computed(() => props.product.addons ?? []);
const allowsAddons = computed(() => Boolean(props.product.allows_addons) && addons.value.length > 0);

const selectedSize = computed(() =>
    sizes.value.find((size) => size.id === selectedSizeId.value) ?? sizes.value[0] ?? null,
);

const baseUnitPrice = computed(() => {
    if (selectedSize.value) {
        return selectedSize.value.price;
    }

    return parseFloat(props.product.price);
});

const addonsTotal = computed(() =>
    addons.value
        .filter((addon) => selectedAddonIds.value.includes(addon.id))
        .reduce((sum, addon) => sum + addon.price, 0),
);

const unitPrice = computed(() => baseUnitPrice.value + addonsTotal.value);

const lineTotal = computed(() => unitPrice.value * quantity.value);

function selectImage(url: string): void {
    activeImage.value = url;
}

const unitLabels: Record<Product['unit_type'], string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

const unitIconsFa: Record<Product['unit_type'], string> = {
    kg: 'fa-weight-scale',
    piece: 'fa-bread-slice',
    box: 'fa-box',
};

const step = computed(() => (props.product.unit_type === 'kg' ? 0.25 : 1));

const maxQuantity = computed(() => props.product.stock_quantity);

function formatPrice(value: number | string): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatReviewDate(value: string | null): string {
    return value ? new Date(value).toLocaleDateString('ar-EG') : '';
}

function toggleAddon(addonId: number): void {
    if (selectedAddonIds.value.includes(addonId)) {
        selectedAddonIds.value = selectedAddonIds.value.filter((id) => id !== addonId);

        return;
    }

    selectedAddonIds.value = [...selectedAddonIds.value, addonId];
}

function addToCart(product: Product, qty?: number, event?: MouseEvent): void {
    requireOrderingAvailable(() => {
        triggerFlyToCart(
            (event?.currentTarget as HTMLElement | null) ?? null,
            product.image,
        );

        void addProductToCart({
            product_id: product.id,
            quantity: qty ?? (product.unit_type === 'kg' ? 0.5 : 1),
            itemName: product.name,
        });
    });
}

function addCurrentToCart(event?: MouseEvent): void {
    requireOrderingAvailable(() => {
        triggerFlyToCart(
            (event?.currentTarget as HTMLElement | null) ?? null,
            props.product.image,
        );

        void addProductToCart({
            product_id: props.product.id,
            quantity: quantity.value,
            size_id: selectedSize.value?.id ?? null,
            addon_ids: selectedAddonIds.value,
            notes: notes.value.trim() || null,
            itemName: props.product.name,
        });
    });
}

function onImageError(event: Event): void {
    const target = event.target as HTMLImageElement | null;
    const frame = target?.closest('.media-frame');

    if (frame) {
        frame.classList.add('is-broken');
    }
}

function productForCart(product: Product) {
    return {
        id: product.id,
        unit_type: product.unit_type,
        stock_quantity: product.stock_quantity,
    };
}
</script>

<template>
    <Head :title="product.name" />

    <section class="page-banner">
        <div class="container">
            <Link href="/menu" class="btn btn--ghost mb-3 !ps-0">
                <ArrowRight class="size-4" />
                العودة للمنيو
            </Link>
            <h1 class="page-banner__title">{{ product.name }}</h1>
            <p class="page-banner__subtitle">اختَر الحجم والإضافات ثم أضف للطلب</p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div class="panel">
                <div class="pdp-grid">
                    <div class="pdp-media media-frame">
                        <img
                            v-if="activeImage"
                            :src="activeImage"
                            :alt="product.name"
                            fetchpriority="high"
                            decoding="async"
                            @error="onImageError"
                        />
                        <div class="media-fallback" aria-hidden="true">
                            <i class="fa-solid" :class="unitIconsFa[product.unit_type]" />
                            <span>{{ product.name }}</span>
                        </div>

                        <div
                            v-if="galleryImages.length > 1"
                            class="absolute inset-x-0 bottom-0 flex gap-2 overflow-x-auto bg-black/25 p-3 backdrop-blur-sm"
                        >
                            <button
                                v-for="(imageUrl, index) in galleryImages"
                                :key="`${imageUrl}-${index}`"
                                type="button"
                                class="size-14 shrink-0 overflow-hidden rounded-lg border-2 border-white/40"
                                :class="activeImage === imageUrl ? '!border-[var(--color-accent)]' : ''"
                                @click="selectImage(imageUrl)"
                            >
                                <img :src="imageUrl" alt="" loading="lazy" decoding="async" class="size-full object-cover" />
                            </button>
                        </div>
                    </div>

                    <div class="pdp-info">
                        <p class="product-card__meta">
                            <i class="fa-solid" :class="unitIconsFa[product.unit_type]" aria-hidden="true" />
                            <span>{{ unitLabels[product.unit_type] }}</span>
                        </p>
                        <h2 class="pdp-title">{{ product.name }}</h2>

                        <div v-if="product.reviews_count > 0" class="flex flex-wrap items-center gap-2">
                            <StarRating :rating="product.average_rating ?? 0" size="md" show-value />
                            <span class="text-sm opacity-75">({{ product.reviews_count }} تقييم)</span>
                        </div>
                        <p v-else class="text-sm opacity-75">لا توجد تقييمات بعد</p>

                        <p v-if="ingredientDescription" class="pdp-desc">{{ ingredientDescription }}</p>

                        <div v-if="hasSizes">
                            <span class="pdp-group-label">اختر الحجم</span>
                            <div class="size-options" role="radiogroup" aria-label="اختر الحجم">
                                <button
                                    v-for="size in sizes"
                                    :key="size.id"
                                    type="button"
                                    class="size-option"
                                    :class="{ 'is-selected': selectedSizeId === size.id }"
                                    role="radio"
                                    :aria-checked="selectedSizeId === size.id"
                                    @click="selectedSizeId = size.id"
                                >
                                    <span class="size-option__name">{{ size.label }}</span>
                                    <span class="size-option__delta">{{ formatPrice(size.price) }} ج.م</span>
                                </button>
                            </div>
                        </div>

                        <div v-if="allowsAddons">
                            <span class="pdp-group-label">إضافات على الطلب</span>
                            <div class="addons-list">
                                <label
                                    v-for="addon in addons"
                                    :key="addon.id"
                                    class="addon-item"
                                >
                                    <span class="addon-item__left">
                                        <input
                                            type="checkbox"
                                            :checked="selectedAddonIds.includes(addon.id)"
                                            @change="toggleAddon(addon.id)"
                                        >
                                        <span>{{ addon.name }}</span>
                                    </span>
                                    <strong>+{{ formatPrice(addon.price) }} ج.م</strong>
                                </label>
                            </div>
                        </div>

                        <div>
                            <span class="pdp-group-label">ملاحظات خاصة للخبز أو التقطيع</span>
                            <textarea
                                v-model="notes"
                                class="notes-input"
                                maxlength="500"
                                placeholder="أي تفاصيل إضافية للطلب..."
                            />
                        </div>

                        <p v-if="!hasSizes" class="product-card__price" style="font-size: 1.5rem">
                            {{ formatPrice(unitPrice) }} ج.م / {{ unitLabels[product.unit_type] }}
                        </p>

                        <div
                            v-if="product.is_out_of_stock"
                            class="alert-success is-visible !border !border-red-200 !bg-red-50 !text-red-800"
                        >
                            تم نفاذ الكمية — المنتج غير متاح للطلب حالياً.
                        </div>
                        <div
                            v-else-if="product.is_low_stock"
                            class="delivery-progress"
                        >
                            كمية محدودة — متبقي {{ product.stock_quantity }} {{ unitLabels[product.unit_type] }} فقط.
                        </div>

                        <template v-if="!product.is_out_of_stock">
                            <div class="pdp-buy-row">
                                <div class="qty-stepper" aria-label="الكمية">
                                    <button type="button" aria-label="إنقاص" @click="quantity = Math.max(step, quantity - step)">
                                        <Minus class="mx-auto size-4" />
                                    </button>
                                    <span class="tabular-nums">{{ quantity }}</span>
                                    <button type="button" aria-label="زيادة" @click="quantity = Math.min(maxQuantity, quantity + step)">
                                        <Plus class="mx-auto size-4" />
                                    </button>
                                </div>
                                <button
                                    type="button"
                                    class="btn btn--primary btn--lg"
                                    style="flex: 1"
                                    :disabled="isServiceClosed"
                                    @click="addCurrentToCart($event)"
                                >
                                    <ShoppingCart class="size-5" />
                                    {{ isServiceClosed ? 'الموقع مغلق حالياً' : `أضف للسلة — ${formatPrice(lineTotal)} ج.م` }}
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">آراء العملاء</p>
                    <h2 class="section-title">تقييمات المنتج</h2>
                    <p class="section-subtitle">تقييمات من عملاء استلموا هذا المنتج</p>
                </div>
            </header>

            <div v-if="reviews.length === 0" class="empty-state">
                <div class="empty-state__icon"><i class="fa-solid fa-star" aria-hidden="true" /></div>
                <p class="section-subtitle">كن أول من يقيّم هذا المنتج بعد استلام طلبه.</p>
            </div>

            <div v-else class="reviews-grid">
                <article v-for="review in reviews" :key="review.id" class="review-card">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="review-author__name">{{ review.customer_name }}</p>
                        <span class="review-author__meta">{{ formatReviewDate(review.created_at) }}</span>
                    </div>
                    <div class="review-stars">
                        <StarRating :rating="review.rating" size="sm" />
                    </div>
                    <p v-if="review.comment" class="review-quote">{{ review.comment }}</p>
                </article>
            </div>
        </div>
    </section>

    <section v-if="bestSellers.length > 0" class="section">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">الأكثر مبيعاً</p>
                    <h2 class="section-title">منتجات يختارها عملاؤنا</h2>
                </div>
            </header>
            <div class="products-grid">
                <article v-for="item in bestSellers" :key="item.id" class="product-card">
                    <Link :href="`/products/${item.id}`" prefetch class="media-frame">
                        <img v-if="item.image" :src="item.image" :alt="item.name" loading="lazy" decoding="async" />
                        <div class="media-fallback" aria-hidden="true">
                            <i class="fa-solid" :class="unitIconsFa[item.unit_type]" />
                        </div>
                    </Link>
                    <div class="product-card__body">
                        <p class="product-card__meta">
                            <i class="fa-solid fa-fire-burner" aria-hidden="true" />
                            <span>يُخبز طازجاً</span>
                        </p>
                        <h3 class="product-card__title">
                            <Link :href="`/products/${item.id}`" prefetch>{{ item.name }}</Link>
                        </h3>
                        <div class="product-card__footer">
                            <ProductAddToCart
                                v-if="!item.is_out_of_stock"
                                :product="productForCart(item)"
                                size="sm"
                                layout="card"
                                :button-label="`أضف (${unitLabels[item.unit_type]})`"
                            >
                                <template #before-button>
                                    <Link
                                        :href="`/products/${item.id}`"
                                        prefetch
                                        class="btn btn--outline btn--sm"
                                    >
                                        التفاصيل
                                    </Link>
                                </template>
                            </ProductAddToCart>
                            <Link
                                v-else
                                :href="`/products/${item.id}`"
                                prefetch
                                class="btn btn--outline btn--full"
                            >
                                التفاصيل
                            </Link>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section v-if="otherProducts.length > 0" class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">اقتراحات</p>
                    <h2 class="section-title">
                        {{ bestSellers.length > 0 ? 'منتجات أخرى' : 'منتجات قد تعجبك' }}
                    </h2>
                </div>
            </header>
            <div class="products-grid">
                <article v-for="item in otherProducts" :key="item.id" class="product-card">
                    <Link :href="`/products/${item.id}`" prefetch class="media-frame">
                        <img v-if="item.image" :src="item.image" :alt="item.name" loading="lazy" decoding="async" />
                        <div class="media-fallback" aria-hidden="true">
                            <i class="fa-solid" :class="unitIconsFa[item.unit_type]" />
                        </div>
                    </Link>
                    <div class="product-card__body">
                        <p class="product-card__meta">
                            <i class="fa-solid fa-fire-burner" aria-hidden="true" />
                            <span>يُخبز طازجاً</span>
                        </p>
                        <h3 class="product-card__title">
                            <Link :href="`/products/${item.id}`" prefetch>{{ item.name }}</Link>
                        </h3>
                        <p
                            v-if="productCardDescription(item.description)"
                            class="product-card__desc"
                        >
                            {{ productCardDescription(item.description) }}
                        </p>
                        <div class="product-card__footer">
                            <ProductAddToCart
                                v-if="!item.is_out_of_stock"
                                :product="productForCart(item)"
                                size="sm"
                                layout="card"
                                :button-label="`أضف (${unitLabels[item.unit_type]})`"
                            >
                                <template #before-button>
                                    <Link
                                        :href="`/products/${item.id}`"
                                        prefetch
                                        class="btn btn--outline btn--sm"
                                    >
                                        التفاصيل
                                    </Link>
                                </template>
                            </ProductAddToCart>
                            <Link
                                v-else
                                :href="`/products/${item.id}`"
                                prefetch
                                class="btn btn--outline btn--full"
                            >
                                التفاصيل
                            </Link>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
