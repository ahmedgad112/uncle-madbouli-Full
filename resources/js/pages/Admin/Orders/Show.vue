<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import Can from '@/components/admin/Can.vue';
import OrderDetailsPanel from '@/components/admin/OrderDetailsPanel.vue';
import PaymentTransferDetails from '@/components/PaymentTransferDetails.vue';
import OrderReceiptModal from '@/components/OrderReceiptModal.vue';
import { buildOrderFilterParams, type OrderFilterValues } from '@/composables/useOrderFilters';
import { useAutoRefresh } from '@/composables/useAutoRefresh';
import { orderStatusStyles } from '@/lib/activityLogLabels';
import { fulfillmentTypeLabel, fulfillmentTypeStyles } from '@/lib/fulfillmentTypeLabels';
import { destroy as destroyOrder, update as updateOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { assignDelivery } from '@/actions/App/Http/Controllers/OrderDispatchController';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Printer, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

type OrderItem = {
    id: number;
    product_name: string | null;
    unit_type: string | null;
    size_label?: string | null;
    addons?: Array<{ id: number; name: string; price: number }>;
    notes?: string | null;
    quantity_or_weight: string;
    unit_price: string;
    total_price: string;
};

type Order = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    fulfillment_type: string;
    fulfillment_type_label: string;
    payment_method: string | null;
    payment_method_label: string | null;
    payment_account: string | null;
    payment_sender_number: string | null;
    payment_reference: string | null;
    payment_proof_url: string | null;
    subtotal: string;
    delivery_fee: string;
    total_amount: string;
    order_notes: string | null;
    created_at: string | null;
    customer: { id: number; name: string; phone: string; address: string | null } | null;
    branch: { id: number; name: string } | null;
    delivery_user: { id: number; name: string } | null;
    items: OrderItem[];
};

type DeliveryUser = { id: number; name: string };
type Branch = { id: number; name: string };
type Status = { value: string; label: string };

const props = defineProps<{
    order: Order;
    branches: Branch[];
    deliveryUsers: DeliveryUser[];
    statuses: Status[];
    filters: OrderFilterValues;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الطلبات', href: '/admin/orders' },
            { title: 'تفاصيل الطلب', href: '#' },
        ],
    },
});

useAutoRefresh({ only: ['order', 'statuses', 'branches', 'deliveryUsers'] });

const showReceipt = ref(false);

const deliveryUserId = ref(props.order.delivery_user?.id?.toString() ?? '');
const assigningDelivery = ref(false);

const canAssignDelivery = computed(
    () =>
        props.order.fulfillment_type === 'delivery' &&
        !['delivered', 'cancelled'].includes(props.order.status),
);

watch(
    () => props.order.delivery_user?.id,
    (id) => {
        deliveryUserId.value = id?.toString() ?? '';
    },
);

function onDeliveryChange(): void {
    if (deliveryUserId.value === (props.order.delivery_user?.id?.toString() ?? '')) {
        return;
    }

    router.patch(
        assignDelivery.url({ order: props.order.id }),
        { delivery_user_id: deliveryUserId.value === '' ? null : Number(deliveryUserId.value) },
        {
            preserveScroll: true,
            onStart: () => {
                assigningDelivery.value = true;
            },
            onError: () => {
                deliveryUserId.value = props.order.delivery_user?.id?.toString() ?? '';
            },
            onFinish: () => {
                assigningDelivery.value = false;
            },
        },
    );
}

const orderForm = useForm({
    status: props.order.status,
    branch_id: props.order.branch?.id?.toString() ?? '',
});

watch(
    () => props.order,
    (order) => {
        orderForm.status = order.status;
        orderForm.branch_id = order.branch?.id?.toString() ?? '';
    },
);

function submitOrderUpdate(): void {
    if (orderForm.processing) {
        return;
    }

    orderForm.patch(
        updateOrder.url({ order: props.order.id }, { query: buildOrderFilterParams(props.filters) }),
        {
            preserveScroll: true,
        },
    );
}

function onStatusChange(): void {
    if (orderForm.status === props.order.status) {
        return;
    }

    submitOrderUpdate();
}

function onBranchChange(): void {
    const currentBranchId = props.order.branch?.id?.toString() ?? '';

    if (orderForm.branch_id === currentBranchId) {
        return;
    }

    submitOrderUpdate();
}

const receiptOrder = computed(() => ({
    order_number: props.order.order_number,
    status_label: props.order.status_label,
    fulfillment_type: props.order.fulfillment_type,
    fulfillment_type_label: props.order.fulfillment_type_label,
    subtotal: props.order.subtotal,
    delivery_fee: props.order.delivery_fee,
    total_amount: props.order.total_amount,
    order_notes: props.order.order_notes,
    created_at: props.order.created_at,
    customer: {
        name: props.order.customer?.name ?? '—',
        phone: props.order.customer?.phone ?? '—',
        address: props.order.customer?.address ?? null,
    },
    items: props.order.items,
}));

const indexUrl = computed(() => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(buildOrderFilterParams(props.filters))) {
        params.set(key, String(value));
    }

    const query = params.toString();

    return query ? `/admin/orders?${query}` : '/admin/orders';
});

const filterQuery = computed(() => {
    const params = new URLSearchParams();

    for (const [key, value] of Object.entries(buildOrderFilterParams(props.filters))) {
        params.set(key, String(value));
    }

    const query = params.toString();

    return query ? `?${query}` : '';
});

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString('ar-EG') : '';
}

function openReceipt(): void {
    showReceipt.value = true;
}

function printReceipt(): void {
    window.print();
}

function closeReceipt(): void {
    showReceipt.value = false;
}

function deleteOrder(): void {
    if (!confirm(`هل أنت متأكد من حذف الطلب ${props.order.order_number}؟ سيتم حذفه حتى لو تم تسليمه.`)) {
        return;
    }

    router.delete(
        destroyOrder.url({ order: props.order.id }, { query: buildOrderFilterParams(props.filters) }),
    );
}
</script>

<template>
    <Head :title="`طلب ${order.order_number}`" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            :title="order.order_number"
            :subtitle="`${order.customer?.name ?? '—'} • ${formatDate(order.created_at)}`"
        >
            <template #actions>
                <Link
                    :href="indexUrl"
                    class="inline-flex items-center justify-center rounded-2xl border border-border/70 px-4 py-2 text-sm font-semibold text-brand-green transition hover:border-brand-orange/40 hover:bg-brand-cream/50"
                >
                    العودة للطلبات
                </Link>
                <Can permission="orders.delete">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl border border-rose-200 px-4 py-2 text-sm font-semibold text-rose-600 transition hover:bg-rose-600 hover:text-white"
                        @click="deleteOrder"
                    >
                        <Trash2 class="size-4" />
                        حذف الطلب
                    </button>
                </Can>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl border border-brand-green px-4 py-2 text-sm font-semibold text-brand-green transition hover:bg-brand-green hover:text-white"
                    @click="openReceipt"
                >
                    <Printer class="size-4" />
                    طباعة الإيصال
                </button>
                <span
                    class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold ring-1"
                    :class="fulfillmentTypeStyles[order.fulfillment_type] ?? 'bg-muted text-brand-muted ring-border'"
                >
                    {{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}
                </span>
                <span
                    v-if="order.payment_method_label"
                    class="inline-flex rounded-full bg-amber-50 px-3 py-1.5 text-sm font-semibold text-amber-800 ring-1 ring-amber-200"
                >
                    {{ order.payment_method_label }}
                </span>
                <span
                    class="inline-flex rounded-full px-3 py-1.5 text-sm font-semibold ring-1"
                    :class="orderStatusStyles[order.status] ?? 'bg-muted text-brand-muted ring-border'"
                >
                    {{ order.status_label }}
                </span>
            </template>
        </AdminPageHeader>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div class="admin-surface rounded-[18px] bg-white p-4 shadow-sm ring-1 ring-border/50">
                <p class="text-xs font-semibold text-brand-muted">العميل</p>
                <p class="mt-1 font-bold text-brand-green">{{ order.customer?.name ?? '—' }}</p>
                <p class="mt-0.5 text-sm text-brand-muted" dir="ltr">{{ order.customer?.phone ?? '—' }}</p>
            </div>
            <div class="admin-surface rounded-[18px] bg-white p-4 shadow-sm ring-1 ring-border/50">
                <p class="text-xs font-semibold text-brand-muted">طريقة الدفع</p>
                <p v-if="!order.payment_method_label" class="mt-1 font-bold text-brand-green">—</p>
                <PaymentTransferDetails
                    v-else
                    class="mt-1"
                    :method-label="order.payment_method_label"
                    :account-number="order.payment_account"
                    :sender-number="order.payment_sender_number"
                    :reference="order.payment_reference"
                />
            </div>
            <div class="admin-surface rounded-[18px] bg-white p-4 shadow-sm ring-1 ring-border/50">
                <p class="text-xs font-semibold text-brand-muted">الفرع</p>
                <p class="mt-1 font-bold text-brand-green">{{ order.branch?.name ?? 'بدون فرع' }}</p>
                <p v-if="order.fulfillment_type === 'delivery'" class="mt-0.5 text-sm text-brand-muted">
                    الدليفري: {{ order.delivery_user?.name ?? 'غير معيّن' }}
                </p>
                <p class="mt-0.5 text-sm font-bold text-brand-orange">
                    {{ formatPrice(order.total_amount) }} ج.م
                </p>
            </div>
        </div>

        <section class="admin-surface rounded-[18px] bg-white p-5 shadow-sm ring-1 ring-border/50 sm:rounded-3xl">
            <h2 class="mb-4 text-lg font-bold text-brand-green">تفاصيل الطلب</h2>
            <OrderDetailsPanel :order="order" standalone />
        </section>

        <Can :any="['orders.update', 'orders.assign_branch', 'orders.assign_delivery']">
            <section class="admin-surface rounded-[18px] bg-white p-5 shadow-sm ring-1 ring-border/50 sm:rounded-3xl">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold text-brand-green">تحديث الطلب</h2>
                    <p v-if="orderForm.processing" class="text-xs font-semibold text-brand-orange">
                        جاري الحفظ...
                    </p>
                    <p v-else class="text-xs text-brand-muted">
                        يتم الحفظ تلقائياً عند تغيير الحالة أو الفرع
                    </p>
                </div>
                <div class="flex flex-wrap items-end gap-3 rounded-2xl bg-brand-cream/40 p-4">
                    <Can permission="orders.update">
                        <div class="min-w-[160px] flex-1 sm:max-w-xs">
                            <label class="mb-1.5 block text-xs font-semibold text-brand-muted">تحديث الحالة</label>
                            <select
                                v-model="orderForm.status"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20 disabled:opacity-50"
                                :disabled="orderForm.processing"
                                @change="onStatusChange"
                            >
                                <option
                                    v-for="s in statuses"
                                    :key="s.value"
                                    :value="s.value"
                                >
                                    {{ s.label }}
                                </option>
                            </select>
                            <p v-if="orderForm.errors.status" class="mt-1 text-xs text-destructive">
                                {{ orderForm.errors.status }}
                            </p>
                        </div>
                    </Can>
                    <Can permission="orders.assign_branch">
                        <div class="min-w-[160px] flex-1 sm:max-w-xs">
                            <label class="mb-1.5 block text-xs font-semibold text-brand-muted">الفرع</label>
                            <select
                                v-model="orderForm.branch_id"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20 disabled:opacity-50"
                                :disabled="orderForm.processing"
                                @change="onBranchChange"
                            >
                                <option value="">بدون فرع</option>
                                <option
                                    v-for="b in branches"
                                    :key="b.id"
                                    :value="b.id.toString()"
                                >
                                    {{ b.name }}
                                </option>
                            </select>
                            <p v-if="orderForm.errors.branch_id" class="mt-1 text-xs text-destructive">
                                {{ orderForm.errors.branch_id }}
                            </p>
                        </div>
                    </Can>
                    <Can permission="orders.assign_delivery">
                        <div v-if="canAssignDelivery" class="min-w-[160px] flex-1 sm:max-w-xs">
                            <label class="mb-1.5 block text-xs font-semibold text-brand-muted">الدليفري</label>
                            <select
                                v-model="deliveryUserId"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20 disabled:opacity-50"
                                :disabled="assigningDelivery"
                                @change="onDeliveryChange"
                            >
                                <option value="">بدون دليفري</option>
                                <option
                                    v-for="d in deliveryUsers"
                                    :key="d.id"
                                    :value="d.id.toString()"
                                >
                                    {{ d.name }}
                                </option>
                            </select>
                        </div>
                    </Can>
                </div>
            </section>
        </Can>
    </div>

    <div
        v-if="showReceipt"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 print:hidden"
        @click.self="closeReceipt"
    >
        <div class="max-h-[90vh] w-full max-w-md overflow-auto rounded-3xl bg-white p-5 shadow-xl">
            <div class="mb-4 flex items-center justify-between print:hidden">
                <h2 class="text-lg font-bold text-brand-green">معاينة الإيصال</h2>
                <div class="flex gap-2">
                    <button
                        type="button"
                        class="rounded-xl border border-border px-4 py-2 text-sm font-semibold text-brand-green transition hover:bg-brand-cream"
                        @click="closeReceipt"
                    >
                        إغلاق
                    </button>
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-xl bg-brand-orange px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-orange/90"
                        @click="printReceipt"
                    >
                        <Printer class="size-4" />
                        طباعة
                    </button>
                </div>
            </div>

            <OrderReceiptModal
                :order="receiptOrder"
                :branch-name="order.branch?.name"
            />
        </div>
    </div>
</template>
