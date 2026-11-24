<script setup lang="ts">
import { MapPin, Phone } from '@lucide/vue';
import { Head, Link } from '@inertiajs/vue3';

type StorefrontBranch = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
    map_url: string | null;
};

type BranchGroup = {
    id: number | null;
    name: string;
    branches: StorefrontBranch[];
};

defineProps<{
    groups: BranchGroup[];
}>();
</script>

<template>
    <Head title="فروعنا" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">فروعنا</h1>
            <p class="page-banner__subtitle">
                اختر المحافظة الأقرب لك واتجه للفرع من الخريطة
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <div v-if="groups.length === 0" class="empty-state">
                <div class="empty-state__icon">
                    <i class="fa-solid fa-store" aria-hidden="true" />
                </div>
                <h2 class="section-title">لا توجد فروع متاحة حالياً</h2>
                <p class="section-subtitle">تصفّح المنيو واطلب أونلاين في أي وقت</p>
                <Link href="/menu" class="btn btn--primary btn--lg" style="margin-top: 12px">
                    تصفح المنيو
                </Link>
            </div>

            <div v-else class="space-y-10">
                <section v-for="group in groups" :key="group.id ?? 'other'">
                    <header class="section-header" style="margin-bottom: 20px">
                        <div class="section-header__copy">
                            <p class="section-kicker">{{ group.branches.length }} فرع</p>
                            <h2 class="section-title">{{ group.name }}</h2>
                        </div>
                    </header>

                    <div class="contact-cards">
                        <article
                            v-for="branch in group.branches"
                            :key="branch.id"
                            class="contact-item"
                            style="flex-direction: column; align-items: stretch"
                        >
                            <h3 class="text-lg font-bold" style="color: var(--color-primary)">{{ branch.name }}</h3>

                            <a
                                v-if="branch.phone"
                                :href="`tel:${branch.phone}`"
                                class="mt-3 flex items-center gap-2 text-sm font-semibold"
                                dir="ltr"
                            >
                                <Phone class="size-4 shrink-0" />
                                {{ branch.phone }}
                            </a>

                            <component
                                :is="branch.map_url ? 'a' : 'p'"
                                v-if="branch.address || branch.map_url"
                                :href="branch.map_url || undefined"
                                :target="branch.map_url ? '_blank' : undefined"
                                :rel="branch.map_url ? 'noopener noreferrer' : undefined"
                                class="mt-2 flex items-start gap-2 text-sm"
                            >
                                <MapPin class="mt-0.5 size-4 shrink-0" />
                                <span>{{ branch.address || 'عرض الموقع على الخريطة' }}</span>
                            </component>

                            <a
                                v-if="branch.map_url"
                                :href="branch.map_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn--outline btn--sm mt-4"
                            >
                                <MapPin class="size-4" />
                                فتح الموقع على الخريطة
                            </a>
                        </article>
                    </div>
                </section>
            </div>
        </div>
    </section>
</template>