<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="mb-6 rounded-2xl bg-white p-4 shadow-sm ring-1 ring-border/50 sm:p-5">
        <div v-if="title || $slots.actions" class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p v-if="title" class="text-sm font-bold text-brand-green">
                {{ title }}
            </p>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
        <div class="flex flex-wrap items-end gap-4">
            <slot />
        </div>
    </div>
</template>
