<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

type ShopSettings = {
    hotline_phone?: string;
    contact_email?: string;
    opening_hours?: string;
};

const page = usePage();
const shopSettings = computed(() => (page.props.shopSettings ?? {}) as ShopSettings);

const phone = computed(() => shopSettings.value.hotline_phone || '01125300373');
const email = computed(() => shopSettings.value.contact_email || 'orders@feteerhouse.eg');
const hours = computed(
    () => shopSettings.value.opening_hours || 'يومياً من ١٠:٠٠ صباحاً حتى ٢:٠٠ بعد منتصف الليل',
);

const name = ref('');
const phoneInput = ref('');
const message = ref('');
const sent = ref(false);

function submitMessage(): void {
    sent.value = true;
    name.value = '';
    phoneInput.value = '';
    message.value = '';
}
</script>

<template>
    <Head title="تواصل معنا | عم مدبولي" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">تواصل معنا</h1>
            <p class="page-banner__subtitle">
                يسعدنا استقبال طلباتكم، استفسارات العزومات، وملاحظاتكم يومياً.
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container contact-grid">
            <div>
                <div class="contact-cards">
                    <div class="contact-item">
                        <div class="contact-item__icon"><i class="fa-solid fa-phone" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary)">
                                رقم الهاتف والطلبات السريعة
                            </strong>
                            <a :href="`tel:${phone}`" dir="ltr" style="color: var(--color-text-muted); font-weight: 600">
                                {{ phone }}
                            </a>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="contact-item__icon"><i class="fa-brands fa-whatsapp" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary); margin-bottom: 6px">
                                تواصل عبر واتساب
                            </strong>
                            <a
                                href="https://wa.me/201125300373?text=%D9%85%D8%B1%D8%AD%D8%A8%D8%A7%D9%8B%D8%8C%20%D8%A3%D9%88%D8%AF%20%D8%A7%D9%84%D8%A7%D8%B3%D8%AA%D9%81%D8%B3%D8%A7%D8%B1%20%D8%B9%D9%86%20%D8%B7%D9%84%D8%A8%20%D9%85%D9%86%20%D8%B9%D9%85%20%D9%85%D8%AF%D8%A8%D9%88%D9%84%D9%8A"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="btn btn--primary btn--sm"
                            >
                                <i class="fa-brands fa-whatsapp" />
                                <span>محادثة واتساب مباشرة</span>
                            </a>
                        </div>
                    </div>

                    <div class="contact-item contact-item--qr">
                        <div class="contact-item__icon"><i class="fa-brands fa-facebook-f" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary); margin-bottom: 8px">
                                تابعنا على فيسبوك
                            </strong>
                            <a
                                href="https://www.facebook.com/share/1FhQyU6Afz/"
                                target="_blank"
                                rel="noopener noreferrer"
                                aria-label="فتح رمز فيسبوك"
                            >
                                <img
                                    src="/images/facebook-qr.png"
                                    alt="Facebook QR code"
                                    width="112"
                                    height="112"
                                    style="display: block; border-radius: 8px; image-rendering: pixelated"
                                />
                            </a>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="contact-item__icon"><i class="fa-solid fa-location-dot" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary)">
                                موقع المخبز الرئيسي
                            </strong>
                            <span style="color: var(--color-text-muted)">
                                ١١ شارع العيسوي الرئيسي، من شارع محمد نجيب، الإسكندرية
                            </span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="contact-item__icon"><i class="fa-regular fa-clock" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary)">ساعات العمل</strong>
                            <span style="color: var(--color-text-muted)">{{ hours }}</span>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="contact-item__icon"><i class="fa-regular fa-envelope" /></div>
                        <div>
                            <strong style="display: block; color: var(--color-primary)">البريد الإلكتروني</strong>
                            <a :href="`mailto:${email}`" style="color: var(--color-text-muted); font-weight: 600">
                                {{ email }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <div class="panel">
                <h2 class="section-title" style="font-size: 1.35rem; margin-bottom: 16px">أرسل لنا رسالة</h2>
                <form class="space-y-4" @submit.prevent="submitMessage">
                    <label class="block">
                        <span class="pdp-group-label">الاسم</span>
                        <input v-model="name" type="text" required class="search-input !ps-4" />
                    </label>
                    <label class="block">
                        <span class="pdp-group-label">رقم الهاتف</span>
                        <input v-model="phoneInput" type="tel" required class="search-input !ps-4" dir="ltr" />
                    </label>
                    <label class="block">
                        <span class="pdp-group-label">رسالتك</span>
                        <textarea
                            v-model="message"
                            required
                            rows="5"
                            class="search-input !h-auto !ps-4 py-3"
                        />
                    </label>
                    <button type="submit" class="btn btn--primary btn--full">إرسال الرسالة</button>
                    <p v-if="sent" class="alert-success is-visible">
                        شكراً لتواصلك معنا! تم استلام رسالتك وسيتواصل معك فريقنا قريباً.
                    </p>
                </form>
            </div>
        </div>
    </section>
</template>
