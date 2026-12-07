<script setup lang="ts">
defineProps<{
    title?: string;
}>();
</script>

<template>
    <div class="admin-surface mb-5 rounded-[18px] bg-white p-4 shadow-sm ring-1 ring-border/50 sm:mb-6 sm:rounded-2xl sm:p-5">
        <div v-if="title || $slots.actions" class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <p v-if="title" class="text-sm font-bold text-brand-green">
                {{ title }}
            </p>
            <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
                <slot name="actions" />
            </div>
        </div>
        <div class="flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-end sm:gap-4">
            <slot />
        </div>
    </div>
</template>
