<script setup lang="ts">
import { Form, Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowRight,
    LogOut,
    Store,
    Printer,
    ChefHat,
    Truck,
    CheckCircle2,
    Clock,
    ShoppingBag,
    Phone,
    MapPin,
    AlertCircle,
    BellRing,
    Receipt,
    Sparkles,
    User,
} from '@lucide/vue';
import { ref } from 'vue';
import NewOrderSoundToggle from '@/components/NewOrderSoundToggle.vue';
import PaymentTransferDetails from '@/components/PaymentTransferDetails.vue';
import OrderReceiptModal from '@/components/OrderReceiptModal.vue';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { useNewOrderPolling } from '@/composables/useNewOrderPolling';
import {
    fulfillmentTypeLabel,
    fulfillmentTypeStyles,
} from '@/lib/fulfillmentTypeLabels';

type OrderItem = {
    id: number;
    product_name: string | null;
    unit_type: string | null;
    quantity_or_weight: string;
    unit_price: string;
    total_price: string;
};

type OrderCustomer = {
    id: number;
    name: string;
    phone: string;
    address: string | null;
};

type NextStatus = {
    value: string;
    label: string;
};

type CashierOrder = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    fulfillment_type: string;
    fulfillment_type_label: string;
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
    updated_at: string | null;
    customer: OrderCustomer;
    items: OrderItem[];
    next_statuses: NextStatus[];
};

type Branch = {
    id: number;
    name: string;
    phone?: string | null;
    address?: string | null;
};

const props = defineProps<{
    orders: CashierOrder[];
    branch: Branch | null;
    canSelectBranch: boolean;
    branches: Branch[];
    exitUrl: string | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'الكاشير', href: '/cashier/orders' }],
    },
});

const updatingOrderId = ref<number | null>(null);
const receiptOrder = ref<CashierOrder | null>(null);
const showReceipt = ref(false);
const selectedBranchId = ref<string>(
    props.branch ? String(props.branch.id) : '',
);

const { isNewOrder, markOrderSeen, soundEnabled, soundArmed, toggleSound } =
    useNewOrderPolling(() => props.orders, {
        only: ['orders'],
    });

const statusStyles: Record<string, string> = {
    assigned: 'bg-blue-100 text-blue-800 ring-1 ring-blue-300',
    preparing: 'bg-amber-100 text-amber-800 ring-1 ring-amber-300',
    out_for_delivery: 'bg-purple-100 text-purple-800 ring-1 ring-purple-300',
    delivered: 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300',
    pending: 'bg-slate-100 text-slate-800 ring-1 ring-slate-300',
};

const statusArabicLabels: Record<string, string> = {
    assigned: 'طلب موجه للفرع',
    preparing: 'جاري التحضير بالمطبخ 👨‍🍳',
    out_for_delivery: 'جاري التوصيل 🛵',
    delivered: 'تم التسليم بنجاح ✅',
    pending: 'قيد الانتظار',
};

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

function updateStatus(order: CashierOrder, status: string): void {
    updatingOrderId.value = order.id;

    router.patch(
        `/cashier/orders/${order.id}/status`,
        { status },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingOrderId.value = null;
            },
        },
    );
}

function openReceipt(order: CashierOrder): void {
    receiptOrder.value = order;
    showReceipt.value = true;
}

function printReceipt(): void {
    window.print();
}

function closeReceipt(): void {
    showReceipt.value = false;
    receiptOrder.value = null;
}

function exitCashier(): void {
    router.delete('/cashier/branch');
}

function changeBranch(branchId: string): void {
    if (!branchId || branchId === String(props.branch?.id ?? '')) {
        return;
    }

    router.post('/cashier/branch', { branch_id: Number(branchId) });
}
</script>

<template>
    <Head title="شاشة الكاشير والمطبخ المباشرة" />

    <div class="flex flex-1 flex-col gap-6 p-4 pb-16 sm:p-6">
        <!-- Live POS Banner Header -->
        <div
            class="flex flex-wrap items-center justify-between gap-4 rounded-3xl border border-brand-orange/30 bg-gradient-to-r from-[#173319] via-brand-green to-[#173319] p-6 text-white shadow-xl"
        >
            <div class="flex items-center gap-4">
                <div
                    class="flex size-14 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-brand-orange text-white shadow-lg ring-2 shadow-brand-orange/30 ring-white/20"
                >
                    <Store class="size-7 stroke-[2.2]" />
                </div>
                <div>
                    <div class="flex items-center gap-3">
                        <h1
                            class="text-2xl font-black tracking-tight text-white sm:text-3xl"
                        >
                            شاشة الكاشير والمطبخ المباشرة
                        </h1>
                        <span
                            v-if="branch"
                            class="rounded-full border border-amber-400/30 bg-amber-400/20 px-3 py-1 text-xs font-bold text-amber-300"
                        >
                            {{ branch.name }}
                        </span>
                    </div>
                    <p
                        class="mt-1 text-xs font-medium text-amber-200/80 sm:text-sm"
                    >
                        تحديث تلقائي حي للطلبات الواردة للفرع وتحديث مراحل
                        التجهيز والتسليم
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <NewOrderSoundToggle
                    :enabled="soundEnabled"
                    :armed="soundArmed"
                    variant="dark"
                    @toggle="toggleSound"
                />
                <div
                    class="hidden items-center gap-2 rounded-2xl border border-white/10 bg-white/10 px-4 py-2 text-xs font-bold text-amber-300 backdrop-blur-md sm:flex"
                >
                    <span
                        class="inline-flex size-2 animate-ping rounded-full bg-emerald-400"
                    ></span>
                    <span>مباشر حي (تحديث كل 5 ثوانٍ)</span>
                </div>

                <template v-if="canSelectBranch && branch">
                    <select
                        :value="String(branch.id)"
                        class="rounded-2xl border border-white/20 bg-white/15 px-4 py-2 text-xs font-bold text-amber-200 transition focus:bg-brand-green focus:outline-none"
                        @change="
                            changeBranch(
                                ($event.target as HTMLSelectElement).value,
                            )
                        "
                    >
                        <option
                            v-for="item in branches"
                            :key="item.id"
                            :value="String(item.id)"
                            class="bg-brand-green text-white"
                        >
                            تنقل: {{ item.name }}
                        </option>
                    </select>

                    <Button
                        v-if="exitUrl"
                        type="button"
                        variant="outline"
                        size="sm"
                        class="rounded-2xl border-white/20 bg-white/10 text-xs font-bold text-white hover:bg-white/20"
                        @click="exitCashier"
                    >
                        <LogOut class="ml-1 size-4" />
                        الخروج للادمن
                    </Button>
                </template>
            </div>
        </div>

        <!-- Branch Selection State -->
        <div
            v-if="canSelectBranch && !branch"
            class="mx-auto flex w-full max-w-xl flex-1 flex-col justify-center gap-6 rounded-3xl border border-brand-orange/30 bg-white p-8 shadow-xl"
        >
            <div class="space-y-2 text-center">
                <div
                    class="mx-auto flex size-16 items-center justify-center rounded-3xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20"
                >
                    <Store class="size-8 stroke-[2.2]" />
                </div>
                <h2 class="text-2xl font-black text-brand-green">
                    تحديد فرع الكاشير
                </h2>
                <p class="text-sm font-semibold text-brand-muted">
                    اختر الفرع لمتابعة طلباته وتغيير حالات تجهيز وتسليم الفطير
                </p>
            </div>

            <Form
                action="/cashier/branch"
                method="post"
                class="space-y-5"
                #default="{ processing, errors }"
            >
                <div>
                    <label
                        class="mb-1.5 block text-xs font-bold tracking-wider text-brand-muted uppercase"
                        for="branch_id"
                        >اختر الفرع الخاص بك</label
                    >
                    <select
                        id="branch_id"
                        v-model="selectedBranchId"
                        name="branch_id"
                        required
                        class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:bg-white focus:ring-2 focus:ring-brand-orange/20 focus:outline-none"
                    >
                        <option value="" disabled>
                            اختر فرعاً من القائمة...
                        </option>
                        <option
                            v-for="item in branches"
                            :key="item.id"
                            :value="String(item.id)"
                        >
                            {{ item.name }}
                        </option>
                    </select>
                    <p
                        v-if="errors.branch_id"
                        class="mt-1 text-xs font-bold text-destructive"
                    >
                        {{ errors.branch_id }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2">
                    <Link
                        v-if="exitUrl"
                        :href="exitUrl"
                        class="inline-flex items-center gap-1 text-xs font-bold text-brand-muted transition hover:text-brand-orange"
                    >
                        <ArrowRight class="size-4" />
                        العودة للوحة التحكم
                    </Link>

                    <Button
                        type="submit"
                        :disabled="processing || !selectedBranchId"
                        class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-md transition hover:bg-brand-orange/90 disabled:opacity-50"
                    >
                        <Spinner v-if="processing" class="ml-2 size-4" />
                        <span>دخول شاشة الكاشير 🚀</span>
                    </Button>
                </div>
            </Form>
        </div>

        <!-- Orders POS Grid -->
        <template v-else-if="branch">
            <div
                v-if="orders.length"
                class="grid gap-6 md:grid-cols-2 xl:grid-cols-3"
            >
                <article
                    v-for="order in orders"
                    :key="order.id"
                    class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border bg-white p-6 shadow-sm transition duration-200 hover:shadow-md"
                    :class="
                        isNewOrder(order.id)
                            ? 'border-brand-orange bg-gradient-to-b from-amber-50/40 via-white to-white ring-2 ring-brand-orange/40'
                            : 'border-border/60 hover:border-brand-orange/30'
                    "
                    @click="markOrderSeen(order.id)"
                >
                    <div>
                        <!-- Card Header -->
                        <div
                            class="mb-4 flex items-start justify-between gap-3 border-b border-border/40 pb-3.5"
                        >
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="font-mono text-base font-black text-brand-green"
                                        dir="ltr"
                                    >
                                        #{{ order.order_number }}
                                    </span>
                                    <span
                                        class="rounded-full px-2.5 py-0.5 text-[11px] font-extrabold ring-1"
                                        :class="
                                            fulfillmentTypeStyles[
                                                order.fulfillment_type
                                            ] ??
                                            'bg-brand-cream text-brand-green ring-border'
                                        "
                                    >
                                        {{
                                            fulfillmentTypeLabel(
                                                order.fulfillment_type,
                                                order.fulfillment_type_label,
                                            )
                                        }}
                                    </span>
                                    <span
                                        v-if="isNewOrder(order.id)"
                                        class="inline-flex animate-bounce items-center gap-1 rounded-full bg-brand-orange px-2.5 py-0.5 text-[10px] font-black text-white shadow-sm"
                                    >
                                        <BellRing class="size-3" />
                                        جديد 🔔
                                    </span>
                                </div>
                                <p
                                    class="mt-1 flex items-center gap-1 text-xs font-bold text-brand-green"
                                >
                                    <User
                                        class="size-3.5 shrink-0 text-brand-orange"
                                    />
                                    <span>{{ order.customer.name }}</span>
                                    <span class="text-brand-muted" dir="ltr"
                                        >({{ order.customer.phone }})</span
                                    >
                                </p>
                            </div>

                            <span
                                class="shrink-0 rounded-full px-3 py-1 text-xs font-black shadow-2xs"
                                :class="
                                    statusStyles[order.status] ??
                                    statusStyles.pending
                                "
                            >
                                {{
                                    statusArabicLabels[order.status] ??
                                    order.status_label
                                }}
                            </span>
                        </div>

                        <!-- Delivery Address if delivery -->
                        <p
                            v-if="
                                order.customer.address &&
                                order.fulfillment_type !== 'pickup'
                            "
                            class="mb-3 flex items-start gap-1.5 rounded-2xl border border-border/30 bg-brand-cream/30 p-2.5 text-xs font-semibold text-brand-muted"
                        >
                            <MapPin
                                class="mt-0.5 size-3.5 shrink-0 text-brand-orange"
                            />
                            <span class="line-clamp-2 leading-relaxed">{{
                                order.customer.address
                            }}</span>
                        </p>

                        <!-- Items Breakdown -->
                        <div
                            class="space-y-2 rounded-2xl border border-border/40 bg-brand-cream/20 p-3.5"
                        >
                            <p
                                class="text-[11px] font-black tracking-wider text-brand-green uppercase"
                            >
                                محتويات الأصناف:
                            </p>
                            <ul
                                class="space-y-2 text-xs font-semibold text-brand-green"
                            >
                                <li
                                    v-for="item in order.items"
                                    :key="item.id"
                                    class="flex items-center justify-between border-b border-dashed border-border/40 pb-1.5 last:border-0 last:pb-0"
                                >
                                    <span>
                                        {{ item.product_name }}
                                        <span
                                            class="text-[11px] font-bold text-brand-orange"
                                        >
                                            ({{ item.quantity_or_weight }}
                                            {{
                                                item.unit_type
                                                    ? (unitLabels[
                                                          item.unit_type
                                                      ] ?? item.unit_type)
                                                    : ''
                                            }})
                                        </span>
                                    </span>
                                    <span
                                        class="font-extrabold text-brand-green"
                                        >{{
                                            formatMoney(item.total_price)
                                        }}
                                        ج.م</span
                                    >
                                </li>
                            </ul>
                        </div>

                        <!-- Order Totals Box -->
                        <div
                            class="mt-3 space-y-1 rounded-2xl border border-border/50 bg-gradient-to-r from-brand-cream/50 to-white p-3 text-xs font-bold text-brand-green"
                        >
                            <div class="flex justify-between text-brand-muted">
                                <span>المجموع الفرعي:</span>
                                <span
                                    >{{ formatMoney(order.subtotal) }} ج.م</span
                                >
                            </div>
                            <div
                                v-if="order.fulfillment_type === 'delivery'"
                                class="flex justify-between text-brand-muted"
                            >
                                <span>رسوم التوصيل:</span>
                                <span
                                    >{{
                                        formatMoney(order.delivery_fee)
                                    }}
                                    ج.م</span
                                >
                            </div>
                            <div
                                class="flex justify-between border-t border-border/40 pt-1 text-sm font-black text-brand-orange"
                            >
                                <span>إجمالي الطلب:</span>
                                <span
                                    >{{
                                        formatMoney(order.total_amount)
                                    }}
                                    ج.م</span
                                >
                            </div>
                        </div>

                        <div
                            v-if="order.payment_method_label || order.payment_sender_number || order.payment_proof_url"
                            class="mt-3 rounded-xl border border-border/50 bg-white p-2.5"
                        >
                            <PaymentTransferDetails
                                :method-label="order.payment_method_label"
                                :account-number="order.payment_account"
                                :sender-number="order.payment_sender_number"
                                :reference="order.payment_reference"
                                :proof-url="order.payment_proof_url"
                            />
                        </div>

                        <!-- Order Notes -->
                        <p
                            v-if="order.order_notes"
                            class="mt-3 rounded-xl border border-amber-200/60 bg-amber-50 p-2.5 text-xs font-bold text-amber-900"
                        >
                            📝 ملاحظة: {{ order.order_notes }}
                        </p>
                    </div>

                    <!-- Status Changing & Actions Footer -->
                    <div class="mt-5 space-y-2 border-t border-border/40 pt-4">
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-for="nextStatus in order.next_statuses"
                                :key="nextStatus.value"
                                size="sm"
                                class="flex-1 rounded-xl bg-brand-green text-xs font-extrabold text-white shadow-xs hover:bg-brand-green/90 active:scale-95 disabled:opacity-50"
                                :disabled="updatingOrderId === order.id"
                                @click="updateStatus(order, nextStatus.value)"
                            >
                                <Spinner
                                    v-if="updatingOrderId === order.id"
                                    class="ml-1 size-3 text-white"
                                />
                                <span>
                                    {{
                                        statusArabicLabels[nextStatus.value] ??
                                        nextStatus.label
                                    }}
                                </span>
                            </Button>

                            <Button
                                type="button"
                                size="sm"
                                variant="outline"
                                class="rounded-xl border-border text-xs font-bold text-brand-green hover:bg-brand-cream"
                                @click="openReceipt(order)"
                            >
                                <Printer
                                    class="ml-1 size-3.5 text-brand-orange"
                                />
                                <span>الإيصال</span>
                            </Button>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Empty Orders State -->
            <div
                v-else
                class="flex flex-1 flex-col items-center justify-center rounded-3xl border border-dashed border-border/80 bg-white p-16 text-center shadow-xs"
            >
                <div
                    class="mb-4 flex size-16 items-center justify-center rounded-3xl bg-brand-cream/80 text-brand-orange ring-1 ring-brand-orange/20"
                >
                    <ShoppingBag class="size-8 stroke-[1.8]" />
                </div>
                <h3 class="text-xl font-extrabold text-brand-green">
                    لا توجد طلبات نشطة حالياً
                </h3>
                <p class="mt-1 max-w-sm text-sm font-semibold text-brand-muted">
                    الطلبات الواردة لفرع ({{ branch.name }}) ستظهر هنا فوراً
                    وتلقائياً مع تنبيه بصري وشفاف.
                </p>
            </div>
        </template>
    </div>

    <!-- Receipt Print Modal -->
    <div
        v-if="showReceipt && receiptOrder"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4 backdrop-blur-xs print:hidden"
        @click.self="closeReceipt"
    >
        <div
            class="max-h-[90vh] w-full max-w-md overflow-auto rounded-3xl bg-white p-6 shadow-2xl ring-1 ring-border"
        >
            <div
                class="mb-4 flex items-center justify-between border-b border-border/40 pb-3 print:hidden"
            >
                <div class="flex items-center gap-2">
                    <Receipt class="size-5 text-brand-orange" />
                    <h2 class="text-base font-extrabold text-brand-green">
                        معاينة إيصال الفاتورة
                    </h2>
                </div>
                <div class="flex items-center gap-2">
                    <Button
                        size="sm"
                        variant="outline"
                        class="rounded-xl"
                        @click="closeReceipt"
                    >
                        إغلاق
                    </Button>
                    <Button
                        size="sm"
                        class="rounded-xl bg-brand-orange text-white"
                        @click="printReceipt"
                    >
                        <Printer class="ml-1 size-4" />
                        طباعة الإيصال
                    </Button>
                </div>
            </div>

            <OrderReceiptModal
                :order="receiptOrder"
                :branch-name="branch?.name"
            />
        </div>
    </div>
</template>
