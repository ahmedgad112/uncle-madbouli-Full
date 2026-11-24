<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import AdminFieldSelect from '@/components/admin/AdminFieldSelect.vue';
import AdminFilterBar from '@/components/admin/AdminFilterBar.vue';
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminPagination from '@/components/admin/AdminPagination.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import { activityActionLabel } from '@/lib/activityLogLabels';
import { Head, router } from '@inertiajs/vue3';
import { ClipboardList, FilterX, History, User, Clock, Globe, ShieldAlert } from '@lucide/vue';
import { computed } from 'vue';

type LogUser = {
    id: number;
    name: string;
    email: string;
    role: string;
};

type ActivityLog = {
    id: number;
    action: string;
    description: string;
    properties: Record<string, unknown> | null;
    ip_address: string | null;
    created_at: string | null;
    user: LogUser | null;
};

type PaginatedLogs = {
    data: ActivityLog[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
};

const props = defineProps<{
    logs: PaginatedLogs;
    actions: string[];
    filters: { action: string };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'سجل الأنشطة', href: '/admin/activity-logs' },
        ],
    },
});

const hasActiveFilters = computed(() => props.filters.action !== '');

function applyFilter(action: string) {
    router.get('/admin/activity-logs', { action: action || undefined }, { preserveState: true });
}

function clearFilters() {
    router.get('/admin/activity-logs', {}, { preserveState: true });
}

function formatDate(value: string | null): string {
    if (!value) return '';
    return new Date(value).toLocaleString('ar-EG', {
        day: 'numeric',
        month: 'short',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
}
</script>

<template>
    <Head title="سجل العمليات والأنشطة" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="سجل العمليات والأنشطة"
            subtitle="متابعة دقيقة لكل إجراء وحركة تم تنفيذها في النظام بواسطة الموظفين"
            :icon="History"
            :badge="`${logs.data.length} سجل معروض`"
        />

        <AdminFilterBar title="تصفية العمليات المسجلة">
            <template #actions>
                <button
                    v-if="hasActiveFilters"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-border/80 bg-white px-3 py-2 text-xs font-bold text-brand-muted transition hover:bg-brand-cream hover:text-brand-orange shadow-2xs"
                    @click="clearFilters"
                >
                    <FilterX class="size-3.5" />
                    إلغاء الفلتر
                </button>
            </template>

            <AdminFieldSelect
                label="نوع الإجراء"
                :model-value="filters.action"
                @update:model-value="applyFilter"
            >
                <option value="">جميع الأنشطة والإجراءات</option>
                <option v-for="action in actions" :key="action" :value="action">
                    {{ activityActionLabel(action) }}
                </option>
            </AdminFieldSelect>
        </AdminFilterBar>

        <AdminEmptyState
            v-if="logs.data.length === 0"
            title="لا توجد سجلات مسجلة"
            :description="hasActiveFilters ? 'جرّب تغيير الفلتر المختارة' : 'الأنشطة الجديدة تظهر هنا فور حدوثها'"
            :icon="ClipboardList"
        />

        <template v-else>
            <!-- Mobile list -->
            <div class="space-y-3 md:hidden">
                <AdminRecordCard
                    v-for="log in logs.data"
                    :key="log.id"
                    :title="log.description"
                >
                    <AdminCardRow label="الإجراء">
                        <span class="rounded-full bg-brand-orange/10 px-2.5 py-0.5 text-xs font-bold text-brand-orange ring-1 ring-brand-orange/20">
                            {{ activityActionLabel(log.action) }}
                        </span>
                    </AdminCardRow>
                    <AdminCardRow label="المستخدم">
                        <span class="font-bold text-brand-green">{{ log.user?.name ?? 'النظام / تلقائي' }}</span>
                    </AdminCardRow>
                    <AdminCardRow label="تاريخ العملية">{{ formatDate(log.created_at) }}</AdminCardRow>
                    <AdminCardRow v-if="log.ip_address" label="عنوان IP">
                        <span dir="ltr" class="font-mono text-xs">{{ log.ip_address }}</span>
                    </AdminCardRow>
                </AdminRecordCard>
            </div>

            <!-- Desktop table -->
            <div class="hidden overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm md:block">
                <table class="w-full text-sm">
                    <thead class="border-b border-border/60 bg-brand-cream/60">
                        <tr class="text-xs font-extrabold text-brand-green">
                            <th class="px-6 py-4 text-right">وصف العمليّة</th>
                            <th class="px-6 py-4 text-right">نوع الإجراء</th>
                            <th class="px-6 py-4 text-right">المستخدم / الفاعل</th>
                            <th class="px-6 py-4 text-right">التوقيت والتاريخ</th>
                            <th class="px-6 py-4 text-right">عنوان IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border/40">
                        <tr v-for="log in logs.data" :key="log.id" class="transition duration-150 hover:bg-brand-cream/20">
                            <td class="px-6 py-4 font-bold text-brand-green max-w-sm leading-relaxed">
                                {{ log.description }}
                            </td>
                            <td class="px-6 py-4">
                                <span class="inline-flex items-center gap-1 rounded-full bg-brand-cream/80 px-3 py-1 text-xs font-extrabold text-brand-green ring-1 ring-brand-green/20">
                                    {{ activityActionLabel(log.action) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 font-bold text-brand-green text-xs">
                                <span v-if="log.user?.name" class="flex items-center gap-1.5">
                                    <User class="size-3.5 text-brand-orange shrink-0" />
                                    {{ log.user.name }}
                                </span>
                                <span v-else class="text-brand-muted/70 font-semibold">— النظام</span>
                            </td>
                            <td class="px-6 py-4 text-xs font-semibold text-brand-muted">
                                <span class="flex items-center gap-1.5">
                                    <Clock class="size-3.5 text-brand-orange shrink-0" />
                                    {{ formatDate(log.created_at) }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-xs font-mono font-bold text-brand-muted" dir="ltr">
                                <span v-if="log.ip_address" class="flex items-center gap-1">
                                    <Globe class="size-3 text-brand-green shrink-0" />
                                    {{ log.ip_address }}
                                </span>
                                <span v-else class="text-border">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <AdminPagination :links="logs.links" />
    </div>
</template>

