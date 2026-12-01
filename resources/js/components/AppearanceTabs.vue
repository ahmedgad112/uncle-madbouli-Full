<script setup lang="ts">
import { Monitor, Moon, Sun } from '@lucide/vue';
import { useAppearance } from '@/composables/useAppearance';

const { appearance, updateAppearance } = useAppearance();

const tabs = [
    { value: 'light', Icon: Sun, label: 'فاتح' },
    { value: 'dark', Icon: Moon, label: 'داكن' },
    { value: 'system', Icon: Monitor, label: 'تلقائي' },
] as const;
</script>

<template>
    <div class="inline-flex flex-wrap gap-2 rounded-2xl bg-brand-cream/70 p-2 ring-1 ring-border/60">
        <button
            v-for="{ value, Icon, label } in tabs"
            :key="value"
            type="button"
            @click="updateAppearance(value)"
            :class="[
                'inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition',
                appearance === value
                    ? 'bg-brand-orange text-white shadow-sm shadow-brand-orange/20'
                    : 'text-brand-green hover:bg-white',
            ]"
        >
            <component :is="Icon" class="size-4 stroke-[2.25]" />
            <span>{{ label }}</span>
        </button>
    </div>
</template>
