<script setup lang="ts">
import AdminFilterBar from '@/components/admin/AdminFilterBar.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminSearchInput from '@/components/admin/AdminSearchInput.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { ShieldCheck, Save, Shield, Plus, Pencil, Trash2, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';

type PermissionItem = {
    value: string;
    label: string;
    group: string;
};

type Role = {
    id: number;
    value: string;
    label: string;
    is_system: boolean;
    dashboard_route: string;
    requires_branch?: boolean;
};

type DashboardRoute = {
    value: string;
    label: string;
};

const props = defineProps<{
    permissions: PermissionItem[];
    roles: Role[];
    rolePermissions: Record<string, string[]>;
    dashboardRoutes: DashboardRoute[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الصلاحيات والوظائف', href: '/admin/permissions' },
        ],
    },
});

const activeRole = ref(props.roles[0]?.value ?? '');
const search = ref('');
const showCreateModal = ref(false);
const editingRole = ref<Role | null>(null);

const selected = ref<Record<string, string[]>>(
    Object.fromEntries(
        props.roles.map((role) => [role.value, [...(props.rolePermissions[role.value] ?? [])]]),
    ),
);

watch(
    () => [props.roles, props.rolePermissions],
    () => {
        selected.value = Object.fromEntries(
            props.roles.map((role) => [role.value, [...(props.rolePermissions[role.value] ?? [])]]),
        );

        if (!props.roles.some((role) => role.value === activeRole.value)) {
            activeRole.value = props.roles[0]?.value ?? '';
        }
    },
    { deep: true },
);

const saveForm = useForm({});

const createForm = useForm({
    key: '',
    label: '',
    dashboard_route: 'admin.dashboard',
    permissions: [] as string[],
});

const editForm = useForm({
    label: '',
    dashboard_route: 'admin.dashboard',
    key: '',
});

const groupedPermissions = computed(() => {
    const query = search.value.trim().toLowerCase();
    const groups: Record<string, PermissionItem[]> = {};

    for (const permission of props.permissions) {
        if (
            query !== '' &&
            !permission.label.toLowerCase().includes(query) &&
            !permission.group.toLowerCase().includes(query)
        ) {
            continue;
        }

        groups[permission.group] ??= [];
        groups[permission.group].push(permission);
    }

    return groups;
});

const allGroupedPermissions = computed(() => {
    const groups: Record<string, PermissionItem[]> = {};

    for (const permission of props.permissions) {
        groups[permission.group] ??= [];
        groups[permission.group].push(permission);
    }

    return groups;
});

const activeRoleMeta = computed(
    () => props.roles.find((role) => role.value === activeRole.value) ?? null,
);

const activeRoleLabel = computed(() => activeRoleMeta.value?.label ?? '');

const selectedCount = computed(
    () => selected.value[activeRole.value]?.length ?? 0,
);

function isChecked(role: string, permission: string): boolean {
    return selected.value[role]?.includes(permission) ?? false;
}

function toggle(role: string, permission: string, checked: boolean): void {
    const current = selected.value[role] ?? [];

    if (checked) {
        selected.value[role] = [...new Set([...current, permission])];
    } else {
        selected.value[role] = current.filter((p) => p !== permission);
    }
}

function selectAll(role: string): void {
    selected.value[role] = props.permissions.map((p) => p.value);
}

function clearAll(role: string): void {
    selected.value[role] = [];
}

function toggleCreatePermission(permission: string, checked: boolean): void {
    const current = createForm.permissions;

    if (checked) {
        createForm.permissions = [...new Set([...current, permission])];
    } else {
        createForm.permissions = current.filter((value) => value !== permission);
    }
}

function savePermissions(): void {
    saveForm
        .transform(() => ({
            role_permissions: selected.value,
        }))
        .put('/admin/permissions', {
            preserveScroll: true,
        });
}

function openCreate(): void {
    createForm.reset();
    createForm.clearErrors();
    createForm.dashboard_route = 'admin.dashboard';
    createForm.permissions = [];
    showCreateModal.value = true;
}

function submitCreate(): void {
    createForm.post('/admin/permissions/roles', {
        preserveScroll: true,
        onSuccess: () => {
            showCreateModal.value = false;
            createForm.reset();
        },
    });
}

function openEdit(role: Role): void {
    editingRole.value = role;
    editForm.clearErrors();
    editForm.label = role.label;
    editForm.dashboard_route = role.dashboard_route;
    editForm.key = role.value;
}

function submitEdit(): void {
    if (!editingRole.value) {
        return;
    }

    const payload = editingRole.value.is_system
        ? { label: editForm.label, dashboard_route: editForm.dashboard_route }
        : {
              label: editForm.label,
              dashboard_route: editForm.dashboard_route,
              key: editForm.key,
          };

    editForm.transform(() => payload).patch(`/admin/permissions/roles/${editingRole.value.id}`, {
        preserveScroll: true,
        onSuccess: () => {
            editingRole.value = null;
            editForm.reset();
        },
    });
}

function deleteRole(role: Role): void {
    if (role.is_system) {
        return;
    }

    if (!confirm(`هل أنت متأكد من حذف دور "${role.label}"؟`)) {
        return;
    }

    router.delete(`/admin/permissions/roles/${role.id}`, {
        preserveScroll: true,
    });
}
</script>

<template>
    <Head title="مصفوفة الصلاحيات والوظائف" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="مصفوفة أدوار وصلاحيات النظام"
            subtitle="إنشاء أدوار جديدة وتحديد الصفحات والإجراءات الظاهرة لكل دور"
            :icon="ShieldCheck"
            :badge="`${roles.length} أدوار`"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-4 py-2.5 text-xs font-black text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90"
                    @click="openCreate"
                >
                    <Plus class="size-4" />
                    إضافة دور جديد
                </button>
            </template>
        </AdminPageHeader>

        <form class="space-y-6" @submit.prevent="savePermissions">
            <div class="flex flex-wrap items-center gap-2 rounded-3xl border border-border/50 bg-white p-3 shadow-xs">
                <button
                    v-for="role in roles"
                    :key="role.value"
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl px-5 py-2.5 text-xs font-black transition duration-200"
                    :class="activeRole === role.value
                        ? 'bg-brand-orange text-white shadow-sm shadow-brand-orange/20 scale-102'
                        : 'bg-brand-cream/40 text-brand-green hover:bg-brand-cream hover:text-brand-orange'"
                    @click="activeRole = role.value"
                >
                    <Shield class="size-3.5" />
                    <span>{{ role.label }}</span>
                    <span
                        class="rounded-full px-2 py-0.5 text-[10px] font-black"
                        :class="activeRole === role.value ? 'bg-white/20 text-white' : 'bg-brand-orange/15 text-brand-orange'"
                    >
                        {{ (selected[role.value] ?? []).length }}
                    </span>
                </button>
            </div>

            <AdminFilterBar :title="`تحديد صلاحيات: ${activeRoleLabel}`">
                <AdminSearchInput v-model="search" placeholder="ابحث باسم الصلاحية أو القسم..." />
                <template #actions>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="activeRoleMeta"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-border/80 bg-white px-3.5 py-2 text-xs font-extrabold text-brand-green transition hover:bg-brand-cream hover:text-brand-orange shadow-2xs"
                            @click="openEdit(activeRoleMeta)"
                        >
                            <Pencil class="size-3.5" />
                            تعديل الدور
                        </button>
                        <button
                            v-if="activeRoleMeta && !activeRoleMeta.is_system"
                            type="button"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-destructive/30 bg-white px-3.5 py-2 text-xs font-extrabold text-destructive transition hover:bg-destructive/5 shadow-2xs"
                            @click="deleteRole(activeRoleMeta)"
                        >
                            <Trash2 class="size-3.5" />
                            حذف
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-border/80 bg-white px-3.5 py-2 text-xs font-extrabold text-brand-green transition hover:bg-brand-cream hover:text-brand-orange shadow-2xs"
                            @click="selectAll(activeRole)"
                        >
                            تحديد الكل
                        </button>
                        <button
                            type="button"
                            class="rounded-xl border border-border/80 bg-white px-3.5 py-2 text-xs font-extrabold text-brand-muted transition hover:bg-brand-cream shadow-2xs"
                            @click="clearAll(activeRole)"
                        >
                            إلغاء الكل
                        </button>
                    </div>
                </template>
            </AdminFilterBar>

            <div class="rounded-3xl border border-border/50 bg-white p-6 shadow-sm sm:p-8">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3 border-b border-border/40 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex size-12 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20">
                            <ShieldCheck class="size-6 stroke-[2.2]" />
                        </div>
                        <div>
                            <h2 class="text-xl font-black text-brand-green">{{ activeRoleLabel }}</h2>
                            <p class="text-xs font-semibold text-brand-muted">
                                تم تفعيل {{ selectedCount }} من إجمالي {{ permissions.length }} صلاحية لهذا الدور
                            </p>
                        </div>
                    </div>
                    <span
                        v-if="activeRoleMeta?.is_system"
                        class="rounded-full bg-brand-cream px-3 py-1 text-[10px] font-black text-brand-muted"
                    >
                        دور أساسي
                    </span>
                </div>

                <div
                    v-if="Object.keys(groupedPermissions).length === 0"
                    class="rounded-2xl bg-brand-cream/40 p-8 text-center text-sm font-semibold text-brand-muted"
                >
                    لا توجد صلاحيات مطابقة للبحث
                </div>

                <div
                    v-for="(items, group) in groupedPermissions"
                    :key="`${activeRole}-${group}`"
                    class="mb-8 last:mb-0 space-y-3"
                >
                    <h3 class="flex items-center gap-2 text-xs font-black uppercase tracking-wider text-brand-orange">
                        <span class="size-2 rounded-full bg-brand-orange" />
                        {{ group }}
                    </h3>
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <label
                            v-for="permission in items"
                            :key="`${activeRole}-${permission.value}`"
                            class="flex cursor-pointer items-center gap-3 rounded-2xl border p-3.5 text-xs transition duration-150"
                            :class="isChecked(activeRole, permission.value)
                                ? 'border-brand-orange/50 bg-brand-orange/5 ring-1 ring-brand-orange/20 shadow-2xs'
                                : 'border-border/60 bg-white hover:border-brand-orange/40 hover:bg-brand-cream/30'"
                        >
                            <input
                                type="checkbox"
                                :value="permission.value"
                                :checked="isChecked(activeRole, permission.value)"
                                class="size-4 rounded border-border text-brand-orange focus:ring-brand-orange"
                                @change="toggle(activeRole, permission.value, ($event.target as HTMLInputElement).checked)"
                            />
                            <span class="font-extrabold text-brand-green">{{ permission.label }}</span>
                        </label>
                    </div>
                </div>
            </div>

            <p v-if="saveForm.errors.role_permissions" class="text-xs font-bold text-destructive">
                {{ saveForm.errors.role_permissions }}
            </p>

            <button
                type="submit"
                :disabled="saveForm.processing"
                class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-brand-orange px-8 py-3.5 text-sm font-bold text-white shadow-md shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-98 disabled:opacity-50 sm:w-auto"
            >
                <Save class="size-5" />
                {{ saveForm.processing ? 'جاري حفظ الصلاحيات...' : 'حفظ تعديلات الصلاحيات' }}
            </button>
        </form>

        <!-- Create Role Modal -->
        <div
            v-if="showCreateModal"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="showCreateModal = false"
        >
            <div class="w-full max-w-lg rounded-3xl border border-border/50 bg-white p-6 shadow-xl">
                <div class="mb-5 flex items-center justify-between">
                    <h3 class="text-lg font-black text-brand-green">إضافة دور جديد</h3>
                    <button type="button" class="rounded-xl p-2 text-brand-muted hover:bg-brand-cream" @click="showCreateModal = false">
                        <X class="size-4" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitCreate">
                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">اسم الدور</label>
                        <input
                            v-model="createForm.label"
                            type="text"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                            placeholder="مثال: مشرف المخزن"
                            required
                        />
                        <p v-if="createForm.errors.label" class="mt-1 text-xs font-bold text-destructive">{{ createForm.errors.label }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">مفتاح الدور (إنجليزي)</label>
                        <input
                            v-model="createForm.key"
                            type="text"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                            placeholder="warehouse_manager"
                            required
                            dir="ltr"
                        />
                        <p class="mt-1 text-[10px] font-semibold text-brand-muted">حروف إنجليزية صغيرة وأرقام وشرطة سفلية فقط</p>
                        <p v-if="createForm.errors.key" class="mt-1 text-xs font-bold text-destructive">{{ createForm.errors.key }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">الصفحة الرئيسية بعد تسجيل الدخول</label>
                        <select
                            v-model="createForm.dashboard_route"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                        >
                            <option v-for="routeOption in dashboardRoutes" :key="routeOption.value" :value="routeOption.value">
                                {{ routeOption.label }}
                            </option>
                        </select>
                        <p v-if="createForm.errors.dashboard_route" class="mt-1 text-xs font-bold text-destructive">{{ createForm.errors.dashboard_route }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">الصلاحيات</label>
                        <div class="max-h-56 space-y-3 overflow-y-auto rounded-2xl border border-border/60 p-3">
                            <div v-for="(items, group) in allGroupedPermissions" :key="`create-${group}`" class="space-y-2">
                                <p class="text-[10px] font-black uppercase tracking-wider text-brand-orange">{{ group }}</p>
                                <label
                                    v-for="permission in items"
                                    :key="`create-${permission.value}`"
                                    class="flex cursor-pointer items-center gap-2 rounded-xl px-2 py-1.5 text-xs hover:bg-brand-cream/50"
                                >
                                    <input
                                        type="checkbox"
                                        :value="permission.value"
                                        :checked="createForm.permissions.includes(permission.value)"
                                        class="size-3.5 rounded border-border text-brand-orange focus:ring-brand-orange"
                                        @change="toggleCreatePermission(permission.value, ($event.target as HTMLInputElement).checked)"
                                    />
                                    <span class="font-bold text-brand-green">{{ permission.label }}</span>
                                </label>
                            </div>
                        </div>
                        <p v-if="createForm.errors.permissions" class="mt-1 text-xs font-bold text-destructive">{{ createForm.errors.permissions }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-2xl border border-border/70 px-4 py-2.5 text-xs font-black text-brand-muted hover:bg-brand-cream"
                            @click="showCreateModal = false"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            :disabled="createForm.processing"
                            class="rounded-2xl bg-brand-orange px-5 py-2.5 text-xs font-black text-white disabled:opacity-50"
                        >
                            {{ createForm.processing ? 'جاري الإنشاء...' : 'إنشاء الدور' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Edit Role Modal -->
        <div
            v-if="editingRole"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
            @click.self="editingRole = null"
        >
            <div class="w-full max-w-lg rounded-3xl border border-border/50 bg-white p-6 shadow-xl">
                <div class="mb-5 flex items-center justify-between">
                    <h3 class="text-lg font-black text-brand-green">تعديل الدور</h3>
                    <button type="button" class="rounded-xl p-2 text-brand-muted hover:bg-brand-cream" @click="editingRole = null">
                        <X class="size-4" />
                    </button>
                </div>

                <form class="space-y-4" @submit.prevent="submitEdit">
                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">اسم الدور</label>
                        <input
                            v-model="editForm.label"
                            type="text"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                            required
                        />
                        <p v-if="editForm.errors.label" class="mt-1 text-xs font-bold text-destructive">{{ editForm.errors.label }}</p>
                    </div>

                    <div v-if="!editingRole.is_system">
                        <label class="mb-1.5 block text-xs font-black text-brand-green">مفتاح الدور</label>
                        <input
                            v-model="editForm.key"
                            type="text"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                            dir="ltr"
                            required
                        />
                        <p v-if="editForm.errors.key" class="mt-1 text-xs font-bold text-destructive">{{ editForm.errors.key }}</p>
                    </div>

                    <div>
                        <label class="mb-1.5 block text-xs font-black text-brand-green">الصفحة الرئيسية بعد تسجيل الدخول</label>
                        <select
                            v-model="editForm.dashboard_route"
                            class="w-full rounded-2xl border border-border/70 bg-white px-4 py-2.5 text-sm font-semibold text-brand-green outline-none focus:border-brand-orange"
                        >
                            <option v-for="routeOption in dashboardRoutes" :key="routeOption.value" :value="routeOption.value">
                                {{ routeOption.label }}
                            </option>
                        </select>
                        <p v-if="editForm.errors.dashboard_route" class="mt-1 text-xs font-bold text-destructive">{{ editForm.errors.dashboard_route }}</p>
                    </div>

                    <div class="flex justify-end gap-2 pt-2">
                        <button
                            type="button"
                            class="rounded-2xl border border-border/70 px-4 py-2.5 text-xs font-black text-brand-muted hover:bg-brand-cream"
                            @click="editingRole = null"
                        >
                            إلغاء
                        </button>
                        <button
                            type="submit"
                            :disabled="editForm.processing"
                            class="rounded-2xl bg-brand-orange px-5 py-2.5 text-xs font-black text-white disabled:opacity-50"
                        >
                            {{ editForm.processing ? 'جاري الحفظ...' : 'حفظ التعديلات' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</template>
