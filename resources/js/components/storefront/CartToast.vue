<script setup lang="ts">
import { CheckCircle2, ShoppingBag, X } from '@lucide/vue';

defineProps<{
    toast: {
        show: boolean;
        message: string;
        itemName?: string;
    };
}>();

const emit = defineEmits<{
    (e: 'close'): void;
}>();
</script>

<template>
    <teleport to="body">
        <transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 translate-y-8 scale-90"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 translate-y-8 scale-90"
        >
            <div
                v-if="toast.show"
                class="fixed bottom-[calc(5.5rem+env(safe-area-inset-bottom))] left-3 right-3 z-[55] flex max-w-sm items-center gap-2.5 rounded-xl border border-amber-400/40 bg-gradient-to-r from-brand-green to-[#173319] p-3 text-white shadow-2xl backdrop-blur-xl sm:bottom-6 sm:left-6 sm:right-auto sm:gap-3 sm:rounded-2xl sm:p-4"
            >
                <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-orange text-white shadow-md animate-bounce">
                    <ShoppingBag class="size-5" />
                </div>

                <div class="flex-1 text-right">
                    <p class="flex items-center gap-1.5 text-xs font-black text-amber-300">
                        <CheckCircle2 class="size-3.5 text-emerald-400" />
                        تمت الإضافة بنجاح ✨
                    </p>
                    <p class="mt-0.5 text-sm font-bold text-white line-clamp-1">
                        {{ toast.itemName || toast.message }}
                    </p>
                </div>

                <button
                    type="button"
                    class="rounded-lg p-1 text-white/60 hover:bg-white/10 hover:text-white transition"
                    @click="emit('close')"
                >
                    <X class="size-4" />
                </button>
            </div>
        </transition>
    </teleport>
</template>
