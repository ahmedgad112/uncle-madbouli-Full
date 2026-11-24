<script setup lang="ts">
type ReceiptItem = {
    product_name: string | null | undefined;
    unit_type?: string | null;
    quantity_or_weight: string;
    unit_price: string;
    total_price: string;
};

type ReceiptCustomer = {
    name: string;
    phone: string;
    address?: string | null;
};

type ReceiptOrder = {
    order_number: string;
    status_label: string;
    fulfillment_type?: string;
    fulfillment_type_label?: string;
    subtotal: string;
    delivery_fee: string;
    total_amount: string;
    order_notes?: string | null;
    created_at?: string | null;
    customer: ReceiptCustomer;
    items: ReceiptItem[];
};

defineProps<{
    order: ReceiptOrder;
    branchName?: string | null;
}>();

function formatMoney(value: string | number): string {
    return Number(value).toFixed(2);
}

function formatDate(value?: string | null): string {
    if (!value) {
        return new Date().toLocaleString();
    }

    return new Date(value).toLocaleString();
}
</script>

<template>
    <div id="thermal-receipt" class="thermal-receipt mx-auto w-[72mm] bg-white p-2 font-mono text-[11px] leading-tight text-black">
        <div class="text-center">
            <p class="text-sm font-bold">Uncle Madbouli Patisserie</p>
            <p v-if="branchName" class="mt-1">{{ branchName }}</p>
            <p class="mt-2 border-y border-dashed border-black py-1 font-bold">
                ORDER RECEIPT
            </p>
        </div>

        <div class="mt-2 space-y-1">
            <p><span class="font-bold">Order:</span> {{ order.order_number }}</p>
            <p><span class="font-bold">Date:</span> {{ formatDate(order.created_at) }}</p>
            <p><span class="font-bold">Status:</span> {{ order.status_label }}</p>
            <p v-if="order.fulfillment_type_label">
                <span class="font-bold">Type:</span> {{ order.fulfillment_type_label }}
            </p>
        </div>

        <div class="my-2 border-t border-dashed border-black pt-2">
            <p class="font-bold">Customer</p>
            <p>{{ order.customer.name }}</p>
            <p>{{ order.customer.phone }}</p>
            <p v-if="order.customer.address && order.fulfillment_type !== 'pickup'">{{ order.customer.address }}</p>
        </div>

        <div class="border-t border-dashed border-black pt-2">
            <p class="mb-1 font-bold">Items</p>
            <div
                v-for="(item, index) in order.items"
                :key="index"
                class="mb-2"
            >
                <p class="font-semibold">{{ item.product_name }}</p>
                <p>
                    {{ item.quantity_or_weight }}
                    <span v-if="item.unit_type">{{ item.unit_type }}</span>
                    x {{ formatMoney(item.unit_price) }}
                </p>
                <p class="text-right">{{ formatMoney(item.total_price) }}</p>
            </div>
        </div>

        <div class="border-t border-dashed border-black pt-2">
            <div class="flex justify-between">
                <span>Subtotal</span>
                <span>{{ formatMoney(order.subtotal) }}</span>
            </div>
            <div v-if="order.fulfillment_type !== 'pickup'" class="flex justify-between">
                <span>Delivery</span>
                <span>{{ formatMoney(order.delivery_fee) }}</span>
            </div>
            <div class="mt-1 flex justify-between font-bold">
                <span>TOTAL</span>
                <span>{{ formatMoney(order.total_amount) }}</span>
            </div>
        </div>

        <p v-if="order.order_notes" class="mt-2 border-t border-dashed border-black pt-2">
            <span class="font-bold">Notes:</span> {{ order.order_notes }}
        </p>

        <p class="mt-4 text-center">Thank you for your order!</p>
    </div>
</template>

<style>
@media print {
    @page {
        size: 80mm auto;
        margin: 0;
    }

    body * {
        visibility: hidden;
    }

    #thermal-receipt,
    #thermal-receipt * {
        visibility: visible;
    }

    #thermal-receipt {
        position: absolute;
        left: 0;
        top: 0;
        width: 72mm;
    }
}
</style>
