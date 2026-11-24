<script setup lang="ts">
defineProps<{
    label: string;
    modelValue?: string | number;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

function onChange(event: Event) {
    emit('update:modelValue', (event.target as HTMLSelectElement).value);
}
</script>

<template>
    <div class="min-w-[160px] flex-1 sm:max-w-xs">
        <label class="mb-1.5 block text-xs font-semibold text-brand-muted">
            {{ label }}
        </label>
        <select
            :value="modelValue ?? ''"
            class="w-full rounded-xl border border-border bg-brand-cream/30 px-3 py-2.5 text-sm text-brand-green transition focus:border-brand-orange focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
            @change="onChange"
        >
            <slot />
        </select>
    </div>
</template>
