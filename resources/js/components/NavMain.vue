<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import type { NavItem } from '@/types';

export type NavGroup = {
    label?: string;
    items: NavItem[];
};

const props = defineProps<{
    items?: NavItem[];
    groups?: NavGroup[];
}>();

const { isCurrentUrl } = useCurrentUrl();

const resolvedGroups = computed<NavGroup[]>(() => {
    if (props.groups && props.groups.length > 0) {
        return props.groups;
    }
    if (props.items && props.items.length > 0) {
        return [{ items: props.items }];
    }
    return [];
});
</script>

<template>
    <div class="space-y-4 py-1">
        <SidebarGroup v-for="(group, gIdx) in resolvedGroups" :key="gIdx" class="px-2 py-0">
            <SidebarGroupLabel
                v-if="group.label"
                class="mb-1.5 px-3 text-[10px] font-extrabold tracking-wide text-brand-muted/75"
            >
                {{ group.label }}
            </SidebarGroupLabel>
            <SidebarMenu class="gap-1">
                <SidebarMenuItem v-for="item in group.items" :key="item.title">
                    <SidebarMenuButton
                        as-child
                        :is-active="isCurrentUrl(item.href)"
                        :tooltip="item.title"
                        class="group relative flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition-all duration-200 hover:bg-brand-cream/80 hover:text-brand-orange data-[active=true]:bg-gradient-to-l data-[active=true]:from-brand-orange/15 data-[active=true]:to-brand-cream/60 data-[active=true]:font-bold data-[active=true]:text-brand-orange"
                    >
                        <Link :href="item.href" class="flex w-full items-center gap-3">
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-xl bg-brand-cream/50 text-brand-green transition duration-200 group-hover:scale-105 group-hover:text-brand-orange group-data-[active=true]:bg-brand-orange/10 group-data-[active=true]:text-brand-orange">
                                <component :is="item.icon" class="size-4 stroke-[2.2]" />
                            </span>
                            <span class="truncate">{{ item.title }}</span>
                            <span
                                v-if="isCurrentUrl(item.href)"
                                class="ms-auto h-1.5 w-1.5 rounded-full bg-brand-orange"
                            />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarGroup>
    </div>
</template>

