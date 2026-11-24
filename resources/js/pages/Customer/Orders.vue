<script setup lang="ts">
import {
    ChevronLeft,
    ClipboardList,
    Package,
    ShoppingBag,
    Store,
    User,
} from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';
import IconBadge from '@/components/storefront/IconBadge.vue';
import { useAutoRefresh } from '@/composables/useAutoRefresh';
import { useOrdersStatusToast } from '@/composables/useOrderStatusToast';
import { orderStatusLabelsAr, orderStatusStyles } from '@/lib/orderStatusLabels';

type Order = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    can_cancel: boolean;
    total_amount: string;
    delivery_fee: string;
    subtotal: string;
    order_notes: string | null;
    branch_name: string | null;
    fulfillment_type: string;
    fulfillment_type_label: string;
    created_at: string | null;
    items: Array<{
        product_name: string | null;
        unit_type: string | null;
        quantity_or_weight: string;
        total_price: string;
    }>;
};

const props = defineProps<{
    orders: Order[];
}>();

useAutoRefresh({ only: ['orders'] });

useOrdersStatusToast(() => props.orders);

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}
</script>

<template>
    <Head title="طلباتي" />

    <div class="mx-auto max-w-4xl px-3 py-5 sm:px-6 sm:py-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 sm:mb-8 sm:gap-4">
            <div class="flex min-w-0 items-center gap-2.5 sm:gap-4">
                <IconBadge :icon="ClipboardList" variant="orange" size="md" class="sm:hidden" />
                <IconBadge :icon="ClipboardList" variant="orange" size="lg" class="hidden sm:inline-flex" />
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-bold text-brand-green sm:text-3xl">طلباتي</h1>
                    <p class="text-xs text-brand-muted sm:text-base">متابعة حالة طلباتك وتحديثها تلقائياً</p>
                </div>
            </div>
            <Link
                href="/customer/profile"
                class="inline-flex items-center gap-2 rounded-2xl border border-brand-green px-4 py-2 text-sm font-semibold text-brand-green transition hover:bg-brand-green hover:text-white"
            >
                <User class="size-4" />
                حسابي
            </Link>
        </div>

        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 sm:mb-4">
            <div class="flex items-center gap-2">
                <ClipboardList class="size-4 text-brand-orange sm:size-5" />
                <h2 class="text-base font-bold text-brand-green sm:text-xl">سجل الطلبات</h2>
            </div>
            <p class="text-[10px] text-brand-muted sm:text-xs">تحديث تلقائي كل 5 ثوانٍ</p>
        </div>

        <div v-if="orders.length === 0" class="rounded-xl bg-white p-8 text-center shadow-sm ring-1 ring-border/50 sm:rounded-2xl sm:p-10">
            <IconBadge :icon="ShoppingBag" variant="cream" size="lg" class="mx-auto mb-4" />
            <p class="text-sm text-brand-muted sm:text-base">لا توجد طلبات بعد</p>
            <Link href="/" class="mt-4 inline-flex items-center gap-2 text-sm font-semibold text-brand-orange">
                <Store class="size-4" />
                تسوق الآن
            </Link>
        </div>

        <div v-else class="space-y-3 sm:space-y-4">
            <Link
                v-for="order in orders"
                :key="order.id"
                :href="`/customer/orders/${order.id}`"
                class="group block rounded-xl bg-white p-3.5 shadow-sm ring-1 ring-border/50 transition hover:-translate-y-0.5 hover:shadow-md hover:ring-brand-orange/30 sm:rounded-2xl sm:p-6"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-start gap-3">
                        <IconBadge :icon="Package" variant="green" size="sm" />
                        <div>
                            <p class="font-bold text-brand-green group-hover:text-brand-orange">
                                {{ order.order_number }}
                            </p>
                            <p class="text-sm text-brand-muted">
                                {{ order.created_at ? new Date(order.created_at).toLocaleDateString('ar-EG') : '' }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            class="rounded-2xl px-3 py-1 text-xs font-semibold"
                            :class="orderStatusStyles[order.status] ?? 'bg-muted text-brand-muted'"
                        >
                            {{ orderStatusLabelsAr[order.status] ?? order.status_label }}
                        </span>
                        <ChevronLeft class="size-5 text-brand-muted transition group-hover:text-brand-orange" />
                    </div>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-sm text-brand-muted">
                    <span class="rounded-lg bg-brand-cream px-2 py-0.5 text-xs font-semibold text-brand-green">
                        {{ order.fulfillment_type_label }}
                    </span>
                    <span v-if="order.branch_name" class="flex items-center gap-1.5">
                        <Store class="size-3.5 text-brand-orange" />
                        الفرع: {{ order.branch_name }}
                    </span>
                </div>

                <ul class="mt-3 space-y-1 border-t border-border pt-3 text-sm">
                    <li
                        v-for="(item, idx) in order.items.slice(0, 3)"
                        :key="idx"
                        class="flex justify-between text-brand-muted"
                    >
                        <span>{{ item.product_name }} × {{ item.quantity_or_weight }}</span>
                        <span>{{ formatPrice(item.total_price) }} ج.م</span>
                    </li>
                    <li v-if="order.items.length > 3" class="text-xs text-brand-muted">
                        + {{ order.items.length - 3 }} أصناف أخرى
                    </li>
                </ul>

                <div class="mt-3 flex items-center justify-between border-t border-border pt-3">
                    <span class="text-sm text-brand-muted">اضغط لمتابعة الطلب</span>
                    <span class="font-bold text-brand-orange">{{ formatPrice(order.total_amount) }} ج.م</span>
                </div>
            </Link>
        </div>
    </div>
</template>
