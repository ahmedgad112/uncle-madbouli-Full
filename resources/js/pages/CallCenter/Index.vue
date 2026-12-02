<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import {
    Headphones,
    PhoneCall,
    Search,
    UserCheck,
    UserPlus,
    Plus,
    Trash2,
    Store,
    Sparkles,
    AlertCircle,
    CakeSlice,
    ShoppingBag,
    Truck,
} from '@lucide/vue';

type Product = {
    id: number;
    name: string;
    price: string;
    unit_type: 'kg' | 'piece' | 'box';
    image?: string | null;
    category?: { id: number; name: string } | null;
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

type FulfillmentType = 'delivery' | 'pickup';

const props = defineProps<{
    products: Product[];
    branches: Branch[];
    default_delivery_fee: number;
    governorates: Governorate[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'مركز الاتصال', href: '/call-center' }],
    },
});

const phoneQuery = ref('');
const searching = ref(false);
const savingCustomer = ref(false);
const searchError = ref<string | null>(null);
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
const fulfillmentType = ref<FulfillmentType>('delivery');
const deliveryFee = ref<number>(props.default_delivery_fee);
const orderNotes = ref('');
const selectedBranchId = ref<number | null>(null);

const isPickup = computed(() => fulfillmentType.value === 'pickup');
const effectiveDeliveryFee = computed(() => (isPickup.value ? 0 : deliveryFee.value));

const productSearchQuery = ref('');
const selectedCategoryId = ref<number | 'all'>('all');
const productQuantities = ref<Record<number, number>>({});

watch(
    () => props.products,
    (products) => {
        for (const p of products) {
            if (!(p.id in productQuantities.value)) {
                productQuantities.value[p.id] = 1;
            }
        }
    },
    { immediate: true, deep: true },
);

const productCategories = computed(() => {
    const map = new Map<number, string>();
    for (const p of props.products) {
        if (p.category) {
            map.set(p.category.id, p.category.name);
        }
    }
    return [...map.entries()].map(([id, name]) => ({ id, name }));
});

const filteredProducts = computed(() => {
    return props.products.filter((p) => {
        const matchesCategory =
            selectedCategoryId.value === 'all' ||
            p.category?.id === selectedCategoryId.value;
        const matchesQuery =
            productSearchQuery.value.trim() === '' ||
            p.name.toLowerCase().includes(productSearchQuery.value.trim().toLowerCase());

        return matchesCategory && matchesQuery;
    });
});

function selectProductCard(product: Product): void {
    selectedProductId.value = product.id;
}

function addCardToCart(product: Product): void {
    const qty = Number(productQuantities.value[product.id] ?? 1);

    if (qty <= 0) {
        return;
    }

    const unitPrice = Number(product.price);
    const existingIndex = cart.value.findIndex(
        (item) => item.product_id === product.id,
    );

    if (existingIndex >= 0) {
        const existing = cart.value[existingIndex];
        existing.quantity_or_weight += qty;
        existing.total_price = existing.quantity_or_weight * existing.unit_price;
    } else {
        cart.value.push({
            product_id: product.id,
            product_name: product.name,
            unit_type: product.unit_type,
            unit_price: unitPrice,
            quantity_or_weight: qty,
            total_price: unitPrice * qty,
        });
    }

    productQuantities.value[product.id] = 1;
}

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

const totalAmount = computed(() => subtotal.value + effectiveDeliveryFee.value);

const selectedBranch = computed(() =>
    props.branches.find((branch) => branch.id === selectedBranchId.value) ?? null,
);

const orderForm = useForm({
    customer_id: 0,
    fulfillment_type: 'delivery' as FulfillmentType,
    branch_id: null as number | null,
    delivery_fee: 0,
    order_notes: '',
    items: [] as Array<{ product_id: number; quantity_or_weight: number }>,
});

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

function setFulfillmentType(type: FulfillmentType): void {
    fulfillmentType.value = type;

    if (type === 'pickup') {
        deliveryFee.value = 0;
    } else if (deliveryFee.value === 0) {
        deliveryFee.value = feeForLocation(customerForm.value.governorate_id, customerForm.value.area_id);
    }
}

watch(phoneQuery, (value) => {
    if (searchTimeout) {
        clearTimeout(searchTimeout);
    }

    const trimmed = value.trim();

    if (trimmed.length < 3) {
        customer.value = null;
        isNewCustomer.value = false;
        searchError.value = null;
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

    if (fulfillmentType.value === 'delivery') {
        deliveryFee.value = feeForLocation(data.governorate_id, data.area_id);
    }
}

watch(
    () => [customerForm.value.governorate_id, customerForm.value.area_id] as const,
    () => {
        if (!availableAreas.value.some((area) => area.id === Number(customerForm.value.area_id))) {
            customerForm.value.area_id = '';
        }

        if (fulfillmentType.value === 'delivery') {
            deliveryFee.value = feeForLocation(customerForm.value.governorate_id, customerForm.value.area_id);
        }
    },
);

async function searchCustomer(phone: string): Promise<void> {
    searching.value = true;
    searchError.value = null;

    try {
        const response = await fetch(
            `/call-center/customers/search?phone=${encodeURIComponent(phone)}`,
            {
                headers: { Accept: 'application/json' },
            },
        );

        if (!response.ok) {
            throw new Error('فشل البحث عن العميل');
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
        searchError.value = 'تعذّر البحث عن بيانات العميل، يرجى المحاولة لاحقاً.';
    } finally {
        searching.value = false;
    }
}

async function saveCustomer(): Promise<void> {
    savingCustomer.value = true;
    searchError.value = null;

    try {
        const response = await fetch('/call-center/customers', {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN':
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') ?? '',
            },
            body: JSON.stringify(customerForm.value),
        });

        if (!response.ok) {
            const data = (await response.json()) as { message?: string };
            throw new Error(data.message ?? 'فشل حفظ بيانات العميل');
        }

        const data = (await response.json()) as { customer: Customer };
        applyCustomer(data.customer);
        phoneQuery.value = data.customer.phone;
    } catch (error) {
        searchError.value =
            error instanceof Error ? error.message : 'تعذّر حفظ العميل.';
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
        existing.total_price =
            existing.quantity_or_weight * existing.unit_price;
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

    quantity.value = 1;
    selectedProductId.value = null;
}

function removeFromCart(index: number): void {
    cart.value.splice(index, 1);
}

function formatMoney(amount: number): string {
    return Number(amount).toLocaleString('ar-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function submitOrder(): void {
    if (!customer.value) {
        searchError.value = 'يرجى حفظ بروفايل العميل أولاً قبل إنشاء الطلب.';
        return;
    }

    if (cart.value.length === 0) {
        searchError.value = 'أضف صنفاً واحداً على الأقل لإنشاء الطلب.';
        return;
    }

    if (isPickup.value && !selectedBranchId.value) {
        searchError.value = 'اختر الفرع عند الاستلام من الفرع.';
        return;
    }

    orderForm.customer_id = customer.value.id;
    orderForm.fulfillment_type = fulfillmentType.value;
    orderForm.branch_id = selectedBranchId.value;
    orderForm.delivery_fee = effectiveDeliveryFee.value;
    orderForm.order_notes = orderNotes.value;
    orderForm.items = cart.value.map((item) => ({
        product_id: item.product_id,
        quantity_or_weight: item.quantity_or_weight,
    }));

    orderForm.post('/call-center/orders', {
        preserveScroll: true,
        onSuccess: () => {
            cart.value = [];
            fulfillmentType.value = 'delivery';
            deliveryFee.value = props.default_delivery_fee;
            orderNotes.value = '';
            selectedBranchId.value = null;
            phoneQuery.value = '';
            customer.value = null;
            isNewCustomer.value = false;
            resetCustomerForm('');
        },
    });
}
</script>

<template>
    <Head title="مركز الاتصال — استقبال وتأكيد طلبات الهاتف" />

    <div class="flex min-w-0 flex-1 flex-col gap-4 overflow-x-hidden pb-6 sm:gap-6">
        <!-- Header Banner -->
        <div class="flex flex-col gap-3 rounded-3xl border border-brand-orange/30 bg-gradient-to-r from-[#173319] via-brand-green to-[#173319] p-4 text-white shadow-xl sm:flex-row sm:items-center sm:justify-between sm:gap-4 sm:p-6">
            <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                <div class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-amber-400 to-brand-orange text-white shadow-lg shadow-brand-orange/30 ring-2 ring-white/20 sm:size-14">
                    <Headphones class="size-5 animate-pulse sm:size-7" />
                </div>
                <div class="min-w-0">
                    <h1 class="text-lg font-black tracking-tight text-white sm:text-2xl lg:text-3xl">مركز الاتصال وخدمة العملاء</h1>
                    <p class="mt-1 text-[11px] font-medium text-amber-200/80 sm:text-sm">
                        البحث السريع عن بيانات العملاء، إعداد السلة، وتوجيه الطلب للفرع المختص
                    </p>
                </div>
            </div>

            <div class="flex w-full shrink-0 items-center justify-center gap-2 rounded-2xl border border-white/10 bg-white/10 px-3 py-2 text-[11px] font-bold text-amber-300 backdrop-blur-md sm:w-auto sm:gap-3 sm:px-4 sm:text-xs">
                <span class="inline-flex size-2 shrink-0 animate-ping rounded-full bg-brand-orange"></span>
                <span>جاهز لاستقبال مكالمات العملاء</span>
            </div>
        </div>

        <!-- Main Workspace Grid -->
        <div class="grid min-w-0 gap-4 xl:grid-cols-12 xl:gap-6">
            <!-- Left Side: Customer Lookup & CRM Profile (5 Cols) -->
            <section class="min-w-0 space-y-4 xl:col-span-5 sm:space-y-6">
                <!-- Search Box Card -->
                <div class="rounded-3xl border border-border/60 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex items-center gap-3 border-b border-border/40 pb-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20 sm:size-10">
                            <PhoneCall class="size-4 sm:size-5" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-extrabold text-brand-green sm:text-base">البحث برقم الهاتف</h2>
                            <p class="text-[11px] font-semibold text-brand-muted sm:text-xs">أدخل رقم هاتف المتصل لاستدعاء أو إنشاء الملف</p>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="relative">
                            <Input
                                id="phone-search"
                                v-model="phoneQuery"
                                type="tel"
                                placeholder="01xxxxxxxxx"
                                autocomplete="off"
                                dir="ltr"
                                class="h-12 rounded-2xl border-border/80 bg-brand-cream/30 pr-4 pl-10 text-left font-mono text-sm font-black tracking-wide text-brand-green transition focus:border-brand-orange focus:bg-white focus:ring-2 focus:ring-brand-orange/20 sm:text-base sm:tracking-widest"
                            />
                            <div class="absolute top-1/2 left-3 flex -translate-y-1/2 items-center gap-2">
                                <Spinner v-if="searching" class="size-4 text-brand-orange" />
                                <Search v-else class="size-4 text-brand-muted" />
                            </div>
                        </div>
                        <p v-if="searchError" class="mt-1 flex items-start gap-1 text-xs font-bold text-destructive">
                            <AlertCircle class="mt-0.5 size-3.5 shrink-0" />
                            <span class="min-w-0">{{ searchError }}</span>
                        </p>
                    </div>

                    <!-- Customer Form Drawer / Profile -->
                    <div
                        v-if="customer || isNewCustomer"
                        class="mt-5 space-y-4 rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/30 to-white p-3 shadow-xs transition-all sm:p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border/40 pb-3">
                            <div class="flex min-w-0 items-center gap-2">
                                <UserCheck v-if="customer" class="size-5 shrink-0 text-emerald-600" />
                                <UserPlus v-else class="size-5 shrink-0 text-brand-orange" />
                                <h3 class="min-w-0 text-sm font-extrabold text-brand-green sm:text-base">
                                    {{ customer ? 'بيانات العميل المسجل' : 'عميل جديد (سجل جديد)' }}
                                </h3>
                            </div>
                            <span
                                class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-extrabold sm:px-3 sm:text-xs"
                                :class="customer ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300' : 'bg-brand-orange/15 text-brand-orange ring-1 ring-brand-orange/30'"
                            >
                                {{ customer ? 'عميل سابـق' : 'عميل جـديد' }}
                            </span>
                        </div>

                        <form class="space-y-4" @submit.prevent="saveCustomer">
                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="sm:col-span-2">
                                    <Label for="customer-name" class="text-xs font-bold uppercase text-brand-muted">اسم العميل <span class="text-brand-orange">*</span></Label>
                                    <Input
                                        id="customer-name"
                                        v-model="customerForm.name"
                                        placeholder="اسم العميل..."
                                        required
                                        class="mt-1 rounded-xl border-border bg-white text-sm font-bold text-brand-green focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20"
                                    />
                                </div>
                                <div>
                                    <Label for="customer-phone" class="text-xs font-bold uppercase text-brand-muted">الهاتف الرئيسي <span class="text-brand-orange">*</span></Label>
                                    <Input
                                        id="customer-phone"
                                        v-model="customerForm.phone"
                                        type="tel"
                                        required
                                        dir="ltr"
                                        class="mt-1 rounded-xl border-border bg-white font-mono text-sm font-bold text-brand-green"
                                    />
                                </div>
                                <div>
                                    <Label for="customer-secondary-phone" class="text-xs font-bold uppercase text-brand-muted">هاتف إضافي</Label>
                                    <Input
                                        id="customer-secondary-phone"
                                        v-model="customerForm.secondary_phone"
                                        type="tel"
                                        dir="ltr"
                                        placeholder="اختياري"
                                        class="mt-1 rounded-xl border-border bg-white font-mono text-sm font-bold text-brand-green"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <Label for="customer-email" class="text-xs font-bold uppercase text-brand-muted">البريد الإلكتروني</Label>
                                    <Input
                                        id="customer-email"
                                        v-model="customerForm.email"
                                        type="email"
                                        dir="ltr"
                                        placeholder="name@example.com"
                                        class="mt-1 rounded-xl border-border bg-white text-sm font-medium text-brand-green"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <Label for="customer-governorate" class="text-xs font-bold uppercase text-brand-muted">المحافظة</Label>
                                    <select
                                        id="customer-governorate"
                                        v-model="customerForm.governorate_id"
                                        class="mt-1 flex h-9 w-full rounded-xl border border-border bg-white px-3 text-sm font-bold text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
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
                                <div v-if="availableAreas.length" class="sm:col-span-2">
                                    <Label for="customer-area" class="text-xs font-bold uppercase text-brand-muted">المنطقة</Label>
                                    <select
                                        id="customer-area"
                                        v-model="customerForm.area_id"
                                        class="mt-1 flex h-9 w-full rounded-xl border border-border bg-white px-3 text-sm font-bold text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                    >
                                        <option value="">— اختر المنطقة —</option>
                                        <option v-for="area in availableAreas" :key="area.id" :value="area.id">
                                            {{ area.name }} ({{ area.delivery_fee }} ج.م)
                                        </option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <Label for="customer-address" class="text-xs font-bold uppercase text-brand-muted">عنوان التسليم التفصيلي <span class="text-brand-orange">*</span></Label>
                                    <textarea
                                        id="customer-address"
                                        v-model="customerForm.address"
                                        rows="2"
                                        required
                                        placeholder="المنطقة، الشارع، العمارة، رقم الشقة..."
                                        class="mt-1 flex w-full rounded-xl border border-border bg-white p-2.5 text-sm font-medium text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                    />
                                </div>
                                <div class="sm:col-span-2">
                                    <Label for="customer-notes" class="text-xs font-bold uppercase text-brand-muted">ملاحظات خدمة العملاء (CRM)</Label>
                                    <textarea
                                        id="customer-notes"
                                        v-model="customerForm.notes"
                                        rows="2"
                                        placeholder="تفضيلات العميل أو علامات مميزة..."
                                        class="mt-1 flex w-full rounded-xl border border-border bg-white p-2.5 text-sm font-medium text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                    />
                                </div>
                            </div>

                            <Button
                                type="submit"
                                :disabled="savingCustomer"
                                class="w-full rounded-2xl bg-brand-orange py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90 active:scale-95 disabled:opacity-50"
                            >
                                <Spinner v-if="savingCustomer" class="size-4 ml-2" />
                                <span>{{ savingCustomer ? 'جاري حفظ بيانات العميل...' : 'حفظ بيانات البروفايل 💾' }}</span>
                            </Button>
                        </form>
                    </div>
                </div>
            </section>

            <!-- Right Side: Order Builder & Cart Items (7 Cols) -->
            <section class="min-w-0 space-y-4 xl:col-span-7 sm:space-y-6">
                <!-- Add Items to Cart via Interactive Product Cards Grid -->
                <div class="rounded-3xl border border-border/60 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-col gap-3 border-b border-border/40 pb-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green ring-1 ring-brand-green/20 sm:size-10">
                                <CakeSlice class="size-4 sm:size-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold text-brand-green sm:text-base">قائمة الفطير والأصناف المتاحة</h2>
                                <p class="text-[11px] font-semibold text-brand-muted sm:text-xs">اضغط على كارت المنتج أو استخدم زر الإضافة السريع لضمّ الصنف للسلة</p>
                            </div>
                        </div>

                        <!-- Quick Search Filter Input -->
                        <div class="relative w-full sm:w-64">
                            <Input
                                v-model="productSearchQuery"
                                type="search"
                                placeholder="ابحث باسم المنتج..."
                                class="h-9 rounded-xl border-border bg-brand-cream/30 pr-9 text-xs font-bold text-brand-green focus:border-brand-orange focus:bg-white"
                            />
                            <Search class="absolute top-1/2 right-3 -translate-y-1/2 size-3.5 text-brand-muted" />
                        </div>
                    </div>

                    <!-- Category Pills Filter -->
                    <div v-if="productCategories.length > 0" class="mb-4 flex items-center gap-2 overflow-x-auto no-scrollbar pb-1">
                        <button
                            type="button"
                            class="inline-flex shrink-0 items-center rounded-xl px-3 py-1.5 text-xs font-bold transition"
                            :class="selectedCategoryId === 'all'
                                ? 'bg-brand-orange text-white shadow-2xs'
                                : 'bg-brand-cream/60 text-brand-green hover:bg-brand-cream'"
                            @click="selectedCategoryId = 'all'"
                        >
                            جميع الأصناف ({{ products.length }})
                        </button>
                        <button
                            v-for="cat in productCategories"
                            :key="cat.id"
                            type="button"
                            class="inline-flex shrink-0 items-center rounded-xl px-3 py-1.5 text-xs font-bold transition"
                            :class="selectedCategoryId === cat.id
                                ? 'bg-brand-orange text-white shadow-2xs'
                                : 'bg-brand-cream/60 text-brand-green hover:bg-brand-cream'"
                            @click="selectedCategoryId = cat.id"
                        >
                            {{ cat.name }}
                        </button>
                    </div>

                    <!-- Product Cards Grid -->
                    <div v-if="filteredProducts.length > 0" class="grid max-h-[460px] grid-cols-1 gap-3 overflow-y-auto p-0.5 min-[420px]:grid-cols-2 sm:grid-cols-3 sm:gap-3.5">
                        <article
                            v-for="product in filteredProducts"
                            :key="product.id"
                            class="group relative flex cursor-pointer flex-col justify-between rounded-2xl border bg-white p-2.5 shadow-2xs transition duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-3"
                            :class="selectedProductId === product.id
                                ? 'border-brand-orange ring-2 ring-brand-orange/40 bg-amber-50/40'
                                : 'border-border/60 hover:border-brand-orange/40'"
                            @click="selectProductCard(product)"
                        >
                            <div>
                                <!-- Product Image or Icon Box -->
                                <div class="relative mb-2 aspect-video w-full overflow-hidden rounded-xl bg-brand-cream/60 flex items-center justify-center border border-border/40">
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        :alt="product.name"
                                        class="size-full object-cover group-hover:scale-105 transition duration-300"
                                    />
                                    <CakeSlice v-else class="size-8 text-brand-orange/40" />

                                    <span v-if="product.category" class="absolute top-1.5 right-1.5 rounded-lg bg-black/60 backdrop-blur-xs px-2 py-0.5 text-[9px] font-extrabold text-amber-300">
                                        {{ product.category.name }}
                                    </span>
                                </div>

                                <h3 class="font-extrabold text-brand-green text-xs sm:text-sm line-clamp-1 group-hover:text-brand-orange transition">
                                    {{ product.name }}
                                </h3>

                                <div class="mt-1 flex items-baseline justify-between">
                                    <span class="text-xs font-black text-brand-orange">
                                        {{ product.price }} <span class="text-[10px] text-brand-muted">ج.م</span>
                                    </span>
                                    <span class="text-[10px] font-bold text-brand-muted">
                                        / {{ unitLabels[product.unit_type] }}
                                    </span>
                                </div>
                            </div>

                            <div class="mt-3 flex min-w-0 items-center gap-1.5 border-t border-border/40 pt-2" @click.stop>
                                <Input
                                    v-model.number="productQuantities[product.id]"
                                    type="number"
                                    min="0.01"
                                    step="any"
                                    class="h-8 w-12 shrink-0 rounded-lg border-border px-1 text-center text-xs font-bold text-brand-green sm:w-14"
                                />
                                <Button
                                    type="button"
                                    size="sm"
                                    class="h-8 min-w-0 flex-1 rounded-lg bg-brand-orange px-1 text-[11px] font-bold text-white shadow-2xs hover:bg-brand-orange/90 active:scale-95"
                                    @click="addCardToCart(product)"
                                >
                                    <Plus class="ml-0.5 size-3.5 shrink-0" />
                                    <span class="truncate">إضافة</span>
                                </Button>
                            </div>
                        </article>
                    </div>

                    <div v-else class="rounded-2xl border border-dashed border-border/60 bg-brand-cream/20 p-8 text-center text-xs font-semibold text-brand-muted">
                        لا توجد أصناف مطابقة لنتائج البحث
                    </div>
                </div>

                <!-- Current Cart Items Table -->
                <div class="rounded-3xl border border-border/60 bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-col gap-2 border-b border-border/40 pb-3 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-center gap-3">
                            <div class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20 sm:size-10">
                                <ShoppingBag class="size-4 sm:size-5" />
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-sm font-extrabold text-brand-green sm:text-base">محتويات السلة والطلب</h2>
                                <p class="text-[11px] font-semibold text-brand-muted sm:text-xs">الأصناف المضافة للطلب الحالي ({{ cart.length }} صنف)</p>
                            </div>
                        </div>

                        <span v-if="cart.length > 0" class="w-fit rounded-full border border-brand-orange/20 bg-brand-orange/10 px-3 py-1 text-xs font-black text-brand-orange">
                            المجموع: {{ formatMoney(subtotal) }} ج.م
                        </span>
                    </div>

                    <div v-if="cart.length === 0" class="rounded-2xl border border-dashed border-border/60 bg-brand-cream/30 p-6 text-center text-sm font-semibold text-brand-muted sm:p-10">
                        السلة فارغة — أضف أصنافاً من الأعلى لبدء الطلب
                    </div>

                    <template v-else>
                        <!-- Mobile cart view -->
                        <div class="space-y-3 sm:hidden">
                            <AdminRecordCard
                                v-for="(item, index) in cart"
                                :key="`${item.product_id}-${index}`"
                                :title="item.product_name"
                            >
                                <AdminCardRow label="الكمية والوحدة">
                                    {{ item.quantity_or_weight }} {{ unitLabels[item.unit_type] }}
                                </AdminCardRow>
                                <AdminCardRow label="سعر الوحدة">{{ item.unit_price }} ج.م</AdminCardRow>
                                <AdminCardRow label="إجمالي الصنف">
                                    <span class="font-black text-brand-orange">{{ formatMoney(item.total_price) }} ج.م</span>
                                </AdminCardRow>
                                <template #actions>
                                    <button type="button" class="text-xs font-bold text-destructive" @click="removeFromCart(index)">
                                        إزالة من الطلب
                                    </button>
                                </template>
                            </AdminRecordCard>
                        </div>

                        <!-- Desktop cart table -->
                        <div class="hidden overflow-hidden rounded-2xl border border-border/50 sm:block">
                            <table class="w-full text-sm">
                                <thead class="border-b border-border/60 bg-brand-cream/60">
                                    <tr class="text-xs font-extrabold text-brand-green">
                                        <th class="px-4 py-3 text-right">الصنف</th>
                                        <th class="px-4 py-3 text-right">الكمية/الوزن</th>
                                        <th class="px-4 py-3 text-right">سعر الوحدة</th>
                                        <th class="px-4 py-3 text-right">الإجمالي</th>
                                        <th class="px-4 py-3 text-right">حذف</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-border/40">
                                    <tr v-for="(item, index) in cart" :key="`${item.product_id}-${index}`" class="transition hover:bg-brand-cream/20">
                                        <td class="px-4 py-3 font-bold text-brand-green">{{ item.product_name }}</td>
                                        <td class="px-4 py-3 font-semibold text-brand-muted">
                                            {{ item.quantity_or_weight }} {{ unitLabels[item.unit_type] }}
                                        </td>
                                        <td class="px-4 py-3 font-semibold text-brand-muted">{{ item.unit_price }} ج.م</td>
                                        <td class="px-4 py-3 font-black text-brand-orange">{{ formatMoney(item.total_price) }} ج.م</td>
                                        <td class="px-4 py-3">
                                            <button
                                                type="button"
                                                class="inline-flex size-8 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                                                title="حذف من السلة"
                                                @click="removeFromCart(index)"
                                            >
                                                <Trash2 class="size-4" />
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </div>

                <!-- Final Dispatch & Branch Assignment Card -->
                <div class="rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/20 to-white p-4 shadow-md sm:p-6">
                    <div class="mb-4 flex items-center gap-3 border-b border-border/40 pb-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green ring-1 ring-brand-green/20 sm:size-10">
                            <Store class="size-4 sm:size-5" />
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-sm font-extrabold text-brand-green sm:text-base">توجيه وحساب الطلب النهائي</h2>
                            <p class="text-[11px] font-semibold text-brand-muted sm:text-xs">تحديد طريقة الاستلام، الفرع، ومصاريف الشحن</p>
                        </div>
                    </div>

                    <div class="mb-4 grid grid-cols-2 gap-2 sm:gap-3">
                        <button
                            type="button"
                            class="rounded-2xl border-2 px-2 py-3 text-center transition sm:px-4 sm:py-4"
                            :class="
                                fulfillmentType === 'delivery'
                                    ? 'border-brand-orange bg-brand-orange/10 text-brand-green'
                                    : 'border-border bg-white text-brand-muted hover:border-brand-orange/50'
                            "
                            @click="setFulfillmentType('delivery')"
                        >
                            <Truck class="mx-auto mb-2 size-5 sm:size-6" :class="fulfillmentType === 'delivery' ? 'text-brand-orange' : ''" />
                            <span class="block text-xs font-extrabold sm:text-sm">توصيل</span>
                        </button>
                        <button
                            type="button"
                            class="rounded-2xl border-2 px-2 py-3 text-center transition sm:px-4 sm:py-4"
                            :class="
                                fulfillmentType === 'pickup'
                                    ? 'border-brand-orange bg-brand-orange/10 text-brand-green'
                                    : 'border-border bg-white text-brand-muted hover:border-brand-orange/50'
                            "
                            @click="setFulfillmentType('pickup')"
                        >
                            <Store class="mx-auto mb-2 size-5 sm:size-6" :class="fulfillmentType === 'pickup' ? 'text-brand-orange' : ''" />
                            <span class="block text-xs font-extrabold sm:text-sm">استلام من الفرع</span>
                        </button>
                    </div>
                    <InputError :message="orderForm.errors.fulfillment_type" />

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <Label for="branch-select" class="text-xs font-bold text-brand-muted">
                                {{ isPickup ? 'فرع الاستلام' : 'الفرع المستلم للطلب' }}
                                <span v-if="isPickup" class="text-brand-orange">*</span>
                            </Label>
                            <select
                                id="branch-select"
                                v-model="selectedBranchId"
                                class="mt-1.5 w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            >
                                <option :value="null">
                                    {{ isPickup ? 'اختر فرعاً...' : 'تعيين الفرع لاحقاً...' }}
                                </option>
                                <option v-for="b in branches" :key="b.id" :value="b.id">
                                    {{ b.name }}
                                </option>
                            </select>
                            <InputError :message="orderForm.errors.branch_id" />
                            <p
                                v-if="isPickup && selectedBranch?.address"
                                class="mt-2 text-xs font-semibold text-brand-muted"
                            >
                                {{ selectedBranch.address }}
                            </p>
                        </div>

                        <div v-if="!isPickup">
                            <Label for="delivery-fee" class="text-xs font-bold text-brand-muted">رسوم التوصيل (ج.م)</Label>
                            <Input
                                id="delivery-fee"
                                v-model.number="deliveryFee"
                                type="number"
                                min="0"
                                step="0.01"
                                class="mt-1.5 h-11 rounded-2xl border-border bg-white font-black text-brand-green"
                            />
                        </div>
                        <div
                            v-else
                            class="flex items-end"
                        >
                            <div class="w-full rounded-2xl border border-border bg-brand-cream/40 px-3 py-3 text-xs font-bold text-brand-muted sm:px-4 sm:text-sm">
                                رسوم التوصيل: مجاناً (استلام من الفرع)
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <Label for="order-notes" class="text-xs font-bold text-brand-muted">ملاحظات وتوصيات الطلب</Label>
                            <textarea
                                id="order-notes"
                                v-model="orderNotes"
                                rows="2"
                                :placeholder="isPickup ? 'ملاحظات الاستلام، الوقت المفضل...' : 'ملاحظات المطبخ، وقت التوصيل المفضل...'"
                                class="mt-1.5 flex w-full rounded-2xl border border-border bg-white p-3 text-sm font-medium text-brand-green focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                        </div>
                    </div>

                    <div class="mt-6 flex flex-col gap-4 border-t border-border/50 pt-4 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-col gap-1 text-xs font-bold text-brand-muted sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                                <span>المجموع الفرعي: {{ formatMoney(subtotal) }} ج.م</span>
                                <span v-if="!isPickup">+ التوصيل: {{ formatMoney(effectiveDeliveryFee) }} ج.م</span>
                                <span v-else>استلام من الفرع</span>
                            </div>
                            <p class="text-lg font-black text-brand-orange sm:text-xl">
                                الإجمالي النهائي: {{ formatMoney(totalAmount) }} ج.م
                            </p>
                        </div>

                        <Button
                            type="button"
                            :disabled="orderForm.processing || !customer || cart.length === 0"
                            class="w-full rounded-2xl bg-gradient-to-r from-brand-orange to-amber-600 px-6 py-3.5 text-sm font-extrabold text-white shadow-lg shadow-brand-orange/30 transition hover:scale-102 hover:shadow-brand-orange/50 active:scale-95 disabled:opacity-50 sm:w-auto sm:px-8"
                            @click="submitOrder"
                        >
                            <Spinner v-if="orderForm.processing" class="ml-2 size-4 text-white" />
                            <Sparkles v-else class="ml-2 size-4" />
                            <span>{{ isPickup ? 'تأكيد طلب الاستلام' : 'تأكيد وإرسال الطلب' }}</span>
                        </Button>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
