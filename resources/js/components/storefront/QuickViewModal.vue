<script setup lang="ts">
import {
    Award,
    CakeSlice,
    Gift,
    Minus,
    Plus,
    Scale,
    ShoppingCart,
    Sparkles,
    X,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import { addProductToCart } from '@/lib/cartRequests';
import { triggerFlyToCart } from '@/lib/flyToCart';
import {
    clampProductQuantity,
    defaultProductQuantity,
    productQuantityStep,
    productUnitLabels,
    type ProductUnitType,
} from '@/lib/productQuantity';
import { useStorefrontService } from '@/lib/storefrontService';

type Product = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: ProductUnitType;
    image: string | null;
    stock_quantity: number;
    is_low_stock: boolean;
    is_out_of_stock: boolean;
};

const props = defineProps<{
    product: Product | null;
    isOpen: boolean;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'added', item: { name: string; qty: number; unit: string }): void;
}>();

const { isServiceClosed, requireOrderingAvailable } = useStorefrontService();

const quantity = ref(1);

watch(
    () => props.product,
    (newProd) => {
        if (newProd) {
            quantity.value = defaultProductQuantity(newProd.unit_type);
        }
    },
    { immediate: true },
);

const step = computed(() => (props.product ? productQuantityStep(props.product.unit_type) : 1));
const unitLabel = computed(() => (props.product ? productUnitLabels[props.product.unit_type] : ''));
const maxQuantity = computed(() => props.product?.stock_quantity ?? 100);

const unitIcons: Record<ProductUnitType, typeof CakeSlice> = {
    kg: Scale,
    piece: CakeSlice,
    box: Gift,
};

const totalPrice = computed(() => {
    if (!props.product) {
        return '0';
    }

    return (parseFloat(props.product.price) * quantity.value).toLocaleString('ar-EG');
});

function decrement(): void {
    if (!props.product) {
        return;
    }

    quantity.value = clampProductQuantity(
        quantity.value - step.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function increment(): void {
    if (!props.product) {
        return;
    }

    quantity.value = clampProductQuantity(
        quantity.value + step.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function normalizeQuantity(): void {
    if (!props.product) {
        return;
    }

    quantity.value = clampProductQuantity(
        quantity.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function addToCart(event?: MouseEvent): void {
    if (!props.product) {
        return;
    }

    const currentProd = props.product;
    const qty = quantity.value;
    const unit = unitLabel.value;

    requireOrderingAvailable(() => {
        triggerFlyToCart(
            (event?.currentTarget as HTMLElement | null) ?? null,
            currentProd.image,
        );
        emit('close');

        void addProductToCart({
            product_id: currentProd.id,
            quantity: qty,
            itemName: currentProd.name,
        }).then(() => {
            emit('added', { name: currentProd.name, qty, unit });
        });
    });
}
</script>

<template>
    <teleport to="body">
        <transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div
                v-if="isOpen && product"
                class="fixed inset-0 z-[60] flex items-end justify-center bg-black/60 p-0 sm:items-center sm:p-6"
                @click.self="emit('close')"
            >
                <transition
                    enter-active-class="transition duration-300 ease-out"
                    enter-from-class="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                    enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-active-class="transition duration-200 ease-in"
                    leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                    leave-to-class="opacity-0 translate-y-8 sm:translate-y-4 sm:scale-95"
                >
                    <div
                        class="relative flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl border border-amber-200/80 sm:rounded-3xl"
                    >
                        <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-border sm:hidden" />

                        <button
                            type="button"
                            class="absolute top-3 left-3 z-10 flex size-8 items-center justify-center rounded-full bg-black/25 text-white backdrop-blur-md transition hover:bg-brand-orange sm:top-4 sm:left-4 sm:size-9"
                            @click="emit('close')"
                        >
                            <X class="size-4 sm:size-5" />
                        </button>

                        <div class="grid min-h-0 flex-1 grid-cols-1 overflow-y-auto md:grid-cols-2">
                            <div class="relative flex h-40 items-center justify-center overflow-hidden bg-gradient-to-br from-amber-100/90 via-orange-100/50 to-amber-200/60 p-3 sm:h-56 md:h-full md:p-6">
                                <img
                                    v-if="product.image"
                                    :src="product.image"
                                    :alt="product.name"
                                    class="h-full w-full rounded-xl object-cover shadow-lg ring-1 ring-black/10 sm:rounded-2xl"
                                />
                                <component
                                    v-else
                                    :is="unitIcons[product.unit_type]"
                                    class="size-16 text-brand-green/30 sm:size-28"
                                />

                                <span class="absolute bottom-2 right-2 inline-flex items-center gap-1 rounded-full bg-white/90 px-2.5 py-0.5 text-[10px] font-black text-brand-green shadow-sm backdrop-blur-md sm:bottom-4 sm:right-4 sm:gap-1.5 sm:px-3.5 sm:py-1 sm:text-xs">
                                    <component :is="unitIcons[product.unit_type]" class="size-3 text-brand-orange sm:size-3.5" />
                                    {{ unitLabel }}
                                </span>
                            </div>

                            <div class="flex flex-col p-4 pb-[max(1rem,env(safe-area-inset-bottom))] sm:p-8">
                                <div class="mb-2 inline-flex items-center gap-1.5 text-[11px] font-bold text-brand-orange sm:mb-3 sm:text-xs">
                                    <Sparkles class="size-3.5" />
                                    معاينة وطلب سريع
                                </div>

                                <h2 class="text-lg font-black leading-snug text-brand-green sm:text-2xl">
                                    {{ product.name }}
                                </h2>

                                <p class="mt-1.5 line-clamp-3 text-xs leading-relaxed text-brand-muted sm:mt-2 sm:line-clamp-none sm:text-sm">
                                    {{ product.description || 'حلويات فاخرة محبوبة بتركيبة السمن البلدي الطبيعي 100%' }}
                                </p>

                                <div class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-amber-200/60 bg-amber-50/70 p-2.5 text-[10px] font-semibold text-brand-green sm:mt-4 sm:rounded-2xl sm:p-3 sm:text-xs">
                                    <span class="flex items-center gap-1">
                                        <Award class="size-3.5 text-brand-orange sm:size-4" />
                                        مكونات طبيعية
                                    </span>
                                    <span class="text-emerald-700">متاح للتوصيل</span>
                                </div>

                                <div class="mt-4 border-t border-border pt-3 sm:mt-6 sm:pt-4">
                                    <label class="mb-2 block text-[11px] font-extrabold text-brand-green sm:text-xs">
                                        اختر الكمية:
                                    </label>
                                    <div class="flex items-center gap-2 sm:gap-3">
                                        <button
                                            type="button"
                                            class="flex size-9 items-center justify-center rounded-xl border border-amber-300 bg-amber-50 font-bold text-brand-green transition hover:bg-brand-orange hover:text-white sm:size-10"
                                            @click="decrement"
                                        >
                                            <Minus class="size-3.5 sm:size-4" />
                                        </button>
                                        <input
                                            v-model.number="quantity"
                                            type="number"
                                            :step="step"
                                            :min="step"
                                            :max="maxQuantity"
                                            class="w-16 rounded-xl border border-amber-300 bg-white py-1.5 text-center text-base font-black text-brand-green focus:border-brand-orange focus:outline-none sm:w-20 sm:py-2 sm:text-lg"
                                            @blur="normalizeQuantity"
                                        />
                                        <button
                                            type="button"
                                            class="flex size-9 items-center justify-center rounded-xl border border-amber-300 bg-amber-50 font-bold text-brand-green transition hover:bg-brand-orange hover:text-white sm:size-10"
                                            @click="increment"
                                        >
                                            <Plus class="size-3.5 sm:size-4" />
                                        </button>
                                        <span class="text-[11px] font-extrabold text-brand-muted sm:text-xs">{{ unitLabel }}</span>
                                    </div>
                                </div>

                                <div class="mt-4 flex items-center justify-between gap-3 border-t border-border pt-3 sm:mt-6 sm:pt-4">
                                    <div class="min-w-0">
                                        <p class="text-[10px] font-bold text-brand-muted sm:text-xs">الإجمالي</p>
                                        <p class="text-xl font-black text-brand-orange sm:text-3xl">
                                            {{ totalPrice }}
                                            <span class="text-[10px] font-bold text-brand-green sm:text-xs">ج.م</span>
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        class="inline-flex shrink-0 items-center gap-1.5 rounded-xl bg-gradient-to-r from-brand-orange to-amber-600 px-4 py-2.5 text-xs font-extrabold text-white shadow-lg shadow-brand-orange/30 transition hover:scale-105 active:scale-95 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:scale-100 sm:gap-2 sm:rounded-2xl sm:px-6 sm:py-3.5 sm:text-sm"
                                        :disabled="isServiceClosed"
                                        @click="addToCart($event)"
                                    >
                                        <ShoppingCart class="size-3.5 sm:size-4" />
                                        {{ isServiceClosed ? 'الموقع مغلق' : 'أضف للسلة' }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </transition>
            </div>
        </transition>
    </teleport>
</template>
