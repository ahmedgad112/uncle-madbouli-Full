<script setup lang="ts">
import { toggleAvailability as toggleAvailabilityRoute, updateStock as updateStockRoute } from '@/actions/App/Http/Controllers/Admin/ProductController';
import AdminFieldSelect from '@/components/admin/AdminFieldSelect.vue';
import AdminFilterBar from '@/components/admin/AdminFilterBar.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminSearchInput from '@/components/admin/AdminSearchInput.vue';
import Can from '@/components/admin/Can.vue';
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import { useCan } from '@/composables/useCan';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FileSpreadsheet, FilterX, Package, Plus, Edit3, Trash2, CheckCircle2, XCircle, AlertTriangle, Download } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

type Product = {
    id: number;
    name: string;
    category: { id: number; name: string } | null;
    description: string | null;
    price: string;
    unit_type: string;
    image: string | null;
    is_available: boolean;
    stock_quantity: string;
    low_stock_threshold: number;
    is_low_stock: boolean;
    is_out_of_stock: boolean;
};

const props = defineProps<{ products: Product[] }>();

const { can } = useCan();
const togglingProductId = ref<number | null>(null);
const updatingStockProductId = ref<number | null>(null);
const stockDrafts = ref<Record<number, string>>({});

watch(
    () => props.products,
    (products) => {
        for (const product of products) {
            if (updatingStockProductId.value !== product.id) {
                stockDrafts.value[product.id] = product.stock_quantity;
            }
        }
    },
    { immediate: true, deep: true },
);

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'المنتجات', href: '/admin/products' },
        ],
    },
});

const search = ref('');
const categoryFilter = ref('');
const stockFilter = ref('');
const importOpen = ref(false);
const importFileInput = ref<HTMLInputElement | null>(null);
const importForm = useForm<{ file: File | null }>({
    file: null,
});

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

const categories = computed(() => {
    const names = new Map<number, string>();

    for (const product of props.products) {
        if (product.category) {
            names.set(product.category.id, product.category.name);
        }
    }

    return [...names.entries()]
        .map(([id, name]) => ({ id, name }))
        .sort((a, b) => a.name.localeCompare(b.name, 'ar'));
});

const filteredProducts = computed(() =>
    props.products.filter((product) => {
        const matchesSearch =
            search.value === '' ||
            product.name.toLowerCase().includes(search.value.toLowerCase()) ||
            (product.category?.name ?? '').toLowerCase().includes(search.value.toLowerCase());

        const matchesCategory =
            categoryFilter.value === '' ||
            String(product.category?.id ?? '') === categoryFilter.value;

        const matchesStock =
            stockFilter.value === '' ||
            (stockFilter.value === 'low' && product.is_low_stock) ||
            (stockFilter.value === 'out' && product.is_out_of_stock);

        return matchesSearch && matchesCategory && matchesStock;
    }),
);

const hasActiveFilters = computed(
    () => search.value !== '' || categoryFilter.value !== '' || stockFilter.value !== '',
);

function clearFilters() {
    search.value = '';
    categoryFilter.value = '';
    stockFilter.value = '';
}

function deleteProduct(id: number) {
    if (confirm('هل أنت متأكد من حذف هذا المنتج؟')) {
        router.delete(`/admin/products/${id}`);
    }
}

function toggleAvailability(product: Product) {
    togglingProductId.value = product.id;

    router.patch(
        toggleAvailabilityRoute.url(product.id),
        {},
        {
            preserveScroll: true,
            onFinish: () => {
                togglingProductId.value = null;
            },
        },
    );
}

function stockInputClass(product: Product): string {
    if (product.is_out_of_stock) {
        return 'border-rose-300 text-rose-700 bg-rose-50/50 focus:border-rose-500 focus:ring-rose-200';
    }

    if (product.is_low_stock) {
        return 'border-amber-300 text-amber-800 bg-amber-50/50 focus:border-amber-500 focus:ring-amber-200';
    }

    return 'border-border text-brand-green bg-white focus:border-brand-orange focus:ring-brand-orange/20';
}

function saveStock(product: Product) {
    const draft = stockDrafts.value[product.id] ?? product.stock_quantity;

    if (draft === product.stock_quantity) {
        return;
    }

    updatingStockProductId.value = product.id;

    router.patch(
        updateStockRoute.url(product.id),
        { stock_quantity: draft },
        {
            preserveScroll: true,
            onFinish: () => {
                updatingStockProductId.value = null;
            },
            onError: () => {
                stockDrafts.value[product.id] = product.stock_quantity;
            },
        },
    );
}

function formatPrice(price: string): string {
    return Number(price).toLocaleString('ar-EG');
}

function onImportFile(event: Event): void {
    const input = event.target as HTMLInputElement;
    importForm.file = input.files?.[0] ?? null;
    importForm.clearErrors('file');
}

function submitImport(): void {
    importForm.post('/admin/products/import', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: (page) => {
            if (!page.props.errors.file) {
                importOpen.value = false;
                importForm.reset();
            }
        },
    });
}
</script>

<template>
    <Head title="إدارة المنتجات" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="قائمة منتجات الفطير"
            subtitle="عرض وتعديل أسعار ومخزون منتجات عم مدبولي"
            :icon="Package"
            :badge="`${products.length} منتج`"
        >
            <template #actions>
                <Can permission="products.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl border border-brand-green/20 bg-white px-4 py-2.5 text-sm font-bold text-brand-green shadow-sm transition hover:border-brand-orange/40 hover:text-brand-orange"
                        @click="importOpen = true"
                    >
                        <FileSpreadsheet class="size-4" />
                        رفع شيت إكسل
                    </button>
                    <Link
                        href="/admin/products/create"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة منتج جديد
                    </Link>
                </Can>
            </template>
        </AdminPageHeader>

        <Dialog v-model:open="importOpen">
            <DialogContent class="border-border bg-white text-brand-green sm:max-w-lg">
                <DialogHeader>
                    <DialogTitle class="text-start text-brand-green">استيراد المنتجات من إكسل</DialogTitle>
                    <DialogDescription class="text-start leading-6 text-brand-muted">
                        الشيت فيه القسم، اسم المنتج، الوصف، السعر، وحدة البيع، والحجم وسعره لو موجودين.
                        لو اسم المنتج موجود قبل كده، السعر والبيانات هتتحدث.
                    </DialogDescription>
                </DialogHeader>

                <div class="space-y-4">
                    <a
                        href="/admin/products/import/template"
                        class="inline-flex items-center gap-2 rounded-2xl border border-brand-orange/30 bg-brand-cream/60 px-4 py-2.5 text-sm font-bold text-brand-green transition hover:border-brand-orange"
                    >
                        <Download class="size-4 text-brand-orange" />
                        تنزيل نموذج الشيت
                    </a>

                    <div class="rounded-2xl bg-brand-cream/40 px-4 py-3 text-xs font-semibold leading-6 text-brand-muted">
                        وحدة البيع: قطعة أو كجم أو علبة.
                        اكتب المنتج مرة واحدة. الحجم وسعره في عمودين، ولو فيه أكتر من حجم زود عمود حجم وعمود سعر الحجم في نفس الصف.
                    </div>

                    <div>
                        <span class="mb-1.5 block text-xs font-bold text-brand-green">ملف الإكسل</span>
                        <input
                            ref="importFileInput"
                            type="file"
                            accept=".xlsx,.csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,text/csv"
                            class="hidden"
                            @change="onImportFile"
                        />
                        <button
                            type="button"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-brand-orange/40 bg-white px-4 py-3 text-sm font-bold text-brand-green transition hover:bg-brand-cream/50"
                            @click="importFileInput?.click()"
                        >
                            <FileSpreadsheet class="size-4 text-brand-orange" />
                            {{ importForm.file ? importForm.file.name : 'اختيار الشيت' }}
                        </button>
                    </div>

                    <p v-if="importForm.errors.file" class="whitespace-pre-line text-xs font-bold leading-6 text-red-600">
                        {{ importForm.errors.file }}
                    </p>

                    <button
                        type="button"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-brand-orange px-5 py-3 text-sm font-bold text-white transition hover:bg-brand-orange/90 disabled:opacity-50"
                        :disabled="importForm.processing || !importForm.file"
                        @click="submitImport"
                    >
                        <FileSpreadsheet class="size-4" />
                        {{ importForm.processing ? 'جاري الاستيراد...' : 'استيراد المنتجات' }}
                    </button>
                </div>
            </DialogContent>
        </Dialog>

        <AdminFilterBar title="تصفية البحث">
            <template #actions>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-border px-3 py-1.5 text-xs font-bold text-brand-muted transition hover:bg-brand-cream hover:text-brand-orange"
                    @click="clearFilters"
                >
                    <FilterX class="size-3.5" />
                    مسح التصفية
                </button>
            </template>

            <AdminSearchInput v-model="search" placeholder="ابحث باسم المنتج أو القسم..." />

            <AdminFieldSelect v-model="categoryFilter" label="تصفية بالأقسام">
                <option value="">جميع الأقسام</option>
                <option v-for="category in categories" :key="category.id" :value="category.id">
                    {{ category.name }}
                </option>
            </AdminFieldSelect>

            <AdminFieldSelect v-model="stockFilter" label="حالة المخزون">
                <option value="">الكل</option>
                <option value="low">مخزون منخفض</option>
                <option value="out">نفد من المخزن</option>
            </AdminFieldSelect>
        </AdminFilterBar>

        <div v-if="products.length > 0" class="flex items-center justify-between text-xs font-bold text-brand-muted">
            <p>يتم عرض {{ filteredProducts.length }} من إجمالي {{ products.length }} منتج</p>
        </div>

        <AdminEmptyState
            v-if="filteredProducts.length === 0"
            title="لم يتم العثور على أي منتج"
            :description="hasActiveFilters ? 'لا توجد نتائج مطابقة لخيارات البحث الحالية' : 'ابدأ بإضافة أول صنف لقائمة الفطير'"
            :icon="Package"
        >
            <Can permission="products.create">
                <Link
                    href="/admin/products/create"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm"
                >
                    <Plus class="size-4" />
                    إضافة منتج الآن
                </Link>
            </Can>
        </AdminEmptyState>

        <template v-else>
            <!-- Cards for Mobile -->
            <div class="space-y-4 md:hidden">
                <AdminRecordCard
                    v-for="product in filteredProducts"
                    :key="product.id"
                    :title="product.name"
                >
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <img
                                v-if="product.image"
                                :src="product.image"
                                class="size-16 rounded-2xl object-cover ring-1 ring-border/50 shadow-xs"
                            />
                            <div
                                v-else
                                class="flex size-16 items-center justify-center rounded-2xl bg-brand-cream text-brand-muted ring-1 ring-border/50"
                            >
                                <Package class="size-6 opacity-40" />
                            </div>
                        </div>

                        <button
                            v-if="can('products.update')"
                            type="button"
                            class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-bold transition disabled:opacity-50"
                            :class="product.is_available ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300' : 'bg-rose-100 text-rose-800 ring-1 ring-rose-300'"
                            :disabled="togglingProductId === product.id"
                            @click="toggleAvailability(product)"
                        >
                            {{ product.is_available ? 'متاح للبيع' : 'غير متاح' }}
                        </button>
                    </div>

                    <AdminCardRow label="تعديل المخزون">
                        <div class="flex items-center gap-2">
                            <input
                                v-if="can('products.update')"
                                v-model="stockDrafts[product.id]"
                                type="number"
                                min="0"
                                step="0.01"
                                class="w-24 rounded-xl border px-3 py-1.5 text-sm font-black outline-none transition focus:ring-2"
                                :class="stockInputClass(product)"
                                :disabled="updatingStockProductId === product.id"
                                @blur="saveStock(product)"
                                @keydown.enter="($event.target as HTMLInputElement).blur()"
                            />
                            <span v-if="product.is_low_stock" class="text-xs font-bold text-amber-700"> (مخزون حرج)</span>
                            <span v-if="product.is_out_of_stock" class="text-xs font-bold text-rose-700"> (نفد)</span>
                        </div>
                    </AdminCardRow>

                    <AdminCardRow label="القسم المعروض">{{ product.category?.name ?? 'بدون قسم' }}</AdminCardRow>
                    <AdminCardRow label="سعر البيع">
                        <span class="font-black text-brand-orange">{{ formatPrice(product.price) }} ج.م</span>
                    </AdminCardRow>
                    <AdminCardRow label="وحدة القياس">{{ unitLabels[product.unit_type] ?? product.unit_type }}</AdminCardRow>

                    <template #actions>
                        <Can permission="products.update">
                            <Link
                                :href="`/admin/products/${product.id}/edit`"
                                class="text-xs font-bold text-brand-orange hover:underline"
                            >
                                تعديل
                            </Link>
                        </Can>
                        <Can permission="products.delete">
                            <button
                                type="button"
                                class="text-xs font-bold text-destructive hover:underline"
                                @click="deleteProduct(product.id)"
                            >
                                حذف
                            </button>
                        </Can>
                    </template>
                </AdminRecordCard>
            </div>

            <!-- Desktop Modern Table -->
            <div class="hidden overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm md:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-border/50 bg-gradient-to-r from-brand-cream/60 via-white to-brand-cream/60">
                        <tr>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">المنتج والصورة</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">القسم</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">السعر والتسعير</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">وحدة البيع</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">الكمية بالمخزن</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">حالة البيع</th>
                            <th class="px-6 py-4 text-right font-extrabold text-brand-green">خيارات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/40">
                        <tr
                            v-for="product in filteredProducts"
                            :key="product.id"
                            class="group transition duration-150 hover:bg-brand-cream/30"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3.5">
                                    <img
                                        v-if="product.image"
                                        :src="product.image"
                                        class="size-12 rounded-2xl object-cover ring-1 ring-border/50 shadow-xs transition group-hover:scale-105"
                                    />
                                    <div
                                        v-else
                                        class="flex size-12 items-center justify-center rounded-2xl bg-brand-cream text-brand-muted ring-1 ring-border/50"
                                    >
                                        <Package class="size-5 opacity-40" />
                                    </div>
                                    <div>
                                        <p class="font-extrabold text-brand-green group-hover:text-brand-orange transition text-base">
                                            {{ product.name }}
                                        </p>
                                        <p v-if="product.description" class="text-xs text-brand-muted line-clamp-1">
                                            {{ product.description }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex rounded-xl bg-brand-cream/80 px-3 py-1 text-xs font-bold text-brand-green">
                                    {{ product.category?.name ?? 'بدون قسم' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="text-base font-black text-brand-orange">
                                    {{ formatPrice(product.price) }} <span class="text-xs font-semibold text-brand-muted">ج.م</span>
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs font-bold text-brand-muted">
                                {{ unitLabels[product.unit_type] ?? product.unit_type }}
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <input
                                        v-if="can('products.update')"
                                        v-model="stockDrafts[product.id]"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        class="w-24 rounded-2xl border px-3 py-1.5 text-sm font-black outline-none transition focus:ring-2"
                                        :class="stockInputClass(product)"
                                        :disabled="updatingStockProductId === product.id"
                                        @blur="saveStock(product)"
                                        @keydown.enter="($event.target as HTMLInputElement).blur()"
                                    />
                                    <span v-else class="font-black text-brand-green">
                                        {{ product.stock_quantity }}
                                    </span>

                                    <span
                                        v-if="product.is_low_stock && !product.is_out_of_stock"
                                        class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-extrabold text-amber-800"
                                    >
                                        <AlertTriangle class="size-3" />
                                        منخفض
                                    </span>
                                    <span
                                        v-else-if="product.is_out_of_stock"
                                        class="inline-flex items-center gap-1 rounded-full bg-rose-100 px-2.5 py-0.5 text-[10px] font-extrabold text-rose-800"
                                    >
                                        نفد
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <button
                                    v-if="can('products.update')"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-extrabold transition hover:opacity-90 active:scale-95 disabled:opacity-50"
                                    :class="product.is_available ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-300' : 'bg-rose-100 text-rose-800 ring-1 ring-rose-300'"
                                    :disabled="togglingProductId === product.id"
                                    @click="toggleAvailability(product)"
                                >
                                    <CheckCircle2 v-if="product.is_available" class="size-3.5" />
                                    <XCircle v-else class="size-3.5" />
                                    {{ product.is_available ? 'متاح للبيع' : 'غير متاح' }}
                                </button>
                                <span
                                    v-else
                                    class="inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-extrabold"
                                    :class="product.is_available ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'"
                                >
                                    {{ product.is_available ? 'متاح للبيع' : 'غير متاح' }}
                                </span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Can permission="products.update">
                                        <Link
                                            :href="`/admin/products/${product.id}/edit`"
                                            class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                                            title="تعديل المنتج"
                                        >
                                            <Edit3 class="size-4" />
                                        </Link>
                                    </Can>
                                    <Can permission="products.delete">
                                        <button
                                            type="button"
                                            class="inline-flex size-9 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                                            title="حذف المنتج"
                                            @click="deleteProduct(product.id)"
                                        >
                                            <Trash2 class="size-4" />
                                        </button>
                                    </Can>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>
    </div>
</template>

