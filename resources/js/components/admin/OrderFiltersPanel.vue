<script setup lang="ts">
import AdminDateInput from '@/components/admin/AdminDateInput.vue';
import AdminFieldSelect from '@/components/admin/AdminFieldSelect.vue';
import AdminFilterBar from '@/components/admin/AdminFilterBar.vue';
import {
    applyOrderFilters,
    datePresetOptions,
    hasActiveOrderFilters,
    type OrderFilterValues,
    unitTypeOptions,
} from '@/composables/useOrderFilters';
import { FilterX } from '@lucide/vue';
import { computed } from 'vue';

type Branch = { id: number; name: string };
type Category = { id: number; name: string };
type Product = { id: number; name: string };
type Status = { value: string; label: string };

const props = defineProps<{
    path: string;
    filters: OrderFilterValues;
    branches: Branch[];
    categories: Category[];
    products: Product[];
    statuses: Status[];
    title?: string;
}>();

const active = computed(() => hasActiveOrderFilters(props.filters));

function update(partial: Partial<OrderFilterValues>) {
    applyOrderFilters(props.path, { ...props.filters, ...partial });
}

function onDatePresetChange(value: string) {
    update({ date_preset: value, date: value !== '' ? null : props.filters.date });
}

function onDateChange(value: string) {
    update({ date: value || null, date_preset: value ? '' : props.filters.date_preset });
}

function clearFilters() {
    applyOrderFilters(props.path, {
        status: '',
        branch_id: null,
        date_preset: '',
        date: null,
        category_id: null,
        unit_type: '',
        product_id: null,
    });
}
</script>

<template>
    <AdminFilterBar :title="title ?? 'تصفية'">
        <template #actions>
            <button
                v-if="active"
                type="button"
                class="inline-flex items-center gap-1.5 rounded-xl border border-border px-3 py-2 text-xs font-semibold text-brand-muted transition hover:bg-brand-cream hover:text-brand-green"
                @click="clearFilters"
            >
                <FilterX class="size-3.5" />
                مسح الفلاتر
            </button>
        </template>

        <AdminFieldSelect
            label="الفترة"
            :model-value="filters.date_preset"
            @update:model-value="onDatePresetChange"
        >
            <option v-for="option in datePresetOptions" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </AdminFieldSelect>

        <AdminDateInput
            label="يوم محدد"
            :model-value="filters.date ?? ''"
            @update:model-value="onDateChange"
        />

        <AdminFieldSelect
            label="حالة الطلب"
            :model-value="filters.status"
            @update:model-value="update({ status: $event })"
        >
            <option value="">كل الحالات</option>
            <option v-for="s in statuses" :key="s.value" :value="s.value">
                {{ s.label }}
            </option>
        </AdminFieldSelect>

        <AdminFieldSelect
            label="الفرع"
            :model-value="filters.branch_id ?? ''"
            @update:model-value="update({ branch_id: $event ? Number($event) : null })"
        >
            <option value="">كل الفروع</option>
            <option v-for="b in branches" :key="b.id" :value="b.id">
                {{ b.name }}
            </option>
        </AdminFieldSelect>

        <AdminFieldSelect
            label="قسم المنتج"
            :model-value="filters.category_id ?? ''"
            @update:model-value="update({ category_id: $event ? Number($event) : null })"
        >
            <option value="">كل الأقسام</option>
            <option v-for="c in categories" :key="c.id" :value="c.id">
                {{ c.name }}
            </option>
        </AdminFieldSelect>

        <AdminFieldSelect
            label="نوع الوحدة"
            :model-value="filters.unit_type"
            @update:model-value="update({ unit_type: $event })"
        >
            <option v-for="option in unitTypeOptions" :key="option.value" :value="option.value">
                {{ option.label }}
            </option>
        </AdminFieldSelect>

        <AdminFieldSelect
            label="منتج محدد"
            :model-value="filters.product_id ?? ''"
            @update:model-value="update({ product_id: $event ? Number($event) : null })"
        >
            <option value="">كل المنتجات</option>
            <option v-for="p in products" :key="p.id" :value="p.id">
                {{ p.name }}
            </option>
        </AdminFieldSelect>
    </AdminFilterBar>
</template>
