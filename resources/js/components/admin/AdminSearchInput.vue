<script setup lang="ts">
import { Search, X } from '@lucide/vue';

defineProps<{
    modelValue: string;
    placeholder?: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

function clear() {
    emit('update:modelValue', '');
}
</script>

<template>
    <div class="relative min-w-[200px] flex-1 sm:max-w-sm">
        <Search class="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-brand-muted" />
        <input
            :value="modelValue"
            type="search"
            :placeholder="placeholder ?? 'بحث...'"
            class="w-full rounded-xl border border-border bg-brand-cream/30 py-2.5 pr-10 pl-10 text-sm text-brand-green transition placeholder:text-brand-muted/70 focus:border-brand-orange focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
            @input="emit('update:modelValue', ($event.target as HTMLInputElement).value)"
        />
        <button
            v-if="modelValue"
            type="button"
            class="absolute top-1/2 left-3 -translate-y-1/2 rounded-full p-0.5 text-brand-muted transition hover:bg-brand-cream hover:text-brand-green"
            @click="clear"
        >
            <X class="size-4" />
        </button>
    </div>
</template>
