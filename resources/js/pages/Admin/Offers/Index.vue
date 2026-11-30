<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import Can from '@/components/admin/Can.vue';
import { buildOfferDescription } from '@/lib/offerDescription';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Percent, Sparkles, Plus, Minus, CheckCircle2, XCircle, Edit3, Trash2, Gift, PackageCheck, ImagePlus } from '@lucide/vue';
import { computed, nextTick, onBeforeUnmount, ref, watch } from 'vue';

type UnitType = 'kg' | 'piece' | 'box';

type ProductOption = {
    id: number;
    name: string;
    price: string;
    unit_type: UnitType;
};

type OfferProduct = {
    id: number;
    name: string;
    price: string;
    unit_type: UnitType;
    quantity: number;
};

type Offer = {
    id: number;
    title: string;
    description: string | null;
    price: string;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    is_currently_active: boolean;
    products_count: number;
    original_total: number;
    image: string | null;
    products: OfferProduct[];
};

type SelectedProduct = {
    product_id: number;
    quantity: number;
};

const props = defineProps<{
    offers: Offer[];
    products: ProductOption[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'العروض الترويجية', href: '/admin/offers' },
        ],
    },
});

const unitLabels: Record<UnitType, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

const showForm = ref(false);
const editingOffer = ref<Offer | null>(null);
const productSearch = ref('');
const quantityDrafts = ref<Record<number, string>>({});
const lastGeneratedDescription = ref('');
const skipDescriptionSync = ref(false);

const form = useForm({
    title: '',
    description: '',
    price: '' as string | number,
    is_active: true,
    starts_at: '',
    ends_at: '',
    products: [] as SelectedProduct[],
    image: null as File | null,
    remove_image: false,
});

const imagePreview = ref<string | null>(null);
const imageInput = ref<HTMLInputElement | null>(null);
let imageObjectUrl: string | null = null;

const availableProducts = computed(() => {
    const selectedIds = new Set(form.products.map((item) => item.product_id));
    const query = productSearch.value.trim().toLowerCase();

    return props.products.filter((product) => {
        if (selectedIds.has(product.id)) {
            return false;
        }

        return query === '' || product.name.toLowerCase().includes(query);
    });
});

const selectedProductRows = computed(() =>
    form.products.flatMap((item) => {
        const product = props.products.find((entry) => entry.id === item.product_id);

        if (!product) {
            return [];
        }

        return [{ item, product }];
    }),
);

const selectedProductsTotal = computed(() =>
    form.products.reduce((sum, item) => {
        const product = props.products.find((entry) => entry.id === item.product_id);

        if (!product) {
            return sum;
        }

        return sum + Number(product.price) * Number(item.quantity);
    }, 0),
);

function defaultQuantity(): number {
    return 1;
}

function quantityStep(unitType: UnitType): number {
    return unitType === 'kg' ? 0.25 : 1;
}

function rememberQuantity(productId: number, quantity: number): void {
    const rounded = Math.round(quantity * 100) / 100;
    quantityDrafts.value[productId] = String(rounded);
}

function findSelected(productId: number): SelectedProduct | undefined {
    return form.products.find((item) => item.product_id === productId);
}

function isSelected(productId: number): boolean {
    return findSelected(productId) !== undefined;
}

function selectedDescriptionItems(): Array<{
    name: string;
    quantity: number;
    unit_type: UnitType;
}> {
    return form.products.flatMap((item) => {
        const product = props.products.find((entry) => entry.id === item.product_id);

        if (!product) {
            return [];
        }

        return [
            {
                name: product.name,
                quantity: Number(item.quantity),
                unit_type: product.unit_type,
            },
        ];
    });
}

function generatedDescription(): string {
    return buildOfferDescription(selectedDescriptionItems());
}

function syncDescriptionFromProducts(force = false): void {
    const generated = generatedDescription();
    const current = form.description.trim();
    const lastGenerated = lastGeneratedDescription.value.trim();

    if (force || current === '' || current === lastGenerated) {
        form.description = generated;
    }

    lastGeneratedDescription.value = generated;
}

function resetForm(offer: Offer | null = null): void {
    skipDescriptionSync.value = true;
    form.clearErrors();
    form.title = offer?.title ?? '';
    form.price = offer ? Number(offer.price) : '';
    form.is_active = offer?.is_active ?? true;
    form.starts_at = offer?.starts_at ? offer.starts_at.slice(0, 16) : '';
    form.ends_at = offer?.ends_at ? offer.ends_at.slice(0, 16) : '';
    form.products = offer
        ? offer.products.map((product) => ({
              product_id: product.id,
              quantity: Number(product.quantity),
          }))
        : [];
    quantityDrafts.value = Object.fromEntries(
        form.products.map((item) => [item.product_id, String(item.quantity)]),
    );
    form.image = null;
    form.remove_image = false;
    setImagePreview(offer?.image ?? null);
    productSearch.value = '';
    lastGeneratedDescription.value = generatedDescription();
    form.description = !offer || !(offer.description ?? '').trim() ? lastGeneratedDescription.value : offer.description ?? '';

    void nextTick(() => {
        skipDescriptionSync.value = false;
    });
}

function openCreate(): void {
    editingOffer.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(offer: Offer): void {
    editingOffer.value = offer;
    resetForm(offer);
    showForm.value = true;
}

function addProduct(product: ProductOption): void {
    if (isSelected(product.id)) {
        return;
    }

    const quantity = defaultQuantity();

    form.products.push({
        product_id: product.id,
        quantity,
    });
    rememberQuantity(product.id, quantity);
}

function removeProduct(productId: number): void {
    const index = form.products.findIndex((item) => item.product_id === productId);

    if (index === -1) {
        return;
    }

    form.products.splice(index, 1);
    delete quantityDrafts.value[productId];
}

function changeQuantity(productId: number, unitType: UnitType, direction: 1 | -1): void {
    const selected = findSelected(productId);

    if (!selected) {
        return;
    }

    const next = Math.round((Number(selected.quantity) + direction * quantityStep(unitType)) * 100) / 100;

    if (next < 0.01) {
        return;
    }

    selected.quantity = next;
    rememberQuantity(productId, next);
}

function onQuantityInput(productId: number, value: string): void {
    quantityDrafts.value[productId] = value;

    const selected = findSelected(productId);
    const parsed = Number(value);

    if (!selected || value.trim() === '' || !Number.isFinite(parsed) || parsed < 0.01) {
        return;
    }

    selected.quantity = Math.round(parsed * 100) / 100;
}

function commitQuantity(productId: number): void {
    const selected = findSelected(productId);

    if (!selected) {
        return;
    }

    const parsed = Number(quantityDrafts.value[productId] ?? '');

    if (!Number.isFinite(parsed) || parsed < 0.01) {
        rememberQuantity(productId, Number(selected.quantity) || defaultQuantity());

        return;
    }

    selected.quantity = Math.round(parsed * 100) / 100;
    rememberQuantity(productId, selected.quantity);
}

function productError(productId: number): string | undefined {
    const index = form.products.findIndex((item) => item.product_id === productId);

    if (index === -1) {
        return undefined;
    }

    return form.errors[`products.${index}.quantity`];
}

function setImagePreview(url: string | null): void {
    if (imageObjectUrl) {
        URL.revokeObjectURL(imageObjectUrl);
        imageObjectUrl = null;
    }

    imagePreview.value = url;
}

function onOfferImage(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0];

    if (!file) {
        return;
    }

    form.image = file;
    form.remove_image = false;
    imageObjectUrl = URL.createObjectURL(file);
    imagePreview.value = imageObjectUrl;
}

function clearOfferImage(): void {
    form.image = null;
    form.remove_image = true;
    setImagePreview(null);

    if (imageInput.value) {
        imageInput.value.value = '';
    }
}

onBeforeUnmount(() => {
    if (imageObjectUrl) {
        URL.revokeObjectURL(imageObjectUrl);
    }
});

function submit(): void {
    const payload = {
        title: form.title,
        description: form.description === '' ? null : form.description,
        price: Number(form.price),
        is_active: form.is_active,
        starts_at: form.starts_at === '' ? null : form.starts_at,
        ends_at: form.ends_at === '' ? null : form.ends_at,
        remove_image: form.remove_image ? 1 : 0,
        products: form.products.map((item) => ({
            product_id: item.product_id,
            quantity: Number(item.quantity),
        })),
        ...(form.image ? { image: form.image } : {}),
    };

    const options = {
        preserveScroll: true,
        forceFormData: form.image instanceof File,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingOffer.value) {
        form.transform(() => payload).put(`/admin/offers/${editingOffer.value.id}`, options);
    } else {
        form.transform(() => payload).post('/admin/offers', options);
    }
}

function deleteOffer(id: number): void {
    if (confirm('هل أنت متأكد من حذف هذا العرض؟')) {
        router.delete(`/admin/offers/${id}`);
    }
}

function formatPrice(value: string | number): string {
    return Number(value).toLocaleString('ar-EG');
}

function formatQuantity(quantity: number, unitType: UnitType): string {
    const formatted = unitType === 'kg' ? Number(quantity).toLocaleString('ar-EG') : String(Number(quantity));

    if (unitType === 'piece') {
        return formatted;
    }

    return `${formatted} ${unitLabels[unitType]}`;
}

watch(
    () => form.products.map((item) => `${item.product_id}:${item.quantity}`),
    () => {
        if (skipDescriptionSync.value) {
            return;
        }

        syncDescriptionFromProducts();
    },
);

function formatDate(value: string | null): string {
    return value ? new Date(value).toLocaleString('ar-EG') : '—';
}
</script>

<template>
    <Head title="إدارة العروض الترويجية" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="باقات وعروض الفطير"
            subtitle="تجميع عدة منتجات في باقة ترويجية واحدة بسعر مميز للعملاء"
            :icon="Gift"
            :badge="`${offers.length} عرض`"
        >
            <template #actions>
                <Can permission="offers.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إنشاء عرض جديد
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Form Card -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2 scale-98"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-2 scale-98"
        >
            <div
                v-if="showForm"
                class="rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/20 to-white p-6 shadow-md"
            >
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="flex items-center justify-between border-b border-border/40 pb-3">
                        <h2 class="text-lg font-black text-brand-green">
                            {{ editingOffer ? 'تعديل بيانات العرض' : 'إضافة عرض ترويجي جديد' }}
                        </h2>
                        <button
                            type="button"
                            class="rounded-full p-1 text-brand-muted hover:bg-brand-cream hover:text-brand-green"
                            @click="showForm = false"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">عنوان العرض البارز <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.title"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: باقة ضيافة العيد الكبرى"
                            />
                            <p v-if="form.errors.title" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.title }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <div class="mb-1.5 flex items-center justify-between gap-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-brand-muted">وصف مختصر</label>
                                <button
                                    type="button"
                                    class="text-[11px] font-bold text-brand-orange transition hover:text-brand-green disabled:cursor-not-allowed disabled:opacity-40"
                                    :disabled="form.products.length === 0"
                                    @click="syncDescriptionFromProducts(true)"
                                >
                                    توليد من الأصناف
                                </button>
                            </div>
                            <textarea
                                v-model="form.description"
                                rows="2"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="يُكتب تلقائياً عند اختيار الأصناف والأوزان..."
                            />
                            <p class="mt-1 text-[11px] font-semibold text-brand-muted">
                                يتم توليد الوصف تلقائياً من الأصناف والأوزان المختارة، ويمكنك تعديله يدوياً.
                            </p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">صورة العرض</label>
                            <div class="flex flex-wrap items-center gap-4">
                                <div class="flex size-24 items-center justify-center overflow-hidden rounded-2xl bg-brand-cream ring-1 ring-border">
                                    <img v-if="imagePreview" :src="imagePreview" alt="صورة العرض" class="size-full object-cover" />
                                    <ImagePlus v-else class="size-6 text-brand-muted" />
                                </div>
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        type="button"
                                        class="rounded-xl border border-brand-green/20 bg-white px-4 py-2 text-xs font-bold text-brand-green transition hover:bg-brand-cream"
                                        @click="imageInput?.click()"
                                    >
                                        اختيار صورة
                                    </button>
                                    <button
                                        v-if="imagePreview"
                                        type="button"
                                        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100"
                                        @click="clearOfferImage"
                                    >
                                        إزالة الصورة
                                    </button>
                                    <input
                                        ref="imageInput"
                                        type="file"
                                        accept="image/*"
                                        class="hidden"
                                        @change="onOfferImage"
                                    />
                                </div>
                            </div>
                            <p v-if="form.errors.image" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.image }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">سعر العرض النهائي (ج.م) <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.price"
                                type="number"
                                min="0.01"
                                step="0.01"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-black text-brand-orange transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.price" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.price }}</p>
                        </div>

                        <div class="flex items-end">
                            <div class="w-full rounded-2xl bg-brand-cream/80 px-4 py-2.5 text-xs font-semibold ring-1 ring-border/40">
                                <p class="text-brand-muted">مجموع أسعار المنتجات المحددة الأصلي:</p>
                                <p class="text-base font-black text-brand-green">
                                    {{ formatPrice(selectedProductsTotal) }} ج.م
                                </p>
                            </div>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">تاريخ الانطلاق</label>
                            <input
                                v-model="form.starts_at"
                                type="datetime-local"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">تاريخ الانتهاء</label>
                            <input
                                v-model="form.ends_at"
                                type="datetime-local"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                        </div>
                    </div>

                    <div class="flex flex-col-reverse gap-4 lg:grid lg:grid-cols-2">
                        <div class="rounded-3xl border border-brand-orange/30 bg-white p-4">
                            <div class="mb-3 flex items-center justify-between gap-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-brand-muted">
                                    الكميات في الباقة
                                </label>
                                <span class="text-xs font-extrabold text-brand-orange">
                                    {{ form.products.length }} صنف
                                </span>
                            </div>

                            <p
                                v-if="selectedProductRows.length === 0"
                                class="rounded-2xl bg-brand-cream/50 px-4 py-6 text-center text-xs font-semibold leading-6 text-brand-muted"
                            >
                                اختار صنفين على الأقل من القائمة، وبعدين حدد كمية كل صنف هنا.
                            </p>

                            <div v-else class="space-y-2">
                                <div
                                    v-for="{ item, product } in selectedProductRows"
                                    :key="item.product_id"
                                    class="rounded-2xl bg-brand-cream/40 p-3 ring-1 ring-brand-orange/20"
                                >
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-black text-brand-green">{{ product.name }}</p>
                                            <p class="text-[11px] font-semibold text-brand-muted">
                                                {{ formatPrice(product.price) }} ج.م<span v-if="product.unit_type !== 'piece'"> / {{ unitLabels[product.unit_type] }}</span>
                                                · الإجمالي {{ formatPrice(Number(product.price) * Number(item.quantity)) }} ج.م
                                            </p>
                                        </div>
                                        <button
                                            type="button"
                                            class="shrink-0 rounded-xl px-2 py-1 text-[11px] font-bold text-destructive transition hover:bg-rose-50"
                                            @click="removeProduct(product.id)"
                                        >
                                            إزالة
                                        </button>
                                    </div>

                                    <div class="mt-3 flex items-center gap-2">
                                        <span class="text-[11px] font-bold text-brand-muted">الكمية</span>
                                        <div class="flex items-center overflow-hidden rounded-xl border border-border bg-white">
                                            <button
                                                type="button"
                                                class="px-3 py-2 text-brand-green transition hover:bg-brand-cream"
                                                aria-label="إنقاص الكمية"
                                                @click="changeQuantity(product.id, product.unit_type, -1)"
                                            >
                                                <Minus class="size-3.5" />
                                            </button>
                                            <input
                                                :value="quantityDrafts[product.id] ?? item.quantity"
                                                type="number"
                                                min="0.01"
                                                :step="quantityStep(product.unit_type)"
                                                class="w-16 border-x border-border bg-white py-2 text-center text-sm font-black text-brand-green outline-none"
                                                @input="onQuantityInput(product.id, ($event.target as HTMLInputElement).value)"
                                                @blur="commitQuantity(product.id)"
                                            />
                                            <button
                                                type="button"
                                                class="px-3 py-2 text-brand-green transition hover:bg-brand-cream"
                                                aria-label="زيادة الكمية"
                                                @click="changeQuantity(product.id, product.unit_type, 1)"
                                            >
                                                <Plus class="size-3.5" />
                                            </button>
                                        </div>
                                        <span v-if="product.unit_type !== 'piece'" class="text-xs font-black text-brand-orange">{{ unitLabels[product.unit_type] }}</span>
                                    </div>
                                    <p v-if="productError(product.id)" class="mt-1 text-xs font-bold text-destructive">
                                        {{ productError(product.id) }}
                                    </p>
                                </div>
                            </div>
                            <p v-if="form.errors.products" class="mt-2 text-xs font-bold text-destructive">{{ form.errors.products }}</p>
                        </div>

                        <div class="rounded-3xl border border-border/60 bg-white p-4">
                            <label class="mb-3 block text-xs font-bold uppercase tracking-wider text-brand-muted">
                                اختيار الأصناف
                            </label>
                            <input
                                v-model="productSearch"
                                type="search"
                                class="mb-3 w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-xs font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none"
                                placeholder="ابحث باسم المنتج..."
                            />
                            <div class="max-h-80 space-y-2 overflow-y-auto">
                                <p
                                    v-if="availableProducts.length === 0"
                                    class="rounded-2xl bg-brand-cream/40 px-4 py-6 text-center text-xs font-semibold text-brand-muted"
                                >
                                    مفيش أصناف مطابقة للبحث.
                                </p>
                                <button
                                    v-for="product in availableProducts"
                                    :key="product.id"
                                    type="button"
                                    class="flex w-full items-center justify-between gap-3 rounded-2xl bg-brand-cream/30 px-3 py-2.5 text-start transition hover:bg-brand-orange/10"
                                    @click="addProduct(product)"
                                >
                                    <span class="min-w-0">
                                        <span class="block truncate text-xs font-bold text-brand-green">{{ product.name }}</span>
                                        <span class="text-[11px] font-semibold text-brand-muted">
                                            {{ formatPrice(product.price) }} ج.م<span v-if="product.unit_type !== 'piece'"> / {{ unitLabels[product.unit_type] }}</span>
                                        </span>
                                    </span>
                                    <span class="inline-flex shrink-0 items-center gap-1 rounded-xl bg-white px-2.5 py-1 text-[11px] font-black text-brand-orange ring-1 ring-brand-orange/30">
                                        <Plus class="size-3" />
                                        إضافة
                                    </span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2 ring-1 ring-border/50">
                        <input v-model="form.is_active" type="checkbox" class="size-4 rounded border-border text-brand-orange focus:ring-brand-orange" />
                        <span class="text-sm font-bold text-brand-green">إظهار الباقة للعملاء في المتجر</span>
                    </label>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90 disabled:opacity-50"
                        >
                            {{ form.processing ? 'جاري الحفظ...' : 'حفظ الباقة' }}
                        </button>
                        <button
                            type="button"
                            class="rounded-2xl border border-border bg-white px-5 py-2.5 text-sm font-bold text-brand-muted hover:bg-brand-cream"
                            @click="showForm = false"
                        >
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </transition>

        <AdminEmptyState
            v-if="offers.length === 0"
            title="لا توجد عروض مضافة"
            description="أنشئ عرضك الأول لتقديم باقات فطير مخفضة وجذابة للعملاء"
            :icon="Gift"
        />

        <div v-else class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="offer in offers"
                :key="offer.id"
                class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-border/60 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-brand-orange/40 hover:shadow-md"
            >
                <div>
                    <img
                        v-if="offer.image"
                        :src="offer.image"
                        :alt="offer.title"
                        class="mb-4 h-36 w-full rounded-2xl object-cover"
                    />
                    <div class="mb-4 flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-flex items-center gap-1 rounded-full bg-brand-orange/15 px-3 py-0.5 text-xs font-black text-brand-orange">
                                <Sparkles class="size-3.5" />
                                باقة ترويجية
                            </span>
                            <h3 class="mt-2 text-lg font-black text-brand-green group-hover:text-brand-orange transition">
                                {{ offer.title }}
                            </h3>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-bold ring-1 shrink-0"
                            :class="offer.is_currently_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'"
                        >
                            <CheckCircle2 v-if="offer.is_currently_active" class="size-3" />
                            <XCircle v-else class="size-3" />
                            {{ offer.is_currently_active ? 'ظاهر بالمتجر' : 'مخفي' }}
                        </span>
                    </div>

                    <div class="mb-4 flex items-baseline gap-2">
                        <span class="text-2xl font-black text-brand-orange">
                            {{ formatPrice(offer.price) }} <span class="text-xs font-bold text-brand-muted">ج.م</span>
                        </span>
                        <span v-if="offer.original_total > Number(offer.price)" class="text-xs font-bold text-brand-muted/70 line-through">
                            {{ formatPrice(offer.original_total) }} ج.م
                        </span>
                    </div>

                    <p v-if="offer.description" class="mb-4 text-xs font-medium text-brand-muted leading-relaxed">
                        {{ offer.description }}
                    </p>

                    <div class="rounded-2xl bg-brand-cream/30 p-3.5 ring-1 ring-border/40 space-y-2">
                        <p class="text-[11px] font-extrabold text-brand-green flex items-center gap-1">
                            <PackageCheck class="size-3.5 text-brand-orange" />
                            محتويات الباقة ({{ offer.products_count }} صنف):
                        </p>
                        <ul class="space-y-1.5 text-xs font-semibold text-brand-green">
                            <li v-for="product in offer.products" :key="product.id" class="flex justify-between items-center">
                                <span>
                                    {{ product.name }}
                                    <span class="text-brand-muted text-[11px]">({{ formatQuantity(product.quantity, product.unit_type) }})</span>
                                </span>
                                <span class="text-brand-muted/80 text-[11px]">
                                    {{ formatPrice(Number(product.price) * Number(product.quantity)) }} ج.م
                                </span>
                            </li>
                        </ul>
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2 border-t border-border/40 pt-3">
                    <Can permission="offers.update">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                            title="تعديل"
                            @click="openEdit(offer)"
                        >
                            <Edit3 class="size-4" />
                        </button>
                    </Can>
                    <Can permission="offers.delete">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                            title="حذف"
                            @click="deleteOffer(offer.id)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </Can>
                </div>
            </article>
        </div>
    </div>
</template>

