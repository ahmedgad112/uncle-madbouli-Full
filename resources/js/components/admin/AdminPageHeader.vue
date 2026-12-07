<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    title: string;
    subtitle?: string;
    badge?: string;
    icon?: Component;
}>();
</script>

<template>
    <div class="admin-page-header relative mb-5 overflow-hidden rounded-[18px] border border-border/50 bg-white p-4 shadow-sm sm:mb-6 sm:rounded-3xl sm:p-6 lg:p-7">
        <div class="absolute top-0 right-0 h-1 w-full bg-gradient-to-l from-brand-orange via-brand-orange/60 to-brand-green" />

        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-start gap-3 sm:gap-4">
                <div
                    v-if="icon"
                    class="flex size-11 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-brand-orange/15 to-brand-orange/5 text-brand-orange ring-1 ring-brand-orange/20 sm:size-12"
                >
                    <component :is="icon" class="size-5 stroke-[2.2] sm:size-6" />
                </div>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                        <h1 class="text-xl font-bold tracking-tight text-brand-green sm:text-2xl lg:text-3xl">
                            {{ title }}
                        </h1>
                        <span
                            v-if="badge"
                            class="inline-flex items-center rounded-full bg-brand-orange/10 px-2.5 py-1 text-xs font-bold text-brand-orange ring-1 ring-brand-orange/20"
                        >
                            {{ badge }}
                        </span>
                    </div>
                    <p v-if="subtitle" class="mt-1 text-sm font-medium text-brand-muted/90 sm:text-base">
                        {{ subtitle }}
                    </p>
                </div>
            </div>

            <div v-if="$slots.actions" class="admin-page-header__actions flex w-full flex-wrap items-center gap-2 sm:w-auto sm:gap-3">
                <slot name="actions" />
            </div>
        </div>
    </div>
</template>
