<script setup lang="ts">
import { Eye, EyeOff } from '@lucide/vue';
import { computed, ref } from 'vue';

defineOptions({ inheritAttrs: false });

const props = withDefaults(
    defineProps<{
        name: string;
        modelValue: string;
        placeholder?: string;
        required?: boolean;
        valid?: boolean;
        invalid?: boolean;
        autocomplete?: string;
    }>(),
    {
        placeholder: '••••••••',
        required: false,
        valid: false,
        invalid: false,
        autocomplete: 'new-password',
    },
);

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();

const visible = ref(false);

const inputClass = computed(() => {
    if (props.invalid) {
        return 'border-red-400 focus:border-red-500 focus:ring-red-500/20';
    }

    if (props.valid) {
        return 'border-emerald-400 focus:border-emerald-500 focus:ring-emerald-500/20';
    }

    return 'border-amber-200 focus:border-brand-orange focus:ring-brand-orange/20';
});
</script>

<template>
    <div class="relative" dir="ltr">
        <input
            :name="name"
            :value="modelValue"
            :type="visible ? 'text' : 'password'"
            :placeholder="placeholder"
            :required="required"
            :autocomplete="autocomplete"
            class="w-full rounded-xl border bg-white/80 py-2.5 pr-11 pl-3 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:ring-2 focus:outline-none sm:rounded-2xl sm:py-3.5 sm:pr-12 sm:pl-4 sm:text-base"
            :class="inputClass"
            v-bind="$attrs"
            @input="
                emit(
                    'update:modelValue',
                    ($event.target as HTMLInputElement).value,
                )
            "
        />
        <button
            type="button"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-brand-muted transition hover:text-brand-green focus-visible:text-brand-green focus-visible:outline-none"
            :aria-label="visible ? 'إخفاء كلمة المرور' : 'إظهار كلمة المرور'"
            :tabindex="-1"
            @click="visible = !visible"
        >
            <EyeOff v-if="visible" class="size-4" />
            <Eye v-else class="size-4" />
        </button>
    </div>
</template>
