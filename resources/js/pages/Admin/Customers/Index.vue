<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import AdminFilterBar from '@/components/admin/AdminFilterBar.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import AdminSearchInput from '@/components/admin/AdminSearchInput.vue';
import Can from '@/components/admin/Can.vue';
import { show as showCustomer } from '@/actions/App/Http/Controllers/Admin/CustomerController';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { FilterX, Users, Plus, Phone, Mail, MapPin, Edit3, Trash2, ShoppingBag, Eye } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

type Customer = {
    id: number;
    name: string;
    phone: string;
    secondary_phone: string | null;
    address: string | null;
    governorate_id: number | null;
    governorate: string | null;
    area_id: number | null;
    area: string | null;
    notes: string | null;
    email: string | null;
    orders_count: number;
    reviews_count: number;
};

type Governorate = {
    id: number;
    name: string;
    delivery_fee: number;
    areas: Array<{ id: number; name: string; delivery_fee: number }>;
};

const props = defineProps<{ customers: Customer[]; governorates: Governorate[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'العملاء', href: '/admin/customers' },
        ],
    },
});

const showForm = ref(false);
const editingCustomer = ref<Customer | null>(null);
const search = ref('');

const form = useForm({
    name: '',
    phone: '',
    secondary_phone: '',
    email: '',
    address: '',
    governorate_id: '' as number | '',
    area_id: '' as number | '',
    notes: '',
});

const availableAreas = computed(
    () => props.governorates.find((governorate) => governorate.id === form.governorate_id)?.areas ?? [],
);

watch(
    () => form.governorate_id,
    () => {
        if (!availableAreas.value.some((area) => area.id === form.area_id)) {
            form.area_id = '';
        }
    },
);

function resetForm(customer: Customer | null = null): void {
    form.clearErrors();
    form.name = customer?.name ?? '';
    form.phone = customer?.phone ?? '';
    form.secondary_phone = customer?.secondary_phone ?? '';
    form.email = customer?.email ?? '';
    form.address = customer?.address ?? '';
    form.governorate_id = customer?.governorate_id ?? '';
    form.area_id = customer?.area_id ?? '';
    form.notes = customer?.notes ?? '';
}

function openCreate(): void {
    editingCustomer.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(customer: Customer): void {
    editingCustomer.value = customer;
    resetForm(customer);
    showForm.value = true;
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingCustomer.value) {
        form.put(`/admin/customers/${editingCustomer.value.id}`, options);
    } else {
        form.post('/admin/customers', options);
    }
}

const filteredCustomers = computed(() => {
    const query = search.value.trim().toLowerCase();

    if (query === '') {
        return props.customers;
    }

    return props.customers.filter((customer) =>
        customer.name.toLowerCase().includes(query) ||
        customer.phone.includes(query) ||
        (customer.secondary_phone ?? '').includes(query) ||
        (customer.email ?? '').toLowerCase().includes(query) ||
        (customer.address ?? '').toLowerCase().includes(query) ||
        (customer.governorate ?? '').toLowerCase().includes(query),
    );
});

function deleteCustomer(customer: Customer) {
    if (customer.orders_count > 0) {
        alert('لا يمكن حذف عميل له طلبات مسجلة.');
        return;
    }

    if (confirm(`هل أنت متأكد من حذف العميل "${customer.name}"؟`)) {
        router.delete(`/admin/customers/${customer.id}`);
    }
}
</script>

<template>
    <Head title="إدارة سجل العملاء" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="سجل وطلبات العملاء"
            subtitle="متابعة بيانات العملاء وعناوين التسليم وتاريخ الطلبات"
            :icon="Users"
            :badge="`${customers.length} عميل مسجل`"
        >
            <template #actions>
                <Can permission="customers.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة عميل جديد
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Customer Form -->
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
                class="rounded-3xl border border-brand-orange/30 bg-white p-6 shadow-md"
            >
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="flex items-center justify-between border-b border-border/40 pb-3">
                        <h2 class="text-lg font-black text-brand-green">
                            {{ editingCustomer ? 'تعديل بيانات العميل' : 'إضافة عميل جديد' }}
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
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">اسم العميل <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.name"
                                name="name"
                                type="text"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="اسم العميل الثلاثي..."
                            />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.name }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">رقم الهاتف <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.phone"
                                name="phone"
                                type="tel"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                dir="ltr"
                                placeholder="010XXXXXXXX"
                            />
                            <p v-if="form.errors.phone" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.phone }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">رقم هاتف ثانٍ</label>
                            <input
                                v-model="form.secondary_phone"
                                name="secondary_phone"
                                type="tel"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                dir="ltr"
                                placeholder="اختياري"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">البريد الإلكتروني</label>
                            <input
                                v-model="form.email"
                                name="email"
                                type="email"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                dir="ltr"
                                placeholder="name@example.com"
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">المحافظة</label>
                            <select
                                v-model="form.governorate_id"
                                name="governorate_id"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            >
                                <option value="">— بدون محافظة —</option>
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
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">المنطقة</label>
                            <select
                                v-model="form.area_id"
                                name="area_id"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            >
                                <option value="">— بدون منطقة —</option>
                                <option v-for="area in availableAreas" :key="area.id" :value="area.id">
                                    {{ area.name }} ({{ area.delivery_fee }} ج.م)
                                </option>
                            </select>
                            <p v-if="form.errors.area_id" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.area_id }}</p>
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">عنوان التوصيل المفضل</label>
                            <textarea
                                v-model="form.address"
                                name="address"
                                rows="2"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="المنطقة، الشارع، رقم العمارة، الشقة..."
                            />
                        </div>

                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">ملاحظات العميل الخاصّة</label>
                            <textarea
                                v-model="form.notes"
                                name="notes"
                                rows="2"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-medium text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="تفضيلات الطلب أو ملاحظات خاصة..."
                            />
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90 disabled:opacity-50"
                        >
                            {{ editingCustomer ? 'تحديث بيانات العميل' : 'حفظ بيانات العميل' }}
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

        <AdminFilterBar v-if="customers.length > 0" title="تصفية السجل">
            <template #actions>
                <button
                    v-if="search"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-border/80 bg-white px-3 py-2 text-xs font-bold text-brand-muted transition hover:bg-brand-cream hover:text-brand-orange shadow-2xs"
                    @click="search = ''"
                >
                    <FilterX class="size-3.5" />
                    إلغاء البحث
                </button>
            </template>
            <AdminSearchInput v-model="search" placeholder="ابحث باسم العميل، رقم الهاتف، أو العنوان..." />
        </AdminFilterBar>

        <AdminEmptyState
            v-if="customers.length === 0"
            title="لا يوجد عملاء مضافين"
            description="يمكنك تسجيل أول عميل هنا أو تلقائياً فور ورود طلبات"
            :icon="Users"
        />

        <AdminEmptyState
            v-else-if="filteredCustomers.length === 0"
            title="لم يتم العثور على عميل"
            description="تأكد من كتابة الاسم أو الرقم بصورة صحيحة"
            :icon="Users"
        />

        <template v-else>
            <!-- Mobile list -->
            <div class="space-y-3 md:hidden">
                <AdminRecordCard
                    v-for="customer in filteredCustomers"
                    :key="customer.id"
                    :title="customer.name"
                >
                    <AdminCardRow label="الهاتف الرئيسي">
                        <span dir="ltr" class="font-bold text-brand-orange">{{ customer.phone }}</span>
                    </AdminCardRow>
                    <AdminCardRow v-if="customer.secondary_phone" label="هاتف إضافي">
                        <span dir="ltr">{{ customer.secondary_phone }}</span>
                    </AdminCardRow>
                    <AdminCardRow v-if="customer.email" label="البريد الإلكتروني">
                        <span dir="ltr">{{ customer.email }}</span>
                    </AdminCardRow>
                    <AdminCardRow label="المحافظة">
                        {{ customer.governorate ?? '—' }}<template v-if="customer.area"> — {{ customer.area }}</template>
                    </AdminCardRow>
                    <AdminCardRow label="العنوان المفضّل">
                        {{ customer.address ?? '—' }}
                    </AdminCardRow>
                    <AdminCardRow label="إجمالي الطلبات">
                        <span class="inline-flex items-center gap-1 rounded-full bg-brand-cream px-2.5 py-0.5 font-black text-brand-green text-xs">
                            <ShoppingBag class="size-3 text-brand-orange" />
                            {{ customer.orders_count }} طلب
                        </span>
                    </AdminCardRow>
                    <AdminCardRow label="التقييمات">
                        {{ customer.reviews_count }} تقييم
                    </AdminCardRow>
                    <template #actions>
                        <Link
                            :href="showCustomer.url(customer.id)"
                            class="text-xs font-bold text-brand-green"
                        >
                            عرض البروفايل
                        </Link>
                        <Can permission="customers.update">
                            <button type="button" class="text-xs font-bold text-brand-orange" @click="openEdit(customer)">
                                تعديل
                            </button>
                        </Can>
                        <Can permission="customers.delete">
                            <button type="button" class="text-xs font-bold text-rose-600" @click="deleteCustomer(customer)">
                                حذف
                            </button>
                        </Can>
                    </template>
                </AdminRecordCard>
            </div>

            <!-- Desktop table -->
            <div class="hidden overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm md:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-border/60 bg-brand-cream/60">
                        <tr class="text-xs font-extrabold text-brand-green">
                            <th class="px-6 py-4 text-right">بيانات العميل</th>
                            <th class="px-6 py-4 text-right">أرقام التواصل</th>
                            <th class="px-6 py-4 text-right">عنوان التوصيل</th>
                            <th class="px-6 py-4 text-right">السجل والطلبات</th>
                            <th class="px-6 py-4 text-right">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/40">
                        <tr
                            v-for="customer in filteredCustomers"
                            :key="customer.id"
                            class="transition duration-150 hover:bg-brand-cream/20"
                        >
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-cream text-brand-green font-black">
                                        {{ customer.name.charAt(0) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-brand-green">{{ customer.name }}</p>
                                        <p v-if="customer.email" class="flex items-center gap-1 text-xs text-brand-muted mt-0.5" dir="ltr">
                                            <Mail class="size-3 text-brand-orange" />
                                            {{ customer.email }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-brand-green flex items-center gap-1.5" dir="ltr">
                                    <Phone class="size-3.5 text-brand-orange" />
                                    <span>{{ customer.phone }}</span>
                                </p>
                                <p v-if="customer.secondary_phone" class="text-xs text-brand-muted mt-1" dir="ltr">
                                    ثانٍ: {{ customer.secondary_phone }}
                                </p>
                            </td>
                            <td class="px-6 py-4 text-xs font-medium text-brand-muted max-w-xs">
                                <span v-if="customer.address || customer.governorate" class="flex items-start gap-1">
                                    <MapPin class="size-3.5 text-brand-orange shrink-0 mt-0.5" />
                                    <span class="line-clamp-2 leading-relaxed">
                                        <template v-if="customer.governorate">{{ customer.governorate }} — </template>
                                        <template v-if="customer.area">{{ customer.area }} — </template>
                                        {{ customer.address ?? '' }}
                                    </span>
                                </span>
                                <span v-else class="text-border">—</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-cream/80 px-3 py-1 text-xs font-extrabold text-brand-green ring-1 ring-brand-green/20">
                                        <ShoppingBag class="size-3.5 text-brand-orange" />
                                        {{ customer.orders_count }} طلب
                                    </span>
                                    <span class="text-[11px] font-bold text-brand-muted">
                                        {{ customer.reviews_count }} تقييم
                                    </span>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="showCustomer.url(customer.id)"
                                        class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-green/10 text-brand-green transition hover:bg-brand-green hover:text-white"
                                        title="عرض بروفايل العميل"
                                    >
                                        <Eye class="size-4" />
                                    </Link>
                                    <Can permission="customers.update">
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                                            title="تعديل"
                                            @click="openEdit(customer)"
                                        >
                                            <Edit3 class="size-4" />
                                        </button>
                                    </Can>
                                    <Can permission="customers.delete">
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                                            title="حذف"
                                            @click="deleteCustomer(customer)"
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

