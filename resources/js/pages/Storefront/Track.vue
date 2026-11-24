<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps<{
    orderNumber?: string | null;
    lookupUrl: string;
    loginUrl: string;
    isAuthenticated: boolean;
}>();

const orderInput = ref(props.orderNumber ?? '');

function lookupOrder(): void {
    const value = orderInput.value.trim();

    if (!props.isAuthenticated) {
        router.visit(props.loginUrl);
        return;
    }

    if (value === '') {
        router.visit(props.lookupUrl);
        return;
    }

    router.visit(`${props.lookupUrl}?q=${encodeURIComponent(value)}`);
}
</script>

<template>
    <Head title="تتبع طلبك | عم مدبولي" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">تتبع طلبك</h1>
            <p class="page-banner__subtitle">
                تابع حالة طلبك لحظة بلحظة — من التأكيد إلى الخبز والتوصيل الساخن.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container" style="max-width: 720px">
            <div class="panel">
                <p class="section-kicker">رقم الطلب</p>
                <h2 class="section-title" style="font-size: 1.4rem; margin-bottom: 12px">
                    أدخل رقم الطلب للمتابعة
                </h2>
                <p class="section-subtitle" style="margin-bottom: 20px">
                    {{
                        isAuthenticated
                            ? 'اكتب رقم طلبك وسننقلك إلى صفحة الطلبات لمتابعة حالته.'
                            : 'سجّل الدخول أولاً ثم أدخل رقم الطلب لمتابعة حالته لحظة بلحظة.'
                    }}
                </p>

                <form class="track-controls" @submit.prevent="lookupOrder">
                    <input
                        v-model="orderInput"
                        type="text"
                        class="search-input !ps-4"
                        placeholder="مثال: 1042"
                        aria-label="رقم الطلب"
                    />
                    <button type="submit" class="btn btn--primary">
                        {{ isAuthenticated ? 'تتبع الطلب' : 'تسجيل الدخول للمتابعة' }}
                    </button>
                </form>

                <div class="track-steps" style="margin-top: 28px">
                    <div class="track-step is-done">
                        <div class="track-step__icon"><i class="fa-solid fa-check" /></div>
                        <div>
                            <p class="track-step__title">تم استلام الطلب</p>
                            <p class="track-step__desc">أكدنا طلبك وبدأنا التجهيز</p>
                        </div>
                    </div>
                    <div class="track-step is-current">
                        <div class="track-step__icon"><i class="fa-solid fa-fire-burner" /></div>
                        <div>
                            <p class="track-step__title">قيد الخبز</p>
                            <p class="track-step__desc">الفطير بيتفرد ويتخبز طازج دلوقتي</p>
                        </div>
                    </div>
                    <div class="track-step">
                        <div class="track-step__icon"><i class="fa-solid fa-motorcycle" /></div>
                        <div>
                            <p class="track-step__title">في الطريق</p>
                            <p class="track-step__desc">المندوب في الطريق إليك</p>
                        </div>
                    </div>
                    <div class="track-step">
                        <div class="track-step__icon"><i class="fa-solid fa-box-open" /></div>
                        <div>
                            <p class="track-step__title">تم التسليم</p>
                            <p class="track-step__desc">بالهنا والشفا</p>
                        </div>
                    </div>
                </div>

                <div style="margin-top: 24px; display: flex; gap: 10px; flex-wrap: wrap">
                    <Link href="/menu" prefetch class="btn btn--outline">تصفح المنيو</Link>
                    <Link
                        v-if="isAuthenticated"
                        :href="lookupUrl"
                        prefetch
                        class="btn btn--ghost"
                    >
                        كل طلباتي
                    </Link>
                </div>
            </div>
        </div>
    </section>
</template>
