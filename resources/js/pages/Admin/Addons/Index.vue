<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import Can from '@/components/admin/Can.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Sparkles, Plus, Edit3, Trash2, CheckCircle, XCircle } from '@lucide/vue';
import { ref } from 'vue';

type Addon = {
    id: number;
    name: string;
    price: number;
    sort_order: number;
    is_active: boolean;
};

defineProps<{ addons: Addon[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الإضافات', href: '/admin/addons' },
        ],
    },
});

const showForm = ref(false);
const editingAddon = ref<Addon | null>(null);

const form = useForm({
    name: '',
    price: '',
    sort_order: 0,
    is_active: true,
});

function resetForm(addon: Addon | null = null): void {
    form.clearErrors();
    form.name = addon?.name ?? '';
    form.price = addon ? String(addon.price) : '';
    form.sort_order = addon?.sort_order ?? 0;
    form.is_active = addon?.is_active ?? true;
}

function openCreate(): void {
    editingAddon.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(addon: Addon): void {
    editingAddon.value = addon;
    resetForm(addon);
    showForm.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingAddon.value) {
        form.put(`/admin/addons/${editingAddon.value.id}`, options);
    } else {
        form.post('/admin/addons', options);
    }
}

function deleteAddon(id: number): void {
    if (confirm('هل أنت متأكد من حذف هذه الإضافة؟')) {
        router.delete(`/admin/addons/${id}`, { preserveScroll: true });
    }
}
</script>

<template>
    <Head title="إدارة الإضافات" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="إضافات المنتجات"
            subtitle="الإضافات اللي العميل يقدر يختارها مع الصنف في المتجر (زي جبنة إضافية أو صوص)"
            :icon="Sparkles"
            :badge="`${addons.length} إضافة`"
        >
            <template #actions>
                <Can permission="products.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة إضافة جديدة
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2"
            enter-to-class="opacity-100 translate-y-0"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0"
            leave-to-class="opacity-0 -translate-y-2"
        >
            <div
                v-if="showForm"
                class="rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/20 to-white p-6 shadow-md"
            >
                <form class="space-y-5" @submit.prevent="submit">
                    <div class="flex items-center justify-between border-b border-border/40 pb-4">
                        <div class="flex items-center gap-2.5">
                            <div class="flex size-9 items-center justify-center rounded-xl bg-brand-orange/10 text-brand-orange">
                                <Sparkles class="size-5" />
                            </div>
                            <h2 class="text-lg font-black text-brand-green">
                                {{ editingAddon ? 'تعديل الإضافة' : 'إضافة إضافة جديدة' }}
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

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div class="sm:col-span-1">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">اسم الإضافة <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.name"
                                name="name"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: جبنة موتزاريلا إضافية"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-semibold text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">السعر (جنية) <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.price"
                                name="price"
                                type="number"
                                step="0.01"
                                min="0.01"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-black text-brand-orange transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.price" class="mt-1 text-xs font-semibold text-destructive">{{ form.errors.price }}</p>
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

                    <div class="flex items-center gap-3">
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2 ring-1 ring-border/50">
                            <input
                                v-model="form.is_active"
                                name="is_active"
                                type="checkbox"
                                value="1"
                                class="size-4 rounded border-border text-brand-orange focus:ring-brand-orange"
                            />
                            <span class="text-sm font-bold text-brand-green">تفعيل الإضافة وإظهارها للعملاء</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90"
                        >
                            {{ editingAddon ? 'تحديث البيانات' : 'حفظ الإضافة' }}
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
            v-if="addons.length === 0"
            title="لا توجد إضافات بعد"
            description="أضف الإضافات اللي العميل يقدر يطلبها مع المنتجات، زي الجبنة أو الصوص"
            :icon="Sparkles"
        >
            <Can permission="products.create">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    إضافة أول إضافة
                </button>
            </Can>
        </AdminEmptyState>

        <div v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="addon in addons"
                :key="addon.id"
                class="flex items-center justify-between gap-3 rounded-3xl border border-border/50 bg-white p-5 shadow-sm transition hover:border-brand-orange/40"
            >
                <div class="min-w-0">
                    <h3 class="truncate font-extrabold text-brand-green">{{ addon.name }}</h3>
                    <p class="mt-1 text-sm font-black text-brand-orange">{{ addon.price }} جنيه</p>
                    <p class="text-xs font-semibold text-brand-muted/70">ترتيب العرض: {{ addon.sort_order }}</p>
                    <span
                        class="mt-2 inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold ring-1"
                        :class="addon.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'"
                    >
                        <CheckCircle v-if="addon.is_active" class="size-3" />
                        <XCircle v-else class="size-3" />
                        {{ addon.is_active ? 'نشطة' : 'متوقفة' }}
                    </span>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    <Can permission="products.update">
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                            title="تعديل الإضافة"
                            @click="openEdit(addon)"
                        >
                            <Edit3 class="size-3.5" />
                        </button>
                    </Can>
                    <Can permission="products.delete">
                        <button
                            type="button"
                            class="inline-flex size-8 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                            title="حذف الإضافة"
                            @click="deleteAddon(addon.id)"
                        >
                            <Trash2 class="size-3.5" />
                        </button>
                    </Can>
                </div>
            </div>
        </div>
    </div>
</template>
