<script setup lang="ts">
import {
    ArrowRight,
    Minus,
    Plus,
    ShoppingBag,
    Sparkles,
    Trash2,
} from '@lucide/vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import {
    removeCartLine,
    removeOfferLine,
    updateCartLine,
    updateOfferLine,
} from '@/lib/cartRequests';
import { setCart, useCartState } from '@/lib/cartStore';
import { useStorefrontService } from '@/lib/storefrontService';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type CartProductRef = {
    id: number;
    name: string;
    quantity?: number;
    unit_type?: string;
};

type CartAddon = {
    id: number;
    name: string;
    price: number;
};

type CartItem = {
    type: 'product' | 'offer';
    line_key: string;
    product_id: number | null;
    offer_id: number | null;
    name: string;
    unit_type: string;
    unit_price: number;
    quantity: number;
    total_price: number;
    image: string | null;
    max_quantity: number;
    products: CartProductRef[];
    original_total: number | null;
    size_label?: string | null;
    addons?: CartAddon[];
    addon_names?: string[];
    notes?: string;
};

type Cart = {
    count: number;
    subtotal: number;
    items: CartItem[];
};

const props = defineProps<{ cart: Cart }>();

const page = usePage();
const cartState = useCartState();
// Sync from the cart page payload and drop stale prefetches so leaving
// the cart keeps the header badge aligned with the session cart.
setCart(props.cart);

const cart = computed<Cart>(() => ({
    count: cartState.count,
    subtotal: cartState.subtotal,
    items: cartState.items as CartItem[],
}));

const { isServiceClosed, closedMessage, requireOrderingAvailable } = useStorefrontService();

function goToCheckout(): void {
    if (isServiceClosed.value) {
        return;
    }

    // Guests are redirected to login with intended=/checkout by customer.auth.
    router.visit('/checkout');
}

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
    offer: 'عرض',
};

function stepFor(item: CartItem): number {
    if (item.type === 'offer') {
        return 1;
    }

    return item.unit_type === 'kg' ? 0.25 : 1;
}

function formatPrice(value: number): string {
    return value.toLocaleString('ar-EG');
}

function itemKey(item: CartItem): string {
    return item.line_key || (item.type === 'offer' ? `offer-${item.offer_id}` : `product-${item.product_id}`);
}

function customizationLabel(item: CartItem): string | null {
    const parts: string[] = [];

    if (item.size_label) {
        parts.push(item.size_label);
    }

    const addonNames = item.addon_names?.length
        ? item.addon_names
        : (item.addons ?? []).map((addon) => addon.name);

    if (addonNames.length > 0) {
        parts.push(addonNames.join(' + '));
    }

    if (item.notes) {
        parts.push(`ملاحظة: ${item.notes}`);
    }

    return parts.length > 0 ? parts.join(' · ') : null;
}

const pendingRemove = ref<CartItem | null>(null);
const removing = ref(false);

const confirmOpen = computed({
    get: () => pendingRemove.value !== null,
    set: (open: boolean) => {
        if (!open && !removing.value) {
            pendingRemove.value = null;
        }
    },
});

const pendingRemoveKind = computed(() => {
    return pendingRemove.value?.type === 'offer' ? 'العرض' : 'المنتج';
});

function askRemoveCartItem(item: CartItem): void {
    pendingRemove.value = item;
}

function updateQuantity(item: CartItem, quantity: number): void {
    requireOrderingAvailable(() => {
        if (item.type === 'offer') {
            if (quantity <= 0) {
                askRemoveCartItem(item);

                return;
            }

            void updateOfferLine({
                offer_id: item.offer_id!,
                quantity: Math.min(Math.round(quantity), item.max_quantity),
            });

            return;
        }

        if (quantity <= 0) {
            askRemoveCartItem(item);

            return;
        }

        void updateCartLine({
            line_key: item.line_key,
            quantity: Math.min(quantity, item.max_quantity),
        });
    });
}

async function confirmRemoveCartItem(): Promise<void> {
    const item = pendingRemove.value;

    if (!item || removing.value) {
        return;
    }

    removing.value = true;

    try {
        if (item.type === 'offer') {
            await removeOfferLine(item.offer_id!);
        } else {
            await removeCartLine(item.line_key);
        }

        pendingRemove.value = null;
    } finally {
        removing.value = false;
    }
}
</script>

<template>
    <Head title="سلة الطلبات" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">سلة الطلبات</h1>
            <p class="page-banner__subtitle">
                {{ cart.items.length > 0 ? `راجع طلبك (${cart.count} عنصر) قبل إتمام الشراء` : 'سلتك فارغة حالياً' }}
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div
                v-if="isServiceClosed"
                class="alert-success is-visible mb-6 !border !border-red-200 !bg-red-50 !text-red-800"
                role="alert"
            >
                {{ closedMessage }}
            </div>

            <div v-if="cart.items.length === 0" class="empty-state">
                <div class="empty-state__icon">
                    <i class="fa-solid fa-bag-shopping" aria-hidden="true" />
                </div>
                <h2 class="section-title">سلتك فارغة</h2>
                <p class="section-subtitle">تصفّح المنيو وأضف ما يعجبك.</p>
                <Link href="/menu" class="btn btn--primary btn--lg" style="margin-top: 12px">
                    <ArrowRight class="size-4" />
                    تصفّح المنيو
                </Link>
            </div>

            <div v-else class="cart-layout">
                <div class="panel">
                    <h2 class="section-title" style="font-size: 1.35rem; margin: 0 0 18px">محتويات السلة</h2>
                    <div class="cart-items">
                        <article
                            v-for="item in cart.items"
                            :key="itemKey(item)"
                            class="cart-item"
                        >
                            <div class="cart-item__img">
                                <img
                                    v-if="item.image"
                                    :src="item.image"
                                    :alt="item.name"
                                />
                                <div
                                    v-else
                                    class="flex size-full items-center justify-center bg-brand-cream text-[10px] opacity-70"
                                >
                                    بدون صورة
                                </div>
                            </div>

                            <div class="cart-item__body">
                                <div class="cart-item__top">
                                    <div class="min-w-0">
                                        <span
                                            v-if="item.type === 'offer'"
                                            class="mb-1 inline-flex items-center gap-1 text-[11px] font-bold"
                                            style="color: var(--color-secondary)"
                                        >
                                            <Sparkles class="size-3" />
                                            عرض
                                        </span>
                                        <h3 class="cart-item__title">{{ item.name }}</h3>
                                        <p v-if="item.type === 'product' && customizationLabel(item)" class="cart-item__meta">
                                            {{ customizationLabel(item) }}
                                        </p>
                                        <p v-if="item.type === 'product'" class="cart-item__meta">
                                            {{ formatPrice(item.unit_price) }} ج.م / {{ unitLabels[item.unit_type] ?? item.unit_type }}
                                        </p>
                                        <p v-else class="cart-item__meta">
                                            {{
                                                item.products
                                                    .map((product) => {
                                                        const qty = product.quantity ?? 1;
                                                        const unit = unitLabels[product.unit_type ?? ''] ?? '';

                                                        return `${product.name} (${qty} ${unit})`;
                                                    })
                                                    .join(' + ')
                                            }}
                                        </p>
                                    </div>
                                    <strong class="tabular-nums" style="color: var(--color-primary); white-space: nowrap">
                                        {{ formatPrice(item.total_price) }} ج.م
                                    </strong>
                                </div>

                                <div class="cart-item__controls">
                                    <div class="qty-stepper" style="height: 36px">
                                        <button
                                            type="button"
                                            aria-label="إنقاص الكمية"
                                            @click="updateQuantity(item, item.quantity - stepFor(item))"
                                        >
                                            <Minus class="mx-auto size-4" />
                                        </button>
                                        <span class="tabular-nums">{{ item.quantity }}</span>
                                        <button
                                            type="button"
                                            aria-label="زيادة الكمية"
                                            :disabled="item.quantity >= item.max_quantity"
                                            @click="updateQuantity(item, item.quantity + stepFor(item))"
                                        >
                                            <Plus class="mx-auto size-4" />
                                        </button>
                                    </div>
                                    <button
                                        type="button"
                                        class="remove-btn"
                                        :aria-label="`حذف ${item.name}`"
                                        @click="askRemoveCartItem(item)"
                                    >
                                        <Trash2 class="size-3.5" aria-hidden="true" />
                                        <span>حذف</span>
                                    </button>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>

                <aside class="panel max-sm:hidden">
                    <div class="summary-rows">
                        <div class="summary-row">
                            <span>المجموع الفرعي</span>
                            <span class="tabular-nums">{{ formatPrice(cart.subtotal) }} ج.م</span>
                        </div>
                        <div class="summary-row summary-row--total">
                            <span>الإجمالي الكلي</span>
                            <span class="tabular-nums">{{ formatPrice(cart.subtotal) }} ج.م</span>
                        </div>
                    </div>

                    <button
                        v-if="!isServiceClosed"
                        type="button"
                        class="btn btn--primary btn--lg btn--full"
                        @click="goToCheckout"
                    >
                        <ShoppingBag class="size-5" />
                        {{ page.props.auth?.customer ? 'متابعة إتمام الطلب' : 'تسجيل الدخول لإتمام الطلب' }}
                    </button>
                    <p
                        v-else
                        class="btn btn--full !cursor-not-allowed !bg-rose-100 !text-rose-800 !shadow-none"
                    >
                        الموقع مغلق — لا يمكن إتمام الطلب حالياً
                    </p>

                    <Link
                        href="/menu"
                        class="btn btn--outline btn--full"
                        style="margin-top: 10px"
                        :cache-for="0"
                    >
                        متابعة التسوق
                    </Link>
                </aside>
            </div>

            <div
                v-if="cart.items.length > 0"
                class="fixed inset-x-0 bottom-[calc(4.25rem+env(safe-area-inset-bottom))] z-40 flex items-center justify-between gap-3 border-t border-border bg-white/95 px-3 py-2.5 shadow-2xl backdrop-blur-md sm:hidden"
            >
                <div class="min-w-0">
                    <span class="block text-[10px] font-bold opacity-70">الإجمالي</span>
                    <span class="text-base font-black" style="color: var(--color-primary)">
                        {{ formatPrice(cart.subtotal) }} ج.م
                    </span>
                </div>
                <button
                    v-if="!isServiceClosed"
                    type="button"
                    class="btn btn--primary btn--sm"
                    @click="goToCheckout"
                >
                    {{ page.props.auth?.customer ? 'إتمام الطلب' : 'سجّل لإتمام الطلب' }}
                </button>
                <span
                    v-else
                    class="rounded-lg bg-rose-100 px-3 py-2 text-xs font-bold text-rose-800"
                >
                    الموقع مغلق
                </span>
            </div>

            <Link
                v-if="cart.items.length > 0"
                href="/menu"
                class="btn btn--ghost mt-6 sm:!hidden"
                :cache-for="0"
            >
                <ArrowRight class="size-4" />
                متابعة التسوق
            </Link>
        </div>
    </section>

    <Dialog v-model:open="confirmOpen">
        <DialogContent
            class="max-w-md gap-5 rounded-[24px] border p-6 text-right shadow-[var(--shadow-modal)] sm:max-w-md !bg-[var(--color-surface)] !text-[var(--color-text)] !border-[var(--color-border)]"
            :show-close-button="false"
            dir="rtl"
        >
            <DialogHeader class="items-start space-y-2 text-right sm:text-right">
                <div
                    class="mb-1 inline-flex size-11 items-center justify-center rounded-2xl"
                    style="background: var(--color-error-bg); color: var(--color-error)"
                >
                    <Trash2 class="size-5" aria-hidden="true" />
                </div>
                <DialogTitle
                    class="font-[family-name:var(--font-display)] text-xl font-black !text-[var(--color-primary)]"
                >
                    حذف من السلة
                </DialogTitle>
                <DialogDescription class="text-sm font-semibold leading-6 !text-[var(--color-text-muted)]">
                    هل تريد حذف
                    <span class="font-black !text-[var(--color-primary)]">
                        {{ pendingRemove?.name ?? pendingRemoveKind }}
                    </span>
                    من سلة الطلبات؟
                </DialogDescription>
            </DialogHeader>

            <DialogFooter class="gap-2 sm:justify-start">
                <DialogClose as-child>
                    <button
                        type="button"
                        class="btn btn--outline"
                        :disabled="removing"
                    >
                        إلغاء
                    </button>
                </DialogClose>
                <button
                    type="button"
                    class="btn btn--primary"
                    style="background: var(--color-error); border-color: var(--color-error)"
                    :disabled="removing"
                    @click="confirmRemoveCartItem"
                >
                    {{ removing ? 'جاري الحذف...' : 'تأكيد الحذف' }}
                </button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>