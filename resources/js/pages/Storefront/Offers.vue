<script setup lang="ts">
import { ShoppingCart } from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import { addOfferToCart } from '@/lib/cartRequests';
import { triggerFlyToCart } from '@/lib/flyToCart';
import { useStorefrontService } from '@/lib/storefrontService';

type OfferProduct = {
    id: number;
    name: string;
    price: string;
    image: string | null;
    quantity: number;
    unit_type: 'kg' | 'piece' | 'box';
};

type Offer = {
    id: number;
    title: string;
    description: string | null;
    price: string;
    original_total: number;
    image: string | null;
    products: OfferProduct[];
};

const props = defineProps<{
    offers: Offer[];
}>();

const addingOfferId = ref<number | null>(null);
const { isServiceClosed, requireOrderingAvailable } = useStorefrontService();

const unitLabels: Record<OfferProduct['unit_type'], string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

function formatPrice(price: string | number): string {
    return Number(price).toLocaleString('ar-EG');
}

function addOfferToCartAction(offer: Offer, event?: MouseEvent): void {
    requireOrderingAvailable(() => {
        addingOfferId.value = offer.id;
        triggerFlyToCart(
            (event?.currentTarget as HTMLElement | null) ?? null,
            offer.image,
        );

        void addOfferToCart({
            offer_id: offer.id,
            quantity: 1,
            itemName: offer.title,
        }).finally(() => {
            addingOfferId.value = null;
        });
    });
}
</script>

<template>
    <Head title="العروض الخاصة" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">عروض خاصة</h1>
            <p class="page-banner__subtitle">
                باقات فطير مختارة بأسعار مميزة — وفّر واطلب أكثر من صنف مع بعض
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div v-if="props.offers.length === 0" class="empty-state">
                <div class="empty-state__icon">
                    <i class="fa-solid fa-tags" aria-hidden="true" />
                </div>
                <h2 class="section-title">لا توجد عروض متاحة حالياً</h2>
                <p class="section-subtitle">تفقد المنيو لاكتشاف أصنافنا الطازجة</p>
                <Link href="/menu" class="btn btn--primary btn--lg" style="margin-top: 12px">
                    <ShoppingCart class="size-4" />
                    تصفح المنيو
                </Link>
            </div>

            <div v-else class="offers-grid">
                <article v-for="offer in props.offers" :key="offer.id" class="offer-card">
                    <div class="offer-card__media">
                        <div class="media-frame">
                            <img
                                v-if="offer.image"
                                :src="offer.image"
                                :alt="offer.title"
                                loading="lazy"
                                decoding="async"
                            />
                            <div class="media-fallback" aria-hidden="true">
                                <i class="fa-solid fa-tags" />
                                <span>{{ offer.title }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="offer-card__body">
                        <div>
                            <p class="section-kicker">عرض مميز</p>
                            <h3 class="offer-card__title">{{ offer.title }}</h3>
                            <p v-if="offer.description" class="product-card__desc">{{ offer.description }}</p>
                            <ul class="mt-3 space-y-1 text-sm">
                                <li
                                    v-for="product in offer.products"
                                    :key="product.id"
                                    class="flex items-center justify-between gap-2"
                                >
                                    <span class="truncate">{{ product.name }}</span>
                                    <span class="shrink-0 text-xs opacity-75">
                                        {{ product.quantity }} {{ unitLabels[product.unit_type] }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <div class="offer-card__footer">
                            <div class="offer-card__pricing">
                                <span
                                    v-if="offer.original_total > Number(offer.price)"
                                    class="offer-card__old"
                                >
                                    {{ formatPrice(offer.original_total) }} ج.م
                                </span>
                                <span class="offer-card__new">{{ formatPrice(offer.price) }} ج.م</span>
                            </div>
                            <button
                                type="button"
                                class="btn btn--primary btn--sm"
                                :disabled="isServiceClosed || addingOfferId === offer.id"
                                @click="addOfferToCartAction(offer, $event)"
                            >
                                <ShoppingCart class="size-4" />
                                {{ isServiceClosed ? 'الموقع مغلق' : addingOfferId === offer.id ? 'جاري...' : 'أضف العرض' }}
                            </button>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>