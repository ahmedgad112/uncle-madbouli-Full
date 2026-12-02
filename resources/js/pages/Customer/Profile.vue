<script setup lang="ts">
import {
    ClipboardList,
    LogOut,
    Mail,
    MapPin,
    Phone,
    Save,
    User,
} from '@lucide/vue';
import { Form, Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import { link as linkGoogle, unlink as unlinkGoogle } from '@/actions/App/Http/Controllers/Customer/GoogleAuthController';
import IconBadge from '@/components/storefront/IconBadge.vue';

const props = defineProps<{
    customer: {
        id: number;
        name: string;
        phone: string | null;
        email: string | null;
        address: string | null;
        governorate_id: number | null;
        area_id: number | null;
        google_id: string | null;
    };
    governorates: Array<{
        id: number;
        name: string;
        delivery_fee: number;
        areas: Array<{ id: number; name: string; delivery_fee: number }>;
    }>;
}>();

const googleLinked = computed(() => Boolean(props.customer.google_id));

const profileForm = useForm({
    name: props.customer.name,
    phone: props.customer.phone ?? '',
    email: props.customer.email ?? '',
    address: props.customer.address ?? '',
    governorate_id: props.customer.governorate_id ?? '',
    area_id: props.customer.area_id ?? '',
});

const availableAreas = computed(
    () => props.governorates.find((governorate) => governorate.id === profileForm.governorate_id)?.areas ?? [],
);

watch(
    () => profileForm.governorate_id,
    () => {
        if (!availableAreas.value.some((area) => area.id === profileForm.area_id)) {
            profileForm.area_id = '';
        }
    },
);

function updateProfile(): void {
    profileForm.put('/customer/profile', { preserveScroll: true });
}
</script>

<template>
    <Head title="حسابي" />

    <div class="mx-auto max-w-4xl px-3 py-5 sm:px-6 sm:py-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3 sm:mb-8 sm:gap-4">
            <div class="flex min-w-0 items-center gap-2.5 sm:gap-4">
                <IconBadge :icon="User" variant="orange" size="md" class="sm:hidden" />
                <IconBadge :icon="User" variant="orange" size="lg" class="hidden sm:inline-flex" />
                <div class="min-w-0">
                    <h1 class="truncate text-xl font-bold text-brand-green sm:text-3xl">مرحباً، {{ customer.name }}</h1>
                    <p class="text-xs text-brand-muted sm:text-base" dir="ltr">{{ customer.phone || 'أضف رقم هاتفك' }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <Link
                    href="/customer/orders"
                    class="inline-flex items-center gap-2 rounded-2xl border border-brand-orange px-4 py-2 text-sm font-semibold text-brand-orange transition hover:bg-brand-orange hover:text-white"
                >
                    <ClipboardList class="size-4" />
                    طلباتي
                </Link>
                <Form action="/customer/logout" method="post" class="hidden sm:block">
                    <button
                        type="submit"
                        class="inline-flex items-center gap-2 rounded-2xl border border-brand-green px-4 py-2 text-sm font-semibold text-brand-green transition hover:bg-brand-green hover:text-white"
                    >
                        <LogOut class="size-4" />
                        تسجيل الخروج
                    </button>
                </Form>
            </div>
        </div>

        <div class="overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-border/50 sm:rounded-2xl">
            <div class="flex items-center gap-2 bg-brand-green px-3 py-3 sm:px-6 sm:py-4">
                <User class="size-4 text-white sm:size-5" />
                <h2 class="text-sm font-bold text-white sm:text-base">بيانات التوصيل</h2>
            </div>
            <form class="space-y-3 p-3 sm:space-y-4 sm:p-6" @submit.prevent="updateProfile">
                <div>
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <User class="size-4 text-brand-orange" />
                        الاسم
                    </label>
                    <input
                        v-model="profileForm.name"
                        type="text"
                        required
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    />
                    <p v-if="profileForm.errors.name" class="mt-1 text-sm text-destructive">{{ profileForm.errors.name }}</p>
                </div>
                <div>
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <Phone class="size-4 text-brand-orange" />
                        رقم الهاتف
                    </label>
                    <input
                        v-model="profileForm.phone"
                        type="tel"
                        required
                        dir="ltr"
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    />
                    <p v-if="profileForm.errors.phone" class="mt-1 text-sm text-destructive">{{ profileForm.errors.phone }}</p>
                </div>
                <div>
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <Mail class="size-4 text-brand-orange" />
                        البريد الإلكتروني
                        <span class="font-medium text-brand-muted">(اختياري)</span>
                    </label>
                    <input
                        v-model="profileForm.email"
                        type="email"
                        dir="ltr"
                        placeholder="name@example.com"
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    />
                    <p v-if="profileForm.errors.email" class="mt-1 text-sm text-destructive">{{ profileForm.errors.email }}</p>
                </div>
                <div>
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <MapPin class="size-4 text-brand-orange" />
                        المحافظة
                    </label>
                    <select
                        v-model="profileForm.governorate_id"
                        required
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    >
                        <option value="" disabled>اختر محافظتك</option>
                        <option
                            v-for="governorate in governorates"
                            :key="governorate.id"
                            :value="governorate.id"
                        >
                            {{ governorate.name }}
                        </option>
                    </select>
                    <p v-if="profileForm.errors.governorate_id" class="mt-1 text-sm text-destructive">{{ profileForm.errors.governorate_id }}</p>
                </div>
                <div v-if="availableAreas.length">
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <MapPin class="size-4 text-brand-orange" />
                        المنطقة
                    </label>
                    <select
                        v-model="profileForm.area_id"
                        required
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    >
                        <option value="" disabled>اختر منطقتك</option>
                        <option v-for="area in availableAreas" :key="area.id" :value="area.id">
                            {{ area.name }} — {{ area.delivery_fee }} ج.م
                        </option>
                    </select>
                    <p v-if="profileForm.errors.area_id" class="mt-1 text-sm text-destructive">{{ profileForm.errors.area_id }}</p>
                </div>
                <div>
                    <label class="mb-1.5 flex items-center gap-2 text-sm font-bold text-brand-green">
                        <MapPin class="size-4 text-brand-orange" />
                        عنوان التوصيل
                    </label>
                    <textarea
                        v-model="profileForm.address"
                        rows="3"
                        required
                        class="w-full rounded-xl border-2 border-border bg-brand-cream/50 px-3 py-2.5 text-sm focus:border-brand-orange focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                    />
                    <p v-if="profileForm.errors.address" class="mt-1 text-sm text-destructive">{{ profileForm.errors.address }}</p>
                </div>
                <button
                    type="submit"
                    :disabled="profileForm.processing"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white transition hover:bg-brand-orange/90 disabled:opacity-50 sm:w-auto sm:rounded-2xl"
                >
                    <Save class="size-4" />
                    حفظ البيانات
                </button>
            </form>
        </div>

        <div class="mt-4 overflow-hidden rounded-xl bg-white shadow-sm ring-1 ring-border/50 sm:mt-6 sm:rounded-2xl">
            <div class="flex items-center gap-2 bg-brand-green px-3 py-3 sm:px-6 sm:py-4">
                <svg class="size-4 shrink-0 text-white sm:size-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path
                        fill="currentColor"
                        d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z"
                    />
                </svg>
                <h2 class="text-sm font-bold text-white sm:text-base">حساب جوجل</h2>
            </div>
            <div class="flex flex-col gap-4 p-3 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                <p class="text-sm text-brand-muted">
                    <template v-if="googleLinked">
                        حساب جوجل مرتبط. يمكنك تسجيل الدخول بجوجل من صفحة الدخول.
                    </template>
                    <template v-else-if="customer.email">
                        اربط حساب جوجل لتسجيل الدخول بسرعة. يجب أن يطابق بريد جوجل {{ customer.email }}.
                    </template>
                    <template v-else>
                        اربط حساب جوجل لتسجيل الدخول بسرعة. سيتم حفظ بريد جوجل على حسابك.
                    </template>
                </p>

                <a
                    v-if="!googleLinked"
                    :href="linkGoogle.url()"
                    data-test="link-google-account"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border-2 border-brand-orange px-4 py-2.5 text-sm font-bold text-brand-orange transition hover:bg-brand-orange hover:text-white sm:rounded-2xl"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z" />
                        <path fill="#34A853" d="M3.9 7.4l3 2.2C7.7 7.4 9.7 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 8.3 3 5.1 5.1 3.9 7.4z" />
                        <path fill="#4A90E2" d="M12 21.4c2.4 0 4.5-.8 6-2.2l-2.9-2.3c-.8.5-1.8.9-3.1.9-3.5 0-4.9-2.4-5.1-3.6l-3 2.3C5.1 19.3 8.3 21.4 12 21.4z" />
                        <path fill="#FBBC05" d="M6.9 14.2c-.2-.6-.4-1.2-.4-2s.1-1.4.4-2l-3-2.3C3.5 9.2 3.2 10.5 3.2 12s.3 2.8.9 4l2.8-1.8z" />
                    </svg>
                    ربط جوجل
                </a>

                <Form
                    v-else
                    :action="unlinkGoogle.url()"
                    method="post"
                    #default="{ processing }"
                >
                    <button
                        type="submit"
                        :disabled="processing"
                        data-test="unlink-google-account"
                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-xl border-2 border-brand-green px-4 py-2.5 text-sm font-bold text-brand-green transition hover:bg-brand-green hover:text-white disabled:opacity-50 sm:w-auto sm:rounded-2xl"
                    >
                        فك ربط جوجل
                    </button>
                </Form>
            </div>
        </div>
    </div>
</template>
