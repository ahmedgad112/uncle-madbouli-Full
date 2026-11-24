<script setup lang="ts">
import { Clock, Phone, Store } from '@lucide/vue';
import { useStorefrontService } from '@/lib/storefrontService';

const { isServiceClosed, closedMessage, workingHoursLabel, shopSettings } = useStorefrontService();
</script>

<template>
    <div
        v-if="isServiceClosed"
        class="border-b border-rose-400/30 bg-gradient-to-r from-rose-800 via-rose-700 to-rose-800 py-4 text-white"
    >
        <div class="mx-auto flex max-w-3xl flex-col items-center gap-3 px-4 text-center sm:px-6">
            <div class="flex size-12 items-center justify-center rounded-2xl bg-white/10 ring-1 ring-white/20">
                <Store class="size-6 text-amber-300" />
            </div>
            <div>
                <p class="text-base font-black tracking-wide text-amber-200 sm:text-lg">الموقع مغلق حالياً</p>
                <p class="mt-1 text-sm font-semibold text-white/90">{{ closedMessage }}</p>
            </div>
            <div class="flex flex-wrap items-center justify-center gap-x-5 gap-y-2 text-xs font-bold text-white/85 sm:text-sm">
                <span class="inline-flex items-center gap-1.5">
                    <Clock class="size-4 text-amber-300" />
                    مواعيد العمل: {{ workingHoursLabel }}
                </span>
                <span
                    v-if="shopSettings.hotline_phone"
                    class="inline-flex items-center gap-1.5"
                >
                    <Phone class="size-4 text-amber-300" />
                    الخط الساخن: {{ shopSettings.hotline_phone }}
                </span>
            </div>
        </div>
    </div>
</template>
