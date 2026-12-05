<script setup lang="ts">
import {
    ArrowRight,
    Check,
    Circle,
    ClipboardList,
    MapPin,
    MessageSquareHeart,
    Package,
    Phone,
    Store,
    Trash2,
    Truck,
    UserRound,
} from '@lucide/vue';
import { Form, Head, Link, router } from '@inertiajs/vue3';
import { reactive } from 'vue';
import PaymentTransferDetails from '@/components/PaymentTransferDetails.vue';
import IconBadge from '@/components/storefront/IconBadge.vue';
import StarRating from '@/components/storefront/StarRating.vue';
import { useAutoRefresh } from '@/composables/useAutoRefresh';
import { useOrderStatusToast } from '@/composables/useOrderStatusToast';
import { orderStatusStyles } from '@/lib/orderStatusLabels';
import { productUnitLabels, type ProductUnitType } from '@/lib/productQuantity';

type OrderItemReview = {
    rating: number;
    comment: string | null;
};

type OrderItemAddon = {
    id: number;
    name: string;
    price: number;
};

type OrderItem = {
    id: number;
    product_id: number | null;
    product_name: string | null;
    unit_type: ProductUnitType | null;
    size_label?: string | null;
    addons?: OrderItemAddon[];
    notes?: string | null;
    quantity_or_weight: string;
    unit_price: string;
    total_price: string;
    can_review: boolean;
    review: OrderItemReview | null;
};

type TimelineStep = {
    value: string;
    label: string;
    is_complete: boolean;
    is_current: boolean;
};

type Order = {
    id: number;
    order_number: string;
    status: string;
    status_label: string;
    can_cancel: boolean;
    can_review: boolean;
    is_cancelled: boolean;
    total_amount: string;
    delivery_fee: string;
    subtotal: string;
    discount_code: string | null;
    discount_amount: string;
    order_notes: string | null;
    branch_name: string | null;
    fulfillment_type: string;
    fulfillment_type_label: string;
    payment_method: string | null;
    payment_method_label: string | null;
    payment_account: string | null;
    payment_sender_number: string | null;
    payment_reference: string | null;
    payment_proof_url: string | null;
    delivery_user: {
        name: string;
        phone: string | null;
    } | null;
    created_at: string | null;
    updated_at: string | null;
    items: OrderItem[];
    timeline: TimelineStep[];
};

const props = defineProps<{
    order: Order;
}>();

useAutoRefresh({ only: ['order'], preserveState: false });

useOrderStatusToast(
    () => props.order.status,
    () => props.order.status_label,
);

const reviewDrafts = reactive<Record<number, { rating: number; comment: string }>>({});

function draftFor(item: OrderItem) {
    if (!item.product_id) {
        return { rating: 0, comment: '' };
    }

    if (!reviewDrafts[item.product_id]) {
        reviewDrafts[item.product_id] = { rating: 0, comment: '' };
    }

    return reviewDrafts[item.product_id];
}

function submitReview(item: OrderItem): void {
    if (!item.product_id) {
        return;
    }

    const draft = draftFor(item);

    if (draft.rating < 1) {
        return;
    }

    router.post(`/customer/orders/${props.order.id}/reviews`, {
        product_id: item.product_id,
        rating: draft.rating,
        comment: draft.comment || null,
    }, { preserveScroll: true });
}

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString('ar-EG') : '—';
}

function unitLabel(unitType: ProductUnitType | null): string {
    return unitType ? productUnitLabels[unitType] : '';
}

function confirmDelete(event: SubmitEvent): void {
    if (!confirm('هل أنت متأكد من حذف هذا الطلب؟')) {
        event.preventDefault();
    }
}
</script>

<template>
    <Head :title="`طلب ${order.order_number}`" />

    <div class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8">
        <Link
            href="/customer/orders"
            class="mb-4 inline-flex items-center gap-2 text-xs font-semibold text-brand-green transition hover:text-brand-orange sm:mb-6 sm:text-sm"
        >
            <ArrowRight class="size-4" />
            العودة لسجل الطلبات
        </Link>

        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div class="flex items-start gap-4">
                <IconBadge :icon="Package" variant="orange" size="lg" />
                <div>
                    <h1 class="text-2xl font-bold text-brand-green">{{ order.order_number }}</h1>
                    <p class="mt-1 text-sm text-brand-muted">{{ formatDate(order.created_at) }}</p>
                    <p class="mt-0.5 text-xs text-brand-muted">يتم تحديث الحالة تلقائياً كل 5 ثوانٍ</p>
                </div>
            </div>
            <span
                class="rounded-2xl px-3 py-1.5 text-sm font-semibold"
                :class="orderStatusStyles[order.status] ?? 'bg-muted text-brand-muted'"
            >
                {{ order.status_label }}
            </span>
        </div>

        <section class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-border/50">
            <div class="mb-5 flex items-center gap-2">
                <ClipboardList class="size-5 text-brand-orange" />
                <h2 class="text-lg font-bold text-brand-green">متابعة حالة الطلب</h2>
            </div>

            <div
                v-if="order.is_cancelled"
                class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800"
            >
                تم إلغاء هذا الطلب.
            </div>

            <ol v-else class="space-y-0">
                <li
                    v-for="(step, index) in order.timeline"
                    :key="step.value"
                    class="relative flex gap-4 pb-8 last:pb-0"
                >
                    <div class="flex flex-col items-center">
                        <div
                            class="flex size-10 shrink-0 items-center justify-center rounded-full border-2 transition"
                            :class="
                                step.is_current
                                    ? 'border-brand-orange bg-brand-orange text-white shadow-md shadow-brand-orange/30'
                                    : step.is_complete
                                      ? 'border-brand-green bg-brand-green text-white'
                                      : 'border-border bg-brand-cream text-brand-muted'
                            "
                        >
                            <Check v-if="step.is_complete && !step.is_current" class="size-5" />
                            <Truck
                                v-else-if="step.value === 'out_for_delivery' && step.is_current"
                                class="size-5"
                            />
                            <Store
                                v-else-if="step.value === 'assigned' && step.is_current"
                                class="size-5"
                            />
                            <Circle v-else class="size-4 fill-current" />
                        </div>
                        <div
                            v-if="index < order.timeline.length - 1"
                            class="mt-1 w-0.5 flex-1 min-h-6"
                            :class="step.is_complete ? 'bg-brand-green' : 'bg-border'"
                        />
                    </div>

                    <div class="min-w-0 flex-1 pt-1.5">
                        <p
                            class="font-bold"
                            :class="
                                step.is_current
                                    ? 'text-brand-orange'
                                    : step.is_complete
                                      ? 'text-brand-green'
                                      : 'text-brand-muted'
                            "
                        >
                            {{ step.label }}
                        </p>
                        <p v-if="step.is_current" class="mt-1 text-sm text-brand-muted">
                            الحالة الحالية لطلبك
                        </p>
                    </div>
                </li>
            </ol>
        </section>

        <section
            v-if="order.delivery_user"
            class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-border/50"
            data-test="delivery-contact"
        >
            <div class="mb-4 flex items-center gap-2">
                <Truck class="size-5 text-brand-orange" />
                <h2 class="text-lg font-bold text-brand-green">مندوب التوصيل</h2>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-brand-cream/60 p-4">
                <div class="flex min-w-0 items-center gap-3">
                    <IconBadge :icon="UserRound" variant="orange" size="md" />
                    <div class="min-w-0">
                        <p class="text-xs font-semibold text-brand-muted">اسم المندوب</p>
                        <p class="truncate text-base font-bold text-brand-green" data-test="delivery-name">
                            {{ order.delivery_user.name }}
                        </p>
                    </div>
                </div>

                <a
                    v-if="order.delivery_user.phone"
                    :href="`tel:${order.delivery_user.phone}`"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-4 py-2.5 text-sm font-bold text-white transition hover:bg-amber-600"
                    dir="ltr"
                    data-test="delivery-phone"
                >
                    <Phone class="size-4" />
                    {{ order.delivery_user.phone }}
                </a>
                <p v-else class="text-sm font-semibold text-brand-muted">رقم الهاتف غير متوفر</p>
            </div>

            <p class="mt-3 text-xs text-brand-muted">
                يمكنك الاتصال بالمندوب مباشرة من خلال الرقم أعلاه.
            </p>
        </section>

        <section class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-border/50">
            <h2 class="mb-4 text-lg font-bold text-brand-green">تفاصيل الطلب</h2>

            <div class="mb-4 flex flex-wrap items-center gap-3 text-sm text-brand-muted">
                <span class="rounded-xl bg-brand-cream px-3 py-1 font-semibold text-brand-green">
                    {{ order.fulfillment_type_label }}
                </span>
                <span
                    v-if="order.payment_method_label"
                    class="rounded-xl bg-amber-50 px-3 py-1 font-semibold text-amber-800"
                >
                    الدفع: {{ order.payment_method_label }}
                    <span v-if="order.payment_account" dir="ltr">({{ order.payment_account }})</span>
                </span>
                <span v-if="order.branch_name" class="flex items-center gap-2">
                    <Store class="size-4 text-brand-orange" />
                    الفرع: {{ order.branch_name }}
                </span>
            </div>

            <div
                v-if="order.payment_sender_number || order.payment_reference || order.payment_proof_url"
                class="mb-4 rounded-2xl bg-brand-cream/50 p-4"
            >
                <PaymentTransferDetails
                    :sender-number="order.payment_sender_number"
                    :reference="order.payment_reference"
                    :proof-url="order.payment_proof_url"
                />
            </div>

            <ul class="space-y-3 border-b border-border pb-4">
                <li
                    v-for="item in order.items"
                    :key="item.id"
                    class="flex items-start justify-between gap-3 text-sm"
                >
                    <div>
                        <p class="font-semibold text-brand-green">{{ item.product_name }}</p>
                        <p v-if="item.size_label || (item.addons && item.addons.length) || item.notes" class="text-xs text-brand-muted">
                            <span v-if="item.size_label">{{ item.size_label }}</span>
                            <span v-if="item.addons?.length">
                                <span v-if="item.size_label"> · </span>
                                {{ item.addons.map((addon) => addon.name).join(' + ') }}
                            </span>
                            <span v-if="item.notes">
                                <span v-if="item.size_label || item.addons?.length"> · </span>
                                ملاحظة: {{ item.notes }}
                            </span>
                        </p>
                        <p class="text-brand-muted">
                            {{ item.quantity_or_weight }}
                            {{ unitLabel(item.unit_type) }}
                            × {{ formatPrice(item.unit_price) }} ج.م
                        </p>
                    </div>
                    <span class="font-bold text-brand-orange">{{ formatPrice(item.total_price) }} ج.م</span>
                </li>
            </ul>

            <div class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between text-brand-muted">
                    <span>مجموع المنتجات</span>
                    <span>{{ formatPrice(order.subtotal) }} ج.م</span>
                </div>
                <div
                    v-if="Number(order.discount_amount) > 0"
                    class="flex justify-between text-emerald-700"
                >
                    <span>
                        الخصم
                        <span v-if="order.discount_code" dir="ltr">({{ order.discount_code }})</span>
                    </span>
                    <span>- {{ formatPrice(order.discount_amount) }} ج.م</span>
                </div>
                <div v-if="Number(order.delivery_fee) > 0" class="flex justify-between text-brand-muted">
                    <span>رسوم التوصيل</span>
                    <span>{{ formatPrice(order.delivery_fee) }} ج.م</span>
                </div>
                <div class="flex justify-between border-t border-border pt-3 text-lg font-bold">
                    <span class="text-brand-green">الإجمالي</span>
                    <span class="text-brand-orange">{{ formatPrice(order.total_amount) }} ج.م</span>
                </div>
            </div>

            <p
                v-if="order.order_notes"
                class="mt-4 flex items-start gap-2 rounded-2xl bg-brand-cream/60 px-4 py-3 text-sm text-brand-muted"
            >
                <MapPin class="mt-0.5 size-4 shrink-0 text-brand-orange" />
                {{ order.order_notes }}
            </p>
        </section>

        <section
            v-if="order.can_review"
            class="mb-6 rounded-3xl bg-white p-6 shadow-sm ring-1 ring-border/50"
        >
            <div class="mb-4 flex items-center gap-2">
                <MessageSquareHeart class="size-5 text-brand-orange" />
                <h2 class="text-lg font-bold text-brand-green">تقييم المنتجات</h2>
            </div>
            <p class="mb-5 text-sm text-brand-muted">
                شاركنا رأيك بعد استلام طلبك — تقييمك يساعد العملاء الآخرين.
            </p>

            <ul class="space-y-5">
                <li
                    v-for="item in order.items"
                    :key="`review-${item.id}`"
                    class="rounded-2xl bg-brand-cream/40 p-4"
                >
                    <p class="font-bold text-brand-green">{{ item.product_name }}</p>

                    <div v-if="item.review" class="mt-3 space-y-2">
                        <StarRating :rating="item.review.rating" size="md" />
                        <p v-if="item.review.comment" class="text-sm text-brand-muted">
                            {{ item.review.comment }}
                        </p>
                        <p class="text-xs font-semibold text-emerald-700">تم حفظ تقييمك</p>
                    </div>

                    <form
                        v-else-if="item.can_review"
                        class="mt-3 space-y-3"
                        @submit.prevent="submitReview(item)"
                    >
                        <div>
                            <p class="mb-2 text-sm font-semibold text-brand-green">التقييم</p>
                            <StarRating
                                :rating="draftFor(item).rating"
                                interactive
                                size="lg"
                                @update:rating="draftFor(item).rating = $event"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-sm font-semibold text-brand-green">
                                تعليقك (اختياري)
                            </label>
                            <textarea
                                v-model="draftFor(item).comment"
                                rows="3"
                                maxlength="1000"
                                placeholder="اكتب رأيك في المنتج..."
                                class="w-full rounded-2xl border border-border bg-white px-4 py-3 text-sm text-brand-green outline-none transition focus:border-brand-orange"
                            />
                        </div>
                        <button
                            type="submit"
                            :disabled="draftFor(item).rating < 1"
                            class="rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white transition hover:bg-amber-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            إرسال التقييم
                        </button>
                    </form>
                </li>
            </ul>
        </section>

        <Form
            v-if="order.can_cancel"
            :action="`/customer/orders/${order.id}`"
            method="delete"
            #default="{ processing }"
            class="rounded-3xl border border-red-200 bg-red-50/50 p-6"
            @submit="confirmDelete"
        >
            <h2 class="text-lg font-bold text-red-800">حذف الطلب</h2>
            <p class="mt-2 text-sm text-red-700/80">
                يمكنك حذف الطلب فقط أثناء «بانتظار التوزيع». بعد ذلك سيتم التعامل معه من المتجر.
            </p>
            <button
                type="submit"
                :disabled="processing"
                class="mt-4 inline-flex items-center gap-2 rounded-2xl bg-red-600 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-red-700 disabled:opacity-50"
            >
                <Trash2 class="size-4" />
                {{ processing ? 'جاري الحذف...' : 'حذف الطلب' }}
            </button>
        </Form>
    </div>
</template>
