<script setup lang="ts">
import { destroy, store, update } from '@/actions/App/Http/Controllers/Admin/BranchController';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import Can from '@/components/admin/Can.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Store, Plus, MapPin, Phone, Edit3, Trash2, CheckCircle, XCircle } from '@lucide/vue';
import { ref } from 'vue';

type Branch = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    map_url: string | null;
    governorate_id: number | null;
    governorate: string | null;
    is_active: boolean;
    orders_count: number;
};

type Governorate = {
    id: number;
    name: string;
};

defineProps<{ branches: Branch[]; governorates: Governorate[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الفروع', href: '/admin/branches' },
        ],
    },
});

const showForm = ref(false);
const editingBranch = ref<Branch | null>(null);

const form = useForm({
    name: '',
    phone: '',
    address: '',
    map_url: '',
    governorate_id: '' as number | '',
    is_active: true,
});

function resetForm(branch: Branch | null = null): void {
    form.clearErrors();
    form.name = branch?.name ?? '';
    form.phone = branch?.phone ?? '';
    form.address = branch?.address ?? '';
    form.map_url = branch?.map_url ?? '';
    form.governorate_id = branch?.governorate_id ?? '';
    form.is_active = branch?.is_active ?? true;
}

function openCreate(): void {
    editingBranch.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(branch: Branch): void {
    editingBranch.value = branch;
    resetForm(branch);
    showForm.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingBranch.value) {
        form.put(update.url(editingBranch.value.id), options);
    } else {
        form.post(store.url(), options);
    }
}

function deleteBranch(id: number) {
    if (confirm('هل أنت متأكد من حذف هذا الفرع؟')) {
        router.delete(destroy.url(id));
    }
}
</script>

<template>
    <Head title="إدارة الفروع" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="فروع الباتيسري"
            subtitle="إدارة بيانات ومواقع فروع عم مدبولي واستقبال الطلبات"
            :icon="Store"
            :badge="`${branches.length} فرع`"
        >
            <template #actions>
                <Can permission="branches.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة فرع جديد
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Branch Form Card -->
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
                            {{ editingBranch ? 'تعديل بيانات الفرع' : 'إضافة فرع جديد' }}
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
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">اسم الفرع <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.name"
                                name="name"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="مثال: فرع طنطا الرئيسي"
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">المحافظة <span class="text-brand-orange">*</span></label>
                            <select
                                v-model="form.governorate_id"
                                name="governorate_id"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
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
                            <p v-if="form.errors.governorate_id" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.governorate_id }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">رقم هاتف الفرع</label>
                            <input
                                v-model="form.phone"
                                name="phone"
                                type="tel"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                dir="ltr"
                                placeholder="010XXXXXXXX"
                            />
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">عنوان الفرع</label>
                        <textarea
                            v-model="form.address"
                            name="address"
                            rows="2"
                            class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            placeholder="تفاصيل الشارع والمدينة..."
                        />
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">لينك الموقع (GPS)</label>
                        <input
                            v-model="form.map_url"
                            name="map_url"
                            type="url"
                            dir="ltr"
                            class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            placeholder="https://maps.app.goo.gl/..."
                        />
                        <p class="mt-1 text-xs font-medium text-brand-muted">انسخ لينك الموقع من خرائط جوجل عشان العميل يفتحه مباشرة</p>
                        <p v-if="form.errors.map_url" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.map_url }}</p>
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
                            <span class="text-sm font-bold text-brand-green">تشغيل الفرع واستقبال الطلبات</span>
                        </label>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90"
                        >
                            {{ editingBranch ? 'تحديث البيانات' : 'حفظ الفرع' }}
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
            v-if="branches.length === 0"
            title="لا توجد فروع مضافة"
            description="قم بإضافة فرعك الأول لإسناد الطلبات وتنظيم التوصيل"
            :icon="Store"
        >
            <Can permission="branches.create">
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    إضافة فرع الآن
                </button>
            </Can>
        </AdminEmptyState>

        <div v-else class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="branch in branches"
                :key="branch.id"
                class="group relative flex flex-col justify-between overflow-hidden rounded-3xl border border-border/50 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-brand-orange/40 hover:shadow-md"
            >
                <div>
                    <div class="mb-3 flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="flex size-11 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green ring-1 ring-brand-green/20 group-hover:bg-brand-orange/10 group-hover:text-brand-orange transition duration-200">
                                <Store class="size-5 stroke-[2.2]" />
                            </div>
                            <div>
                                <h3 class="font-extrabold text-brand-green group-hover:text-brand-orange transition text-lg">
                                    {{ branch.name }}
                                </h3>
                                <p class="text-xs font-semibold text-brand-muted">
                                    <template v-if="branch.governorate">{{ branch.governorate }} · </template>
                                    {{ branch.orders_count }} طلب مسجل
                                </p>
                            </div>
                        </div>

                        <span
                            class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-bold ring-1"
                            :class="branch.is_active ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'"
                        >
                            <CheckCircle v-if="branch.is_active" class="size-3" />
                            <XCircle v-else class="size-3" />
                            {{ branch.is_active ? 'نشط' : 'متوقف' }}
                        </span>
                    </div>

                    <div class="mt-4 space-y-2 text-xs font-semibold text-brand-muted">
                        <p v-if="branch.phone" class="flex items-center gap-2 text-brand-green" dir="ltr">
                            <Phone class="size-3.5 text-brand-orange shrink-0" />
                            <span>{{ branch.phone }}</span>
                        </p>
                        <p v-if="branch.address" class="flex items-start gap-2">
                            <MapPin class="size-3.5 text-brand-orange shrink-0 mt-0.5" />
                            <span class="leading-relaxed">{{ branch.address }}</span>
                        </p>
                        <a
                            v-if="branch.map_url"
                            :href="branch.map_url"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-brand-orange hover:underline"
                        >
                            <MapPin class="size-3.5 shrink-0" />
                            فتح الموقع على الخريطة
                        </a>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-2 border-t border-border/40 pt-4">
                    <Can permission="branches.update">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                            title="تعديل بيانات الفرع"
                            @click="openEdit(branch)"
                        >
                            <Edit3 class="size-4" />
                        </button>
                    </Can>
                    <Can permission="branches.delete">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                            title="حذف الفرع"
                            @click="deleteBranch(branch.id)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </Can>
                </div>
            </div>
        </div>
    </div>
</template>

