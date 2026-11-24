<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import OrderFiltersPanel from '@/components/admin/OrderFiltersPanel.vue';
import StatCard from '@/components/admin/StatCard.vue';
import { index as ordersIndex } from '@/actions/App/Http/Controllers/Admin/OrderController';
import { exportExcel } from '@/actions/App/Http/Controllers/Admin/ReportController';
import { buildOrderFilterParams, type OrderFilterValues } from '@/composables/useOrderFilters';
import { orderStatusStyles } from '@/lib/activityLogLabels';
import { Head, Link } from '@inertiajs/vue3';
import {
    Banknote,
    BarChart3,
    Calendar,
    Download,
    FileSpreadsheet,
    Layers,
    Package,
    Percent,
    PieChart,
    Receipt,
    Store,
    Tag,
    Ticket,
    TrendingUp,
    XCircle,
} from '@lucide/vue';

type Branch = { id: number; name: string };
type Category = { id: number; name: string };
type Product = { id: number; name: string };
type Status = { value: string; label: string };

type Summary = {
    orders_count: number;
    sales_total: number;
    delivered_count: number;
    cancelled_count: number;
    average_order_value: number;
    gross_sales: number;
    discount_total: number;
    net_after_discount: number;
    discounted_invoices_count: number;
};

type StatusRow = {
    status: string;
    status_label: string;
    orders_count: number;
    total_amount: number;
};

type BranchRow = {
    id: number | null;
    name: string;
    orders_count: number;
    sales_total: number;
};

type CategoryRow = {
    id: number | null;
    name: string;
    orders_count: number;
    sales_total: number;
};

type ProductRow = {
    id: number;
    name: string;
    unit_type: string;
    quantity_total: number;
    sales_total: number;
    orders_count: number;
};

type DailyRow = {
    date: string;
    orders_count: number;
    sales_total: number;
};

type DiscountCodeRow = {
    code: string;
    invoices_count: number;
    amount_before_discount: number;
    discount_total: number;
    amount_after_discount: number;
};

const props = defineProps<{
    summary: Summary;
    byStatus: StatusRow[];
    byBranch: BranchRow[];
    byCategory: CategoryRow[];
    topProducts: ProductRow[];
    dailySales: DailyRow[];
    byDiscountCode: DiscountCodeRow[];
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
            { title: 'التقارير الماليّة', href: '/admin/reports' },
        ],
    },
});

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

function formatPrice(value: number): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatDate(value: string): string {
    return new Date(value).toLocaleDateString('ar-EG', {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
    });
}

function exportUrl(overrides: Partial<OrderFilterValues> = {}): string {
    return exportExcel.url({
        query: buildOrderFilterParams({ ...props.filters, ...overrides }),
    });
}

function dayExportUrl(date: string): string {
    return exportUrl({ date, date_preset: '' });
}

function dayOrdersUrl(date: string): string {
    return ordersIndex.url({
        query: buildOrderFilterParams({
            ...props.filters,
            date,
            date_preset: '',
        }),
    });
}

function branchOrdersUrl(branchId: number): string {
    return ordersIndex.url({
        query: buildOrderFilterParams({
            ...props.filters,
            branch_id: branchId,
        }),
    });
}
</script>

<template>
    <Head title="التقارير والتحليلات المالية" />

    <div class="flex flex-col gap-6 pb-6">
        <AdminPageHeader
            title="التقارير والتحليلات الماليّة"
            subtitle="تحليل مبيعات المحل والأداء المالي حسب الفروع والمنتجات والفترات الزمنية"
            :icon="BarChart3"
        >
            <template #actions>
                <a
                    :href="exportUrl()"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-green px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-green/90"
                >
                    <FileSpreadsheet class="size-4" />
                    تصدير Excel
                </a>
            </template>
        </AdminPageHeader>

        <OrderFiltersPanel
            path="/admin/reports"
            title="تخصيص فترات وشروط التقرير"
            :filters="filters"
            :branches="branches"
            :categories="categories"
            :products="products"
            :statuses="statuses"
        />

        <!-- Summary Stat Cards -->
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                title="إجمالي الطلبات"
                :value="summary.orders_count"
                subtitle="ضمن الفلاتر المحددة"
                :icon="Receipt"
                variant="green"
            />
            <StatCard
                title="صافي المبيعات المُسلّمة"
                :value="`${formatPrice(summary.sales_total)} ج.م`"
                :subtitle="summary.discount_total > 0
                    ? `بعد الخصم · ${summary.delivered_count} طلب مسلّم`
                    : `${summary.delivered_count} طلب مسلّم`"
                :icon="Banknote"
                variant="orange"
            />
            <StatCard
                title="متوسط قيمة الطلب"
                :value="`${formatPrice(summary.average_order_value)} ج.م`"
                subtitle="متوسط فاتورة العميل"
                :icon="TrendingUp"
                variant="cream"
            />
            <StatCard
                title="الطلبات الملغاة"
                :value="summary.cancelled_count"
                subtitle="طلب ملغي"
                :icon="XCircle"
                variant="amber"
            />
        </section>

        <section class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
            <div class="mb-5 flex items-center gap-3 border-b border-border/40 pb-4">
                <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20">
                    <Ticket class="size-5" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-brand-green">أكواد الخصم والفواتير</h2>
                    <p class="text-xs font-semibold text-brand-muted">عدد الفواتير المستخدمة للخصم والسعر قبل وبعد الخصم للطلبات المُسلّمة</p>
                </div>
            </div>

            <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <article class="rounded-2xl bg-brand-cream/40 p-4 ring-1 ring-border/40">
                    <div class="mb-2 flex items-center gap-2 text-brand-orange">
                        <Tag class="size-4" />
                        <p class="text-xs font-bold text-brand-muted">فواتير استخدمت الخصم</p>
                    </div>
                    <p class="text-2xl font-black text-brand-green">{{ summary.discounted_invoices_count }}</p>
                    <p class="mt-1 text-xs font-semibold text-brand-muted">فاتورة مُسلّمة بكود خصم</p>
                </article>
                <article class="rounded-2xl bg-brand-cream/40 p-4 ring-1 ring-border/40">
                    <div class="mb-2 flex items-center gap-2 text-brand-orange">
                        <Receipt class="size-4" />
                        <p class="text-xs font-bold text-brand-muted">السعر قبل الخصم</p>
                    </div>
                    <p class="text-2xl font-black text-brand-green">{{ formatPrice(summary.gross_sales) }} <span class="text-sm font-bold">ج.م</span></p>
                    <p class="mt-1 text-xs font-semibold text-brand-muted">قيمة الأصناف قبل الخصم</p>
                </article>
                <article class="rounded-2xl bg-rose-50/70 p-4 ring-1 ring-rose-100">
                    <div class="mb-2 flex items-center gap-2 text-rose-600">
                        <Percent class="size-4" />
                        <p class="text-xs font-bold text-brand-muted">إجمالي الخصومات</p>
                    </div>
                    <p class="text-2xl font-black text-rose-700">{{ formatPrice(summary.discount_total) }} <span class="text-sm font-bold">ج.م</span></p>
                    <p class="mt-1 text-xs font-semibold text-brand-muted">ما تم خصمه من الفواتير المُسلّمة</p>
                </article>
                <article class="rounded-2xl bg-emerald-50/70 p-4 ring-1 ring-emerald-100">
                    <div class="mb-2 flex items-center gap-2 text-emerald-700">
                        <Banknote class="size-4" />
                        <p class="text-xs font-bold text-brand-muted">السعر بعد الخصم</p>
                    </div>
                    <p class="text-2xl font-black text-emerald-800">{{ formatPrice(summary.net_after_discount) }} <span class="text-sm font-bold">ج.م</span></p>
                    <p class="mt-1 text-xs font-semibold text-brand-muted">صافي قيمة الأصناف بعد الخصم</p>
                </article>
            </div>

            <div v-if="byDiscountCode.length === 0" class="rounded-2xl bg-brand-cream/40 p-8 text-center text-sm font-semibold text-brand-muted">
                لا توجد فواتير مُسلّمة استخدمت كود خصم في هذه الفترة
            </div>

            <div v-else>
                <div class="space-y-3 md:hidden">
                    <AdminRecordCard v-for="row in byDiscountCode" :key="row.code" :title="row.code">
                        <AdminCardRow label="عدد الفواتير">{{ row.invoices_count }} فاتورة</AdminCardRow>
                        <AdminCardRow label="السعر قبل الخصم">
                            <span class="font-bold text-brand-green">{{ formatPrice(row.amount_before_discount) }} ج.م</span>
                        </AdminCardRow>
                        <AdminCardRow label="قيمة الخصم">
                            <span class="font-bold text-rose-700">{{ formatPrice(row.discount_total) }} ج.م</span>
                        </AdminCardRow>
                        <AdminCardRow label="السعر بعد الخصم">
                            <span class="font-black text-brand-orange">{{ formatPrice(row.amount_after_discount) }} ج.م</span>
                        </AdminCardRow>
                    </AdminRecordCard>
                </div>

                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-border/50 bg-brand-cream/40 text-xs font-extrabold uppercase tracking-wider text-brand-muted">
                                <th class="px-4 py-3 text-right">كود الخصم</th>
                                <th class="px-4 py-3 text-right">عدد الفواتير</th>
                                <th class="px-4 py-3 text-right">السعر قبل الخصم</th>
                                <th class="px-4 py-3 text-right">قيمة الخصم</th>
                                <th class="px-4 py-3 text-right">السعر بعد الخصم</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr v-for="row in byDiscountCode" :key="row.code" class="transition hover:bg-brand-cream/30">
                                <td class="px-4 py-3.5 font-mono text-base font-black tracking-widest text-brand-green" dir="ltr">{{ row.code }}</td>
                                <td class="px-4 py-3.5 font-semibold text-brand-muted">{{ row.invoices_count }}</td>
                                <td class="px-4 py-3.5 font-bold text-brand-green">{{ formatPrice(row.amount_before_discount) }} ج.م</td>
                                <td class="px-4 py-3.5 font-bold text-rose-700">{{ formatPrice(row.discount_total) }} ج.م</td>
                                <td class="px-4 py-3.5 font-black text-brand-orange">{{ formatPrice(row.amount_after_discount) }} ج.م</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Charts / Split Grid 1 -->
        <section class="grid gap-6 xl:grid-cols-2">
            <!-- Daily Sales -->
            <div class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center gap-3 border-b border-border/40 pb-4">
                    <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green ring-1 ring-brand-green/20">
                        <Calendar class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-brand-green">المبيعات والطلبات اليومية</h2>
                        <p class="text-xs font-semibold text-brand-muted">اضغط على أي يوم لعرض طلباته، أو نزّل تقرير Excel</p>
                    </div>
                </div>

                <div v-if="dailySales.length === 0" class="rounded-2xl bg-brand-cream/40 p-8 text-center text-sm font-semibold text-brand-muted">
                    لا توجد بيانات مبيعات متوفرة لهذه الفترة
                </div>

                <div v-else class="max-h-[360px] space-y-2.5 overflow-y-auto pr-1">
                    <article
                        v-for="day in dailySales"
                        :key="day.date"
                        class="flex items-stretch gap-2 rounded-2xl bg-brand-cream/30 p-1.5 ring-1 ring-border/40 transition hover:bg-brand-cream/70"
                    >
                        <Link
                            :href="dayOrdersUrl(day.date)"
                            class="flex min-w-0 flex-1 items-center justify-between gap-3 rounded-xl px-2.5 py-2.5 transition hover:bg-white/60"
                            :title="`عرض طلبات ${formatDate(day.date)}`"
                        >
                            <div class="min-w-0">
                                <p class="text-sm font-extrabold text-brand-green">{{ formatDate(day.date) }}</p>
                                <p class="text-xs font-semibold text-brand-muted">{{ day.orders_count }} طلب مسجل</p>
                            </div>
                            <p class="shrink-0 text-base font-black text-brand-orange">
                                {{ formatPrice(day.sales_total) }}
                                <span class="text-xs font-semibold">ج.م</span>
                            </p>
                        </Link>
                        <a
                            :href="dayExportUrl(day.date)"
                            class="my-auto me-1 inline-flex size-9 shrink-0 items-center justify-center rounded-xl border border-border/60 bg-white text-brand-green transition hover:border-brand-green/40 hover:bg-brand-green/5"
                            :title="`تنزيل تقرير ${formatDate(day.date)}`"
                            @click.stop
                        >
                            <Download class="size-4" />
                            <span class="sr-only">تنزيل Excel ليوم {{ formatDate(day.date) }}</span>
                        </a>
                    </article>
                </div>
            </div>

            <!-- By Status -->
            <div class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
                <div class="mb-5 flex items-center gap-3 border-b border-border/40 pb-4">
                    <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20">
                        <PieChart class="size-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-extrabold text-brand-green">توزيع الطلبات حسب الحالة</h2>
                        <p class="text-xs font-semibold text-brand-muted">حالة معالجة الطلبات وإجمالي قيمتها</p>
                    </div>
                </div>

                <div v-if="byStatus.length === 0" class="rounded-2xl bg-brand-cream/40 p-8 text-center text-sm font-semibold text-brand-muted">
                    لا توجد بيانات متوفرة
                </div>

                <div v-else class="space-y-2.5">
                    <article
                        v-for="row in byStatus"
                        :key="row.status"
                        class="flex items-center justify-between rounded-2xl border border-border/40 bg-white p-3.5 shadow-2xs"
                    >
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex rounded-full px-3 py-1 text-xs font-bold ring-1"
                                :class="orderStatusStyles[row.status] ?? 'bg-muted text-brand-muted ring-border'"
                            >
                                {{ row.status_label }}
                            </span>
                            <span class="text-xs font-bold text-brand-muted">{{ row.orders_count }} طلب</span>
                        </div>
                        <span class="text-sm font-extrabold text-brand-green">{{ formatPrice(row.total_amount) }} ج.م</span>
                    </article>
                </div>
            </div>
        </section>

        <!-- Branch & Category Breakdown -->
        <section class="grid gap-6 xl:grid-cols-2">
            <!-- Branch breakdown -->
            <div class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center gap-2.5">
                    <Store class="size-5 text-brand-orange" />
                    <div>
                        <h2 class="text-base font-extrabold text-brand-green">مبيعات الفروع</h2>
                        <p class="text-xs font-semibold text-brand-muted">اضغط على أي فرع لعرض كل طلباته</p>
                    </div>
                </div>
                <!-- Mobile list -->
                <div class="space-y-3 md:hidden">
                    <component
                        :is="row.id ? Link : 'div'"
                        v-for="row in byBranch"
                        :key="row.id ?? row.name"
                        :href="row.id ? branchOrdersUrl(row.id) : undefined"
                        class="block"
                        :title="row.id ? `عرض طلبات ${row.name}` : undefined"
                    >
                        <AdminRecordCard :title="row.name">
                            <AdminCardRow label="عدد الطلبات">{{ row.orders_count }} طلب</AdminCardRow>
                            <AdminCardRow label="إجمالي المبيعات">
                                <span class="font-black text-brand-orange">{{ formatPrice(row.sales_total) }} ج.م</span>
                            </AdminCardRow>
                        </AdminRecordCard>
                    </component>
                </div>
                <!-- Desktop table -->
                <div class="hidden md:block">
                    <div class="grid grid-cols-3 border-b border-border/50 py-2.5 text-xs font-extrabold uppercase tracking-wider text-brand-muted/80">
                        <span>الفرع</span>
                        <span>عدد الطلبات</span>
                        <span>إجمالي المبيعات</span>
                    </div>
                    <div class="divide-y divide-border/40">
                        <component
                            :is="row.id ? Link : 'div'"
                            v-for="row in byBranch"
                            :key="row.id ?? row.name"
                            :href="row.id ? branchOrdersUrl(row.id) : undefined"
                            class="grid grid-cols-3 items-center py-3 text-sm transition"
                            :class="row.id ? 'hover:bg-brand-cream/30' : ''"
                            :title="row.id ? `عرض طلبات ${row.name}` : undefined"
                        >
                            <span class="font-bold text-brand-green">{{ row.name }}</span>
                            <span class="font-semibold text-brand-muted">{{ row.orders_count }}</span>
                            <span class="font-black text-brand-orange">{{ formatPrice(row.sales_total) }} ج.م</span>
                        </component>
                    </div>
                </div>
            </div>

            <!-- Category breakdown -->
            <div class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
                <div class="mb-4 flex items-center gap-2.5">
                    <Layers class="size-5 text-brand-orange" />
                    <h2 class="text-base font-extrabold text-brand-green">مبيعات أقسام الحلويات</h2>
                </div>
                <!-- Mobile list -->
                <div class="space-y-3 md:hidden">
                    <AdminRecordCard v-for="row in byCategory" :key="row.id ?? row.name" :title="row.name">
                        <AdminCardRow label="عدد الطلبات">{{ row.orders_count }} طلب</AdminCardRow>
                        <AdminCardRow label="إجمالي المبيعات">
                            <span class="font-black text-brand-orange">{{ formatPrice(row.sales_total) }} ج.م</span>
                        </AdminCardRow>
                    </AdminRecordCard>
                </div>
                <!-- Desktop table -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-border/50 text-xs font-extrabold uppercase tracking-wider text-brand-muted/80">
                                <th class="py-2.5 text-right">القسم</th>
                                <th class="py-2.5 text-right">عدد الطلبات</th>
                                <th class="py-2.5 text-right">إجمالي المبيعات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr v-for="row in byCategory" :key="row.id ?? row.name" class="transition hover:bg-brand-cream/30">
                                <td class="py-3 font-bold text-brand-green">{{ row.name }}</td>
                                <td class="py-3 font-semibold text-brand-muted">{{ row.orders_count }}</td>
                                <td class="py-3 font-black text-brand-orange">{{ formatPrice(row.sales_total) }} ج.م</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- Top Selling Products Table -->
        <section class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm">
            <div class="mb-5 flex items-center gap-3 border-b border-border/40 pb-4">
                <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green ring-1 ring-brand-green/20">
                    <Package class="size-5 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-brand-green">الأصناف الأكثر مبيعاً (Top 10)</h2>
                    <p class="text-xs font-semibold text-brand-muted">أعلى 10 منتجات تحقيقاً للمبيعات في الفترة المختارة</p>
                </div>
            </div>

            <div v-if="topProducts.length === 0" class="rounded-2xl bg-brand-cream/40 p-8 text-center text-sm font-semibold text-brand-muted">
                لا توجد بيانات منتجات متوفرة
            </div>

            <div v-else>
                <!-- Mobile list -->
                <div class="space-y-3 md:hidden">
                    <AdminRecordCard v-for="product in topProducts" :key="product.id" :title="product.name">
                        <AdminCardRow label="الوحدة">{{ unitLabels[product.unit_type] ?? product.unit_type }}</AdminCardRow>
                        <AdminCardRow label="الكمية المباعة">{{ product.quantity_total }}</AdminCardRow>
                        <AdminCardRow label="عدد الطلبات">{{ product.orders_count }} طلب</AdminCardRow>
                        <AdminCardRow label="إجمالي المبيعات">
                            <span class="font-black text-brand-orange">{{ formatPrice(product.sales_total) }} ج.م</span>
                        </AdminCardRow>
                    </AdminRecordCard>
                </div>

                <!-- Desktop table -->
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-border/50 bg-brand-cream/40 text-xs font-extrabold uppercase tracking-wider text-brand-muted">
                                <th class="px-4 py-3 text-right">المنتج</th>
                                <th class="px-4 py-3 text-right">الوحدة</th>
                                <th class="px-4 py-3 text-right">الكمية المباعة</th>
                                <th class="px-4 py-3 text-right">عدد الطلبات</th>
                                <th class="px-4 py-3 text-right">إجمالي المبيعات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/40">
                            <tr v-for="product in topProducts" :key="product.id" class="transition hover:bg-brand-cream/30">
                                <td class="px-4 py-3.5 font-bold text-brand-green">{{ product.name }}</td>
                                <td class="px-4 py-3.5 font-semibold text-brand-muted">{{ unitLabels[product.unit_type] ?? product.unit_type }}</td>
                                <td class="px-4 py-3.5 font-extrabold text-brand-green">{{ product.quantity_total }}</td>
                                <td class="px-4 py-3.5 font-semibold text-brand-muted">{{ product.orders_count }}</td>
                                <td class="px-4 py-3.5 font-black text-brand-orange">{{ formatPrice(product.sales_total) }} ج.م</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</template>
