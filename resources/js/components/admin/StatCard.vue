<script setup lang="ts">
import { TrendingDown, TrendingUp } from '@lucide/vue';
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        title: string;
        value: string | number;
        subtitle?: string;
        icon: Component;
        variant?: 'orange' | 'green' | 'amber' | 'cream' | 'blue';
        trend?: string;
        trendType?: 'up' | 'down' | 'neutral';
    }>(),
    {
        variant: 'green',
        trendType: 'up',
    },
);

const iconBgClasses = {
    orange: 'bg-[rgba(198,154,99,0.18)] text-[#8B6345]',
    green: 'bg-[rgba(90,56,37,0.1)] text-[#5A3825]',
    amber: 'bg-[#FBF6EE] text-[#8B6345]',
    cream: 'bg-[#EFE5D6] text-[#5A3825]',
    blue: 'bg-[rgba(90,56,37,0.08)] text-[#5A3825]',
};
</script>

<template>
    <article class="group relative overflow-hidden rounded-[18px] border border-[rgba(90,56,37,0.12)] bg-[#FFFDF8] p-5 shadow-[0_8px_24px_-10px_rgba(48,33,23,0.08)] transition-all duration-300 hover:-translate-y-0.5 hover:border-[rgba(198,154,99,0.4)] hover:shadow-[0_14px_32px_-12px_rgba(48,33,23,0.14)] sm:p-6">
        <div class="relative flex items-start justify-between gap-4">
            <div class="min-w-0 flex-1">
                <div class="flex items-center gap-2">
                    <p class="text-xs font-bold tracking-wide text-[#6E5544]">{{ title }}</p>
                    <span
                        v-if="trend"
                        class="inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-[11px] font-bold"
                        :class="{
                            'bg-[rgba(46,107,71,0.1)] text-[#2E6B47]': trendType === 'up',
                            'bg-[rgba(166,58,43,0.08)] text-[#A63A2B]': trendType === 'down',
                            'bg-[#FBF6EE] text-[#6E5544]': trendType === 'neutral',
                        }"
                    >
                        <TrendingUp v-if="trendType === 'up'" class="size-3" />
                        <TrendingDown v-else-if="trendType === 'down'" class="size-3" />
                        {{ trend }}
                    </span>
                </div>
                <p class="mt-2.5 truncate font-display text-2xl font-bold tracking-tight text-[#5A3825] sm:text-3xl">
                    {{ value }}
                </p>
                <p v-if="subtitle" class="mt-1.5 text-xs font-semibold text-[#6E5544]">
                    {{ subtitle }}
                </p>
            </div>
            <div
                class="flex size-12 shrink-0 items-center justify-center rounded-xl transition duration-300 group-hover:scale-105"
                :class="iconBgClasses[variant]"
            >
                <component :is="icon" class="size-6" />
            </div>
        </div>
    </article>
</template>
