<script setup lang="ts">
import { KeyRound, LayoutDashboard, LogIn, Phone, UserPlus } from '@lucide/vue';
import { Form, Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import RevealPasswordInput from '@/components/storefront/RevealPasswordInput.vue';
import { login as staffLogin } from '@/routes';

const REMEMBERED_CREDENTIALS_KEY = 'customer_login_remembered';

const props = defineProps<{
    lockout_seconds?: number | null;
}>();

const phone = ref('');
const password = ref('');
const remember = ref(false);
const lockoutRemaining = ref(0);

let lockoutTimer: ReturnType<typeof setInterval> | null = null;

const lockoutCountdownMessage = computed(() => {
    if (lockoutRemaining.value <= 0) {
        return '';
    }

    return `حاول مرة أخرى بعد ${lockoutRemaining.value} ثانية`;
});

const isLockedOut = computed(() => lockoutRemaining.value > 0);

function clearLockoutTimer(): void {
    if (lockoutTimer !== null) {
        clearInterval(lockoutTimer);
        lockoutTimer = null;
    }
}

function startLockoutCountdown(seconds: number): void {
    clearLockoutTimer();

    const remaining = Math.max(0, Math.floor(seconds));
    lockoutRemaining.value = remaining;

    if (remaining <= 0) {
        return;
    }

    lockoutTimer = setInterval(() => {
        if (lockoutRemaining.value <= 1) {
            lockoutRemaining.value = 0;
            clearLockoutTimer();

            return;
        }

        lockoutRemaining.value -= 1;
    }, 1000);
}

function onLoginError(errors: Record<string, string>): void {
    const raw = errors.lockout_seconds;
    const seconds = raw ? Number.parseInt(raw, 10) : Number.NaN;

    if (Number.isFinite(seconds) && seconds > 0) {
        startLockoutCountdown(seconds);
    }
}

onMounted(() => {
    try {
        const raw = window.localStorage.getItem(REMEMBERED_CREDENTIALS_KEY);

        if (raw) {
            const saved = JSON.parse(raw) as {
                phone?: string;
                password?: string;
            };

            phone.value = typeof saved.phone === 'string' ? saved.phone : '';
            password.value = typeof saved.password === 'string' ? saved.password : '';
            remember.value = phone.value !== '' || password.value !== '';
        }
    } catch {
        window.localStorage.removeItem(REMEMBERED_CREDENTIALS_KEY);
    }

    if (props.lockout_seconds && props.lockout_seconds > 0) {
        startLockoutCountdown(props.lockout_seconds);
    }
});

watch(
    () => props.lockout_seconds,
    (seconds) => {
        if (seconds && seconds > 0) {
            startLockoutCountdown(seconds);
        }
    },
);

onUnmounted(() => {
    clearLockoutTimer();
});

function persistRememberedCredentials(): void {
    if (!remember.value) {
        window.localStorage.removeItem(REMEMBERED_CREDENTIALS_KEY);

        return;
    }

    window.localStorage.setItem(
        REMEMBERED_CREDENTIALS_KEY,
        JSON.stringify({
            phone: phone.value,
            password: password.value,
        }),
    );
}
</script>

<template>
    <Head title="تسجيل الدخول" />

    <div class="relative mx-auto w-full max-w-md px-4 py-8 pb-24 sm:px-6 sm:py-12 sm:pb-12">
        <!-- Background Ambient Glow -->
        <div class="pointer-events-none absolute -top-20 -right-20 size-80 rounded-full bg-brand-orange/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-20 -left-20 size-80 rounded-full bg-emerald-500/15 blur-3xl"></div>

        <div class="w-full">
            <div class="mb-4 text-center sm:mb-6">
                <div class="mb-3 inline-block rounded-2xl bg-gradient-to-br from-amber-400 to-brand-orange p-1 shadow-xl sm:mb-4 sm:rounded-3xl">
                    <AppLogoIcon class="size-12 rounded-[14px] bg-white object-cover p-1 sm:size-16 sm:rounded-[18px]" />
                </div>
                <h1 class="text-xl font-black text-brand-green sm:text-3xl">مرحباً بعودتك 🥐</h1>
                <p class="mt-1.5 text-xs font-medium text-brand-muted sm:mt-2 sm:text-sm">سجّل دخولك لمتابعة طلباتك واستمتع بفطير عم مدبولي</p>
            </div>

            <div class="glass-card overflow-hidden rounded-2xl border border-amber-200/60 p-5 shadow-2xl sm:rounded-3xl sm:p-8">
                <a
                    href="/customer/auth/google"
                    class="inline-flex w-full items-center justify-center gap-3 rounded-2xl border border-amber-200 bg-white px-4 py-3.5 text-sm font-extrabold text-brand-green shadow-sm transition hover:border-brand-orange/40 hover:bg-amber-50/80 active:scale-[0.99]"
                >
                    <svg class="size-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path fill="#EA4335" d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z" />
                        <path fill="#34A853" d="M3.9 7.4l3 2.2C7.7 7.4 9.7 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 8.3 3 5.1 5.1 3.9 7.4z" />
                        <path fill="#4A90E2" d="M12 21.4c2.4 0 4.5-.8 6-2.2l-2.9-2.3c-.8.5-1.8.9-3.1.9-3.5 0-4.9-2.4-5.1-3.6l-3 2.3C5.1 19.3 8.3 21.4 12 21.4z" />
                        <path fill="#FBBC05" d="M6.9 14.2c-.2-.6-.4-1.2-.4-2s.1-1.4.4-2l-3-2.3C3.5 9.2 3.2 10.5 3.2 12s.3 2.8.9 4l2.8-1.8z" />
                    </svg>
                    المتابعة بحساب جوجل
                </a>

                <div class="my-6 flex items-center gap-3">
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                    <span class="text-xs font-bold text-brand-muted">أو برقم الهاتف</span>
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                </div>

                <Form
                    action="/customer/login"
                    method="post"
                    #default="{ errors, processing }"
                    :on-error="onLoginError"
                    @submit="persistRememberedCredentials"
                >
                    <div class="space-y-5">
                        <div
                            v-if="isLockedOut"
                            class="rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-bold text-red-700"
                            role="alert"
                            aria-live="polite"
                        >
                            <p>محاولات تسجيل الدخول كثيرة جدًا.</p>
                            <p class="mt-1 tabular-nums">{{ lockoutCountdownMessage }}</p>
                        </div>

                        <div>
                            <label class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green">
                                <Phone class="size-4 text-brand-orange" />
                                رقم الهاتف المسجل
                            </label>
                            <input
                                v-model="phone"
                                name="phone"
                                type="tel"
                                inputmode="tel"
                                autocomplete="tel"
                                required
                                :disabled="isLockedOut"
                                placeholder="01012345678"
                                class="w-full rounded-xl border border-amber-200 bg-white/80 px-3 py-2.5 text-sm text-brand-green placeholder-brand-muted/50 shadow-sm transition focus:border-brand-orange focus:ring-2 focus:ring-brand-orange/20 focus:outline-none disabled:cursor-not-allowed disabled:opacity-60 sm:rounded-2xl sm:px-4 sm:py-3.5 sm:text-base"
                                dir="ltr"
                            />
                            <p
                                v-if="errors.phone && !isLockedOut"
                                class="mt-1.5 text-xs font-bold text-red-600"
                            >
                                {{ errors.phone }}
                            </p>
                        </div>
                        <div>
                            <label class="mb-2 flex items-center gap-2 text-sm font-bold text-brand-green">
                                <KeyRound class="size-4 text-brand-orange" />
                                كلمة المرور
                            </label>
                            <RevealPasswordInput
                                v-model="password"
                                name="password"
                                autocomplete="current-password"
                                required
                                :disabled="isLockedOut"
                            />
                            <p v-if="errors.password" class="mt-1.5 text-xs font-bold text-red-600">{{ errors.password }}</p>
                        </div>
                        <div class="flex items-center justify-between pt-1">
                            <label class="flex cursor-pointer items-center gap-2.5 text-sm font-semibold text-brand-muted">
                                <input
                                    v-model="remember"
                                    name="remember"
                                    type="checkbox"
                                    value="1"
                                    :disabled="isLockedOut"
                                    class="size-4 rounded border-amber-300 accent-brand-orange focus:ring-brand-orange disabled:cursor-not-allowed"
                                />
                                تذكر بياناتي
                            </label>
                        </div>

                        <button
                            type="submit"
                            :disabled="processing || isLockedOut"
                            class="mt-2 inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-r from-brand-orange to-amber-600 py-4 text-base font-extrabold text-white shadow-lg shadow-brand-orange/30 transition hover:scale-[1.02] hover:shadow-xl hover:shadow-brand-orange/40 active:scale-95 disabled:opacity-50"
                        >
                            <LogIn class="size-5" />
                            {{ isLockedOut ? lockoutCountdownMessage : 'تسجيل الدخول الآن' }}
                        </button>
                    </div>
                </Form>
            </div>

            <div class="mt-6 overflow-hidden rounded-2xl border border-amber-200/80 bg-gradient-to-l from-amber-50 via-white to-brand-cream p-4 shadow-sm sm:rounded-3xl sm:p-5">
                <div class="flex flex-col items-stretch gap-3 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                    <p class="text-center text-sm font-bold text-brand-green sm:text-start">
                        ليس لديك حساب بعد؟
                    </p>
                    <Link
                        href="/customer/register"
                        class="inline-flex items-center justify-center gap-2 rounded-2xl border-2 border-brand-orange/30 bg-white px-5 py-3 text-sm font-extrabold text-brand-orange shadow-sm transition hover:border-brand-orange hover:bg-brand-orange hover:text-white hover:shadow-md active:scale-[0.99]"
                    >
                        <UserPlus class="size-4" />
                        إنشاء حساب جديد بسرعة
                    </Link>
                </div>
            </div>

            <div class="mt-6">
                <div class="mb-3 flex items-center gap-3">
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                    <span class="text-xs font-bold text-brand-muted">للموظفين</span>
                    <div class="h-px flex-1 bg-amber-200/80"></div>
                </div>
                <Link
                    :href="staffLogin.url()"
                    class="inline-flex w-full items-center justify-center gap-2 rounded-2xl border-2 border-brand-green/20 bg-brand-green/5 px-4 py-3.5 text-sm font-extrabold text-brand-green shadow-sm transition hover:border-brand-green/40 hover:bg-brand-green/10 active:scale-[0.99]"
                >
                    <LayoutDashboard class="size-5 text-brand-orange" />
                    دخول الأدمن ولوحة التحكم
                </Link>
            </div>
        </div>
    </div>
</template>
