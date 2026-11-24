<script setup lang="ts">
import { Star } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(defineProps<{
    rating: number;
    max?: number;
    size?: 'sm' | 'md' | 'lg';
    interactive?: boolean;
    showValue?: boolean;
}>(), {
    max: 5,
    size: 'md',
    interactive: false,
    showValue: false,
});

const emit = defineEmits<{
    'update:rating': [value: number];
}>();

const sizeClass = computed(() => {
    if (props.size === 'sm') {
        return 'size-3.5';
    }

    if (props.size === 'lg') {
        return 'size-7';
    }

    return 'size-5';
});

function starFilled(index: number): boolean {
    return index <= Math.round(props.rating);
}

function select(value: number): void {
    if (!props.interactive) {
        return;
    }

    emit('update:rating', value);
}
</script>

<template>
    <div class="inline-flex items-center gap-1.5" dir="ltr">
        <div class="inline-flex items-center gap-0.5">
            <button
                v-for="star in max"
                :key="star"
                type="button"
                class="transition"
                :class="interactive ? 'cursor-pointer hover:scale-110' : 'cursor-default'"
                :disabled="!interactive"
                :aria-label="`${star} من ${max}`"
                @click="select(star)"
            >
                <Star
                    :class="[
                        sizeClass,
                        starFilled(star) ? 'fill-amber-400 text-amber-400' : 'text-border',
                    ]"
                />
            </button>
        </div>
        <span v-if="showValue && rating > 0" class="text-sm font-bold text-brand-green">
            {{ rating.toFixed(1) }}
        </span>
    </div>
</template>
