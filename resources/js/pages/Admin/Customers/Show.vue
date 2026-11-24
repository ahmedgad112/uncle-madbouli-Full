<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import Can from '@/components/admin/Can.vue';
import StarRating from '@/components/storefront/StarRating.vue';
import { index as customersIndex } from '@/actions/App/Http/Controllers/Admin/CustomerController';
import { show as showOrder } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { fulfillmentTypeLabel, fulfillmentTypeStyles } from '@/lib/fulfillmentTypeLabels';
import { orderStatusStyles } from '@/lib/activityLogLabels';
import { Head, Link } from '@inertiajs/vue3';
import { Mail, MapPin, MessageSquareQuote, Phone, Receipt, ShoppingBag, Star, UserRound } from '@lucide/vue';

type Customer = {
    id: number;
    name: string;
    phone: string | null;
    secondary_phone: string | null;
    address: string | null;
    governorate: string | null;
    notes: string | null;
    email: string | null;
    orders_count: number;
    reviews_count: number;
};

type Order = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    fulfillment_type: string;
    fulfillment_type_label: string;
    total_amount: string;
    created_at: string | null;
    items_count: number;
    branch: { id: number; name: string } | null;
};

type Review = {
    id: number;
    rating: number;
    comment: string | null;
    product_name: string | null;
    created_at: string | null;
};

type PaginatedOrders = {
    data: Order[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    customer: Customer;
    orders: PaginatedOrders;
    reviews: Review[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'العملاء', href: customersIndex.url() },
            { title: 'بروفايل العميل', href: '#' },
        ],
    },
});

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatDate(value: string | null): string {
    if (!value) {
        return '—';
    }

    return new Date(value).toLocaleString('ar-EG', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <Head :title="`بروفايل ${customer.name}`" />

    <div class="space-y-6 pb-6">
        <Link
            :href="customersIndex.url()"
            class="inline-flex items-center text-sm font-bold text-brand-orange hover:underline"
        >
            ← العودة لسجل العملاء
        </Link>

        <AdminPageHeader
            :title="customer.name"
            subtitle="بيانات العميل، سجل الطلبات، وتقييمات المنتجات"
            :icon="UserRound"
            :badge="`${customer.orders_count} طلب · ${customer.reviews_count} تقييم`"
        />

        <section class="overflow-hidden rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
            <h2 class="mb-4 text-base font-black text-brand-green">بيانات العميل</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex items-start gap-3 rounded-2xl bg-brand-cream/40 p-4">
                    <Phone class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                    <div>
                        <p class="text-xs font-bold text-brand-muted">الهاتف الرئيسي</p>
                        <p dir="ltr" class="mt-1 font-bold text-brand-green">{{ customer.phone ?? '—' }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-2xl bg-brand-cream/40 p-4">
                    <Phone class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                    <div>
                        <p class="text-xs font-bold text-brand-muted">هاتف إضافي</p>
                        <p dir="ltr" class="mt-1 font-bold text-brand-green">{{ customer.secondary_phone ?? '—' }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-2xl bg-brand-cream/40 p-4">
                    <Mail class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                    <div>
                        <p class="text-xs font-bold text-brand-muted">البريد الإلكتروني</p>
                        <p dir="ltr" class="mt-1 font-bold text-brand-green">{{ customer.email ?? '—' }}</p>
                    </div>
                </div>
                <div class="flex items-start gap-3 rounded-2xl bg-brand-cream/40 p-4">
                    <MapPin class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                    <div>
                        <p class="text-xs font-bold text-brand-muted">المحافظة والعنوان</p>
                        <p class="mt-1 font-medium leading-relaxed text-brand-green">
                            <template v-if="customer.governorate">{{ customer.governorate }} — </template>
                            {{ customer.address ?? '—' }}
                        </p>
                    </div>
                </div>
            </div>
            <div v-if="customer.notes" class="mt-4 rounded-2xl border border-amber-200/70 bg-amber-50/70 p-4">
                <p class="text-xs font-bold text-brand-muted">ملاحظات خاصة</p>
                <p class="mt-1 text-sm font-medium leading-relaxed text-brand-green">{{ customer.notes }}</p>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <ShoppingBag class="size-5 text-brand-orange" />
                <h2 class="text-base font-black text-brand-green">طلبات العميل</h2>
            </div>

            <AdminEmptyState
                v-if="orders.data.length === 0"
                title="لا توجد طلبات لهذا العميل"
                description="ستظهر الطلبات هنا فور تسجيل أول طلب باسمه"
                :icon="Receipt"
            />

            <div v-else class="space-y-3">
                <div class="space-y-3 md:hidden">
                    <AdminRecordCard
                        v-for="order in orders.data"
                        :key="order.id"
                        :title="order.order_number"
                    >
                        <AdminCardRow label="الحالة">{{ order.status_label }}</AdminCardRow>
                        <AdminCardRow label="النوع">{{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}</AdminCardRow>
                        <AdminCardRow label="الإجمالي">{{ formatPrice(order.total_amount) }} ج.م</AdminCardRow>
                        <AdminCardRow label="التاريخ">{{ formatDate(order.created_at) }}</AdminCardRow>
                        <template #actions>
                            <Can permission="orders.view">
                                <Link :href="showOrder.url(order.id)" class="text-xs font-bold text-brand-orange">
                                    عرض الطلب
                                </Link>
                            </Can>
                        </template>
                    </AdminRecordCard>
                </div>

                <div class="hidden overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm md:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-border/60 bg-brand-cream/60">
                            <tr class="text-xs font-extrabold text-brand-green">
                                <th class="px-6 py-4 text-right">رقم الطلب</th>
                                <th class="px-6 py-4 text-right">الحالة</th>
                                <th class="px-6 py-4 text-right">النوع</th>
                                <th class="px-6 py-4 text-right">الفرع</th>
                                <th class="px-6 py-4 text-right">الإجمالي</th>
                                <th class="px-6 py-4 text-right">التاريخ</th>
                                <th class="px-6 py-4 text-right">إجراء</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr
                                v-for="order in orders.data"
                                :key="order.id"
                                class="transition hover:bg-brand-cream/20"
                            >
                                <td class="px-6 py-4 font-black text-brand-green">{{ order.order_number }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1"
                                        :class="orderStatusStyles[order.status] ?? 'bg-brand-cream text-brand-green ring-border'"
                                    >
                                        {{ order.status_label }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold ring-1"
                                        :class="fulfillmentTypeStyles[order.fulfillment_type] ?? 'bg-brand-cream text-brand-green ring-border'"
                                    >
                                        {{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-xs font-medium text-brand-muted">{{ order.branch?.name ?? '—' }}</td>
                                <td class="px-6 py-4 font-bold text-brand-green">{{ formatPrice(order.total_amount) }} ج.م</td>
                                <td class="px-6 py-4 text-xs text-brand-muted">{{ formatDate(order.created_at) }}</td>
                                <td class="px-6 py-4">
                                    <Can permission="orders.view">
                                        <Link
                                            :href="showOrder.url(order.id)"
                                            class="text-xs font-extrabold text-brand-orange hover:underline"
                                        >
                                            عرض
                                        </Link>
                                    </Can>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <AdminPagination :links="orders.links" />
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <MessageSquareQuote class="size-5 text-brand-orange" />
                <h2 class="text-base font-black text-brand-green">تقييمات المنتجات</h2>
            </div>

            <AdminEmptyState
                v-if="reviews.length === 0"
                title="لا توجد تقييمات بعد"
                description="تظهر هنا تقييمات العميل بعد استلام الطلبات"
                :icon="Star"
            />

            <div v-else class="grid gap-3 sm:grid-cols-2">
                <article
                    v-for="review in reviews"
                    :key="review.id"
                    class="rounded-3xl border border-border/50 bg-white p-5 shadow-sm"
                >
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div>
                            <p class="font-extrabold text-brand-green">{{ review.product_name ?? 'منتج محذوف' }}</p>
                            <p class="mt-0.5 text-xs text-brand-muted">{{ formatDate(review.created_at) }}</p>
                        </div>
                        <StarRating :rating="review.rating" size="sm" />
                    </div>
                    <p v-if="review.comment" class="text-sm leading-relaxed font-medium text-brand-green">
                        "{{ review.comment }}"
                    </p>
                    <p v-else class="text-sm text-brand-muted">بدون تعليق</p>
                </article>
            </div>
        </section>
    </div>
</template>
