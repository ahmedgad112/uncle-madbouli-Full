<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

defineProps<{
    links: PaginationLink[];
}>();
</script>

<template>
    <nav
        v-if="links.length > 3"
        class="mt-6 flex flex-wrap items-center justify-center gap-1.5"
        aria-label="التصفح بين الصفحات"
    >
        <template v-for="(link, index) in links" :key="index">
            <span
                v-if="!link.url"
                class="rounded-2xl px-3.5 py-2 text-sm text-brand-muted/60"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                preserve-scroll
                class="rounded-2xl px-4 py-2 text-sm font-semibold transition-all duration-200"
                :class="link.active
                    ? 'bg-brand-orange text-white shadow-sm shadow-brand-orange/20 ring-1 ring-brand-orange'
                    : 'bg-white text-brand-green ring-1 ring-border/60 hover:bg-brand-cream/80 hover:text-brand-orange'"
                v-html="link.label"
            />
        </template>
    </nav>
</template>

