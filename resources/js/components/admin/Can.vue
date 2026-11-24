<script setup lang="ts">
import { useCan } from '@/composables/useCan';
import { computed } from 'vue';

const props = defineProps<{
    permission?: string;
    any?: string[];
}>();

const { can, canAny } = useCan();

const allowed = computed(() => {
    if (props.any?.length) {
        return canAny(props.any);
    }

    if (props.permission) {
        return can(props.permission);
    }

    return true;
});
</script>

<template>
    <slot v-if="allowed" />
</template>
