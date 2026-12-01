import { router } from '@inertiajs/vue3';
import { reactive } from 'vue';

export type CartSummary = {
    count: number;
    subtotal: number;
    items: unknown[];
};

const cartState = reactive<CartSummary>({
    count: 0,
    subtotal: 0,
    items: [],
});

export function useCartState(): CartSummary {
    return cartState;
}

export function hydrateCart(cart: Partial<CartSummary> | null | undefined): void {
    if (!cart) {
        return;
    }

    cartState.count = Number(cart.count ?? 0);
    cartState.subtotal = Number(cart.subtotal ?? 0);
    cartState.items = Array.isArray(cart.items) ? [...cart.items] : [];
}

/**
 * Apply a fresh cart summary from a cart mutation and drop stale Inertia
 * prefetches so navigating back to menu/home keeps the live cart badge.
 */
export function setCart(cart: CartSummary): void {
    hydrateCart(cart);
    router.flushAll();
}
