import { router } from '@inertiajs/vue3';
import { toast } from 'vue-sonner';
import type { FlashToast } from '@/types/ui';

export const CART_ADDED_EVENT = 'storefront:cart-added';

export type CartAddedDetail = {
    message: string;
    itemName?: string;
};

export function initializeFlashToast(): void {
    router.on('flash', (event) => {
        const flash = (event as CustomEvent).detail?.flash;
        const data = flash?.toast as FlashToast | undefined;

        if (!data) {
            return;
        }

        if (data.withCheckoutAction) {
            window.dispatchEvent(
                new CustomEvent<CartAddedDetail>(CART_ADDED_EVENT, {
                    detail: {
                        message: data.message,
                        itemName: data.itemName,
                    },
                }),
            );

            return;
        }

        toast[data.type](data.message);
    });
}
