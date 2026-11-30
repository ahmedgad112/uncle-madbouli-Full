<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import Can from '@/components/admin/Can.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Layers, Plus, Edit3, Trash2, Eye, FolderKanban, ArrowRight, CheckCircle, XCircle } from '@lucide/vue';
import { ref } from 'vue';

type Category = {
    id: number;
    name: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
    products_count: number;
};

defineProps<{ categories: Category[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الأقسام', href: '/admin/categories' },
        ],
    },
});

const showForm = ref(false);
const editingCategory = ref<Category | null>(null);

const form = useForm({
    name: '',
    description: '',
    sort_order: 0,
    is_active: true,
});

function resetForm(category: Category | null = null): void {
    form.clearErrors();
    form.name = category?.name ?? '';
    form.description = category?.description ?? '';
    form.sort_order = category?.sort_order ?? 0;
    form.is_active = category?.is_active ?? true;
}

function openCreate(): void {
    editingCategory.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(category: Category): void {
    editingCategory.value = category;
    resetForm(category);
    showForm.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingCategory.value) {
        form.put(`/admin/categories/${editingCategory.value.id}`, options);
    } else {
        form.post('/admin/categories', options);
    }
}

function deleteCategory(id: number) {
    if (confirm('هل أنت متأكد من حذف هذا القسم؟')) {
        router.delete(`/admin/categories/${id}`);
    }
}
</script>

<template>
    <Head title="إدارة الأقسام" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="أقسام الفطير والمخبوزات"
            subtitle="تصنيف المنتجات وتسهيل التصفح للعملاء في المتجر"
            :icon="Layers"
            :badge="`${categories.length} قسم`"
        >
            <template #actions>
                <Can permission="categories.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة قسم جديد
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Category Form Card -->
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
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="flex items-center justify-between border-b border-border/40 pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex size-9 items-center justify-center rounded-xl bg-brand-orange/10 text-brand-orange">
                                <FolderKanban class="size-5" />
                            </div>
                            <h2 class="text-lg font-black text-brand-green">
                                {{ editingCategory ? 'تعديل بيانات القسم' : 'إضافة قسم جديد للقائمة' }}
                            </h2>
                        </div>
                        <button
                            type="button"
                            class="rounded-full p-1 text-brand-muted hover:bg-brand-cream hover:text-brand-green"
                            @click="showForm = false"
                        >
                            ✕
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">اسم القسم <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.name"
                                name="name"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: فطائر اللحوم، مشلتت، بيتزا"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">ترتيب العرض</label>
                            <input
                                v-model="form.sort_order"
                                name="sort_order"
                                type="number"
                                min="0"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.sort_order" class="mt-1 text-xs font-semibold text-destructive">{{ form.errors.sort_order }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">وصف القسم</label>
                        <textarea
                            v-model="form.description"
                            name="description"
                            rows="2"
                            class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            placeholder="وصف مختصر للقسم يظهر للعملاء في المتجر..."
                        />
                    </div>

                    <div class="flex items-center gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2 ring-1 ring-border/50">
                            <input
                                v-model="form.is_active"
                                name="is_active"
                                type="checkbox"
                                value="1"
                                class="size-4 rounded border-border text-brand-orange focus:ring-brand-orange"
                            />
                            <span class="text-sm font-bold text-brand-green">تفعيل القسم واظهاره للعملاء</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90"
                        >
                            {{ editingCategory ? 'تحديث البيانات' : 'حفظ القسم' }}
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

        <!-- Categories List Grid -->
        <AdminEmptyState
            v-if="categories.length === 0"
            title="لا توجد أقسام مضافة بعد"
            description="قم بإضافة قسمك الأول لتبدأ في تنظيم وعرض منتجات الفطير"
            :icon="Layers"
        >
            <Can permission="categories.create">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    إضافة قسم الآن
                </button>
            </Can>
        </AdminEmptyState>

        <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="category in categories"
                :key="category.id"
                class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-border/50 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-brand-orange/40 hover:shadow-md"
            >
                <div>
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-cream text-brand-green ring-1 ring-border/50 group-hover:bg-brand-orange/10 group-hover:text-brand-orange transition duration-200">
                                <Layers class="size-5" />
                            </div>
                            <div>
                                <h3 class="font-extrabold text-brand-green group-hover:text-brand-orange transition text-lg">
                                    {{ category.name }}
                                </h3>
                                <p class="text-xs font-semibold text-brand-muted/70">
                                    ترتيب العرض: {{ category.sort_order }}
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold ring-1"
                            :class="category.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'"
                        >
                            <CheckCircle v-if="category.is_active" class="size-3" />
                            <XCircle v-else class="size-3" />
                            {{ category.is_active ? 'نشط' : 'متوقف' }}
                        </span>
                    </div>

                    <p v-if="category.description" class="mt-2 text-xs font-medium text-brand-muted line-clamp-2 leading-relaxed">
                        {{ category.description }}
                    </p>
                    <p v-else class="mt-2 text-xs font-medium text-brand-muted/50 italic">
                        لا يوجد وصف لهذا القسم
                    </p>
                </div>

                <div class="mt-6 flex items-center justify-between border-t border-border/40 pt-4">
                    <Can permission="products.view">
                        <Link
                            :href="`/admin/categories/${category.id}`"
                            class="inline-flex items-center gap-1.5 text-xs font-extrabold text-brand-green hover:text-brand-orange transition"
                        >
                            <Eye class="size-3.5" />
                            المنتجات ({{ category.products_count }})
                        </Link>
                    </Can>

                    <div class="flex items-center gap-2">
                        <Can permission="categories.update">
                            <button
                                type="button"
                                class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                                title="تعديل القسم"
                                @click="openEdit(category)"
                            >
                                <Edit3 class="size-3.5" />
                            </button>
                        </Can>
                        <Can permission="categories.delete">
                            <button
                                type="button"
                                class="inline-flex size-8 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                                title="حذف القسم"
                                @click="deleteCategory(category.id)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </Can>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

