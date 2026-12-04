<script setup lang="ts">
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    BellRing,
    CheckCircle2,
    ClipboardList,
    CreditCard,
    MapPin,
    Moon,
    Navigation,
    Phone,
    ShoppingBag,
    Sun,
    Truck,
    X,
    User,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import {
    complete,
    completeDesktopOrder,
} from '@/actions/App/Http/Controllers/DeliveryController';
import { show as showProfile } from '@/actions/App/Http/Controllers/DeliveryProfileController';
import NewOrderSoundToggle from '@/components/NewOrderSoundToggle.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Spinner } from '@/components/ui/spinner';
import { useAppearance } from '@/composables/useAppearance';
import { useNewOrderPolling } from '@/composables/useNewOrderPolling';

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

type DeliveryOrder = {
    id: number;
    kind: 'web' | 'pos';
    key: string;
    order_number: string;
    status: string;
    status_label: string;
    can_complete: boolean;
    payment_method_label: string | null;
    collect_cash: boolean;
    subtotal: string;
    delivery_fee: string;
    discount_amount: string | null;
    total_amount: string;
    order_notes: string | null;
    created_at: string | null;
    customer: {
        name: string | null;
        phone: string | null;
        secondary_phone: string | null;
        address: string | null;
    };
    branch: { name: string; phone: string | null; address: string | null } | null;
    items: OrderItem[];
};

const props = defineProps<{
    orders: DeliveryOrder[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الدليفري', href: '/delivery/orders' }],
    },
});

const page = usePage();
const driverName = computed(() => page.props.auth.user.name);

const completingOrderKey = ref<string | null>(null);

const { isNewOrder, markOrderSeen, soundEnabled, soundArmed, toggleSound } =
    useNewOrderPolling(
        () =>
            props.orders.map((order) => ({
                id: order.key,
                order_number: order.order_number,
            })),
        {
            only: ['orders'],
            interval: 3000,
        },
    );

const statusStyles: Record<string, string> = {
    pending: 'bg-dv-mist text-dv-ink ring-1 ring-dv-accent/50',
    assigned:
        'bg-sky-100 text-sky-800 ring-1 ring-sky-300 dark:bg-sky-400/15 dark:text-sky-200 dark:ring-sky-400/40',
    preparing:
        'bg-amber-100 text-amber-800 ring-1 ring-amber-300 dark:bg-amber-400/15 dark:text-amber-200 dark:ring-amber-400/40',
    out_for_delivery:
        'bg-orange-100 text-orange-800 ring-1 ring-orange-300 dark:bg-orange-400/15 dark:text-orange-200 dark:ring-orange-400/40',
    delivered:
        'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300 dark:bg-emerald-400/15 dark:text-emerald-200 dark:ring-emerald-400/40',
};

const fallbackStatusStyle =
    'bg-slate-100 text-slate-800 ring-1 ring-slate-300 dark:bg-slate-400/15 dark:text-slate-200 dark:ring-slate-400/40';

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

function formatMoney(value: string | number): string {
    return Number(value).toLocaleString('ar-EG', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

function mapsUrl(address: string): string {
    return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`;
}

const { resolvedAppearance, updateAppearance } = useAppearance();
const isDark = computed(() => resolvedAppearance.value === 'dark');

function toggleTheme(): void {
    updateAppearance(isDark.value ? 'light' : 'dark');
}

const detailsOrderKey = ref<string | null>(null);

const detailsOrder = computed<DeliveryOrder | null>(
    () =>
        props.orders.find((order) => order.key === detailsOrderKey.value) ??
        null,
);

const detailsOpen = computed({
    get: () => detailsOrder.value !== null,
    set: (open: boolean) => {
        if (!open) {
            detailsOrderKey.value = null;
        }
    },
});

function openDetails(order: DeliveryOrder): void {
    markOrderSeen(order.key);
    detailsOrderKey.value = order.key;
}

function completeOrder(order: DeliveryOrder): void {
    if (
        !confirm(`تأكيد أن الطلب ${order.order_number} وصل للعميل وتم تسليمه؟`)
    ) {
        return;
    }

    const url =
        order.kind === 'pos'
            ? completeDesktopOrder.url({ desktopOrder: order.id })
            : complete.url({ order: order.id });

    router.patch(
        url,
        {},
        {
            preserveScroll: true,
            onStart: () => {
                completingOrderKey.value = order.key;
            },
            onFinish: () => {
                completingOrderKey.value = null;
            },
        },
    );
}
</script>

<template>
    <Head title="الطلبات" />

    <div class="flex flex-1 flex-col gap-6 p-4 pb-16 sm:p-6">
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-dv-accent/30 bg-gradient-to-r from-dv-hero-from via-dv-hero-via to-dv-hero-from p-6 text-white shadow-xl"
        >
            <div class="flex items-center gap-4">
                <div
                    class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-dv-accent to-amber-500 text-white shadow-lg ring-2 shadow-black/20 ring-white/20"
                >
                    <Truck class="size-7 stroke-[2.2]" />
                </div>
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-white! sm:text-3xl">
                        أهلاً {{ driverName }}
                    </h1>
                    <p class="mt-1 text-xs font-medium text-amber-100/90 sm:text-sm">
                        الطلبات المسندة إليك فقط، وتتحدث تلقائياً
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <Link
                    :href="showProfile.url()"
                    class="inline-flex items-center gap-2 rounded-2xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white! transition hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-dv-accent/70 focus-visible:outline-none active:scale-95"
                    data-test="profile-link"
                >
                    <Wallet class="size-4 stroke-[2.4]" />
                    <span>طلبات اليوم</span>
                </Link>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl border border-white/20 bg-white/10 px-4 py-2 text-xs font-bold text-white! transition hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-dv-accent/70 focus-visible:outline-none active:scale-95"
                    data-test="theme-toggle"
                    :aria-label="isDark ? 'التبديل إلى الوضع الفاتح' : 'التبديل إلى الوضع الداكن'"
                    @click="toggleTheme"
                >
                    <Sun v-if="isDark" class="size-4 stroke-[2.4]" />
                    <Moon v-else class="size-4 stroke-[2.4]" />
                    <span>{{ isDark ? 'الوضع الفاتح' : 'الوضع الداكن' }}</span>
                </button>

                <NewOrderSoundToggle
                    :enabled="soundEnabled"
                    :armed="soundArmed"
                    variant="dark"
                    @toggle="toggleSound"
                />
            </div>
        </div>

        <h2
            class="-mb-2 flex items-center gap-2 text-xl font-black text-dv-brand"
            data-test="orders-title"
        >
            الطلبات
            <span
                class="rounded-full bg-dv-mist px-2.5 py-0.5 text-xs font-extrabold text-dv-brand"
            >
                {{ orders.length }}
            </span>
        </h2>

        <div
            v-if="orders.length"
            class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"
        >
            <article
                v-for="order in orders"
                :key="order.key"
                class="flex flex-col justify-between overflow-hidden rounded-3xl border bg-dv-card p-6 shadow-sm transition duration-200 hover:shadow-md"
                :class="
                    isNewOrder(order.key)
                        ? 'border-dv-accent bg-gradient-to-b from-dv-accent/15 via-dv-card to-dv-card ring-2 ring-dv-accent/40'
                        : 'border-dv-line'
                "
                @click="markOrderSeen(order.key)"
            >
                <div>
                    <div
                        class="mb-4 flex items-start justify-between gap-3 border-b border-dv-line pb-3.5"
                    >
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="font-mono text-base font-black text-dv-brand"
                                    dir="ltr"
                                >
                                    #{{ order.order_number }}
                                </span>
                                <span
                                    v-if="isNewOrder(order.key)"
                                    class="inline-flex animate-bounce items-center gap-1 rounded-full bg-dv-btn px-2.5 py-0.5 text-[10px] font-black text-dv-btn-fg shadow-sm"
                                >
                                    <BellRing class="size-3" />
                                    جديد
                                </span>
                            </div>
                            <p
                                class="mt-1 flex items-center gap-1 text-xs font-bold text-dv-brand"
                            >
                                <User class="size-3.5 shrink-0 text-dv-accent" />
                                <span>{{ order.customer.name ?? '—' }}</span>
                            </p>
                        </div>

                        <span
                            class="shrink-0 rounded-full px-3 py-1 text-xs font-black shadow-2xs"
                            :class="statusStyles[order.status] ?? fallbackStatusStyle"
                        >
                            {{ order.status_label }}
                        </span>
                    </div>

                    <div class="mb-3 flex flex-wrap gap-2">
                        <a
                            v-if="order.customer.phone"
                            :href="`tel:${order.customer.phone}`"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-dv-btn px-3.5 py-2 text-xs font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none active:scale-95"
                            dir="ltr"
                            @click.stop
                        >
                            <Phone class="size-3.5" />
                            {{ order.customer.phone }}
                        </a>
                        <a
                            v-if="order.customer.secondary_phone"
                            :href="`tel:${order.customer.secondary_phone}`"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-dv-brand px-3.5 py-2 text-xs font-extrabold text-dv-brand! transition hover:bg-dv-mist focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none active:scale-95"
                            dir="ltr"
                            @click.stop
                        >
                            <Phone class="size-3.5" />
                            {{ order.customer.secondary_phone }}
                        </a>
                    </div>

                    <a
                        v-if="order.customer.address"
                        :href="mapsUrl(order.customer.address)"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="mb-3 flex items-start gap-1.5 rounded-2xl border border-dv-accent/30 bg-dv-soft p-2.5 text-xs font-semibold text-dv-brand! transition hover:bg-dv-mist focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none"
                        @click.stop
                    >
                        <MapPin class="mt-0.5 size-3.5 shrink-0 text-dv-accent" />
                        <span class="leading-relaxed">{{ order.customer.address }}</span>
                    </a>

                    <p
                        v-if="order.branch"
                        class="mb-3 text-[11px] font-semibold text-dv-muted"
                    >
                        الاستلام من: {{ order.branch.name }}
                        <span v-if="order.branch.phone" dir="ltr"> — {{ order.branch.phone }}</span>
                    </p>

                    <div
                        class="space-y-2 rounded-2xl border border-dv-line bg-dv-soft p-3.5"
                    >
                        <p class="text-[11px] font-black tracking-wider text-dv-brand uppercase">
                            تفاصيل الطلب:
                        </p>
                        <ul class="space-y-1.5 text-xs font-semibold text-dv-brand">
                            <li
                                v-for="item in order.items"
                                :key="item.id"
                                class="border-b border-dashed border-dv-line pb-1.5 last:border-0 last:pb-0"
                            >
                                <div class="flex items-center justify-between">
                                    <span>
                                        {{ item.product_name }}
                                        <span v-if="item.size_label" class="text-dv-muted">
                                            - {{ item.size_label }}
                                        </span>
                                        <span class="text-[11px] font-bold text-dv-muted">
                                            ({{ item.quantity_or_weight }}
                                            {{ item.unit_type ? (unitLabels[item.unit_type] ?? item.unit_type) : '' }})
                                        </span>
                                    </span>
                                    <span class="font-extrabold">
                                        {{ formatMoney(item.total_price) }} ج.م
                                    </span>
                                </div>
                                <p
                                    v-if="item.addons?.length"
                                    class="mt-0.5 text-[11px] text-dv-muted"
                                >
                                    إضافات: {{ item.addons.map((addon) => addon.name).join('، ') }}
                                </p>
                                <p v-if="item.notes" class="mt-0.5 text-[11px] text-dv-muted">
                                    ملاحظة: {{ item.notes }}
                                </p>
                            </li>
                        </ul>
                    </div>

                    <div
                        class="mt-3 space-y-1 rounded-2xl border border-dv-line bg-gradient-to-r from-dv-soft to-dv-card p-3 text-xs font-bold text-dv-brand"
                    >
                        <div class="flex justify-between text-dv-muted">
                            <span>المجموع الفرعي:</span>
                            <span>{{ formatMoney(order.subtotal) }} ج.م</span>
                        </div>
                        <div
                            v-if="Number(order.discount_amount ?? 0) > 0"
                            class="flex justify-between text-dv-muted"
                        >
                            <span>الخصم:</span>
                            <span>- {{ formatMoney(order.discount_amount ?? 0) }} ج.م</span>
                        </div>
                        <div class="flex justify-between text-dv-muted">
                            <span>رسوم التوصيل:</span>
                            <span>{{ formatMoney(order.delivery_fee) }} ج.م</span>
                        </div>
                        <div
                            class="flex justify-between border-t border-dv-line pt-1.5 text-base font-black text-dv-brand"
                        >
                            <span>الإجمالي:</span>
                            <span>{{ formatMoney(order.total_amount) }} ج.م</span>
                        </div>
                    </div>

                    <p
                        class="mt-3 flex items-center justify-between gap-2 rounded-xl border border-dv-line bg-dv-card p-2.5 text-xs font-extrabold text-dv-brand"
                        data-test="payment-method"
                    >
                        <span>طريقة الدفع:</span>
                        <span
                            class="rounded-full px-2.5 py-0.5"
                            :class="
                                order.collect_cash
                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200'
                                    : 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-200'
                            "
                        >
                            {{ order.payment_method_label ?? 'كاش' }}
                        </span>
                    </p>

                    <p
                        class="mt-2 flex items-center gap-1.5 rounded-xl border p-2.5 text-xs font-extrabold"
                        :class="
                            order.collect_cash
                                ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-200'
                                : 'border-dv-line bg-dv-card text-dv-muted'
                        "
                    >
                        <Wallet class="size-4 shrink-0" />
                        <span v-if="order.collect_cash">
                            تحصيل نقدي من العميل: {{ formatMoney(order.total_amount) }} ج.م
                        </span>
                        <span v-else>
                            مدفوع مسبقاً ({{ order.payment_method_label }}) — لا تحصيل
                        </span>
                    </p>

                    <p
                        v-if="order.order_notes"
                        class="mt-3 rounded-xl border border-amber-200/60 bg-amber-50 p-2.5 text-xs font-bold text-amber-900 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-200"
                    >
                        ملاحظة: {{ order.order_notes }}
                    </p>
                </div>

                <div class="mt-5 flex gap-2 border-t border-dv-line pt-4">
                    <button
                        type="button"
                        class="inline-flex h-11 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-dv-brand bg-dv-card px-4 text-sm font-extrabold text-dv-brand! transition hover:bg-dv-mist focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none active:scale-[0.98]"
                        data-test="order-details-button"
                        @click.stop="openDetails(order)"
                    >
                        <ClipboardList class="size-4" />
                        تفاصيل
                    </button>
                    <Button
                        v-if="order.can_complete"
                        class="h-11 min-w-0 flex-1 rounded-xl bg-dv-btn text-sm font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover focus-visible:ring-2 focus-visible:ring-dv-accent/60 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="completingOrderKey === order.key"
                        @click.stop="completeOrder(order)"
                    >
                        <Spinner
                            v-if="completingOrderKey === order.key"
                            class="ml-1 size-4 text-dv-btn-fg!"
                        />
                        <CheckCircle2 v-else class="ml-1 size-4" />
                        تم التسليم للعميل
                    </Button>
                    <p
                        v-else-if="order.status === 'delivered'"
                        class="flex h-11 min-w-0 flex-1 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-sm font-extrabold text-emerald-700 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-300"
                    >
                        <CheckCircle2 class="size-4" />
                        تم التسليم
                    </p>
                    <p
                        v-else
                        class="flex h-11 min-w-0 flex-1 items-center justify-center rounded-xl bg-dv-mist text-center text-xs font-bold text-dv-muted"
                    >
                        الطلب لم يبدأ تحضيره بعد
                    </p>
                </div>
            </article>
        </div>

        <div
            v-else
            class="flex flex-1 flex-col items-center justify-center rounded-3xl border border-dashed border-dv-line bg-dv-card p-16 text-center shadow-xs"
        >
            <div
                class="mb-4 flex size-16 items-center justify-center rounded-3xl bg-dv-soft text-dv-accent ring-1 ring-dv-accent/25"
            >
                <ShoppingBag class="size-8 stroke-[1.8]" />
            </div>
            <h3 class="text-xl font-extrabold text-dv-brand">
                لا توجد طلبات مسندة إليك حالياً
            </h3>
            <p class="mt-1 max-w-sm text-sm font-semibold text-dv-muted">
                الطلبات التي يسندها لك المدير ستظهر هنا تلقائياً.
            </p>
        </div>

        <Dialog v-model:open="detailsOpen">
            <DialogContent
                v-if="detailsOrder"
                class="max-h-[90vh] gap-0 overflow-y-auto border-dv-line bg-dv-card p-0 text-dv-brand sm:max-w-lg"
                data-test="order-details-dialog"
                :show-close-button="false"
            >
                <DialogHeader
                    class="relative gap-1 border-b border-dv-line bg-gradient-to-r from-dv-hero-from via-dv-hero-via to-dv-hero-from p-5 text-start"
                >
                    <DialogClose
                        class="absolute top-4 left-4 inline-flex size-9 items-center justify-center rounded-full bg-white/15 text-white! transition hover:bg-white/25 focus-visible:ring-2 focus-visible:ring-dv-accent/60 focus-visible:outline-none active:scale-95"
                        aria-label="إغلاق"
                    >
                        <X class="size-4" />
                    </DialogClose>
                    <div class="flex flex-wrap items-center gap-2">
                        <DialogTitle
                            class="font-mono text-lg font-black text-white!"
                            dir="ltr"
                        >
                            #{{ detailsOrder.order_number }}
                        </DialogTitle>
                        <span
                            class="rounded-full px-3 py-1 text-xs font-black"
                            :class="
                                statusStyles[detailsOrder.status] ??
                                fallbackStatusStyle
                            "
                        >
                            {{ detailsOrder.status_label }}
                        </span>
                    </div>
                    <DialogDescription class="text-start text-xs font-medium text-amber-100/90">
                        تفاصيل الطلب كاملة للتوصيل
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4 p-5">
                    <section class="space-y-2">
                        <h3 class="flex items-center gap-1.5 text-xs font-black text-dv-brand">
                            <User class="size-4 text-dv-accent" />
                            العميل
                        </h3>
                        <div
                            class="flex flex-wrap items-center justify-between gap-2 rounded-2xl border border-dv-line bg-dv-soft p-3"
                        >
                            <span class="text-sm font-extrabold">
                                {{ detailsOrder.customer.name ?? '—' }}
                            </span>
                            <div class="flex flex-wrap gap-2">
                                <a
                                    v-if="detailsOrder.customer.phone"
                                    :href="`tel:${detailsOrder.customer.phone}`"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-dv-btn px-3.5 py-2 text-xs font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover active:scale-95"
                                    dir="ltr"
                                >
                                    <Phone class="size-3.5" />
                                    {{ detailsOrder.customer.phone }}
                                </a>
                                <a
                                    v-if="detailsOrder.customer.secondary_phone"
                                    :href="`tel:${detailsOrder.customer.secondary_phone}`"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-dv-brand px-3.5 py-2 text-xs font-extrabold text-dv-brand! transition hover:bg-dv-mist active:scale-95"
                                    dir="ltr"
                                >
                                    <Phone class="size-3.5" />
                                    {{ detailsOrder.customer.secondary_phone }}
                                </a>
                            </div>
                        </div>
                    </section>

                    <section class="space-y-2">
                        <h3 class="flex items-center gap-1.5 text-xs font-black text-dv-brand">
                            <MapPin class="size-4 text-dv-accent" />
                            العنوان ومكان التوصيل
                        </h3>
                        <div
                            class="space-y-2 rounded-2xl border border-dv-accent/30 bg-dv-soft p-3"
                        >
                            <p
                                v-if="detailsOrder.customer.address"
                                class="text-sm leading-relaxed font-bold"
                            >
                                {{ detailsOrder.customer.address }}
                            </p>
                            <p v-else class="text-xs font-bold text-dv-muted">
                                لا يوجد عنوان مسجل لهذا الطلب
                            </p>
                            <a
                                v-if="detailsOrder.customer.address"
                                :href="mapsUrl(detailsOrder.customer.address)"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl bg-dv-btn text-xs font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover active:scale-[0.98]"
                            >
                                <Navigation class="size-4" />
                                افتح مكان التوصيل في الخرائط
                            </a>
                            <p
                                v-if="detailsOrder.branch"
                                class="text-[11px] font-semibold text-dv-muted"
                            >
                                الاستلام من: {{ detailsOrder.branch.name }}
                                <span v-if="detailsOrder.branch.address">
                                    — {{ detailsOrder.branch.address }}
                                </span>
                            </p>
                        </div>
                    </section>

                    <section class="space-y-2">
                        <h3 class="flex items-center gap-1.5 text-xs font-black text-dv-brand">
                            <ShoppingBag class="size-4 text-dv-accent" />
                            المنتجات
                        </h3>
                        <ul
                            class="space-y-2 rounded-2xl border border-dv-line bg-dv-soft p-3 text-xs font-semibold"
                        >
                            <li
                                v-for="item in detailsOrder.items"
                                :key="item.id"
                                class="border-b border-dashed border-dv-line pb-2 last:border-0 last:pb-0"
                            >
                                <div class="flex items-start justify-between gap-3">
                                    <span class="font-extrabold">
                                        {{ item.product_name ?? 'منتج' }}
                                        <span v-if="item.size_label" class="text-dv-muted">
                                            ({{ item.size_label }})
                                        </span>
                                        <span class="text-[11px] font-bold text-dv-muted">
                                            × {{ item.quantity_or_weight }}
                                            {{ item.unit_type ? (unitLabels[item.unit_type] ?? item.unit_type) : '' }}
                                        </span>
                                    </span>
                                    <span class="shrink-0 font-extrabold">
                                        {{ formatMoney(item.total_price) }} ج.م
                                    </span>
                                </div>
                                <p class="mt-0.5 text-[11px] text-dv-muted">
                                    سعر الوحدة: {{ formatMoney(item.unit_price) }} ج.م
                                </p>
                                <p
                                    v-if="item.addons?.length"
                                    class="mt-0.5 text-[11px] text-dv-muted"
                                >
                                    إضافات: {{ item.addons.map((addon) => addon.name).join('، ') }}
                                </p>
                                <p v-if="item.notes" class="mt-0.5 text-[11px] text-dv-muted">
                                    ملاحظة: {{ item.notes }}
                                </p>
                            </li>
                        </ul>
                    </section>

                    <section class="space-y-2">
                        <h3 class="flex items-center gap-1.5 text-xs font-black text-dv-brand">
                            <CreditCard class="size-4 text-dv-accent" />
                            الأسعار وطريقة الدفع
                        </h3>
                        <div
                            class="space-y-1.5 rounded-2xl border border-dv-line bg-gradient-to-r from-dv-soft to-dv-card p-3 text-xs font-bold"
                            data-test="order-details-prices"
                        >
                            <div class="flex justify-between text-dv-muted">
                                <span>سعر المنتجات:</span>
                                <span>{{ formatMoney(detailsOrder.subtotal) }} ج.م</span>
                            </div>
                            <div
                                v-if="Number(detailsOrder.discount_amount ?? 0) > 0"
                                class="flex justify-between text-dv-muted"
                            >
                                <span>الخصم:</span>
                                <span>- {{ formatMoney(detailsOrder.discount_amount ?? 0) }} ج.م</span>
                            </div>
                            <div class="flex justify-between text-dv-muted">
                                <span>سعر التوصيل:</span>
                                <span>{{ formatMoney(detailsOrder.delivery_fee) }} ج.م</span>
                            </div>
                            <div
                                class="flex justify-between border-t border-dv-line pt-2 text-base font-black text-dv-brand"
                            >
                                <span>الإجمالي:</span>
                                <span>{{ formatMoney(detailsOrder.total_amount) }} ج.م</span>
                            </div>
                            <div
                                class="flex items-center justify-between border-t border-dv-line pt-2 text-dv-brand"
                            >
                                <span>طريقة الدفع:</span>
                                <span
                                    class="rounded-full px-2.5 py-0.5 text-xs font-extrabold"
                                    :class="
                                        detailsOrder.collect_cash
                                            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-400/15 dark:text-emerald-200'
                                            : 'bg-sky-100 text-sky-800 dark:bg-sky-400/15 dark:text-sky-200'
                                    "
                                >
                                    {{ detailsOrder.payment_method_label ?? 'كاش' }}
                                </span>
                            </div>
                        </div>
                        <p
                            class="flex items-center gap-1.5 rounded-xl border p-2.5 text-xs font-extrabold"
                            :class="
                                detailsOrder.collect_cash
                                    ? 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-400/10 dark:text-emerald-200'
                                    : 'border-dv-line bg-dv-mist text-dv-muted'
                            "
                        >
                            <Wallet class="size-4 shrink-0" />
                            <span v-if="detailsOrder.collect_cash">
                                تحصيل نقدي من العميل: {{ formatMoney(detailsOrder.total_amount) }} ج.م
                            </span>
                            <span v-else>
                                مدفوع مسبقاً ({{ detailsOrder.payment_method_label }}) — لا تحصيل
                            </span>
                        </p>
                    </section>

                    <p
                        v-if="detailsOrder.order_notes"
                        class="rounded-xl border border-amber-200/60 bg-amber-50 p-2.5 text-xs font-bold text-amber-900 dark:border-amber-400/30 dark:bg-amber-400/10 dark:text-amber-200"
                    >
                        ملاحظة: {{ detailsOrder.order_notes }}
                    </p>

                    <Button
                        v-if="detailsOrder.can_complete"
                        class="h-11 w-full rounded-xl bg-dv-btn text-sm font-extrabold text-dv-btn-fg! shadow-sm transition hover:bg-dv-btn-hover focus-visible:ring-2 focus-visible:ring-dv-accent/60 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-60"
                        :disabled="completingOrderKey === detailsOrder.key"
                        @click="completeOrder(detailsOrder)"
                    >
                        <Spinner
                            v-if="completingOrderKey === detailsOrder.key"
                            class="ml-1 size-4 text-dv-btn-fg!"
                        />
                        <CheckCircle2 v-else class="ml-1 size-4" />
                        تم التسليم للعميل
                    </Button>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
