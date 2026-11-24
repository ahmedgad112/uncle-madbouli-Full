<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    title: string;
    description?: string;
    icon?: Component;
}>();
</script>

<template>
    <div class="rounded-3xl bg-white p-10 text-center shadow-sm ring-1 ring-border/50">
        <div
            v-if="icon"
            class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl bg-brand-cream text-brand-muted ring-1 ring-border/50"
        >
            <component :is="icon" class="size-7" />
        </div>
        <p class="font-semibold text-brand-green">{{ title }}</p>
        <p v-if="description" class="mt-1 text-sm text-brand-muted">
            {{ description }}
        </p>
        <div v-if="$slots.default" class="mt-4">
            <slot />
        </div>
    </div>
</template>
