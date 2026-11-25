import { CART_ADDED_EVENT, type CartAddedDetail } from '@/lib/flashToast';
import { setCart, type CartSummary } from '@/lib/cartStore';

type CartMutationResponse = {
    cart: CartSummary;
    message?: string;
};

type CartMutationError = {
    message?: string;
    errors?: Record<string, string[]>;
};

function csrfToken(): string {
    const meta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    if (meta) {
        return meta;
    }

    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);

    return match?.[1] ? decodeURIComponent(match[1]) : '';
}

export function notifyCartAdded(detail?: CartAddedDetail): void {
    window.dispatchEvent(
        new CustomEvent<CartAddedDetail>(CART_ADDED_EVENT, {
            detail: {
                message: detail?.message ?? 'تمت الإضافة إلى السلة.',
                itemName: detail?.itemName,
            },
        }),
    );
}

async function mutateCart(
    method: 'POST' | 'PATCH' | 'DELETE',
    url: string,
    body?: Record<string, unknown>,
): Promise<CartSummary> {
    const response = await fetch(url, {
        method,
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-XSRF-TOKEN': csrfToken(),
        },
        body: body === undefined ? undefined : JSON.stringify(body),
    });

    const data = (await response.json().catch(() => ({}))) as CartMutationResponse & CartMutationError;

    if (!response.ok) {
        const firstError = data.errors ? Object.values(data.errors)[0]?.[0] : undefined;
        throw new Error(firstError ?? data.message ?? 'تعذّر تحديث السلة.');
    }

    if (!data.cart) {
        throw new Error('تعذّر تحديث السلة.');
    }

    // Update a local reactive store only — never trigger an Inertia client visit.
    setCart(data.cart);

    return data.cart;
}

export async function addProductToCart(payload: {
    product_id: number;
    quantity: number;
    size_id?: string | null;
    addon_ids?: number[];
    notes?: string | null;
    itemName?: string;
}): Promise<void> {
    const { itemName, ...body } = payload;

    await mutateCart('POST', '/cart', body);
    notifyCartAdded({ itemName, message: 'تمت إضافة المنتج إلى السلة.' });
}

export async function addOfferToCart(payload: {
    offer_id: number;
    quantity?: number;
    itemName?: string;
}): Promise<void> {
    const { itemName, ...body } = payload;

    await mutateCart('POST', '/cart/offers', body);
    notifyCartAdded({ itemName, message: 'تمت إضافة العرض إلى السلة.' });
}

export async function updateCartLine(payload: {
    line_key: string;
    quantity: number;
}): Promise<void> {
    await mutateCart('PATCH', '/cart', payload);
}

export async function updateOfferLine(payload: {
    offer_id: number;
    quantity: number;
}): Promise<void> {
    await mutateCart('PATCH', '/cart/offers', payload);
}

export async function removeCartLine(lineKey: string): Promise<void> {
    await mutateCart('DELETE', `/cart/${encodeURIComponent(lineKey)}`);
}

export async function removeOfferLine(offerId: number): Promise<void> {
    await mutateCart('DELETE', `/cart/offers/${offerId}`);
}
