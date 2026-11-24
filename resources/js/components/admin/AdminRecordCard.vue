<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>

<template>
    <article class="rounded-3xl bg-white p-4 shadow-sm ring-1 ring-border/50">
        <h3 v-if="title" class="mb-3 font-bold text-brand-green">{{ title }}</h3>
        <slot />
        <div v-if="$slots.actions" class="mt-4 flex flex-wrap gap-3 border-t border-border/50 pt-3">
            <slot name="actions" />
        </div>
    </article>
</template>
