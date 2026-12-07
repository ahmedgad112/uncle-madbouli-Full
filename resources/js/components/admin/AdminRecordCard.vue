<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>

<template>
    <article class="admin-surface rounded-[18px] bg-white p-4 shadow-sm ring-1 ring-border/50 sm:rounded-3xl">
        <h3 v-if="title" class="mb-3 font-bold text-brand-green">{{ title }}</h3>
        <slot />
        <div v-if="$slots.actions" class="mt-4 flex flex-wrap gap-2 border-t border-border/50 pt-3 sm:gap-3">
            <slot name="actions" />
        </div>
    </article>
</template>
