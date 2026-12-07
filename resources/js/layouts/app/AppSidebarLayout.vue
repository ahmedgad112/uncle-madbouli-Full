<script setup lang="ts">
import AppContent from '@/components/AppContent.vue';
import AppShell from '@/components/AppShell.vue';
import AppSidebar from '@/components/AppSidebar.vue';
import AppSidebarHeader from '@/components/AppSidebarHeader.vue';
import { Toaster } from '@/components/ui/sonner';
import type { BreadcrumbItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { TriangleAlert } from '@lucide/vue';
import { computed } from 'vue';

type LowStockAlert = {
    id: number;
    name: string;
    stock_quantity: number;
    unit_type: string;
    low_stock_threshold: number;
};

type Props = {
    breadcrumbs?: BreadcrumbItem[];
};

withDefaults(defineProps<Props>(), {
    breadcrumbs: () => [],
});

const page = usePage();
const isDeliveryPage = computed(() => page.component.startsWith('Delivery/'));
const lowStockAlerts = computed(() => (page.props.lowStockAlerts as LowStockAlert[]) ?? []);
</script>

<template>
    <div class="admin-panel-theme min-h-svh" :class="{ 'delivery-theme': isDeliveryPage }">
        <AppShell variant="sidebar">
            <AppSidebar />
            <AppContent variant="sidebar" class="overflow-x-hidden bg-[#F7F0E5]">
                <AppSidebarHeader :breadcrumbs="breadcrumbs" />
                <div
                    v-if="lowStockAlerts.length > 0"
                    class="border-b border-amber-200 bg-amber-50 px-3 py-3 sm:px-6"
                >
                    <div class="admin-page mx-auto flex max-w-7xl items-start gap-3">
                        <TriangleAlert class="mt-0.5 size-5 shrink-0 text-amber-600" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-amber-900">تنبيه مخزون منخفض</p>
                            <ul class="mt-1 space-y-0.5 text-xs text-amber-800">
                                <li v-for="alert in lowStockAlerts" :key="alert.id">
                                    {{ alert.name }} — متبقي {{ alert.stock_quantity }}
                                </li>
                            </ul>
                            <Link href="/admin/products" class="mt-2 inline-block text-xs font-semibold text-amber-900 underline">
                                إدارة المنتجات
                            </Link>
                        </div>
                    </div>
                </div>
                <div class="admin-page mx-auto w-full max-w-7xl flex-1 px-3 py-4 sm:px-6 sm:py-6 lg:py-8">
                    <slot />
                </div>
            </AppContent>
            <Toaster />
        </AppShell>
    </div>
</template>
