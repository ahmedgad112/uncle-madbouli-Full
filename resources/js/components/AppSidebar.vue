<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Headphones, History, LayoutGrid, Layers, Package, Percent, Receipt, Shield, Sparkles, Store, Tag, Truck, UserRound, Users, BarChart3, Wallet } from '@lucide/vue';
import { computed } from 'vue';
import { useCan } from '@/composables/useCan';
import AppLogo from '@/components/AppLogo.vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain, { type NavGroup } from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';
import type { User } from '@/types/auth';

const page = usePage();
const user = computed(() => page.props.auth.user as User | null);
const { can } = useCan();

const navGroups = computed<NavGroup[]>(() => {
    const groups: NavGroup[] = [];

    // Overview
    const overviewItems: NavItem[] = [];
    if (can('dashboard.view')) {
        overviewItems.push({ title: 'لوحة التحكم', href: '/admin/dashboard', icon: LayoutGrid });
    }
    if (can('reports.view')) {
        overviewItems.push({ title: 'التقارير الماليّة', href: '/admin/reports', icon: BarChart3 });
    }
    if (overviewItems.length > 0) {
        groups.push({ label: 'الرئيسية', items: overviewItems });
    }

    // Catalog & Branches
    const catalogItems: NavItem[] = [];
    if (can('categories.view')) {
        catalogItems.push({ title: 'الأقسام', href: '/admin/categories', icon: Layers });
    }
    if (can('products.view')) {
        catalogItems.push({ title: 'المنتجات', href: '/admin/products', icon: Package });
        catalogItems.push({ title: 'الإضافات', href: '/admin/addons', icon: Sparkles });
    }
    if (can('branches.view')) {
        catalogItems.push({ title: 'الفروع', href: '/admin/branches', icon: Store });
    }
    if (catalogItems.length > 0) {
        groups.push({ label: 'إدارة المتجر', items: catalogItems });
    }

    // Sales & Promotions
    const salesItems: NavItem[] = [];
    if (can('orders.view')) {
        salesItems.push({ title: 'إدارة الطلبات', href: '/admin/orders', icon: Receipt });
        salesItems.push({ title: 'إعدادات المتجر والنصوص', href: '/admin/delivery-fee', icon: Truck });
    }
    if (can('codes.view')) {
        salesItems.push({ title: 'أكواد الخصم', href: '/admin/codes', icon: Tag });
    }
    if (can('offers.view')) {
        salesItems.push({ title: 'العروض الترويجية', href: '/admin/offers', icon: Percent });
    }
    if (salesItems.length > 0) {
        groups.push({ label: 'المبيعات والتخفيضات', items: salesItems });
    }

    // People & Operations
    const opsItems: NavItem[] = [];
    if (can('customers.view')) {
        opsItems.push({ title: 'سجل العملاء', href: '/admin/customers', icon: UserRound });
    }
    if (can('users.view')) {
        opsItems.push({ title: 'فريق العمل', href: '/admin/users', icon: Users });
    }
    if (can('permissions.manage')) {
        opsItems.push({ title: 'الصلاحيات والوظائف', href: '/admin/permissions', icon: Shield });
    }
    if (can('activity_log.view')) {
        opsItems.push({ title: 'سجل النشاطات', href: '/admin/activity-logs', icon: History });
    }
    if (can('call_center.access')) {
        opsItems.push({ title: 'مركز الاتصال', href: '/call-center', icon: Headphones });
    }
    if (can('cashier.access')) {
        opsItems.push({ title: 'شاشة الكاشير', href: '/cashier/orders', icon: Receipt });
    }
    if (can('delivery.access')) {
        opsItems.push({ title: 'الطلبات', href: '/delivery/orders', icon: Truck });
    }
    if (can('delivery.orders.view')) {
        opsItems.push({ title: 'طلبات اليوم', href: '/delivery/profile', icon: Wallet });
    }
    if (opsItems.length > 0) {
        groups.push({ label: 'المستخدمون والأنشطة', items: opsItems });
    }

    return groups;
});

const footerNavItems: NavItem[] = [];

const homeHref = computed(() => {
    if (can('dashboard.view')) {
        return '/admin/dashboard';
    }
    if (can('call_center.access')) {
        return '/call-center';
    }
    if (can('cashier.access')) {
        return '/cashier/orders';
    }
    if (can('delivery.access')) {
        return '/delivery/orders';
    }

    return '/admin/dashboard';
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" side="right" class="border-s border-[rgba(90,56,37,0.14)] bg-[#FFFDF8]">
        <SidebarHeader class="border-b border-[rgba(90,56,37,0.1)] py-3">
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child class="hover:bg-transparent">
                        <Link :href="homeHref" class="flex items-center gap-3">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent class="py-2">
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter class="border-t border-border/40 pt-2">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

