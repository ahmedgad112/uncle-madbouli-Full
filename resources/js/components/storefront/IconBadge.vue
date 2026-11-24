<script setup lang="ts">
import type { Component } from 'vue';

withDefaults(
    defineProps<{
        icon: Component;
        size?: 'sm' | 'md' | 'lg';
        variant?: 'orange' | 'green' | 'cream' | 'white';
    }>(),
    {
        size: 'md',
        variant: 'orange',
    },
);

defineOptions({ inheritAttrs: false });

const sizeClasses = {
    sm: 'size-8 rounded-lg [&_svg]:size-4',
    md: 'size-10 rounded-xl [&_svg]:size-5',
    lg: 'size-14 rounded-2xl [&_svg]:size-7',
};

const variantClasses = {
    orange: 'bg-brand-orange/15 text-brand-orange',
    green: 'bg-brand-green/10 text-brand-green',
    cream: 'bg-brand-cream text-brand-green ring-1 ring-border/60',
    white: 'bg-white/15 text-white',
};
</script>

<template>
    <div
        v-bind="$attrs"
        class="flex shrink-0 items-center justify-center"
        :class="[sizeClasses[size], variantClasses[variant], $attrs.class]"
    >
        <component :is="icon" />
    </div>
</template>
