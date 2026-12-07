<script setup lang="ts">
import { ImagePlus, Plus, Trash2, Upload, X, ArrowRight, Package, DollarSign, Layers, CheckCircle2, Ruler } from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, onBeforeUnmount, ref, watch } from 'vue';

type ProductImage = {
    id: number;
    url: string;
};

type SelectedFile = {
    id: string;
    file: File;
    preview: string;
};

type SizeRow = {
    id: string;
    label: string;
    price: string | number;
};

type ProductData = {
    id: number;
    category_id: number | null;
    name: string;
    description: string | null;
    price: string;
    unit_type: string;
    sizes: Array<{ id: string; label: string; price: number }>;
    image: string | null;
    images: ProductImage[];
    is_available: boolean;
} | null;

type CategoryOption = {
    id: number;
    name: string;
};

const props = defineProps<{
    product: ProductData;
    categories: CategoryOption[];
    defaultCategoryId?: number | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'المنتجات', href: '/admin/products' },
            { title: 'نموذج المنتج', href: '#' },
        ],
    },
});

const isEditing = computed(() => props.product !== null);
const action = computed(() =>
    isEditing.value ? `/admin/products/${props.product!.id}` : '/admin/products',
);

const form = useForm({
    category_id: props.product?.category_id ?? props.defaultCategoryId ?? '',
    name: props.product?.name ?? '',
    description: props.product?.description ?? '',
    price: props.product?.price ?? '',
    unit_type: props.product?.unit_type ?? 'piece',
    sizes: (props.product?.sizes ?? []).map((size): SizeRow => ({ ...size })),
    is_available: props.product?.is_available ?? true,
    images: [] as File[],
    remove_image_ids: [] as number[],
});

watch(
    () => props.product,
    (product) => {
        if (! product) {
            return;
        }

        form.category_id = product.category_id ?? '';
        form.name = product.name;
        form.description = product.description ?? '';
        form.price = product.price;
        form.unit_type = product.unit_type;
        form.sizes = product.sizes.map((size): SizeRow => ({ ...size }));
        form.is_available = product.is_available;
    },
);

function submit(): void {
    form.images = selectedFiles.value.map((item) => item.file);
    form.remove_image_ids = imagesToRemove.value;

    const needsFormData = form.images.length > 0 || form.remove_image_ids.length > 0;

    const options = {
        preserveScroll: true,
        ...(needsFormData ? { forceFormData: true } : {}),
    };

    if (needsFormData) {
        form.transform((data) => ({
            ...data,
            is_available: data.is_available ? 1 : 0,
        }));
    }

    if (isEditing.value) {
        form.put(action.value, options);
    } else {
        form.post(action.value, options);
    }
}

function addSize(): void {
    form.sizes.push({ id: crypto.randomUUID(), label: '', price: '' });
}

function removeSize(index: number): void {
    form.sizes.splice(index, 1);
}

const fileInputRef = ref<HTMLInputElement | null>(null);
const selectedFiles = ref<SelectedFile[]>([]);
const imagesToRemove = ref<number[]>([]);
const isDragging = ref(false);

const maxImages = 10;

const remainingSlots = computed(() => {
    const existingCount = (props.product?.images?.length ?? 0) - imagesToRemove.value.length;

    return Math.max(0, maxImages - existingCount - selectedFiles.value.length);
});

function syncFileInput(): void {
    if (! fileInputRef.value) {
        return;
    }

    const dataTransfer = new DataTransfer();

    for (const item of selectedFiles.value) {
        dataTransfer.items.add(item.file);
    }

    fileInputRef.value.files = dataTransfer.files;
}

function addFiles(fileList: FileList | File[]): void {
    const files = Array.from(fileList).filter((file) => file.type.startsWith('image/'));

    for (const file of files) {
        if (remainingSlots.value <= 0) {
            break;
        }

        selectedFiles.value.push({
            id: `${file.name}-${file.lastModified}-${crypto.randomUUID()}`,
            file,
            preview: URL.createObjectURL(file),
        });
    }

    syncFileInput();
}

function onFilesSelected(event: Event): void {
    const input = event.target as HTMLInputElement;

    if (input.files?.length) {
        addFiles(input.files);
    }

    input.value = '';
}

function onDrop(event: DragEvent): void {
    isDragging.value = false;

    if (event.dataTransfer?.files?.length) {
        addFiles(event.dataTransfer.files);
    }
}

function removeSelectedFile(id: string): void {
    const index = selectedFiles.value.findIndex((item) => item.id === id);

    if (index === -1) {
        return;
    }

    URL.revokeObjectURL(selectedFiles.value[index].preview);
    selectedFiles.value.splice(index, 1);
    syncFileInput();
}

function toggleRemoveImage(imageId: number): void {
    if (imagesToRemove.value.includes(imageId)) {
        imagesToRemove.value = imagesToRemove.value.filter((id) => id !== imageId);
    } else {
        imagesToRemove.value.push(imageId);
    }
}

function isMarkedForRemoval(imageId: number): boolean {
    return imagesToRemove.value.includes(imageId);
}

function formatFileSize(bytes: number): string {
    if (bytes < 1024 * 1024) {
        return `${Math.round(bytes / 1024)} KB`;
    }

    return `${(bytes / (1024 * 1024)).toFixed(1)} MB`;
}

onBeforeUnmount(() => {
    selectedFiles.value.forEach((item) => URL.revokeObjectURL(item.preview));
});
</script>

<template>
    <Head :title="isEditing ? 'تعديل بيانات المنتج' : 'إضافة منتج جديد'" />

    <div class="mx-auto max-w-3xl space-y-5 pb-6 sm:space-y-6 sm:pb-8">
        <div class="flex items-center justify-between">
            <Link
                href="/admin/products"
                class="inline-flex items-center gap-1.5 rounded-xl border border-border/60 bg-white px-4 py-2 text-xs font-bold text-brand-green transition hover:bg-brand-cream hover:text-brand-orange shadow-xs"
            >
                <ArrowRight class="size-4" />
                العودة لقائمة المنتجات
            </Link>
        </div>

        <form
            class="admin-surface overflow-hidden rounded-[18px] border border-border/50 bg-white p-5 shadow-sm sm:rounded-3xl sm:p-8"
            @submit.prevent="submit"
        >
            <div class="mb-8 border-b border-border/40 pb-5">
                <div class="flex items-center gap-3">
                    <div class="flex size-12 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20">
                        <Package class="size-6 stroke-[2.2]" />
                    </div>
                    <div>
                        <h1 class="text-2xl font-black text-brand-green">
                            {{ isEditing ? 'تعديل بيانات الصنف' : 'إضافة صنف جديد لقائمة الفطير' }}
                        </h1>
                        <p class="text-xs font-semibold text-brand-muted">
                            {{ isEditing ? 'تحديث الأسعار والمخزون والتفاصيل والصور' : 'أدخل معلومات المنتج بعناية لتظهر بشكل جذّاب للعملاء' }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="space-y-6">
                <!-- Main Info Section -->
                <div class="space-y-4 rounded-2xl bg-brand-cream/20 p-5 ring-1 ring-border/40">
                    <div class="flex items-center gap-2 font-bold text-brand-green text-sm">
                        <Layers class="size-4 text-brand-orange" />
                        <span>البيانات الأساسية والقسم</span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">اسم المنتج <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.name"
                                name="name"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: فطير سجق"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">القسم التابع له <span class="text-brand-orange">*</span></label>
                            <select
                                v-model="form.category_id"
                                name="category_id"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            >
                                <option value="" disabled>اختر القسم المناسب</option>
                                <option
                                    v-for="category in categories"
                                    :key="category.id"
                                    :value="category.id"
                                >
                                    {{ category.name }}
                                </option>
                            </select>
                            <p v-if="form.errors.category_id" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.category_id }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">وصف المنتج</label>
                        <textarea
                            v-model="form.description"
                            name="description"
                            rows="3"
                            class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            placeholder="اكتب وصفاً يوضح الحشو أو المكونات..."
                        />
                    </div>
                </div>

                <!-- Pricing & Stock Section -->
                <div class="space-y-4 rounded-2xl bg-brand-cream/20 p-5 ring-1 ring-border/40">
                    <div class="flex items-center gap-2 font-bold text-brand-green text-sm">
                        <DollarSign class="size-4 text-brand-orange" />
                        <span>التسعير</span>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">السعر (جنية مصري) <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.price"
                                name="price"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-black text-brand-orange transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.price" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.price }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">وحدة البيع والقياس <span class="text-brand-orange">*</span></label>
                            <select
                                v-model="form.unit_type"
                                name="unit_type"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            >
                                <option value="kg">كيلوجرام (كجم)</option>
                                <option value="piece">بالقطعة</option>
                                <option value="box">بالعلبة / الطبق</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Sizes Section -->
                <div class="space-y-4 rounded-2xl bg-brand-cream/20 p-5 ring-1 ring-border/40">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 font-bold text-brand-green text-sm">
                            <Ruler class="size-4 text-brand-orange" />
                            <span>الأحجام والأسعار (اختياري)</span>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-xl border border-border/60 bg-white px-3 py-1.5 text-xs font-bold text-brand-green transition hover:bg-brand-cream hover:text-brand-orange"
                            @click="addSize"
                        >
                            <Plus class="size-3.5" />
                            إضافة حجم
                        </button>
                    </div>

                    <p class="text-[11px] font-semibold text-brand-muted/80">
                        لو أضفت أحجاماً، العميل هيختار الحجم من المتجر وسعره هو اللي يتحسب في الطلب.
                    </p>

                    <p v-if="form.sizes.length === 0" class="rounded-2xl bg-white px-4 py-3 text-xs font-semibold text-brand-muted ring-1 ring-border/50">
                        مفيش أحجام مضافة، المنتج هيتباع بالسعر الأساسي.
                    </p>

                    <div v-for="(size, index) in form.sizes" :key="size.id" class="grid gap-3 rounded-2xl bg-white p-3 ring-1 ring-border/50 sm:grid-cols-[1fr_1fr_auto] sm:items-start">
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-brand-muted">اسم الحجم <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="size.label"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: صغير، وسط، كبير"
                            />
                            <p v-if="form.errors[`sizes.${index}.label`]" class="mt-1 text-xs font-bold text-destructive">{{ form.errors[`sizes.${index}.label`] }}</p>
                        </div>
                        <div>
                            <label class="mb-1 block text-[11px] font-bold uppercase tracking-wider text-brand-muted">السعر (جنية) <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="size.price"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2 text-sm font-black text-brand-orange transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors[`sizes.${index}.price`]" class="mt-1 text-xs font-bold text-destructive">{{ form.errors[`sizes.${index}.price`] }}</p>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center justify-center gap-1 self-end rounded-2xl bg-rose-50 px-3 py-2 text-xs font-bold text-rose-600 transition hover:bg-rose-100 sm:self-auto sm:mt-6"
                            title="حذف الحجم"
                            @click="removeSize(index)"
                        >
                            <Trash2 class="size-3.5" />
                            حذف
                        </button>
                    </div>

                    <p v-if="form.errors.sizes" class="text-xs font-bold text-destructive">{{ form.errors.sizes }}</p>
                </div>

                <!-- Images Upload Section -->
                <div class="space-y-4 rounded-2xl bg-brand-cream/20 p-5 ring-1 ring-border/40">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2 font-bold text-brand-green text-sm">
                            <Upload class="size-4 text-brand-orange" />
                            <span>معرض صور المنتج (حتى {{ maxImages }} صور)</span>
                        </div>
                        <span v-if="selectedFiles.length" class="text-xs font-bold text-brand-orange">
                            {{ selectedFiles.length }} صورة مختارة
                        </span>
                    </div>

                    <!-- Existing images -->
                    <div v-if="product?.images?.length" class="mb-4">
                        <p class="mb-2 text-xs font-bold text-brand-muted">الصور المرفوعة حالياً</p>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <div
                                v-for="image in product.images"
                                :key="image.id"
                                class="relative overflow-hidden rounded-2xl ring-2 transition shadow-xs"
                                :class="isMarkedForRemoval(image.id) ? 'ring-rose-500 opacity-40' : 'ring-border/50'"
                            >
                                <img :src="image.url" alt="" class="aspect-square w-full object-cover" />
                                <button
                                    type="button"
                                    class="absolute top-2 left-2 inline-flex items-center gap-1 rounded-full bg-white/95 px-2.5 py-1 text-xs font-bold shadow-sm transition"
                                    :class="isMarkedForRemoval(image.id) ? 'text-brand-green' : 'text-rose-600'"
                                    @click="toggleRemoveImage(image.id)"
                                >
                                    <Trash2 class="size-3" />
                                    {{ isMarkedForRemoval(image.id) ? 'إلغاء الحذف' : 'حذف' }}
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Selected previews -->
                    <div v-if="selectedFiles.length" class="mb-4 rounded-2xl border border-brand-orange/30 bg-brand-orange/5 p-4">
                        <p class="mb-3 text-xs font-extrabold text-brand-green">
                            الصور الجديدة الجاهزة للرفع ({{ selectedFiles.length }})
                        </p>
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div
                                v-for="(item, index) in selectedFiles"
                                :key="item.id"
                                class="flex gap-3 rounded-2xl bg-white p-2.5 ring-1 ring-border/50"
                            >
                                <img
                                    :src="item.preview"
                                    :alt="item.file.name"
                                    class="size-16 shrink-0 rounded-xl object-cover"
                                />
                                <div class="flex min-w-0 flex-1 flex-col justify-between py-0.5">
                                    <div>
                                        <p class="truncate text-xs font-bold text-brand-green">
                                            {{ item.file.name }}
                                        </p>
                                        <p class="mt-0.5 text-[11px] font-semibold text-brand-muted">
                                            {{ formatFileSize(item.file.size) }}
                                        </p>
                                    </div>
                                    <button
                                        type="button"
                                        class="inline-flex items-center gap-1 self-start text-xs font-bold text-rose-600 hover:underline"
                                        @click="removeSelectedFile(item.id)"
                                    >
                                        <X class="size-3.5" />
                                        إزالة
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Drop Zone -->
                    <label
                        class="flex cursor-pointer flex-col items-center justify-center rounded-2xl border-2 border-dashed px-4 py-8 transition duration-200"
                        :class="isDragging
                            ? 'border-brand-orange bg-brand-orange/10'
                            : 'border-border/80 bg-white hover:border-brand-orange/60 hover:bg-brand-cream/40'"
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="onDrop"
                    >
                        <Upload class="mb-2 size-8 text-brand-orange" />
                        <span class="text-sm font-bold text-brand-green">
                            {{ selectedFiles.length ? 'أضف صوراً إضافية' : 'اضغط لاختيار الصور أو اسحبها إلى هنا' }}
                        </span>
                        <span class="mt-1 text-xs font-medium text-brand-muted">
                            PNG, JPG — بحد أقصى 2MB لكل صورة
                        </span>
                        <input
                            ref="fileInputRef"
                            name="images[]"
                            type="file"
                            accept="image/*"
                            multiple
                            class="sr-only"
                            :disabled="remainingSlots === 0"
                            @change="onFilesSelected"
                        />
                    </label>
                </div>

                <!-- Availability toggle -->
                <div class="rounded-2xl bg-white p-4 ring-1 ring-border/50">
                    <label class="flex cursor-pointer items-center gap-3">
                        <input
                            v-model="form.is_available"
                            name="is_available"
                            type="checkbox"
                            value="1"
                            class="size-5 rounded border-border text-brand-orange focus:ring-brand-orange"
                        />
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-brand-green">تفعيل إمكانية الطلب والمبيعات للعملاء</p>
                            <p class="text-xs text-brand-muted">إظهار المنتج في المتجر الإلكتروني وتطبيقات المبيعات</p>
                        </div>
                    </label>
                </div>
            </div>

            <div class="mt-8 flex items-center gap-4">
                <button
                    type="submit"
                    :disabled="form.processing"
                    class="inline-flex flex-1 items-center justify-center gap-2 rounded-2xl bg-brand-orange py-3 text-sm font-bold text-white shadow-md shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-98 disabled:opacity-50"
                >
                    <CheckCircle2 class="size-5" />
                    {{ form.processing ? 'جاري الحفظ...' : (isEditing ? 'حفظ التعديلات' : 'حفظ ونشر المنتج') }}
                </button>
                <Link
                    href="/admin/products"
                    class="rounded-2xl border border-border/80 bg-white px-6 py-3 text-sm font-bold text-brand-muted hover:bg-brand-cream"
                >
                    إلغاء
                </Link>
            </div>
        </form>
    </div>
</template>

