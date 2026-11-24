<script setup lang="ts">
import { BellOff, BellRing, Volume2 } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        enabled: boolean;
        armed?: boolean;
        variant?: 'light' | 'dark';
    }>(),
    {
        armed: false,
        variant: 'light',
    },
);

const emit = defineEmits<{
    toggle: [];
}>();

const needsUnlock = computed(() => props.enabled && !props.armed);

const label = computed(() => {
    if (needsUnlock.value) {
        return 'اضغط لتفعيل الصوت';
    }

    return props.enabled ? 'صوت التنبيه مفعّل' : 'صوت التنبيه مغلق';
});
</script>

<template>
    <button
        type="button"
        :aria-pressed="enabled && armed"
        :aria-label="label"
        class="inline-flex items-center gap-2 rounded-2xl px-4 py-2 text-xs font-bold transition"
        :class="
            variant === 'dark'
                ? needsUnlock
                    ? 'animate-pulse border border-amber-400/50 bg-amber-400/20 text-amber-200 hover:bg-amber-400/30'
                    : enabled
                      ? 'border border-amber-400/40 bg-amber-400/15 text-amber-200 hover:bg-amber-400/25'
                      : 'border border-white/20 bg-white/10 text-white/80 hover:bg-white/20'
                : needsUnlock
                  ? 'animate-pulse border border-brand-orange/40 bg-brand-orange/15 text-brand-orange hover:bg-brand-orange/25'
                  : enabled
                    ? 'border border-brand-orange/30 bg-brand-orange/10 text-brand-orange hover:bg-brand-orange/15'
                    : 'border border-border bg-white text-brand-muted hover:bg-brand-cream'
        "
        @click="emit('toggle')"
    >
        <Volume2 v-if="needsUnlock" class="size-4 stroke-[2.4]" />
        <BellRing v-else-if="enabled" class="size-4 stroke-[2.4]" />
        <BellOff v-else class="size-4 stroke-[2.4]" />
        <span>{{ label }}</span>
    </button>
</template>
