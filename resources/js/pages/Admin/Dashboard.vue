<script setup lang="ts">
import {
    ArrowLeft,
    Banknote,
    CalendarDays,
    CheckCircle2,
    Clock3,
    Headphones,
    Package,
    Receipt,
    Sparkles,
    Store,
    TrendingUp,
    TriangleAlert,
    Users,
} from '@lucide/vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import StatCard from '@/components/admin/StatCard.vue';
import { fulfillmentTypeLabel, fulfillmentTypeStyles } from '@/lib/fulfillmentTypeLabels';
import type { User } from '@/types/auth';

type Stats = {
    total_sales: number;
    total_orders: number;
    pending_orders: number;
    delivered_orders: number;
    today_orders: number;
    active_products: number;
    low_stock_products: number;
};

type BranchPerf = {
    id: number;
    name: string;
    total_orders: number;
    delivered_orders: number;
    total_sales: number;
};

type RecentOrder = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    fulfillment_type: string;
    fulfillment_type_label: string;
    total_amount: string;
    customer_name: string | null;
    branch_name: string | null;
    created_at: string | null;
};

const props = defineProps<{
    stats: Stats;
    branchPerformance: BranchPerf[];
    recentOrders: RecentOrder[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'لوحة التحكم', href: '/admin/dashboard' }],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user as User | null);

const greeting = computed(() => {
    const hour = new Date().getHours();

    if (hour < 12) {
        return 'صباح الخير';
    }

    return 'مساء الخير';
});

const todayLabel = computed(() =>
    new Date().toLocaleDateString('ar-EG', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    }),
);

const deliveryRate = computed(() => {
    if (props.stats.total_orders === 0) {
        return 0;
    }

    return Math.round((props.stats.delivered_orders / props.stats.total_orders) * 100);
});

const topBranch = computed(() => {
    if (props.branchPerformance.length === 0) {
        return null;
    }

    return [...props.branchPerformance].sort((a, b) => b.total_sales - a.total_sales)[0];
});

const statusStyles: Record<string, string> = {
    pending: 'bg-[#FBF6EE] text-[#8B6345] ring-[#5A3825]/15',
    assigned: 'bg-[#EFE5D6] text-[#5A3825] ring-[#5A3825]/20',
    preparing: 'bg-[#C69A63]/15 text-[#5A3825] ring-[#C69A63]/35',
    out_for_delivery: 'bg-[#5A3825]/10 text-[#5A3825] ring-[#5A3825]/20',
    delivered: 'bg-[rgba(46,107,71,0.1)] text-[#2E6B47] ring-[rgba(46,107,71,0.25)]',
    cancelled: 'bg-[rgba(166,58,43,0.08)] text-[#A63A2B] ring-[rgba(166,58,43,0.2)]',
};

const statusLabelsAr: Record<string, string> = {
    pending: 'بانتظار التوزيع',
    assigned: 'مُسند لفرع',
    preparing: 'قيد التحضير',
    out_for_delivery: 'في الطريق',
    delivered: 'تم التسليم',
    cancelled: 'ملغي',
};

const quickActions = [
    { title: 'المنتجات', desc: 'إدارة المنيو', href: '/admin/products', icon: Package },
    { title: 'الطلبات', desc: 'متابعة وتوزيع', href: '/admin/orders', icon: Receipt },
    { title: 'الفروع', desc: 'بيانات الفروع', href: '/admin/branches', icon: Store },
    { title: 'الموظفين', desc: 'الصلاحيات', href: '/admin/users', icon: Users },
    { title: 'كول سنتر', desc: 'استقبال الطلبات', href: '/call-center', icon: Headphones },
];

function formatPrice(value: number | string): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatOrderDate(iso: string | null): string {
    if (!iso) {
        return '';
    }

    return new Date(iso).toLocaleString('ar-EG', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
    });
}

function branchDeliveryRate(branch: BranchPerf): number {
    if (branch.total_orders === 0) {
        return 0;
    }

    return Math.round((branch.delivered_orders / branch.total_orders) * 100);
}

function statusLabel(order: RecentOrder): string {
    return statusLabelsAr[order.status] ?? order.status_label;
}
</script>

<template>
    <Head title="لوحة التحكم" />

    <div class="admin-dashboard flex flex-col gap-6 pb-6 sm:gap-8">
        <!-- Hero -->
        <section class="admin-hero admin-surface panel overflow-hidden rounded-[18px] sm:rounded-3xl">
            <div class="admin-hero__bar" aria-hidden="true" />
            <div class="relative flex flex-col gap-6 p-5 sm:p-7 lg:flex-row lg:items-center lg:justify-between">
                <div class="space-y-3">
                    <p class="section-kicker inline-flex items-center gap-2">
                        <Sparkles class="size-3.5" />
                        نظام إدارة عم مدبولي
                    </p>
                    <h1 class="font-display text-2xl font-bold tracking-tight text-[#5A3825] sm:text-3xl lg:text-4xl">
                        {{ greeting }}،
                        <span class="text-[#C69A63]">{{ user?.name ?? 'مدير النظام' }}</span>
                    </h1>
                    <p class="flex items-center gap-2 text-sm font-semibold text-[#6E5544]">
                        <CalendarDays class="size-4 shrink-0 text-[#C69A63]" />
                        {{ todayLabel }}
                    </p>
                </div>

                <div class="grid grid-cols-2 gap-3 lg:min-w-[320px]">
                    <div class="rounded-[14px] border border-[rgba(90,56,37,0.12)] bg-[#FFFDF8] p-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-[#6E5544]">
                            <Receipt class="size-4 text-[#5A3825]" />
                            طلبات اليوم
                        </div>
                        <p class="mt-2 text-3xl font-black tabular-nums text-[#5A3825]">{{ stats.today_orders }}</p>
                    </div>
                    <div class="rounded-[14px] border border-[rgba(198,154,99,0.35)] bg-[rgba(198,154,99,0.12)] p-4">
                        <div class="flex items-center gap-2 text-xs font-bold text-[#8B6345]">
                            <TrendingUp class="size-4" />
                            نسبة التسليم
                        </div>
                        <p class="mt-2 text-3xl font-black tabular-nums text-[#5A3825]">{{ deliveryRate }}%</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Low stock -->
        <section
            v-if="stats.low_stock_products > 0"
            class="flex flex-col gap-3 rounded-[18px] border border-[rgba(198,154,99,0.45)] bg-[#FBF6EE] px-5 py-4 sm:flex-row sm:items-center sm:justify-between"
        >
            <div class="flex items-center gap-3.5">
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-[#C69A63]/20 text-[#5A3825]">
                    <TriangleAlert class="size-5" />
                </div>
                <div>
                    <p class="font-bold text-[#302117]">
                        تنبيه المخزون — ({{ stats.low_stock_products }}) منتج شارف على الانتهاء
                    </p>
                    <p class="text-xs font-semibold text-[#6E5544]">الكمية المتبقية عند حد التنبيه أو أقل</p>
                </div>
            </div>
            <Link href="/admin/products" class="btn btn--primary btn--sm shrink-0">
                تحديث الكميات
            </Link>
        </section>

        <!-- Stats -->
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="إجمالي المبيعات"
                :value="`${formatPrice(stats.total_sales)} ج.م`"
                subtitle="صافي الطلبات المُسلّمة"
                :icon="Banknote"
                variant="orange"
            />
            <StatCard
                title="إجمالي الطلبات"
                :value="stats.total_orders"
                :subtitle="`${stats.delivered_orders} مكتمل التسليم`"
                :icon="Receipt"
                variant="green"
            />
            <StatCard
                title="قيد الانتظار"
                :value="stats.pending_orders"
                subtitle="تحتاج مراجعة وتوزيع"
                :icon="Clock3"
                variant="amber"
            />
            <StatCard
                title="منتجات المتجر"
                :value="stats.active_products"
                :subtitle="stats.low_stock_products > 0 ? `${stats.low_stock_products} يحتاج إعادة تزويد` : 'متاحة للطلب الآن'"
                :icon="Package"
                variant="cream"
            />
        </section>

        <!-- Branches + Orders -->
        <section class="grid gap-5 xl:grid-cols-5">
            <div class="panel p-5 sm:p-6 xl:col-span-2">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-11 items-center justify-center rounded-xl bg-[#5A3825]/10 text-[#5A3825]">
                            <TrendingUp class="size-5" />
                        </div>
                        <div>
                            <h2 class="font-display text-lg font-bold text-[#5A3825]">أداء الفروع</h2>
                            <p v-if="topBranch" class="text-xs font-semibold text-[#6E5544]">
                                الأكثر مبيعًا:
                                <span class="font-bold text-[#C69A63]">{{ topBranch.name }}</span>
                            </p>
                        </div>
                    </div>
                    <Link href="/admin/branches" class="btn btn--outline btn--sm">
                        الفروع ({{ branchPerformance.length }})
                    </Link>
                </div>

                <div
                    v-if="branchPerformance.length === 0"
                    class="rounded-[14px] bg-[#FBF6EE] p-8 text-center text-sm font-semibold text-[#6E5544]"
                >
                    لا توجد بيانات فروع نشطة حالياً
                </div>

                <div v-else class="space-y-3">
                    <article
                        v-for="branch in branchPerformance"
                        :key="branch.id"
                        class="rounded-[14px] border border-[rgba(90,56,37,0.1)] bg-[#FBF6EE]/70 p-4 transition hover:border-[rgba(198,154,99,0.45)] hover:bg-[#FFFDF8]"
                    >
                        <div class="mb-3 flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <div class="flex size-9 items-center justify-center rounded-lg bg-[#FFFDF8] text-[#5A3825] shadow-sm">
                                    <Store class="size-4" />
                                </div>
                                <div>
                                    <p class="font-bold text-[#5A3825]">{{ branch.name }}</p>
                                    <p class="text-xs font-semibold text-[#6E5544]">
                                        {{ branch.delivered_orders }} تم تسليمها من أصل {{ branch.total_orders }}
                                    </p>
                                </div>
                            </div>
                            <p class="text-base font-black tabular-nums text-[#C69A63]">
                                {{ formatPrice(branch.total_sales) }}
                                <span class="text-xs font-semibold">ج.م</span>
                            </p>
                        </div>

                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between text-xs font-bold text-[#6E5544]">
                                <span>نسبة الإنجاز</span>
                                <span class="tabular-nums text-[#5A3825]">{{ branchDeliveryRate(branch) }}%</span>
                            </div>
                            <div class="h-2 overflow-hidden rounded-full bg-[#EFE5D6]">
                                <div
                                    class="h-full rounded-full bg-gradient-to-l from-[#5A3825] to-[#C69A63] transition-all duration-500"
                                    :style="{ width: `${branchDeliveryRate(branch)}%` }"
                                />
                            </div>
                        </div>
                    </article>
                </div>
            </div>

            <div class="panel p-5 sm:p-6 xl:col-span-3">
                <div class="mb-5 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-11 items-center justify-center rounded-xl bg-[rgba(198,154,99,0.16)] text-[#8B6345]">
                            <Receipt class="size-5" />
                        </div>
                        <div>
                            <h2 class="font-display text-lg font-bold text-[#5A3825]">أحدث الطلبات</h2>
                            <p class="text-xs font-semibold text-[#6E5544]">متابعة فورية للطلبات الأخيرة</p>
                        </div>
                    </div>
                    <Link href="/admin/orders" class="btn btn--outline btn--sm inline-flex items-center gap-1.5">
                        كل الطلبات
                        <ArrowLeft class="size-3.5" />
                    </Link>
                </div>

                <div
                    v-if="recentOrders.length === 0"
                    class="rounded-[14px] bg-[#FBF6EE] p-10 text-center text-sm font-semibold text-[#6E5544]"
                >
                    لا توجد طلبات مسجلة حتى الآن
                </div>

                <div v-else class="divide-y divide-[rgba(90,56,37,0.1)]">
                    <article
                        v-for="order in recentOrders"
                        :key="order.id"
                        class="flex flex-col gap-3 py-4 first:pt-0 last:pb-0 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-black text-[#5A3825]">{{ order.order_number }}</p>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1"
                                    :class="fulfillmentTypeStyles[order.fulfillment_type] ?? 'bg-[#FBF6EE] text-[#6E5544] ring-[rgba(90,56,37,0.14)]'"
                                >
                                    {{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}
                                </span>
                                <span
                                    class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-bold ring-1"
                                    :class="statusStyles[order.status] ?? 'bg-[#FBF6EE] text-[#6E5544] ring-[rgba(90,56,37,0.14)]'"
                                >
                                    {{ statusLabel(order) }}
                                </span>
                            </div>
                            <p class="text-xs font-semibold text-[#6E5544]">
                                العميل:
                                <span class="font-bold text-[#302117]">{{ order.customer_name ?? 'زائر' }}</span>
                                <span class="mx-1.5 opacity-40">•</span>
                                الفرع:
                                <span class="font-bold text-[#302117]">{{ order.branch_name ?? 'غير محدد' }}</span>
                            </p>
                            <p class="text-[11px] font-medium text-[#6E5544]/80">
                                {{ formatOrderDate(order.created_at) }}
                            </p>
                        </div>

                        <div class="flex items-center justify-between gap-4 sm:flex-col sm:items-end sm:justify-center">
                            <p class="text-lg font-black tabular-nums text-[#C69A63]">
                                {{ formatPrice(order.total_amount) }}
                                <span class="text-xs font-semibold">ج.م</span>
                            </p>
                            <Link
                                :href="`/admin/orders?status=${order.status}`"
                                class="text-xs font-bold text-[#5A3825] underline-offset-2 hover:text-[#C69A63] hover:underline"
                            >
                                التفاصيل
                            </Link>
                        </div>
                    </article>
                </div>
            </div>
        </section>

        <!-- Quick actions -->
        <section class="space-y-4">
            <div class="flex items-center gap-2">
                <CheckCircle2 class="size-5 text-[#C69A63]" />
                <h2 class="font-display text-lg font-bold text-[#5A3825]">اختصارات سريعة</h2>
            </div>

            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
                <Link
                    v-for="action in quickActions"
                    :key="action.href"
                    :href="action.href"
                    class="group flex items-center gap-4 rounded-[18px] border border-[rgba(90,56,37,0.12)] bg-[#FFFDF8] p-4 shadow-[0_8px_24px_-10px_rgba(48,33,23,0.08)] transition duration-200 hover:-translate-y-0.5 hover:border-[rgba(198,154,99,0.45)] hover:shadow-[0_14px_32px_-12px_rgba(48,33,23,0.14)]"
                >
                    <div class="flex size-12 shrink-0 items-center justify-center rounded-xl bg-[#5A3825]/10 text-[#5A3825] transition group-hover:bg-[#5A3825] group-hover:text-[#FFFDF8]">
                        <component :is="action.icon" class="size-5" />
                    </div>
                    <div class="min-w-0">
                        <p class="font-extrabold text-[#5A3825] transition group-hover:text-[#8B6345]">{{ action.title }}</p>
                        <p class="text-xs font-semibold text-[#6E5544]">{{ action.desc }}</p>
                    </div>
                </Link>
            </div>
        </section>
    </div>
</template>

<style scoped>
.admin-hero {
    position: relative;
    background:
        radial-gradient(ellipse 70% 80% at 0% 0%, rgba(198, 154, 99, 0.14), transparent 55%),
        #fffdf8;
}

.admin-hero__bar {
    position: absolute;
    inset-inline: 0;
    top: 0;
    height: 4px;
    background: linear-gradient(90deg, #5a3825 0%, #c69a63 55%, #8b6345 100%);
}
</style>
