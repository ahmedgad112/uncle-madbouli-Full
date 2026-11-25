<script setup lang="ts">
import { ArrowLeft, ShoppingBag } from '@lucide/vue';
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { useCartState } from '@/lib/cartStore';

defineProps<{
    pulse?: boolean;
}>();

const page = usePage();
const cart = useCartState();

const currentPath = computed(() => {
    const url = page.url ?? '/';

    return url.split('?')[0] ?? '/';
});

const itemsCount = computed(() =>
    Array.isArray(cart.items) && cart.items.length > 0 ? cart.items.length : cart.count,
);

const showCheckoutCta = computed(() => {
    const onCartOrCheckout =
        currentPath.value === '/cart'
        || currentPath.value.startsWith('/cart/')
        || currentPath.value === '/checkout'
        || currentPath.value.startsWith('/checkout/');

    if (onCartOrCheckout) {
        return false;
    }

    return itemsCount.value > 0 || cart.count > 0 || cart.subtotal > 0;
});

function formatPrice(value: number): string {
    return value.toLocaleString('ar-EG');
}
</script>

<template>
    <div
        v-if="showCheckoutCta"
        class="cart-checkout-cta"
        :class="{ 'is-pulse': pulse }"
        role="status"
    >
        <div class="cart-checkout-cta__meta">
            <span class="cart-checkout-cta__icon" aria-hidden="true">
                <ShoppingBag class="size-4" />
            </span>
            <div class="min-w-0 text-right">
                <p class="cart-checkout-cta__count">
                    {{ itemsCount }} في السلة
                </p>
                <p class="cart-checkout-cta__total tabular-nums">
                    {{ formatPrice(cart.subtotal) }} ج.م
                </p>
            </div>
        </div>

        <Link href="/checkout" class="cart-checkout-cta__btn">
            توجه لإكمال الطلب
            <ArrowLeft class="size-4 shrink-0" />
        </Link>
    </div>
</template>
