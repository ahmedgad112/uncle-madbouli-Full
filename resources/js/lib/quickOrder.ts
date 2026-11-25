import { shallowRef } from 'vue';
import type { ProductUnitType } from '@/lib/productQuantity';

export type QuickOrderProduct = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: ProductUnitType;
    image: string | null;
    stock_quantity: number;
    sizes?: Array<{
        id: string;
        label: string;
        price: number;
    }>;
    allows_addons?: boolean;
};

export const quickOrderProduct = shallowRef<QuickOrderProduct | null>(null);
export const quickOrderOpen = shallowRef(false);

export function openQuickOrder(product: QuickOrderProduct): void {
    quickOrderProduct.value = product;
    quickOrderOpen.value = true;
}

export function closeQuickOrder(): void {
    quickOrderOpen.value = false;
}
