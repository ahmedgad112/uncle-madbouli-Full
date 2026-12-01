<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppearanceTabs from '@/components/AppearanceTabs.vue';
import { edit } from '@/routes/appearance';

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'المظهر',
                href: edit(),
            },
        ],
    },
});
</script>

<template>
    <Head title="المظهر" />

    <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
        <div class="mb-5 border-b border-border/50 pb-4">
            <h2 class="text-lg font-black text-brand-green">مظهر الواجهة</h2>
            <p class="mt-1 text-sm font-semibold text-brand-muted">
                اختر الوضع الفاتح أو الداكن أو حسب إعدادات الجهاز
            </p>
        </div>

        <AppearanceTabs />
    </section>
</template>
