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

    const overviewItems: NavItem[] = [];
    if (can('dashboard.view')) {
        overviewItems.push({ title: 'لوحة التحكم', href: '/admin/dashboard', icon: LayoutGrid });
    }
    if (can('reports.view')) {
        overviewItems.push({ title: 'التقارير', href: '/admin/reports', icon: BarChart3 });
    }
    if (overviewItems.length > 0) {
        groups.push({ label: 'نظرة عامة', items: overviewItems });
    }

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
        groups.push({ label: 'المنيو والمتجر', items: catalogItems });
    }

    const ordersItems: NavItem[] = [];
    if (can('orders.view')) {
        ordersItems.push({ title: 'الطلبات', href: '/admin/orders', icon: Receipt });
    }
    if (can('codes.view')) {
        ordersItems.push({ title: 'أكواد الخصم', href: '/admin/codes', icon: Tag });
    }
    if (can('offers.view')) {
        ordersItems.push({ title: 'العروض', href: '/admin/offers', icon: Percent });
    }
    if (ordersItems.length > 0) {
        groups.push({ label: 'الطلبات والعروض', items: ordersItems });
    }

    const peopleItems: NavItem[] = [];
    if (can('customers.view')) {
        peopleItems.push({ title: 'العملاء', href: '/admin/customers', icon: UserRound });
    }
    if (can('users.view')) {
        peopleItems.push({ title: 'فريق العمل', href: '/admin/users', icon: Users });
    }
    if (can('permissions.manage')) {
        peopleItems.push({ title: 'الصلاحيات', href: '/admin/permissions', icon: Shield });
    }
    if (can('activity_log.view')) {
        peopleItems.push({ title: 'سجل النشاط', href: '/admin/activity-logs', icon: History });
    }
    if (peopleItems.length > 0) {
        groups.push({ label: 'العملاء والفريق', items: peopleItems });
    }

    const settingsItems: NavItem[] = [];
    if (can('orders.view')) {
        settingsItems.push({ title: 'إعدادات المتجر', href: '/admin/delivery-fee', icon: Truck });
    }
    if (can('call_center.access')) {
        settingsItems.push({ title: 'مركز الاتصال', href: '/call-center', icon: Headphones });
    }
    if (can('cashier.access')) {
        settingsItems.push({ title: 'الكاشير', href: '/cashier/orders', icon: Receipt });
    }
    if (can('delivery.access')) {
        settingsItems.push({ title: 'طلبات التوصيل', href: '/delivery/orders', icon: Truck });
    }
    if (can('delivery.orders.view')) {
        settingsItems.push({ title: 'ملف المندوب', href: '/delivery/profile', icon: Wallet });
    }
    if (settingsItems.length > 0) {
        groups.push({ label: 'الإعدادات والأدوات', items: settingsItems });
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
    <Sidebar
        collapsible="icon"
        variant="inset"
        side="right"
        class="border-s border-[rgba(90,56,37,0.14)] bg-[#FFFDF8]"
    >
        <SidebarHeader class="border-b border-[rgba(90,56,37,0.1)] px-2 py-3">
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

        <SidebarContent class="px-1 py-2">
            <NavMain :groups="navGroups" />
        </SidebarContent>

        <SidebarFooter class="border-t border-border/40 px-2 pt-2">
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>

