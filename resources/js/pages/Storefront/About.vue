<script setup lang="ts">
import { Head } from '@inertiajs/vue3';

const steps = [
    {
        num: '01',
        title: 'العجن والتوريق اليدوي',
        desc: 'نفرد العجين الطازج حتى يصبح شفافاً ونطويه في أكثر من ٣٢ طبقة مع السمن البلدي الصافي.',
    },
    {
        num: '02',
        title: 'الحشو السخي والطازج',
        desc: 'سجق بلدي متبل، بسطرمة فاخرة، أجبان طبيعية أو قشطة وعسل نحل منتقى بعناية.',
    },
    {
        num: '03',
        title: 'الخبز الحجري والتوصيل',
        desc: 'تُخبز على حرارة عالية لتنتفخ وتتحمر من الخارج مع قلب طري، وتنطلق فوراً في علب حرارية.',
    },
];
</script>

<template>
    <Head title="قصتنا | عم مدبولي" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">قصتنا في بيت الفطير</h1>
            <p class="page-banner__subtitle">
                نعيد إحياء حرفة الفطير المصري الأصيل بمكونات نقية وخبز طازج على الحجر كل يوم.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container story-split">
            <div>
                <p class="section-kicker">عم مدبولي</p>
                <h2 class="section-title">من دقيق الفلاحين والسمن البلدي إلى مائدتك</h2>
                <p style="color: var(--color-text-muted); margin-bottom: 16px">
                    بدأت حكاية بيت الفطير من شغف بسيط: كيف نقدم الفطير المصري الأصيل بنفس الجودة
                    والطعم الذي نعرفه في بيوت الريف، ولكن بتغليف عصري وطلب أونلاين سهل يصل ساخناً
                    أينما كنت.
                </p>
                <p style="color: var(--color-text-muted); margin-bottom: 24px">
                    نرفض العجائن الجاهزة أو الزيوت المهدرجة. كل فطيرة تبدأ بكرة عجين مستريحة وتُفرد
                    يدوياً على رخام المخبز ثم تُخبز عند استلام طلبك مباشرة.
                </p>
            </div>
            <div class="media-frame tilt-3d">
                <img
                    src="/images/bakery_craftsmanship_1795352552875.jpg"
                    alt="حرفة الفطير في مطبخ عم مدبولي"
                    loading="lazy"
                    decoding="async"
                />
            </div>
        </div>
    </section>

    <section class="section section--alt">
        <div class="container">
            <header class="section-header">
                <div class="section-header__copy">
                    <p class="section-kicker">وراء الكواليس</p>
                    <h2 class="section-title">رحلة الفطيرة داخل مطبخنا</h2>
                </div>
            </header>

            <div class="pillars-grid">
                <article v-for="step in steps" :key="step.num" class="pillar-card tilt-3d">
                    <div class="pillar-card__icon" aria-hidden="true">{{ step.num }}</div>
                    <h3 class="pillar-card__title">{{ step.title }}</h3>
                    <p class="pillar-card__desc">{{ step.desc }}</p>
                </article>
            </div>
        </div>
    </section>
</template>
