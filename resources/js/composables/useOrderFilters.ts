import { router } from '@inertiajs/vue3';

export type OrderFilterValues = {
    status: string;
    branch_id: number | null;
    date_preset: string;
    date: string | null;
    category_id: number | null;
    unit_type: string;
    product_id: number | null;
};

export function buildOrderFilterParams(filters: Partial<OrderFilterValues>): Record<string, string | number> {
    const params: Record<string, string | number> = {};

    if (filters.status) {
        params.status = filters.status;
    }
    if (filters.branch_id) {
        params.branch_id = filters.branch_id;
    }
    if (filters.date_preset) {
        params.date_preset = filters.date_preset;
    }
    if (filters.date) {
        params.date = filters.date;
    }
    if (filters.category_id) {
        params.category_id = filters.category_id;
    }
    if (filters.unit_type) {
        params.unit_type = filters.unit_type;
    }
    if (filters.product_id) {
        params.product_id = filters.product_id;
    }

    return params;
}

export function applyOrderFilters(path: string, filters: Partial<OrderFilterValues>): void {
    router.get(path, buildOrderFilterParams(filters), { preserveState: true });
}

export function hasActiveOrderFilters(filters: OrderFilterValues): boolean {
    return filters.status !== ''
        || filters.branch_id !== null
        || filters.date_preset !== ''
        || filters.date !== null
        || filters.category_id !== null
        || filters.unit_type !== ''
        || filters.product_id !== null;
}

export const datePresetOptions = [
    { value: '', label: 'كل الأيام' },
    { value: 'today', label: 'اليوم' },
    { value: 'yesterday', label: 'أمس' },
    { value: 'week', label: 'هذا الأسبوع' },
    { value: 'month', label: 'هذا الشهر' },
];

export const unitTypeOptions = [
    { value: '', label: 'كل الوحدات' },
    { value: 'kg', label: 'كجم' },
    { value: 'piece', label: 'قطعة' },
    { value: 'box', label: 'علبة' },
];
