<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

type Product = {
    id: number;
    name: string;
    price: string;
    unit_type: 'kg' | 'piece' | 'box';
};

type Branch = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
};

type Customer = {
    id: number;
    name: string;
    phone: string;
    secondary_phone: string | null;
    address: string | null;
    governorate_id?: number | null;
    area_id?: number | null;
    notes: string | null;
    email: string | null;
};

type AreaOption = {
    id: number;
    name: string;
    delivery_fee: number;
};

type Governorate = {
    id: number;
    name: string;
    delivery_fee: number;
    areas: AreaOption[];
};

type CartItem = {
    product_id: number;
    product_name: string;
    unit_type: Product['unit_type'];
    unit_price: number;
    quantity_or_weight: number;
    total_price: number;
};

const props = defineProps<{
    products: Product[];
    branches: Branch[];
    default_delivery_fee: number;
    governorates: Governorate[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الطلبات', href: '/admin/orders' },
            { title: 'طلب جديد', href: '/admin/orders/create' },
        ],
    },
});

const phoneQuery = ref('');
const searching = ref(false);
const savingCustomer = ref(false);
const formError = ref<string | null>(null);
const customer = ref<Customer | null>(null);
const isNewCustomer = ref(false);

const customerForm = ref({
    name: '',
    phone: '',
    secondary_phone: '',
    address: '',
    governorate_id: '' as number | '',
    area_id: '' as number | '',
    notes: '',
    email: '',
});

const availableAreas = computed(
    () => props.governorates.find((governorate) => governorate.id === Number(customerForm.value.governorate_id))?.areas ?? [],
);

const selectedProductId = ref<number | null>(null);
const quantity = ref<number>(1);
const cart = ref<CartItem[]>([]);
const deliveryFee = ref<number>(props.default_delivery_fee);
const orderNotes = ref('');
const selectedBranchId = ref<number | null>(null);

let searchTimeout: ReturnType<typeof setTimeout> | null = null;

const unitLabels: Record<Product['unit_type'], string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

const selectedProduct = computed(() =>
    props.products.find((product) => product.id === selectedProductId.value) ?? null,
);

const subtotal = computed(() =>
    cart.value.reduce((sum, item) => sum + item.total_price, 0),
);

const totalAmount = computed(() => subtotal.value + deliveryFee.value);

const orderForm = useForm({
    customer_id: 0,
    branch_id: null as number | null,
    delivery_fee: 0,
    order_notes: '',
    items: [] as Array<{ product_id: number; quantity_or_weight: number }>,
});

watch(phoneQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    const trimmed = value.trim();

    if (trimmed.length < 3) {
        customer.value = null;
        isNewCustomer.value = false;
        formError.value = null;
        return;
    }

    searchTimeout = setTimeout(() => searchCustomer(trimmed), 350);
});

function resetCustomerForm(phone: string): void {
    customerForm.value = {
        name: '',
        phone,
        secondary_phone: '',
        address: '',
        governorate_id: '',
        area_id: '',
        notes: '',
        email: '',
    };
}

function feeForLocation(governorateId: number | '' | null | undefined, areaId: number | '' | null | undefined): number {
    if (!governorateId) {
        return props.default_delivery_fee;
    }

    const governorate = props.governorates.find((item) => item.id === Number(governorateId));

    if (!governorate) {
        return props.default_delivery_fee;
    }

    const area = governorate.areas.find((item) => item.id === Number(areaId));

    if (area) {
        return area.delivery_fee;
    }

    if (governorate.areas.length === 0) {
        return governorate.delivery_fee;
    }

    return 0;
}

function applyCustomer(data: Customer): void {
    customer.value = data;
    isNewCustomer.value = false;
    customerForm.value = {
        name: data.name,
        phone: data.phone,
        secondary_phone: data.secondary_phone ?? '',
        address: data.address ?? '',
        governorate_id: data.governorate_id ?? '',
        area_id: data.area_id ?? '',
        notes: data.notes ?? '',
        email: data.email ?? '',
    };
    deliveryFee.value = feeForLocation(data.governorate_id, data.area_id);
}

watch(
    () => [customerForm.value.governorate_id, customerForm.value.area_id] as const,
    () => {
        if (!availableAreas.value.some((area) => area.id === Number(customerForm.value.area_id))) {
            customerForm.value.area_id = '';
        }

        deliveryFee.value = feeForLocation(customerForm.value.governorate_id, customerForm.value.area_id);
    },
);

async function searchCustomer(phone: string): Promise<void> {
    searching.value = true;
    formError.value = null;

    try {
        const response = await fetch(
            `/admin/customers/search?phone=${encodeURIComponent(phone)}`,
            { headers: { Accept: 'application/json' } },
        );

        if (!response.ok) {
            throw new Error('Search failed');
        }

        const data = (await response.json()) as { customer: Customer | null };

        if (data.customer) {
            applyCustomer(data.customer);
        } else {
            customer.value = null;
            isNewCustomer.value = true;
            resetCustomerForm(phone);
        }
    } catch {
        formError.value = 'تعذّر البحث عن العميل. حاول مرة أخرى.';
    } finally {
        searching.value = false;
    }
}

async function saveCustomer(): Promise<void> {
    savingCustomer.value = true;
    formError.value = null;

    try {
        const response = await fetch('/admin/customers', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(customerForm.value),
        });

        if (!response.ok) {
            throw new Error('Failed to save customer');
        }

        const data = (await response.json()) as { customer: Customer };
        applyCustomer(data.customer);
        phoneQuery.value = data.customer.phone;
        isNewCustomer.value = false;
    } catch {
        formError.value = 'تعذّر حفظ بيانات العميل.';
    } finally {
        savingCustomer.value = false;
    }
}

function addToCart(): void {
    if (!selectedProduct.value || quantity.value <= 0) {
        return;
    }

    const product = selectedProduct.value;
    const unitPrice = Number(product.price);
    const existingIndex = cart.value.findIndex(
        (item) => item.product_id === product.id,
    );

    if (existingIndex >= 0) {
        const existing = cart.value[existingIndex];
        existing.quantity_or_weight += quantity.value;
        existing.total_price = existing.quantity_or_weight * existing.unit_price;
    } else {
        cart.value.push({
            product_id: product.id,
            product_name: product.name,
            unit_type: product.unit_type,
            unit_price: unitPrice,
            quantity_or_weight: quantity.value,
            total_price: unitPrice * quantity.value,
        });
    }

    quantity.value = product.unit_type === 'kg' ? 0.5 : 1;
    selectedProductId.value = null;
}

function removeFromCart(index: number): void {
    cart.value.splice(index, 1);
}

function formatMoney(amount: number): string {
    return amount.toLocaleString('ar-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function submitOrder(): void {
    if (!customer.value) {
        formError.value = 'احفظ بيانات العميل قبل إنشاء الطلب.';
        return;
    }

    if (cart.value.length === 0) {
        formError.value = 'أضف منتجاً واحداً على الأقل.';
        return;
    }

    orderForm.customer_id = customer.value.id;
    orderForm.branch_id = selectedBranchId.value;
    orderForm.delivery_fee = deliveryFee.value;
    orderForm.order_notes = orderNotes.value;
    orderForm.items = cart.value.map((item) => ({
        product_id: item.product_id,
        quantity_or_weight: item.quantity_or_weight,
    }));

    orderForm.post('/admin/orders');
}
</script>

<template>
    <Head title="طلب جديد" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="طلب جديد"
            subtitle="ابحث عن العميل، أضف المنتجات، وأنشئ الطلب"
            :icon="Plus"
        >
            <template #actions>
                <Link
                    href="/admin/orders"
                    class="inline-flex items-center justify-center rounded-2xl border border-border/70 px-4 py-2 text-sm font-semibold text-brand-green transition hover:border-brand-orange/40 hover:bg-brand-cream/50"
                >
                    العودة للطلبات
                </Link>
            </template>
        </AdminPageHeader>

        <div class="grid gap-5 xl:grid-cols-2">
            <section class="admin-surface rounded-[18px] bg-white p-5 shadow-sm ring-1 ring-border/50 sm:rounded-3xl sm:p-6">
                <h2 class="mb-1 text-lg font-bold text-brand-green">بيانات العميل</h2>
                <p class="mb-4 text-sm text-brand-muted">ابحث برقم الهاتف أو أضف عميلاً جديداً</p>

                <div class="mb-4">
                    <label class="mb-1 block text-sm font-semibold">رقم الهاتف</label>
                    <input
                        v-model="phoneQuery"
                        type="tel"
                        placeholder="01xxxxxxxxx"
                        class="w-full rounded-2xl border border-border px-4 py-2.5"
                        dir="ltr"
                    />
                    <p v-if="searching" class="mt-1 text-xs text-brand-muted">جاري البحث...</p>
                </div>

                <p v-if="formError" class="mb-4 text-sm text-destructive">{{ formError }}</p>

                <div
                    v-if="customer || isNewCustomer"
                    class="space-y-4 rounded-2xl bg-brand-cream/40 p-4"
                >
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-brand-green">
                            {{ customer ? 'بيانات العميل' : 'عميل جديد' }}
                        </h3>
                        <span
                            v-if="customer"
                            class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800"
                        >
                            موجود
                        </span>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold">الاسم</label>
                            <input v-model="customerForm.name" type="text" class="w-full rounded-xl border border-border px-3 py-2 text-sm" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">الهاتف</label>
                            <input v-model="customerForm.phone" type="tel" class="w-full rounded-xl border border-border px-3 py-2 text-sm" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">هاتف إضافي</label>
                            <input v-model="customerForm.secondary_phone" type="tel" class="w-full rounded-xl border border-border px-3 py-2 text-sm" dir="ltr" />
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold">المحافظة</label>
                            <select
                                v-model="customerForm.governorate_id"
                                class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                            >
                                <option value="">— اختر المحافظة —</option>
                                <option
                                    v-for="governorate in governorates"
                                    :key="governorate.id"
                                    :value="governorate.id"
                                >
                                    {{ governorate.name }}
                                </option>
                            </select>
                        </div>
                        <div v-if="availableAreas.length">
                            <label class="mb-1 block text-xs font-semibold">المنطقة</label>
                            <select
                                v-model="customerForm.area_id"
                                class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                            >
                                <option value="">— اختر المنطقة —</option>
                                <option v-for="area in availableAreas" :key="area.id" :value="area.id">
                                    {{ area.name }} ({{ area.delivery_fee }} ج.م)
                                </option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold">العنوان</label>
                            <textarea v-model="customerForm.address" rows="2" class="w-full rounded-xl border border-border px-3 py-2 text-sm" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1 block text-xs font-semibold">ملاحظات</label>
                            <textarea v-model="customerForm.notes" rows="2" class="w-full rounded-xl border border-border px-3 py-2 text-sm" />
                        </div>
                    </div>

                    <button
                        type="button"
                        class="rounded-2xl bg-brand-green px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                        :disabled="savingCustomer"
                        @click="saveCustomer"
                    >
                        {{ savingCustomer ? 'جاري الحفظ...' : 'حفظ العميل' }}
                    </button>
                </div>
            </section>

            <section class="admin-surface rounded-[18px] bg-white p-5 shadow-sm ring-1 ring-border/50 sm:rounded-3xl sm:p-6">
                <h2 class="mb-1 text-lg font-bold text-brand-green">تفاصيل الطلب</h2>
                <p class="mb-4 text-sm text-brand-muted">اختر المنتجات والكميات</p>

                <div class="mb-4 grid gap-3 sm:grid-cols-[1fr_100px_auto]">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">المنتج</label>
                        <select
                            v-model="selectedProductId"
                            class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                        >
                            <option :value="null">اختر منتجاً</option>
                            <option v-for="product in products" :key="product.id" :value="product.id">
                                {{ product.name }} — {{ formatMoney(Number(product.price)) }} / {{ unitLabels[product.unit_type] }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">الكمية</label>
                        <input
                            v-model.number="quantity"
                            type="number"
                            min="0.01"
                            step="0.01"
                            class="w-full rounded-xl border border-border px-3 py-2 text-sm"
                        />
                    </div>
                    <div class="flex items-end">
                        <button
                            type="button"
                            class="rounded-2xl bg-brand-orange px-4 py-2 text-sm font-semibold text-white"
                            @click="addToCart"
                        >
                            إضافة
                        </button>
                    </div>
                </div>

                <div v-if="cart.length" class="mb-4">
                    <div class="space-y-2 md:hidden">
                        <AdminRecordCard
                            v-for="(item, index) in cart"
                            :key="`${item.product_id}-${index}`"
                            :title="item.product_name"
                        >
                            <AdminCardRow label="الكمية">
                                {{ item.quantity_or_weight }} {{ unitLabels[item.unit_type] }}
                            </AdminCardRow>
                            <AdminCardRow label="الإجمالي">{{ formatMoney(item.total_price) }} ج.م</AdminCardRow>
                            <template #actions>
                                <button type="button" class="text-sm font-semibold text-destructive" @click="removeFromCart(index)">
                                    حذف
                                </button>
                            </template>
                        </AdminRecordCard>
                    </div>
                    <div class="hidden overflow-hidden rounded-2xl border border-border/50 md:block">
                        <table class="w-full text-sm">
                            <thead class="bg-brand-cream/60">
                                <tr>
                                    <th class="px-3 py-2 text-right font-semibold">المنتج</th>
                                    <th class="px-3 py-2 text-right font-semibold">الكمية</th>
                                    <th class="px-3 py-2 text-right font-semibold">الإجمالي</th>
                                    <th class="px-3 py-2"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, index) in cart" :key="`${item.product_id}-${index}`" class="border-t">
                                    <td class="px-3 py-2">{{ item.product_name }}</td>
                                    <td class="px-3 py-2">{{ item.quantity_or_weight }} {{ unitLabels[item.unit_type] }}</td>
                                    <td class="px-3 py-2">{{ formatMoney(item.total_price) }} ج.م</td>
                                    <td class="px-3 py-2 text-left">
                                        <button type="button" class="text-xs font-semibold text-destructive" @click="removeFromCart(index)">
                                            حذف
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <p v-else class="mb-4 rounded-2xl border border-dashed border-border p-6 text-center text-sm text-brand-muted">
                    السلة فارغة — أضف منتجات للطلب
                </p>

                <div class="mb-4 grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold">رسوم التوصيل</label>
                        <input v-model.number="deliveryFee" type="number" min="0" step="0.01" class="w-full rounded-xl border border-border px-3 py-2 text-sm" />
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold">الفرع</label>
                        <select v-model="selectedBranchId" class="w-full rounded-xl border border-border px-3 py-2 text-sm">
                            <option :value="null">تعيين لاحقاً</option>
                            <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                                {{ branch.name }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mb-4">
                    <label class="mb-1 block text-xs font-semibold">ملاحظات الطلب</label>
                    <textarea v-model="orderNotes" rows="2" class="w-full rounded-xl border border-border px-3 py-2 text-sm" />
                </div>

                <div class="mb-4 rounded-2xl bg-brand-cream/50 p-4 text-sm">
                    <div class="flex justify-between">
                        <span>المجموع الفرعي</span>
                        <span>{{ formatMoney(subtotal) }} ج.م</span>
                    </div>
                    <div class="mt-1 flex justify-between">
                        <span>التوصيل</span>
                        <span>{{ formatMoney(deliveryFee) }} ج.م</span>
                    </div>
                    <div class="mt-2 flex justify-between border-t border-border pt-2 text-base font-bold text-brand-green">
                        <span>الإجمالي</span>
                        <span>{{ formatMoney(totalAmount) }} ج.م</span>
                    </div>
                </div>

                <p v-if="orderForm.errors.items" class="mb-2 text-sm text-destructive">{{ orderForm.errors.items }}</p>

                <button
                    type="button"
                    class="w-full rounded-2xl bg-brand-orange py-3 font-bold text-white disabled:opacity-50"
                    :disabled="orderForm.processing"
                    @click="submitOrder"
                >
                    {{ orderForm.processing ? 'جاري الإنشاء...' : 'إنشاء الطلب' }}
                </button>
            </section>
        </div>
    </div>
</template>
