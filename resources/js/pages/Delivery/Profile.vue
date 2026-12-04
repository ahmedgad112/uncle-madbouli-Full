<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    CalendarDays,
    CheckCircle2,
    ClipboardList,
    Phone,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { show as showProfile } from '@/actions/App/Http/Controllers/DeliveryProfileController';

type CompletedOrder = {
    id: number;
    order_number: string;
    kind: 'web' | 'pos';
    customer_name: string | null;
    payment_method_label: string | null;
    order_total: string;
    delivery_fee: string;
    delivered_at: string;
};

type DeliveryDay = {
    date: string;
    count: number;
    earnings: string;
    orders: CompletedOrder[];
};

const props = defineProps<{
    driver: {
        id: number;
        name: string;
        phone?: string | null;
        username?: string | null;
    };
    isOwnerView: boolean;
    today: { date?: string; count: number; earnings?: string };
    all_time?: { count: number; earnings: string };
    range?: { from: string; to: string; count: number; earnings: string };
    days?: DeliveryDay[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'الدليفري', href: '/delivery/orders' },
            { title: 'سجل التوصيلات', href: '/delivery/profile' },
        ],
    },
});

const fromDate = ref(props.range?.from ?? '');
const toDate = ref(props.range?.to ?? '');

const pageTitle = computed(() =>
    props.isOwnerView ? `سجل توصيلات ${props.driver.name}` : 'طلبات اليوم',
);

function formatMoney(value: string | number): string {
    return Number(value).toLocaleString('ar-EG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function formatDay(date: string): string {
    return new Date(`${date}T00:00:00`).toLocaleDateString('ar-EG', {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

function formatTime(iso: string): string {
    return new Date(iso).toLocaleTimeString('ar-EG', {
        hour: '2-digit',
        minute: '2-digit',
    });
}

function applyRange(): void {
    const url = props.isOwnerView
        ? `/admin/users/${props.driver.id}/deliveries`
        : showProfile.url();

    router.get(
        url,
        { from: fromDate.value, to: toDate.value },
        { preserveScroll: true, preserveState: true },
    );
}
</script>

<template>
    <Head :title="pageTitle" />

    <div class="flex flex-1 flex-col gap-6 p-4 pb-16 sm:p-6">
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-dv-accent/30 bg-gradient-to-r from-dv-hero-from via-dv-hero-via to-dv-hero-from p-6 text-white shadow-xl"
        >
            <div class="flex items-center gap-4">
                <div
                    class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-dv-accent to-amber-500 text-white shadow-lg ring-2 shadow-black/20 ring-white/20"
                >
                    <Wallet class="size-7 stroke-[2.2]" />
                </div>
                <div>
                    <h1
                        class="text-2xl font-black tracking-tight text-white! sm:text-3xl"
                        data-test="profile-title"
                    >
                        {{ pageTitle }}
                    </h1>
                    <p
                        class="mt-1 flex flex-wrap items-center gap-x-3 text-xs font-medium text-amber-100/90 sm:text-sm"
                    >
                        <span>{{ isOwnerView ? 'كل طلب تم تسليمه مسجل هنا مع سعر توصيله وأرباحه' : 'عدد الطلبات التي وصّلتها اليوم' }}</span>
                        <span v-if="driver.phone" class="inline-flex items-center gap-1" dir="ltr">
                            <Phone class="size-3.5" />
                            {{ driver.phone }}
                        </span>
                    </p>
                </div>
            </div>

            <Link
                :href="props.isOwnerView ? '/admin/users' : '/delivery/orders'"
                class="inline-flex items-center gap-2 rounded-2xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white! transition hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-dv-accent/70 focus-visible:outline-none active:scale-95"
            >
                <ArrowRight class="size-4 stroke-[2.4]" />
                <span>{{ props.isOwnerView ? 'رجوع للمستخدمين' : 'رجوع للطلبات' }}</span>
            </Link>
        </div>

        <div
            v-if="!isOwnerView"
            class="rounded-3xl border border-dv-accent/40 bg-dv-card p-8 text-center shadow-sm"
            data-test="driver-today"
        >
            <p class="text-sm font-extrabold text-dv-muted">الطلبات التي وصّلتها اليوم</p>
            <p class="mt-3 text-6xl font-black text-dv-brand" data-test="today-count">
                {{ today.count.toLocaleString('ar-EG') }}
            </p>
        </div>

        <template v-if="isOwnerView && range && days && all_time">
        <div class="grid grid-cols-2 gap-4 lg:grid-cols-3" data-test="profile-stats">
            <div class="rounded-3xl border border-dv-accent/40 bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">طلبات اليوم</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="today-count">
                    {{ today.count.toLocaleString('ar-EG') }}
                </p>
            </div>
            <div class="rounded-3xl border border-dv-accent/40 bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">أرباح اليوم</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="today-earnings">
                    {{ formatMoney(today.earnings) }}
                    <span class="text-sm font-extrabold">ج.م</span>
                </p>
            </div>
            <div class="rounded-3xl border border-dv-line bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">طلبات الفترة</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="range-count">
                    {{ range.count.toLocaleString('ar-EG') }}
                </p>
            </div>
            <div class="rounded-3xl border border-dv-line bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">إجمالي أرباح الفترة</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="range-earnings">
                    {{ formatMoney(range.earnings) }}
                    <span class="text-sm font-extrabold">ج.م</span>
                </p>
            </div>
            <div class="rounded-3xl border border-dv-line bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">إجمالي كل الطلبات</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="all-count">
                    {{ all_time.count.toLocaleString('ar-EG') }}
                </p>
            </div>
            <div class="rounded-3xl border border-dv-accent/40 bg-dv-card p-5 shadow-sm">
                <p class="text-xs font-extrabold text-dv-muted">إجمالي الأرباح (كل الفترات)</p>
                <p class="mt-2 text-3xl font-black text-dv-brand" data-test="all-earnings">
                    {{ formatMoney(all_time.earnings) }}
                    <span class="text-sm font-extrabold">ج.م</span>
                </p>
            </div>        </div>

        <form
            class="flex flex-wrap items-end gap-3 rounded-3xl border border-dv-line bg-dv-card p-4 shadow-sm"
            @submit.prevent="applyRange"
        >
            <label class="flex flex-col gap-1 text-xs font-extrabold text-dv-muted">
                من تاريخ
                <input
                    v-model="fromDate"
                    type="date"
                    class="h-10 rounded-xl border border-dv-line bg-dv-soft px-3 text-sm font-bold text-dv-brand focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none"
                    data-test="range-from"
                />
            </label>
            <label class="flex flex-col gap-1 text-xs font-extrabold text-dv-muted">
                إلى تاريخ
                <input
                    v-model="toDate"
                    type="date"
                    class="h-10 rounded-xl border border-dv-line bg-dv-soft px-3 text-sm font-bold text-dv-brand focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none"
                    data-test="range-to"
                />
            </label>
            <button
                type="submit"
                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-dv-btn px-5 text-sm font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none active:scale-[0.98]"
            >
                <CalendarDays class="size-4" />
                عرض
            </button>
        </form>

        <div v-if="days.length" class="space-y-5" data-test="delivery-days">
            <section
                v-for="day in days"
                :key="day.date"
                class="overflow-hidden rounded-3xl border border-dv-line bg-dv-card shadow-sm"
                data-test="delivery-day"
            >
                <header
                    class="flex flex-wrap items-center justify-between gap-2 border-b border-dv-line bg-dv-soft px-5 py-3.5"
                >
                    <h2 class="flex items-center gap-2 text-sm font-black text-dv-brand">
                        <CalendarDays class="size-4 text-dv-accent" />
                        {{ formatDay(day.date) }}
                        <span
                            v-if="day.date === today.date"
                            class="rounded-full bg-dv-btn px-2.5 py-0.5 text-[10px] font-black text-dv-btn-fg"
                        >
                            اليوم
                        </span>
                    </h2>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-extrabold">
                        <span class="rounded-full bg-dv-mist px-3 py-1 text-dv-brand" data-test="day-count">
                            {{ day.count.toLocaleString('ar-EG') }} طلب
                        </span>
                        <span
                            class="rounded-full bg-emerald-100 px-3 py-1 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200"
                            data-test="day-earnings"
                        >
                            إجمالي اليوم: {{ formatMoney(day.earnings) }} ج.م
                        </span>
                    </div>
                </header>

                <ul class="divide-y divide-dv-line">
                    <li
                        v-for="order in day.orders"
                        :key="order.id"
                        class="flex flex-wrap items-center justify-between gap-3 px-5 py-3 text-xs font-bold text-dv-brand"
                        data-test="delivery-order-row"
                    >
                        <div class="flex min-w-0 flex-col gap-0.5">
                            <span class="flex items-center gap-1.5 font-mono text-sm font-black" dir="ltr">
                                <CheckCircle2 class="size-4 text-emerald-600 dark:text-emerald-300" />
                                #{{ order.order_number }}
                            </span>
                            <span class="text-dv-muted">
                                {{ order.customer_name ?? '—' }}
                                · {{ formatTime(order.delivered_at) }}
                                · {{ order.payment_method_label ?? 'كاش' }}
                            </span>
                        </div>
                        <div class="text-end">
                            <p class="text-[11px] font-bold text-dv-muted">
                                قيمة الطلب: {{ formatMoney(order.order_total) }} ج.م
                            </p>
                            <p class="text-sm font-black" data-test="order-fee">
                                سعر التوصيل: {{ formatMoney(order.delivery_fee) }} ج.م
                            </p>
                        </div>
                    </li>
                </ul>
            </section>
        </div>

        <div
            v-else
            class="flex flex-col items-center justify-center rounded-3xl border border-dashed border-dv-line bg-dv-card p-16 text-center shadow-xs"
            data-test="delivery-empty"
        >
            <div
                class="mb-4 flex size-16 items-center justify-center rounded-3xl bg-dv-soft text-dv-accent ring-1 ring-dv-accent/25"
            >
                <ClipboardList class="size-8 stroke-[1.8]" />
            </div>
            <h3 class="text-xl font-extrabold text-dv-brand">
                لا توجد طلبات مسلّمة في هذه الفترة
            </h3>
            <p class="mt-1 max-w-sm text-sm font-semibold text-dv-muted">
                كل طلب يتم تسليمه سيظهر هنا مع سعر توصيله وإجمالي اليوم.
            </p>
        </div>
        </template>
    </div>
</template>
