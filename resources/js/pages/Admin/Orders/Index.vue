<script setup lang="ts">
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import Can from '@/components/admin/Can.vue';
import OrderFiltersPanel from '@/components/admin/OrderFiltersPanel.vue';
import NewOrderSoundToggle from '@/components/NewOrderSoundToggle.vue';
import { useNewOrderPolling } from '@/composables/useNewOrderPolling';
import {
    buildOrderFilterParams,
    hasActiveOrderFilters,
    type OrderFilterValues,
} from '@/composables/useOrderFilters';
import { orderStatusStyles } from '@/lib/activityLogLabels';
import {
    fulfillmentTypeLabel,
    fulfillmentTypeStyles,
} from '@/lib/fulfillmentTypeLabels';
import { destroy as destroyOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    Receipt,
    Plus,
    Clock,
    CheckCircle2,
    Truck,
    AlertCircle,
    Phone,
    Store,
    Tag,
    Trash2,
} from '@lucide/vue';
import { computed } from 'vue';

type Order = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    fulfillment_type: string;
    fulfillment_type_label: string;
    delivery_fee: string;
    discount_code: string | null;
    discount_amount: string;
    total_amount: string;
    created_at: string | null;
    items_count: number;
    customer: { id: number; name: string; phone: string } | null;
    branch: { id: number; name: string } | null;
};

type Branch = { id: number; name: string };
type Category = { id: number; name: string };
type Product = { id: number; name: string };
type Status = { value: string; label: string };

type PaginatedOrders = {
    data: Order[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    orders: PaginatedOrders;
    branches: Branch[];
    categories: Category[];
    products: Product[];
    statuses: Status[];
    filters: OrderFilterValues;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الطلبات', href: '/admin/orders' },
        ],
    },
});

const filterQuery = computed(() => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(
        buildOrderFilterParams(props.filters),
    )) {
        params.set(key, String(value));
    }

    const query = params.toString();

    return query ? `?${query}` : '';
});

const hasFilters = computed(() => hasActiveOrderFilters(props.filters));

const { isNewOrder, markOrderSeen, soundEnabled, soundArmed, toggleSound } =
    useNewOrderPolling(() => props.orders.data, {
        only: ['orders'],
    });

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}

function hasDiscount(order: Order): boolean {
    return Number(order.discount_amount) > 0;
}

function formatDate(value: string | null): string {
    if (!value) return '';
    return new Date(value).toLocaleString('ar-EG', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function filterByStatus(statusValue: string) {
    const currentParams = buildOrderFilterParams(props.filters);
    if (statusValue === '') {
        delete currentParams.status;
    } else {
        currentParams.status = statusValue;
    }
    router.get('/admin/orders', currentParams, { preserveScroll: true });
}

function deleteOrder(order: Order): void {
    if (
        !confirm(
            `هل أنت متأكد من حذف الطلب ${order.order_number}؟ سيتم حذفه حتى لو تم تسليمه.`,
        )
    ) {
        return;
    }

    router.delete(
        destroyOrder.url(
            { order: order.id },
            { query: buildOrderFilterParams(props.filters) },
        ),
    );
}
</script>

<template>
    <Head title="متابعة وإدارة الطلبات" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="إدارة وتوزيع الطلبات"
            subtitle="متابعة فورية ومباشرة لحالات الطلبات — تحديث تلقائي مستمر"
            :icon="Receipt"
            :badge="`${orders.data.length} طلب معروض`"
        >
            <template #actions>
                <NewOrderSoundToggle
                    :enabled="soundEnabled"
                    :armed="soundArmed"
                    @toggle="toggleSound"
                />
                <Can permission="orders.create">
                    <Link
                        href="/admin/orders/create"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إنشاء طلب جديد
                    </Link>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Quick Status Pills Filter -->
        <div
            class="flex flex-wrap items-center gap-2 overflow-x-auto rounded-3xl border border-border/50 bg-white p-2.5 shadow-xs"
        >
            <button
                type="button"
                class="rounded-2xl px-4 py-2 text-xs font-extrabold transition duration-200"
                :class="
                    !filters.status
                        ? 'bg-brand-orange text-white shadow-sm'
                        : 'bg-brand-cream/50 text-brand-green hover:bg-brand-cream hover:text-brand-orange'
                "
                @click="filterByStatus('')"
            >
                جميع الطلبات
            </button>

            <button
                v-for="st in statuses"
                :key="st.value"
                type="button"
                class="rounded-2xl px-4 py-2 text-xs font-extrabold transition duration-200"
                :class="
                    filters.status === st.value
                        ? 'bg-brand-orange text-white shadow-sm'
                        : 'bg-brand-cream/50 text-brand-green hover:bg-brand-cream hover:text-brand-orange'
                "
                @click="filterByStatus(st.value)"
            >
                {{ st.label }}
            </button>
        </div>

        <OrderFiltersPanel
            path="/admin/orders"
            title="تصفية وتقارير الطلبات المتقدمة"
            :filters="filters"
            :branches="branches"
            :categories="categories"
            :products="products"
            :statuses="statuses"
        />

        <AdminEmptyState
            v-if="orders.data.length === 0"
            title="لا توجد طلبات مطابقة"
            :description="
                hasFilters
                    ? 'تأكد من خيارات البحث والفلاتر المختارة'
                    : 'الطلبات الجديدة تظهر هنا فور ورودها'
            "
            :icon="Receipt"
        />

        <div v-else class="space-y-4">
            <article
                v-for="order in orders.data"
                :key="`${order.id}-${order.status}-${order.branch?.id ?? 0}-${order.total_amount}`"
                class="group relative overflow-hidden rounded-3xl border bg-white p-5 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-md"
                :class="
                    isNewOrder(order.id)
                        ? 'border-brand-orange/80 shadow-md ring-2 shadow-brand-orange/10 ring-brand-orange/30 hover:border-brand-orange/40'
                        : hasDiscount(order)
                          ? 'border-emerald-300 bg-emerald-50/50 ring-2 ring-emerald-200/80 hover:border-emerald-400'
                          : 'border-border/50 hover:border-brand-orange/40'
                "
            >
                <Link
                    :href="`/admin/orders/${order.id}${filterQuery}`"
                    class="absolute inset-0 z-0"
                    @click="markOrderSeen(order.id)"
                >
                    <span class="sr-only"
                        >عرض الطلب {{ order.order_number }}</span
                    >
                </Link>

                <div
                    class="pointer-events-none relative z-[1] flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="min-w-0 flex-1 space-y-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="text-lg font-black text-brand-green transition group-hover:text-brand-orange"
                            >
                                {{ order.order_number }}
                            </span>
                            <span
                                v-if="isNewOrder(order.id)"
                                class="inline-flex animate-pulse items-center gap-1 rounded-full bg-brand-orange px-3 py-0.5 text-[11px] font-black text-white"
                            >
                                <span
                                    class="size-1.5 animate-ping rounded-full bg-white"
                                />
                                طلب جديد
                            </span>
                            <span
                                v-if="hasDiscount(order)"
                                class="inline-flex items-center gap-1 rounded-full bg-emerald-100 px-3 py-0.5 text-[11px] font-black text-emerald-800 ring-1 ring-emerald-200"
                            >
                                <Tag class="size-3" />
                                خصم
                                <span v-if="order.discount_code" dir="ltr">{{
                                    order.discount_code
                                }}</span>
                            </span>
                            <span
                                class="inline-flex items-center gap-1 rounded-full px-3 py-0.5 text-[11px] font-extrabold ring-1"
                                :class="
                                    fulfillmentTypeStyles[
                                        order.fulfillment_type
                                    ] ?? 'bg-muted text-brand-muted ring-border'
                                "
                            >
                                <Truck
                                    v-if="order.fulfillment_type === 'delivery'"
                                    class="size-3"
                                />
                                <Store v-else class="size-3" />
                                {{
                                    fulfillmentTypeLabel(
                                        order.fulfillment_type,
                                        order.fulfillment_type_label,
                                    )
                                }}
                            </span>
                            <span
                                class="inline-flex rounded-full px-3 py-0.5 text-[11px] font-extrabold ring-1"
                                :class="
                                    orderStatusStyles[order.status] ??
                                    'bg-muted text-brand-muted ring-border'
                                "
                            >
                                {{ order.status_label }}
                            </span>
                        </div>

                        <div
                            class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs font-semibold text-brand-muted"
                        >
                            <span
                                class="flex items-center gap-1 font-bold text-brand-green"
                            >
                                {{ order.customer?.name ?? 'زائر' }}
                            </span>
                            <span
                                v-if="order.customer?.phone"
                                class="flex items-center gap-1 text-brand-muted/80"
                                dir="ltr"
                            >
                                <Phone class="size-3 text-brand-orange" />
                                {{ order.customer.phone }}
                            </span>
                            <span
                                class="flex items-center gap-1 text-brand-muted/80"
                            >
                                <Store class="size-3 text-brand-green" />
                                {{ order.branch?.name ?? 'غير مُسند لفرع' }}
                            </span>
                        </div>

                        <p class="text-[11px] font-medium text-brand-muted/70">
                            تم الإنشاء: {{ formatDate(order.created_at) }}
                        </p>
                    </div>

                    <div
                        class="flex items-center justify-between gap-4 border-t border-border/40 pt-3 sm:justify-end sm:border-0 sm:pt-0"
                    >
                        <div class="text-right">
                            <p
                                class="text-2xl font-black tracking-tight text-brand-orange"
                            >
                                {{ formatPrice(order.total_amount) }}
                                <span class="text-xs font-bold text-brand-muted"
                                    >ج.م</span
                                >
                            </p>
                            <p
                                v-if="hasDiscount(order)"
                                class="text-xs font-extrabold text-emerald-700"
                            >
                                خصم {{ formatPrice(order.discount_amount) }} ج.م
                            </p>
                            <p class="text-xs font-semibold text-brand-muted">
                                {{ order.items_count }} صنف
                                <template
                                    v-if="order.fulfillment_type === 'delivery'"
                                >
                                    · توصيل:
                                    {{ formatPrice(order.delivery_fee) }} ج.م
                                </template>
                            </p>
                        </div>
                        <Can permission="orders.delete">
                            <button
                                type="button"
                                class="pointer-events-auto relative z-[1] flex size-10 items-center justify-center rounded-2xl border border-rose-200 bg-white text-rose-600 transition hover:bg-rose-600 hover:text-white"
                                @click.stop="deleteOrder(order)"
                            >
                                <Trash2 class="size-4 stroke-[2.5]" />
                                <span class="sr-only"
                                    >حذف الطلب {{ order.order_number }}</span
                                >
                            </button>
                        </Can>
                        <div
                            class="pointer-events-none flex size-10 items-center justify-center rounded-2xl bg-brand-cream/80 text-brand-green transition duration-200 group-hover:bg-brand-orange group-hover:text-white"
                        >
                            <ChevronLeft class="size-5 stroke-[2.5]" />
                        </div>
                    </div>
                </div>
            </article>
        </div>

        <AdminPagination :links="orders.links" />
    </div>
</template>
