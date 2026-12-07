<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import { Store, ExternalLink } from '@lucide/vue';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

const page = usePage();
const isDeliveryPage = computed(() => page.component.startsWith('Delivery/'));

withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);
</script>

<template>
    <header
        class="admin-topbar sticky top-0 z-30 flex h-14 shrink-0 items-center gap-3 border-b border-border/50 bg-white/90 px-3 backdrop-blur-md transition-all sm:h-16 sm:gap-4 sm:px-6"
    >
        <!-- First in RTL flex = physical right, matches sidebar/drawer side="right" -->
        <SidebarTrigger
            class="admin-sidebar-trigger shrink-0 text-brand-green hover:bg-brand-cream/80 hover:text-brand-orange"
        />

        <div class="flex min-w-0 flex-1 items-center gap-3">
            <template v-if="breadcrumbs && breadcrumbs.length > 0">
                <div class="hidden h-4 w-px shrink-0 bg-border/60 sm:block" />
                <Breadcrumbs :breadcrumbs="breadcrumbs" />
            </template>
        </div>

        <div v-if="!isDeliveryPage" class="flex shrink-0 items-center gap-2 sm:gap-3">
            <Link
                href="/admin/orders"
                class="hidden sm:inline-flex items-center gap-2 rounded-full bg-brand-orange/10 px-3 py-1.5 text-xs font-bold text-brand-orange ring-1 ring-brand-orange/20 transition hover:bg-brand-orange hover:text-white"
            >
                <span class="relative flex size-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-brand-orange opacity-75" />
                    <span class="relative inline-flex size-2 rounded-full bg-brand-orange" />
                </span>
                متابعة الطلبات
            </Link>

            <a
                href="/"
                target="_blank"
                rel="noopener"
                aria-label="زيارة المتجر"
                class="inline-flex items-center gap-1.5 rounded-xl border border-border/60 bg-brand-cream/40 px-2.5 py-1.5 text-xs font-bold text-brand-green transition hover:border-brand-orange/40 hover:bg-white hover:text-brand-orange sm:px-3"
            >
                <Store class="size-3.5 shrink-0" />
                <span class="hidden sm:inline">زيارة المتجر</span>
                <ExternalLink class="hidden size-3 opacity-60 sm:inline" />
            </a>
        </div>
    </header>
</template>
