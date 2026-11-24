<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ref } from 'vue';
import ProductQuickOrderModal from '@/components/storefront/ProductQuickOrderModal.vue';
import { productCardDescription } from '@/lib/productCardCopy';
import { type ProductUnitType } from '@/lib/productQuantity';
import { useStorefrontService } from '@/lib/storefrontService';

type ProductSize = {
    id: string;
    label: string;
    price: number;
};

type ProductCardItem = {
    id: number;
    name: string;
    description: string | null;
    price?: string;
    unit_type: ProductUnitType;
    category_id?: number | null;
    category_name?: string | null;
    image: string | null;
    stock_quantity: number;
    is_out_of_stock?: boolean;
    is_best_seller?: boolean;
    sizes?: ProductSize[];
    allows_addons?: boolean;
};

const props = defineProps<{
    product: ProductCardItem;
}>();

const { isServiceClosed, requireOrderingAvailable } = useStorefrontService();
const isQuickOrderOpen = ref(false);

const description = productCardDescription(props.product.description);

const metaLabel = [
    props.product.category_name,
    props.product.is_best_seller ? 'الأكثر مبيعاً' : null,
]
    .filter(Boolean)
    .join(' · ');

function onImageError(event: Event): void {
    const target = event.target as HTMLImageElement | null;
    const frame = target?.closest('.media-frame');

    if (frame) {
        frame.classList.add('is-broken');
    }
}

function openQuickOrder(): void {
    requireOrderingAvailable(() => {
        isQuickOrderOpen.value = true;
    });
}
</script>

<template>
    <article class="product-card tilt-3d" :class="{ 'opacity-80': product.is_out_of_stock }">
        <Link :href="`/products/${product.id}`" prefetch class="media-frame" :aria-label="product.name">
            <img
                v-if="product.image"
                :src="product.image"
                :alt="product.name"
                loading="lazy"
                decoding="async"
                @error="onImageError"
            />
            <div class="media-fallback" aria-hidden="true">
                <i class="fa-solid fa-bread-slice" />
                <span>{{ product.name }}</span>
            </div>
        </Link>

        <div class="product-card__body">
            <div v-if="metaLabel" class="product-card__meta">
                <span>{{ metaLabel }}</span>
            </div>

            <h3 class="product-card__title">
                <Link :href="`/products/${product.id}`" prefetch>{{ product.name }}</Link>
            </h3>

            <p v-if="description" class="product-card__desc">{{ description }}</p>

            <div v-if="!product.is_out_of_stock" class="product-card__footer">
                <div class="product-card__actions">
                    <button
                        type="button"
                        class="btn btn--primary btn--sm btn--full"
                        :disabled="isServiceClosed"
                        @click="openQuickOrder"
                    >
                        <i class="fa-solid fa-plus" aria-hidden="true" />
                        <span>{{ isServiceClosed ? 'الموقع مغلق' : 'أضف للسلة' }}</span>
                    </button>
                </div>
            </div>
        </div>

        <ProductQuickOrderModal
            :product="{
                id: product.id,
                name: product.name,
                description: product.description,
                price: product.price ?? '0',
                unit_type: product.unit_type,
                image: product.image,
                stock_quantity: product.stock_quantity,
                sizes: product.sizes,
                allows_addons: product.allows_addons,
            }"
            :open="isQuickOrderOpen"
            @close="isQuickOrderOpen = false"
        />
    </article>
</template>
