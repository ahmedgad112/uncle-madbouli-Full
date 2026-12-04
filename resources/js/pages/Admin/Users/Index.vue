<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import Can from '@/components/admin/Can.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useAutoRefresh } from '@/composables/useAutoRefresh';
import { Users, Plus, Shield, Mail, Store, Edit3, Trash2, Wallet } from '@lucide/vue';
import { computed, ref } from 'vue';

type User = {
    id: number;
    name: string;
    email: string | null;
    username: string | null;
    phone: string | null;
    is_active: boolean;
    desktop_driver_id: number | null;
    role: string;
    branch: { id: number; name: string } | null;
};

type Branch = { id: number; name: string };
type Role = { value: string; label: string; requires_branch?: boolean };

const props = defineProps<{
    users: User[];
    branches: Branch[];
    roles: Role[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الموظفين', href: '/admin/users' },
        ],
    },
});

useAutoRefresh({ only: ['users', 'roles', 'branches'] });

const showForm = ref(false);
const editingUser = ref<User | null>(null);

const form = useForm({
    name: '',
    email: '',
    password: '',
    phone: '',
    role: 'call_center',
    branch_id: '' as string | number | null,
});

const selectedRole = computed(() => props.roles.find((role) => role.value === form.role));
const requiresBranch = computed(() => selectedRole.value?.requires_branch === true);
const requiresPhone = computed(() => form.role === 'delivery');

function resetForm(user: User | null = null): void {
    form.clearErrors();
    form.name = user?.name ?? '';
    form.email = user?.email ?? '';
    form.password = '';
    form.phone = user?.phone ?? '';
    form.role = user?.role ?? 'call_center';
    form.branch_id = user?.branch?.id ?? '';
}

function openCreate(): void {
    editingUser.value = null;
    resetForm();
    showForm.value = true;
}

function openEdit(user: User): void {
    editingUser.value = user;
    resetForm(user);
    showForm.value = true;
}

function submit(): void {
    const payload = {
        ...form.data(),
        branch_id: form.branch_id === '' ? null : form.branch_id,
    };

    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingUser.value) {
        form.transform(() => payload).patch(`/admin/users/${editingUser.value.id}`, options);
    } else {
        form.transform(() => payload).post('/admin/users', options);
    }
}

function deleteUser(id: number) {
    if (confirm('هل أنت متأكد من حذف هذا الموظف؟')) {
        router.delete(`/admin/users/${id}`);
    }
}

function getRoleLabel(roleValue: string): string {
    const found = props.roles.find((r) => r.value === roleValue);
    return found ? found.label : roleValue;
}
</script>

<template>
    <Head title="إدارة فريق العمل والموظفين" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="فريق العمل والموظفين"
            subtitle="إدارة حسابات الموظفين، الأدوار الوظيفية، وإسناد الكاشير للفروع"
            :icon="Users"
            :badge="`${users.length} موظف`"
        >
            <template #actions>
                <Can permission="users.create">
                    <button
                        type="button"
                        class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                        @click="openCreate"
                    >
                        <Plus class="size-4 stroke-[2.5]" />
                        إضافة موظف جديد
                    </button>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- User Form Card -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2 scale-98"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-2 scale-98"
        >
            <div v-if="showForm" class="rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/20 to-white p-6 shadow-md">
                <form class="space-y-4" @submit.prevent="submit">
                    <div v-if="form.hasErrors" class="rounded-2xl border border-destructive/30 bg-rose-50 px-4 py-3 text-sm font-bold text-destructive">
                        تعذر حفظ الموظف. راجع البيانات المطلوبة وكلمة المرور.
                    </div>

                    <div class="flex items-center justify-between border-b border-border/40 pb-3">
                        <h2 class="text-lg font-black text-brand-green">
                            {{ editingUser ? 'تعديل بيانات الموظف' : 'إضافة موظف جديد للفريق' }}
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
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">الاسم الثلاثي <span class="text-brand-orange">*</span></label>
                            <input v-model="form.name" name="name" type="text" required class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20" />
                            <p v-if="form.errors.name" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.name }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">البريد الإلكتروني <span class="text-brand-orange">*</span></label>
                            <input v-model="form.email" name="email" type="email" required class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20" dir="ltr" />
                            <p v-if="form.errors.email" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.email }}</p>
                        </div>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">
                            {{ editingUser ? 'كلمة مرور جديدة (تُترك فارغة لعدم التغيير)' : 'كلمة المرور' }}
                            <span v-if="!editingUser" class="text-brand-orange">*</span>
                        </label>
                        <input v-model="form.password" name="password" type="password" :required="!editingUser" minlength="8" class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20" />
                        <p class="mt-1 text-xs font-semibold text-brand-muted">8 أحرف على الأقل، وتحتوي على حروف وأرقام. مثال: Staff123</p>
                        <p v-if="form.errors.password" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.password }}</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">الدور الوظيفي <span class="text-brand-orange">*</span></label>
                            <select v-model="form.role" name="role" required class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20">
                                <option v-for="r in roles" :key="r.value" :value="r.value">{{ r.label }}</option>
                            </select>
                            <p v-if="form.errors.role" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.role }}</p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">
                                الفرع المخصص
                                <span v-if="requiresBranch" class="text-brand-orange">*</span>
                            </label>
                            <select v-model="form.branch_id" name="branch_id" :required="requiresBranch" class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20">
                                <option value="">{{ requiresBranch ? 'اختر الفرع' : 'بدون تحديد فرع معين' }}</option>
                                <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }}</option>
                            </select>
                            <p v-if="form.errors.branch_id" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.branch_id }}</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">
                                رقم التليفون
                                <span v-if="requiresPhone" class="text-brand-orange">*</span>
                            </label>
                            <input v-model="form.phone" name="phone" type="tel" inputmode="tel" maxlength="30" :required="requiresPhone" class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20" dir="ltr" />
                            <p v-if="requiresPhone" class="mt-1 text-xs font-semibold text-brand-muted">مطلوب لحسابات الدليفري، ويظهر في برنامج الكاشير.</p>
                            <p v-if="form.errors.phone" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.phone }}</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2">
                        <button type="submit" :disabled="form.processing" class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90 disabled:opacity-50">
                            {{ editingUser ? 'تحديث البيانات' : 'حفظ الموظف' }}
                        </button>
                        <button type="button" class="rounded-2xl border border-border bg-white px-5 py-2.5 text-sm font-bold text-brand-muted hover:bg-brand-cream" @click="showForm = false">إلغاء</button>
                    </div>
                </form>
            </div>
        </transition>

        <AdminEmptyState
            v-if="users.length === 0"
            title="لا يوجد موظفين بعد"
            description="أضف موظفيك لمنحهم صلاحية إدارة الكاشير والطلبات والكول سنتر"
            :icon="Users"
        />

        <template v-else>
            <!-- Mobile list -->
            <div class="space-y-3 md:hidden">
                <AdminRecordCard v-for="user in users" :key="user.id" :title="user.name">
                    <AdminCardRow label="البريد"><span dir="ltr">{{ user.email ?? (user.username ? '@' + user.username : '—') }}</span></AdminCardRow>
                    <AdminCardRow label="الدور الوظيفي">
                        <span class="inline-flex items-center gap-1 rounded-full bg-brand-cream px-2.5 py-0.5 text-xs font-extrabold text-brand-green">
                            <Shield class="size-3 text-brand-orange" />
                            {{ getRoleLabel(user.role) }}
                        </span>
                    </AdminCardRow>
                    <AdminCardRow v-if="user.phone" label="التليفون"><span dir="ltr">{{ user.phone }}</span></AdminCardRow>
                    <AdminCardRow label="الفرع المخصص">{{ user.branch?.name ?? '—' }}</AdminCardRow>
                    <template #actions>
                        <Link
                            v-if="user.role === 'delivery'"
                            :href="`/admin/users/${user.id}/deliveries`"
                            class="text-xs font-bold text-brand-green"
                        >
                            سجل التوصيل
                        </Link>
                        <Can permission="users.update">
                            <button type="button" class="text-xs font-bold text-brand-orange" @click="openEdit(user)">
                                تعديل
                            </button>
                        </Can>
                        <Can permission="users.delete">
                            <button type="button" class="text-xs font-bold text-rose-600" @click="deleteUser(user.id)">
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
                            <th class="px-6 py-4 text-right">بيانات الموظف</th>
                            <th class="px-6 py-4 text-right">البريد الإلكتروني</th>
                            <th class="px-6 py-4 text-right">الدور الوظيفي</th>
                            <th class="px-6 py-4 text-right">الفرع المخصص</th>
                            <th class="px-6 py-4 text-right">إجراءات</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/40">
                        <tr v-for="user in users" :key="user.id" class="transition duration-150 hover:bg-brand-cream/20">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="flex size-10 items-center justify-center rounded-2xl bg-brand-green/10 text-brand-green font-black ring-1 ring-brand-green/20">
                                        {{ user.name.charAt(0) }}
                                    </div>
                                    <span class="font-bold text-brand-green text-sm">{{ user.name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-brand-muted" dir="ltr">
                                <span class="flex items-center gap-1.5">
                                    <Mail class="size-3.5 text-brand-orange shrink-0" />
                                    {{ user.email ?? (user.username ? '@' + user.username : '—') }}
                                    <span v-if="user.desktop_driver_id" class="rounded-full bg-brand-cream px-2 py-0.5 text-[10px] font-extrabold text-brand-green ring-1 ring-brand-green/20">من البرنامج</span>
                                    <span v-if="!user.is_active" class="rounded-full bg-rose-50 px-2 py-0.5 text-[10px] font-extrabold text-rose-700 ring-1 ring-rose-200">موقوف</span>
                                </span>
                                <span v-if="user.phone" class="mt-1 block text-[11px] text-brand-muted">{{ user.phone }}</span>
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-brand-cream/80 px-3 py-1 text-xs font-extrabold text-brand-green ring-1 ring-brand-green/20">
                                    <Shield class="size-3.5 text-brand-orange" />
                                    {{ getRoleLabel(user.role) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-brand-muted">
                                <span v-if="user.branch?.name" class="flex items-center gap-1.5 text-brand-green">
                                    <Store class="size-3.5 text-brand-orange shrink-0" />
                                    {{ user.branch.name }}
                                </span>
                                <span v-else class="text-border">—</span>
                            </td>
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-2">
                                    <Link
                                        v-if="user.role === 'delivery'"
                                        :href="`/admin/users/${user.id}/deliveries`"
                                        class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-green transition hover:bg-brand-green hover:text-white"
                                        title="سجل التوصيل والأرباح"
                                    >
                                        <Wallet class="size-4" />
                                    </Link>
                                    <Can permission="users.update">
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                                            title="تعديل"
                                            @click="openEdit(user)"
                                        >
                                            <Edit3 class="size-4" />
                                        </button>
                                    </Can>
                                    <Can permission="users.delete">
                                        <button
                                            type="button"
                                            class="inline-flex size-8 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                                            title="حذف"
                                            @click="deleteUser(user.id)"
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

