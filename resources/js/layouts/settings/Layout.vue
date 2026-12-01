<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { KeyRound, Palette, UserRound } from '@lucide/vue';
import { Separator } from '@/components/ui/separator';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import { edit as editAppearance } from '@/routes/appearance';
import { edit as editProfile } from '@/routes/profile';
import { edit as editSecurity } from '@/routes/security';
import type { NavItem } from '@/types';

const sidebarNavItems: NavItem[] = [
    {
        title: 'الحساب',
        href: editProfile(),
        icon: UserRound,
    },
    {
        title: 'الأمان',
        href: editSecurity(),
        icon: KeyRound,
    },
    {
        title: 'المظهر',
        href: editAppearance(),
        icon: Palette,
    },
];

const { isCurrentOrParentUrl } = useCurrentUrl();
</script>

<template>
    <div class="space-y-6 px-4 py-6 sm:px-6">
        <header class="space-y-1">
            <h1 class="text-2xl font-black text-brand-green">إعدادات الحساب</h1>
            <p class="text-sm font-semibold text-brand-muted">
                عدّل بياناتك وكلمة المرور، أو راجع إعدادات الأمان والمظهر
            </p>
        </header>

        <div class="flex flex-col gap-6 lg:flex-row lg:gap-8">
            <aside class="w-full shrink-0 lg:w-56">
                <nav
                    class="flex gap-2 overflow-x-auto rounded-3xl border border-border/60 bg-white p-2 shadow-sm lg:flex-col lg:overflow-visible"
                    aria-label="أقسام الإعدادات"
                >
                    <Link
                        v-for="item in sidebarNavItems"
                        :key="toUrl(item.href)"
                        :href="item.href"
                        class="inline-flex min-w-max items-center gap-2 rounded-2xl px-4 py-2.5 text-sm font-bold transition"
                        :class="
                            isCurrentOrParentUrl(item.href)
                                ? 'bg-brand-orange text-white shadow-sm shadow-brand-orange/20'
                                : 'text-brand-green hover:bg-brand-cream'
                        "
                    >
                        <component :is="item.icon" class="size-4 stroke-[2.25]" />
                        {{ item.title }}
                    </Link>
                </nav>
            </aside>

            <Separator class="lg:hidden" />

            <div class="min-w-0 flex-1">
                <section class="max-w-2xl space-y-6">
                    <slot />
                </section>
            </div>
        </div>
    </div>
</template>
