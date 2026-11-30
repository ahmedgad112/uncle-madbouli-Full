<script setup lang="ts">
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import { ChevronDown } from '@lucide/vue';
import { ref } from 'vue';
import PaymentTransferDetails from '@/components/PaymentTransferDetails.vue';
import { fulfillmentTypeLabel, fulfillmentTypeStyles } from '@/lib/fulfillmentTypeLabels';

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

type OrderCustomer = {
    name: string;
    phone: string;
    address?: string | null;
};

type OrderDetails = {
    order_number: string;
    fulfillment_type?: string;
    fulfillment_type_label?: string;
    subtotal: string;
    delivery_fee: string;
    total_amount: string;
    order_notes?: string | null;
    payment_method_label?: string | null;
    payment_account?: string | null;
    payment_sender_number?: string | null;
    payment_reference?: string | null;
    payment_proof_url?: string | null;
    customer: OrderCustomer | null;
    items: OrderItem[];
};

defineProps<{
    order: OrderDetails;
    standalone?: boolean;
}>();

const open = ref(false);

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

function formatPrice(value: string): string {
    return Number(value).toLocaleString('ar-EG');
}

function unitLabel(unitType: string | null): string {
    if (!unitType) {
        return '';
    }

    return unitLabels[unitType] ?? unitType;
}
</script>

<template>
    <Collapsible v-if="!standalone" v-model:open="open" class="mt-4">
        <CollapsibleTrigger
            class="flex w-full items-center justify-between gap-2 rounded-xl border border-border/60 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition hover:bg-brand-cream/50"
        >
            <span>{{ open ? 'إخفاء التفاصيل' : 'عرض تفاصيل الطلب' }}</span>
            <ChevronDown
                class="size-4 shrink-0 text-brand-muted transition-transform duration-200"
                :class="{ 'rotate-180': open }"
            />
        </CollapsibleTrigger>

        <CollapsibleContent class="mt-3 space-y-4 rounded-2xl bg-brand-cream/30 p-4">
            <div v-if="order.fulfillment_type" class="text-sm">
                <p class="text-xs font-semibold text-brand-muted">نوع الطلب</p>
                <span
                    class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                    :class="fulfillmentTypeStyles[order.fulfillment_type] ?? 'bg-muted text-brand-muted ring-border'"
                >
                    {{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}
                </span>
            </div>

            <div v-if="order.customer?.address && order.fulfillment_type !== 'pickup'" class="text-sm">
                <p class="text-xs font-semibold text-brand-muted">عنوان التوصيل</p>
                <p class="mt-1 text-brand-green">{{ order.customer.address }}</p>
            </div>

            <div
                v-if="order.payment_sender_number || order.payment_reference || order.payment_proof_url"
                class="rounded-xl border border-border/50 bg-white p-4"
            >
                <p class="mb-2 text-xs font-semibold text-brand-muted">بيانات التحويل</p>
                <PaymentTransferDetails
                    :sender-number="order.payment_sender_number"
                    :reference="order.payment_reference"
                    :proof-url="order.payment_proof_url"
                />
            </div>

            <div>
                <p class="mb-2 text-xs font-semibold text-brand-muted">الأصناف</p>
                <div class="overflow-x-auto rounded-xl border border-border/50 bg-white">
                    <table class="min-w-full text-sm">
                        <thead class="border-b border-border/50 bg-brand-cream/40 text-xs text-brand-muted">
                            <tr>
                                <th class="px-3 py-2 text-right font-semibold">المنتج</th>
                                <th class="px-3 py-2 text-right font-semibold">الكمية</th>
                                <th class="px-3 py-2 text-right font-semibold">سعر الوحدة</th>
                                <th class="px-3 py-2 text-right font-semibold">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="item in order.items"
                                :key="item.id"
                                class="border-b border-border/30 last:border-0"
                            >
                                <td class="px-3 py-2.5 font-medium text-brand-green">
                                    <div>{{ item.product_name ?? '—' }}</div>
                                    <div
                                        v-if="item.size_label || item.addons?.length || item.notes"
                                        class="mt-0.5 text-xs font-normal text-brand-muted"
                                    >
                                        <span v-if="item.size_label">{{ item.size_label }}</span>
                                        <span v-if="item.addons?.length">
                                            <span v-if="item.size_label"> · </span>
                                            {{ item.addons.map((addon) => addon.name).join(' + ') }}
                                        </span>
                                        <span v-if="item.notes">
                                            <span v-if="item.size_label || item.addons?.length"> · </span>
                                            ملاحظة: {{ item.notes }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-3 py-2.5 text-brand-muted">
                                    {{ item.quantity_or_weight }}
                                    <span v-if="item.unit_type" class="text-xs">
                                        {{ unitLabel(item.unit_type) }}
                                    </span>
                                </td>
                                <td class="px-3 py-2.5 text-brand-muted">
                                    {{ formatPrice(item.unit_price) }} ج.م
                                </td>
                                <td class="px-3 py-2.5 font-semibold text-brand-green">
                                    {{ formatPrice(item.total_price) }} ج.م
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-border/50 bg-white p-4 text-sm">
                <div class="flex justify-between text-brand-muted">
                    <span>المجموع الفرعي</span>
                    <span>{{ formatPrice(order.subtotal) }} ج.م</span>
                </div>
                <div v-if="order.fulfillment_type !== 'pickup'" class="mt-1 flex justify-between text-brand-muted">
                    <span>رسوم التوصيل</span>
                    <span>{{ formatPrice(order.delivery_fee) }} ج.م</span>
                </div>
                <div class="mt-2 flex justify-between border-t border-border/50 pt-2 font-bold text-brand-orange">
                    <span>الإجمالي</span>
                    <span>{{ formatPrice(order.total_amount) }} ج.م</span>
                </div>
            </div>

            <p
                v-if="order.order_notes"
                class="rounded-xl border border-amber-200/80 bg-amber-50 px-4 py-3 text-sm text-amber-900"
            >
                <span class="font-semibold">ملاحظات:</span>
                {{ order.order_notes }}
            </p>
        </CollapsibleContent>
    </Collapsible>

    <div v-else class="space-y-4 rounded-2xl bg-brand-cream/30 p-4">
        <div v-if="order.fulfillment_type" class="text-sm">
            <p class="text-xs font-semibold text-brand-muted">نوع الطلب</p>
            <span
                class="mt-1 inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1"
                :class="fulfillmentTypeStyles[order.fulfillment_type] ?? 'bg-muted text-brand-muted ring-border'"
            >
                {{ fulfillmentTypeLabel(order.fulfillment_type, order.fulfillment_type_label) }}
            </span>
        </div>

        <div v-if="order.customer?.address && order.fulfillment_type !== 'pickup'" class="text-sm">
            <p class="text-xs font-semibold text-brand-muted">عنوان التوصيل</p>
            <p class="mt-1 text-brand-green">{{ order.customer.address }}</p>
        </div>

        <div
            v-if="order.payment_sender_number || order.payment_reference || order.payment_proof_url"
            class="rounded-xl border border-border/50 bg-white p-4"
        >
            <p class="mb-2 text-xs font-semibold text-brand-muted">بيانات التحويل</p>
            <PaymentTransferDetails
                :sender-number="order.payment_sender_number"
                :reference="order.payment_reference"
                :proof-url="order.payment_proof_url"
            />
        </div>

        <div>
            <p class="mb-2 text-xs font-semibold text-brand-muted">الأصناف</p>
            <div class="overflow-x-auto rounded-xl border border-border/50 bg-white">
                <table class="min-w-full text-sm">
                    <thead class="border-b border-border/50 bg-brand-cream/40 text-xs text-brand-muted">
                        <tr>
                            <th class="px-3 py-2 text-right font-semibold">المنتج</th>
                            <th class="px-3 py-2 text-right font-semibold">الكمية</th>
                            <th class="px-3 py-2 text-right font-semibold">سعر الوحدة</th>
                            <th class="px-3 py-2 text-right font-semibold">الإجمالي</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr
                            v-for="item in order.items"
                            :key="item.id"
                            class="border-b border-border/30 last:border-0"
                        >
                            <td class="px-3 py-2.5 font-medium text-brand-green">
                                <div>{{ item.product_name ?? '—' }}</div>
                                <div
                                    v-if="item.size_label || item.addons?.length || item.notes"
                                    class="mt-0.5 text-xs font-normal text-brand-muted"
                                >
                                    <span v-if="item.size_label">{{ item.size_label }}</span>
                                    <span v-if="item.addons?.length">
                                        <span v-if="item.size_label"> · </span>
                                        {{ item.addons.map((addon) => addon.name).join(' + ') }}
                                    </span>
                                    <span v-if="item.notes">
                                        <span v-if="item.size_label || item.addons?.length"> · </span>
                                        ملاحظة: {{ item.notes }}
                                    </span>
                                </div>
                            </td>
                            <td class="px-3 py-2.5 text-brand-muted">
                                {{ item.quantity_or_weight }}
                                <span v-if="item.unit_type" class="text-xs">
                                    {{ unitLabel(item.unit_type) }}
                                </span>
                            </td>
                            <td class="px-3 py-2.5 text-brand-muted">
                                {{ formatPrice(item.unit_price) }} ج.م
                            </td>
                            <td class="px-3 py-2.5 font-semibold text-brand-green">
                                {{ formatPrice(item.total_price) }} ج.م
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl border border-border/50 bg-white p-4 text-sm">
            <div class="flex justify-between text-brand-muted">
                <span>المجموع الفرعي</span>
                <span>{{ formatPrice(order.subtotal) }} ج.م</span>
            </div>
            <div v-if="order.fulfillment_type !== 'pickup'" class="mt-1 flex justify-between text-brand-muted">
                <span>رسوم التوصيل</span>
                <span>{{ formatPrice(order.delivery_fee) }} ج.م</span>
            </div>
            <div class="mt-2 flex justify-between border-t border-border/50 pt-2 font-bold text-brand-orange">
                <span>الإجمالي</span>
                <span>{{ formatPrice(order.total_amount) }} ج.م</span>
            </div>
        </div>

        <p
            v-if="order.order_notes"
            class="rounded-xl border border-amber-200/80 bg-amber-50 px-4 py-3 text-sm text-amber-900"
        >
            <span class="font-semibold">ملاحظات:</span>
            {{ order.order_notes }}
        </p>
    </div>
</template>
