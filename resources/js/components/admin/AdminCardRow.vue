<script setup lang="ts">
defineProps<{
    label: string;
}>();
</script>

<template>
    <div class="flex items-start justify-between gap-3 border-b border-border/40 py-2 text-sm last:border-0">
        <span class="shrink-0 text-brand-muted">{{ label }}</span>
        <span class="text-left font-medium text-brand-green">
            <slot />
        </span>
    </div>
</template>
