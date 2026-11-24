<script setup lang="ts">
import {
    BadgeCheck,
    ChefHat,
    LayoutDashboard,
    Sparkles,
    Store,
} from '@lucide/vue';
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import IconBadge from '@/components/storefront/IconBadge.vue';

defineProps<{
    title?: string;
    description?: string;
}>();

const features = [
    {
        icon: LayoutDashboard,
        title: 'لوحة تحكم',
        desc: 'إحصائيات ومتابعة يومية',
    },
    {
        icon: ChefHat,
        title: 'إدارة الطلبات',
        desc: 'كول سنتر وكاشير وتوزيع',
    },
    {
        icon: BadgeCheck,
        title: 'صلاحيات آمنة',
        desc: 'وصول حسب دور الموظف',
    },
];
</script>

<template>
    <div class="admin-auth-theme min-h-svh lg:grid lg:grid-cols-2">
        <div class="flex flex-col justify-center px-6 py-10 sm:px-10 lg:px-16 xl:px-20">
            <div class="mx-auto w-full max-w-md">
                <div class="mb-8 flex flex-col items-center gap-3 text-center lg:items-start lg:text-right">
                    <AppLogoIcon
                        class="size-14 rounded-2xl object-cover shadow-lg lg:hidden"
                    />
                    <div>
                        <h1 class="text-2xl font-bold text-brand-green sm:text-3xl">
                            {{ title }}
                        </h1>
                        <p v-if="description" class="mt-2 text-sm text-brand-muted">
                            {{ description }}
                        </p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-3xl bg-white p-6 shadow-lg ring-1 ring-border/50 sm:p-8">
                    <slot />
                </div>

                <p class="mt-6 text-center text-sm text-brand-muted lg:text-right">
                    <Link href="/" class="inline-flex items-center gap-1.5 font-semibold text-brand-orange transition hover:underline">
                        <Store class="size-4" />
                        العودة للمتجر
                    </Link>
                </p>
            </div>
        </div>

        <div
            class="relative hidden overflow-hidden bg-[#5A3825] lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16"
        >
            <div class="absolute inset-0 opacity-30">
                <div class="absolute -top-24 -left-24 size-96 rounded-full bg-[#C69A63] blur-3xl" />
                <div class="absolute -bottom-24 -right-24 size-72 rounded-full bg-white blur-3xl" />
            </div>

            <div class="relative z-10">
                <div class="flex items-center gap-3">
                    <AppLogoIcon
                        class="size-12 rounded-2xl object-cover shadow-md"
                    />
                    <div>
                        <p class="text-lg font-bold text-white">عم مدبولي</p>
                        <p class="text-sm text-white/70">نظام إدارة الموظفين</p>
                    </div>
                </div>
            </div>

            <div class="relative z-10 space-y-8">
                <div>
                    <span class="mb-4 inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-sm font-semibold text-[#C69A63]">
                        <Sparkles class="size-4" />
                        لوحة التحكم
                    </span>
                    <h2 class="text-3xl font-bold leading-tight text-white xl:text-4xl">
                        إدارة الطلبات والفروع<br />من مكان واحد
                    </h2>
                    <p class="mt-4 max-w-md text-base leading-relaxed text-white/75">
                        سجّل دخولك كمدير، موظف كول سنتر، أو كاشير للوصول إلى لوحتك حسب صلاحياتك.
                    </p>
                </div>

                <ul class="space-y-4">
                    <li
                        v-for="feature in features"
                        :key="feature.title"
                        class="flex items-center gap-4"
                    >
                        <IconBadge :icon="feature.icon" variant="white" />
                        <div>
                            <p class="font-bold text-white">{{ feature.title }}</p>
                            <p class="text-sm text-white/65">{{ feature.desc }}</p>
                        </div>
                    </li>
                </ul>
            </div>

            <p class="relative z-10 text-sm text-white/50">
                © {{ new Date().getFullYear() }} عم مدبولي
            </p>
        </div>
    </div>
</template>
