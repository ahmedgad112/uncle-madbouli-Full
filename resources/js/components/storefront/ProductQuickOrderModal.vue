<script setup lang="ts">
import { Minus, Plus, ShoppingCart, X } from '@lucide/vue';
import { usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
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

type QuickOrderProduct = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: ProductUnitType;
    image: string | null;
    stock_quantity: number;
    sizes?: ProductSize[];
    allows_addons?: boolean;
};

const props = defineProps<{
    product: QuickOrderProduct;
    open: boolean;
}>();

const emit = defineEmits<{
    close: [];
}>();

const page = usePage();
const { requireOrderingAvailable, isServiceClosed } = useStorefrontService();

const quantity = ref(defaultProductQuantity(props.product.unit_type));
const selectedSizeId = ref<string | null>(null);
const selectedAddonIds = ref<number[]>([]);
const notes = ref('');

const sharedAddons = computed(
    () => (page.props.storefrontAddons as ProductAddon[] | undefined) ?? [],
);

const sizes = computed(() => props.product.sizes ?? []);
const hasSizes = computed(() => sizes.value.length > 0);
const allowsAddons = computed(
    () => Boolean(props.product.allows_addons) && sharedAddons.value.length > 0,
);

const selectedSize = computed(
    () => sizes.value.find((size) => size.id === selectedSizeId.value) ?? sizes.value[0] ?? null,
);

const baseUnitPrice = computed(() => {
    if (selectedSize.value) {
        return Number(selectedSize.value.price);
    }

    return Number(props.product.price);
});

const addonsTotal = computed(() =>
    sharedAddons.value
        .filter((addon) => selectedAddonIds.value.includes(addon.id))
        .reduce((sum, addon) => sum + Number(addon.price), 0),
);

const unitPrice = computed(() => baseUnitPrice.value + addonsTotal.value);
const lineTotal = computed(() => unitPrice.value * quantity.value);
const step = computed(() => productQuantityStep(props.product.unit_type));
const unitLabel = computed(() => productUnitLabels[props.product.unit_type]);

function formatPrice(value: number): string {
    return value.toLocaleString('ar-EG');
}

function resetForm(): void {
    quantity.value = defaultProductQuantity(props.product.unit_type);
    selectedSizeId.value = sizes.value[0]?.id ?? null;
    selectedAddonIds.value = [];
    notes.value = '';
}

function toggleAddon(addonId: number): void {
    if (selectedAddonIds.value.includes(addonId)) {
        selectedAddonIds.value = selectedAddonIds.value.filter((id) => id !== addonId);

        return;
    }

    selectedAddonIds.value = [...selectedAddonIds.value, addonId];
}

function close(): void {
    emit('close');
}

function onKeydown(event: KeyboardEvent): void {
    if (event.key === 'Escape' && props.open) {
        close();
    }
}

function submit(event?: MouseEvent): void {
    requireOrderingAvailable(() => {
        triggerFlyToCart(
            (event?.currentTarget as HTMLElement | null) ?? null,
            props.product.image,
        );
        close();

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

watch(
    () => props.open,
    (isOpen) => {
        if (isOpen) {
            resetForm();
            document.body.style.overflow = 'hidden';
        } else {
            document.body.style.overflow = '';
        }
    },
    { immediate: true },
);

watch(
    () => props.product.id,
    () => {
        if (props.open) {
            resetForm();
        }
    },
);

onMounted(() => {
    window.addEventListener('keydown', onKeydown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', onKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport v-if="open" to="body">
        <div
            class="modal-backdrop is-open"
            role="presentation"
            @click.self="close"
        >
            <div
                class="modal-dialog quick-order-dialog"
                role="dialog"
                aria-modal="true"
                :aria-label="`طلب سريع: ${product.name}`"
            >
                <div class="quick-order-dialog__header">
                    <div class="min-w-0">
                        <p class="quick-order-dialog__kicker">طلب سريع</p>
                        <h2 class="quick-order-dialog__title">{{ product.name }}</h2>
                    </div>
                    <button type="button" class="modal-close !float-none !m-0" aria-label="إغلاق" @click="close">
                        <X class="size-5" />
                    </button>
                </div>

                <div class="quick-order-dialog__body">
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

                    <p v-else class="quick-order-dialog__price">
                        {{ formatPrice(baseUnitPrice) }} ج.م
                        <span>/ {{ unitLabel }}</span>
                    </p>

                    <div v-if="allowsAddons">
                        <span class="pdp-group-label">إضافات على الطلب</span>
                        <div class="addons-list">
                            <label
                                v-for="addon in sharedAddons"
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
                </div>

                <div class="quick-order-dialog__footer">
                    <div class="qty-stepper" aria-label="الكمية">
                        <button
                            type="button"
                            aria-label="إنقاص"
                            @click="quantity = clampProductQuantity(quantity - step, product.unit_type, product.stock_quantity)"
                        >
                            <Minus class="mx-auto size-4" />
                        </button>
                        <span class="tabular-nums">{{ quantity }}</span>
                        <button
                            type="button"
                            aria-label="زيادة"
                            @click="quantity = clampProductQuantity(quantity + step, product.unit_type, product.stock_quantity)"
                        >
                            <Plus class="mx-auto size-4" />
                        </button>
                    </div>
                    <button
                        type="button"
                        class="btn btn--primary btn--lg"
                        style="flex: 1"
                        :disabled="isServiceClosed"
                        @click="submit($event)"
                    >
                        <ShoppingCart class="size-5" />
                        {{ isServiceClosed ? 'الموقع مغلق حالياً' : `أضف للسلة — ${formatPrice(lineTotal)} ج.م` }}
                    </button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
