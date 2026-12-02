<script setup lang="ts">
import {
    CheckCircle2,
    KeyRound,
    Mail,
    MapPin,
    Phone,
    User,
    UserPlus,
    XCircle,
} from '@lucide/vue';
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import RevealPasswordInput from '@/components/storefront/RevealPasswordInput.vue';
import {
    evaluatePasswordStrength,
    passwordRequirementItems,
} from '@/lib/passwordStrength';

type Governorate = {
    id: number;
    name: string;
    delivery_fee: number;
    areas: Array<{ id: number; name: string; delivery_fee: number }>;
};

const props = defineProps<{
    governorates: Governorate[];
}>();

const selectedGovernorateId = ref<number | ''>('');
const selectedAreaId = ref<number | ''>('');

const availableAreas = computed(
    () =>
        props.governorates.find(
            (governorate) => governorate.id === selectedGovernorateId.value,
        )?.areas ?? [],
);

watch(selectedGovernorateId, () => {
    selectedAreaId.value = '';
});

const password = ref('');
const passwordConfirmation = ref('');

const passwordStrength = computed(() =>
    evaluatePasswordStrength(password.value),
);
const passwordsMatch = computed(
    () =>
        password.value.length > 0 &&
        password.value === passwordConfirmation.value,
);
const passwordsMismatch = computed(
    () =>
        passwordConfirmation.value.length > 0 &&
        password.value !== passwordConfirmation.value,
);

function strengthBarClass(index: number): string {
    if (index > passwordStrength.value.filledBars) {
        return 'bg-amber-100';
    }

    if (passwordStrength.value.level === 'weak') {
        return 'bg-red-500';
    }

    if (passwordStrength.value.level === 'medium') {
        return 'bg-amber-400';
    }

    return 'bg-emerald-500';
}

const strengthTextClass = computed(() => {
    if (passwordStrength.value.level === 'weak') {
        return 'text-red-600';
    }

    if (passwordStrength.value.level === 'medium') {
        return 'text-amber-600';
    }

    return 'text-emerald-600';
});
</script>

<template>
    <Head title="إنشاء حساب جديد" />

    <div
        class="relative mx-auto w-full max-w-md px-4 py-8 pb-24 sm:max-w-lg sm:px-6 sm:py-12 sm:pb-12"
    >
        <!-- Background Ambient Glow -->
        <div
            class="pointer-events-none absolute -top-20 -right-20 size-80 rounded-full bg-brand-orange/15 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute -bottom-20 -left-20 size-80 rounded-full bg-emerald-500/15 blur-3xl"
        ></div>

        <div class="w-full">
            <div class="mb-4 text-center sm:mb-6">
                <div
                    class="mb-3 inline-block rounded-2xl bg-gradient-to-br from-amber-400 to-brand-orange p-1 shadow-xl sm:mb-4 sm:rounded-3xl"
                >
                    <AppLogoIcon
                        class="size-12 rounded-[14px] bg-white object-cover p-1 sm:size-16 sm:rounded-[18px]"
                    />
                </div>
                <h1 class="text-xl font-black text-brand-green sm:text-3xl">
                    انضم لعائلة عم مدبولي ✨
                </h1>
                <p
                    class="mt-1.5 text-xs font-medium text-brand-muted sm:mt-2 sm:text-sm"
                >
                    أدخل بياناتك لحفظ عنوانك تلقائياً والاستمتاع بتجربة أسرع
                </p>
            </div>

            <div
                class="glass-card overflow-hidden rounded-2xl border border-amber-200/60 p-5 shadow-2xl sm:rounded-3xl sm:p-8"
            >
                <a
                    href="/customer/auth/google"
                    class="inline-flex w-full items-center justify-center gap-3 rounded-2xl border border-amber-200 bg-white px-4 py-3.5 text-sm font-extrabold text-brand-green shadow-sm transition hover:border-brand-orange/40 hover:bg-amber-50/80 active:scale-[0.99]"
                >
                    <svg
                        class="size-5 shrink-0"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path
                            fill="#EA4335"
                            d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z"
                        />
                        <path
                            fill="#34A853"
                            d="M3.9 7.4l3 2.2C7.7 7.4 9.7 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 8.3 3 5.1 5.1 3.9 7.4z"
                        />
                        <path
                            fill="#4A90E2"
                            d="M12 21.4c2.4 0 4.5-.8 6-2.2l-2.9-2.3c-.8.5-1.8.9-3.1.9-3.5 0-4.9-2.4-5.1-3.6l-3 2.3C5.1 19.3 8.3 21.4 12 21.4z"
                        />
                        <path
                            fill="#FBBC05"
                            d="M6.9 14.2c-.2-.6-.4-1.2-.4-2s.1-1.4.4-2l-3-2.3C3.5 9.2 3.2 10.5 3.2 12s.3 2.8.9 4l2.8-1.8z"
                        />
                    </svg>
                    التسجيل بحساب جوجل
                </a>

                <div class="my-6 flex items-center gap-3">
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                    <span class="text-xs font-bold text-brand-muted"
                        >أو بالبيانات يدوياً</span
                    >
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                </div>

                <Form
                    action="/customer/register"
                    method="post"
                    #default="{ errors, processing }"
                >
                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <User class="size-4 text-brand-orange" />
                                الاسم الكامل
                            </label>
                            <input
                                name="name"
                                type="text"
                                required
                                placeholder="مثال: أحمد محمد"
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
                            />
                            <p
                                v-if="errors.name"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.name }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <Phone class="size-4 text-brand-orange" />
                                رقم الهاتف
                            </label>
                            <input
                                name="phone"
                                type="tel"
                                required
                                placeholder="01012345678"
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
                                dir="ltr"
                            />
                            <p
                                v-if="errors.phone"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.phone }}
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <Mail class="size-4 text-brand-orange" />
                                البريد الإلكتروني
                                <span class="font-medium text-brand-muted"
                                    >(اختياري)</span
                                >
                            </label>
                            <input
                                name="email"
                                type="email"
                                placeholder="name@example.com"
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
                                dir="ltr"
                            />
                            <p
                                v-if="errors.email"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.email }}
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <MapPin class="size-4 text-brand-orange" />
                                المحافظة
                            </label>
                            <select
                                v-model="selectedGovernorateId"
                                name="governorate_id"
                                required
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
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
                            <p
                                v-if="errors.governorate_id"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.governorate_id }}
                            </p>
                        </div>
                        <div v-if="availableAreas.length" class="md:col-span-2">
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <MapPin class="size-4 text-brand-orange" />
                                المنطقة
                            </label>
                            <select
                                v-model="selectedAreaId"
                                name="area_id"
                                required
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
                            >
                                <option value="" disabled>اختر منطقتك</option>
                                <option
                                    v-for="area in availableAreas"
                                    :key="area.id"
                                    :value="area.id"
                                >
                                    {{ area.name }} — {{ area.delivery_fee }} ج.م
                                </option>
                            </select>
                            <p
                                v-if="errors.area_id"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.area_id }}
                            </p>
                        </div>
                        <div class="md:col-span-2">
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <MapPin class="size-4 text-brand-orange" />
                                عنوان التوصيل المفضل
                            </label>
                            <textarea
                                name="address"
                                rows="2"
                                required
                                placeholder="مثال: القاهرة، المعادي، شارع 9، برج 15"
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none sm:rounded-2xl sm:px-4 sm:py-3 sm:text-base"
                            />
                            <p
                                v-if="errors.address"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.address }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <KeyRound class="size-4 text-brand-orange" />
                                كلمة المرور
                                <CheckCircle2
                                    v-if="passwordStrength.isStrong"
                                    class="size-4 text-emerald-500"
                                    aria-hidden="true"
                                />
                            </label>
                            <RevealPasswordInput
                                v-model="password"
                                name="password"
                                required
                                :valid="passwordStrength.isStrong"
                            />
                            <div
                                v-if="password.length > 0"
                                class="mt-2 space-y-2"
                            >
                                <div class="flex gap-1" aria-hidden="true">
                                    <span
                                        v-for="n in 4"
                                        :key="n"
                                        class="h-1.5 flex-1 rounded-full transition-colors"
                                        :class="strengthBarClass(n)"
                                    />
                                </div>
                                <p
                                    class="flex items-center gap-1.5 text-xs font-bold"
                                    :class="strengthTextClass"
                                >
                                    <CheckCircle2
                                        v-if="passwordStrength.isStrong"
                                        class="size-3.5 shrink-0"
                                    />
                                    {{ passwordStrength.label }}
                                </p>
                                <ul class="flex flex-wrap gap-1.5">
                                    <li
                                        v-for="item in passwordRequirementItems"
                                        :key="item.key"
                                        class="rounded-full px-2 py-0.5 text-[10px] font-bold"
                                        :class="
                                            passwordStrength.checks[item.key]
                                                ? 'bg-emerald-50 text-emerald-700'
                                                : 'bg-amber-50 text-brand-muted'
                                        "
                                    >
                                        {{ item.label }}
                                    </li>
                                </ul>
                            </div>
                            <p
                                v-if="errors.password"
                                class="mt-1 text-xs font-bold text-red-600"
                            >
                                {{ errors.password }}
                            </p>
                        </div>
                        <div>
                            <label
                                class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green"
                            >
                                <KeyRound class="size-4 text-brand-orange" />
                                تأكيد كلمة المرور
                                <CheckCircle2
                                    v-if="passwordsMatch"
                                    class="size-4 text-emerald-500"
                                    aria-hidden="true"
                                />
                            </label>
                            <RevealPasswordInput
                                v-model="passwordConfirmation"
                                name="password_confirmation"
                                required
                                :valid="passwordsMatch"
                                :invalid="passwordsMismatch"
                            />
                            <p
                                v-if="passwordsMatch"
                                class="mt-1.5 flex items-center gap-1.5 text-xs font-bold text-emerald-600"
                            >
                                <CheckCircle2 class="size-3.5 shrink-0" />
                                كلمتا المرور متطابقتان —
                                {{ passwordStrength.label }}
                            </p>
                            <p
                                v-else-if="passwordsMismatch"
                                class="mt-1.5 flex items-center gap-1.5 text-xs font-bold text-red-600"
                            >
                                <XCircle class="size-3.5 shrink-0" />
                                كلمتا المرور غير متطابقتين
                            </p>
                        </div>

                        <button
                            type="submit"
                            :disabled="processing"
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-brand-orange to-amber-600 py-3.5 text-base font-extrabold text-white shadow-lg shadow-brand-orange/30 transition hover:scale-[1.02] hover:shadow-xl hover:shadow-brand-orange/40 active:scale-95 disabled:opacity-50 md:col-span-2 sm:py-4"
                        >
                            <UserPlus class="size-5" />
                            إنشاء الحساب والمتابعة
                        </button>
                    </div>
                </Form>
            </div>

            <p class="mt-6 text-center text-sm font-medium text-brand-muted">
                لديك حساب بالفعل؟
                <Link
                    href="/customer/login"
                    class="mr-1 font-extrabold text-brand-orange hover:underline"
                    >تسجيل الدخول</Link
                >
            </p>
        </div>
    </div>
</template>
