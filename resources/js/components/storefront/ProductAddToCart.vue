<script setup lang="ts">
import { Minus, Plus, ShoppingCart } from '@lucide/vue';
import { computed, ref, useSlots } from 'vue';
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
    unit_type: ProductUnitType;
    stock_quantity: number;
};

const props = withDefaults(
    defineProps<{
        product: Product;
        size?: 'sm' | 'md';
        buttonLabel?: string;
        layout?: 'stack' | 'card';
    }>(),
    {
        size: 'md',
        buttonLabel: 'أضف للسلة',
        layout: 'stack',
    },
);

const slots = useSlots();
const quantity = ref(defaultProductQuantity(props.product.unit_type));
const { isServiceClosed, requireOrderingAvailable } = useStorefrontService();

const step = computed(() => productQuantityStep(props.product.unit_type));
const maxQuantity = computed(() => props.product.stock_quantity);
const unitLabel = computed(() => productUnitLabels[props.product.unit_type]);
const isCard = computed(() => props.layout === 'card');
const hasBeforeButton = computed(() => Boolean(slots['before-button']));

const buttonSizeClasses = computed(() =>
    props.size === 'sm'
        ? 'min-h-10 rounded-[var(--radius-sm)] px-3 py-2 text-[0.8rem] sm:min-h-11 sm:text-sm'
        : 'min-h-11 rounded-[var(--radius-sm)] px-4 py-2.5 text-sm',
);

const controlSizeClasses = computed(() =>
    props.size === 'sm' ? 'size-8 sm:size-9' : 'size-10',
);

const inputSizeClasses = computed(() =>
    props.size === 'sm' ? 'w-11 text-sm sm:w-14 sm:text-base' : 'w-16 text-base',
);

function decrement(): void {
    quantity.value = clampProductQuantity(
        quantity.value - step.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function increment(): void {
    quantity.value = clampProductQuantity(
        quantity.value + step.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function normalizeQuantity(): void {
    quantity.value = clampProductQuantity(
        quantity.value,
        props.product.unit_type,
        maxQuantity.value,
    );
}

function addToCart(event: MouseEvent): void {
    requireOrderingAvailable(() => {
        triggerFlyToCart(event.currentTarget as HTMLElement | null);

        void addProductToCart({
            product_id: props.product.id,
            quantity: quantity.value,
        });
    });
}
</script>

<template>
    <div class="product-add" :class="isCard ? 'product-add--card' : 'product-add--stack'">
        <div class="product-add__qty" :class="size === 'sm' ? 'product-add__qty--sm' : ''">
            <button
                type="button"
                class="product-add__step"
                :class="controlSizeClasses"
                aria-label="إنقاص الكمية"
                @click="decrement"
            >
                <Minus :class="size === 'sm' ? 'size-3.5' : 'size-4'" />
            </button>

            <div class="product-add__value">
                <input
                    v-model.number="quantity"
                    type="number"
                    :step="step"
                    :min="step"
                    :max="maxQuantity"
                    class="product-add__input"
                    :class="inputSizeClasses"
                    @blur="normalizeQuantity"
                />
                <span class="product-add__unit">{{ unitLabel }}</span>
            </div>

            <button
                type="button"
                class="product-add__step"
                :class="controlSizeClasses"
                aria-label="زيادة الكمية"
                @click="increment"
            >
                <Plus :class="size === 'sm' ? 'size-3.5' : 'size-4'" />
            </button>
        </div>

        <div class="product-add__actions" :class="hasBeforeButton ? 'product-add__actions--split' : ''">
            <slot name="before-button" />
            <button
                type="button"
                class="product-add__submit"
                :class="buttonSizeClasses"
                :disabled="isServiceClosed"
                @click="addToCart($event)"
            >
                <ShoppingCart :class="size === 'sm' ? 'size-3.5 sm:size-4' : 'size-4'" />
                <span>{{ isServiceClosed ? 'الموقع مغلق' : buttonLabel }}</span>
            </button>
        </div>
    </div>
</template>

<style scoped>
.product-add {
    display: flex;
    flex-direction: column;
    gap: 10px;
    width: 100%;
    min-width: 0;
}

.product-add__qty {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    width: 100%;
    padding: 4px;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-sm);
    background: var(--color-surface);
}

.product-add__qty--sm {
    padding: 3px;
}

.product-add__step {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid var(--color-border);
    border-radius: calc(var(--radius-sm) - 2px);
    background: var(--color-bg);
    color: var(--color-primary);
    transition:
        background-color var(--duration-fast) var(--ease-out),
        border-color var(--duration-fast) var(--ease-out),
        color var(--duration-fast) var(--ease-out),
        transform var(--duration-fast) var(--ease-out);
}

.product-add__step:hover {
    border-color: var(--color-accent);
    background: var(--color-accent);
    color: #fff;
}

.product-add__step:active {
    transform: scale(0.94);
}

.product-add__value {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-width: 0;
    flex: 1;
}

.product-add__input {
    border: 1px solid var(--color-border);
    border-radius: calc(var(--radius-sm) - 2px);
    background: #fff;
    text-align: center;
    font-weight: 800;
    color: var(--color-primary);
    padding-block: 6px;
}

.product-add__input:focus {
    outline: none;
    border-color: var(--color-accent);
    box-shadow: 0 0 0 3px rgba(201, 148, 86, 0.18);
}

.product-add__unit {
    font-size: 0.75rem;
    font-weight: 700;
    color: var(--color-text-muted);
    white-space: nowrap;
}

.product-add__actions {
    display: grid;
    width: 100%;
    gap: 8px;
}

.product-add__actions--split {
    grid-template-columns: 1fr 1.25fr;
}

.product-add__actions :deep(.btn) {
    width: 100%;
    min-width: 0;
}

.product-add__submit {
    display: inline-flex;
    width: 100%;
    align-items: center;
    justify-content: center;
    gap: 8px;
    border: 0;
    background: linear-gradient(135deg, var(--color-accent) 0%, #b45309 100%);
    color: #fff;
    font-weight: 800;
    box-shadow: 0 8px 18px -10px rgba(180, 83, 9, 0.55);
    transition:
        transform var(--duration-fast) var(--ease-out),
        box-shadow var(--duration-fast) var(--ease-out),
        filter var(--duration-fast) var(--ease-out);
}

.product-add__submit:hover:not(:disabled) {
    transform: translateY(-1px);
    filter: brightness(1.03);
    box-shadow: 0 12px 22px -10px rgba(180, 83, 9, 0.6);
}

.product-add__submit:active:not(:disabled) {
    transform: translateY(1px);
}

.product-add__submit:disabled {
    cursor: not-allowed;
    opacity: 0.6;
}

@media (max-width: 440px) {
    .product-add__actions--split {
        grid-template-columns: 1fr;
    }
}
</style>
