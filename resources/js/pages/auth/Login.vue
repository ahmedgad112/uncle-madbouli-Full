<script setup lang="ts">
import { computed, ref } from 'vue';
import { KeyRound, Loader2, LogIn, Mail, Shield, Truck } from '@lucide/vue';
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { google as staffGoogleAuth } from '@/routes/auth';
import loginRoutes from '@/routes/login';
import { request } from '@/routes/password';

const loginForm = loginRoutes.store.form();

type StaffRole = 'admin' | 'pilot';
type LoginStep = 'choice' | 'login';

const step = ref<LoginStep>('choice');
const selectedRole = ref<StaffRole | null>(null);

const layoutTitle = computed(() =>
    step.value === 'choice'
        ? 'تسجيل دخول الموظفين'
        : selectedRole.value === 'pilot'
          ? 'تسجيل دخول الطيار'
          : 'تسجيل دخول الأدمن',
);

const layoutDescription = computed(() =>
    step.value === 'choice'
        ? 'هل أنت Admin أم طيار؟ اختر أولاً ثم سجّل الدخول'
        : selectedRole.value === 'pilot'
          ? 'ادخل بحساب الطيار لمتابعة طلبات التوصيل'
          : 'ادخل بحساب جوجل أو بالبريد الإلكتروني للوصول إلى لوحة التحكم',
);

defineOptions({
    layout: {
        title: 'تسجيل دخول الموظفين',
        description: 'هل أنت Admin أم طيار؟ اختر أولاً ثم سجّل الدخول',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
}>();

function chooseRole(role: StaffRole): void {
    selectedRole.value = role;
    step.value = 'login';
}

function backToChoice(): void {
    selectedRole.value = null;
    step.value = 'choice';
}
</script>

<template>
    <div>
        <Head title="تسجيل الدخول" />

        <div
            v-if="status"
            class="mb-4 rounded-2xl bg-emerald-50 px-4 py-3 text-center text-sm font-medium text-emerald-800 ring-1 ring-emerald-200"
        >
            {{ status }}
        </div>

        <!-- Step 1: Admin vs Pilot (first screen) -->
        <div v-if="step === 'choice'" class="flex flex-col gap-4" data-test="staff-role-choice">
            <p class="text-center text-lg font-extrabold text-brand-green">
                هل أنت Admin أم طيار؟
            </p>
            <p class="text-center text-sm text-brand-muted">
                {{ layoutDescription }}
            </p>

            <button
                type="button"
                class="inline-flex w-full items-center gap-3 rounded-2xl border-2 border-border bg-white px-4 py-3.5 text-start transition hover:border-brand-orange/40 hover:bg-brand-cream/40 active:scale-[0.99]"
                data-test="choose-admin"
                @click="chooseRole('admin')"
            >
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-orange/15 text-brand-green">
                    <Shield class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-extrabold text-brand-green">أنا Admin</span>
                    <span class="block text-xs font-semibold text-brand-muted">لوحة التحكم والإدارة</span>
                </span>
            </button>

            <button
                type="button"
                class="inline-flex w-full items-center gap-3 rounded-2xl border-2 border-border bg-white px-4 py-3.5 text-start transition hover:border-brand-orange/40 hover:bg-brand-cream/40 active:scale-[0.99]"
                data-test="choose-pilot"
                @click="chooseRole('pilot')"
            >
                <span class="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand-green/10 text-brand-green">
                    <Truck class="size-5" />
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block text-sm font-extrabold text-brand-green">أنا طيار</span>
                    <span class="block text-xs font-semibold text-brand-muted">Pilot — تطبيق التوصيل</span>
                </span>
            </button>
        </div>

        <!-- Step 2: original login form (Google + email) -->
        <div v-else>
            <button
                type="button"
                class="mb-4 text-sm font-bold text-brand-orange hover:underline"
                data-test="back-to-role-choice"
                @click="backToChoice"
            >
                ← رجوع لسؤال Admin أم طيار؟
            </button>

            <div
                class="mb-4 inline-flex items-center gap-2 rounded-full bg-brand-orange/15 px-3 py-1 text-xs font-bold text-brand-green"
            >
                {{ selectedRole === 'pilot' ? 'طيار · Pilot' : 'Admin' }}
            </div>

            <p class="mb-4 text-sm font-semibold text-brand-muted">
                {{ layoutTitle }} — {{ layoutDescription }}
            </p>

            <a
                :href="staffGoogleAuth.url()"
                class="inline-flex w-full items-center justify-center gap-3 rounded-2xl border-2 border-border bg-white px-4 py-3.5 text-sm font-bold text-brand-green shadow-sm transition hover:border-brand-orange/40 hover:bg-brand-cream/40 active:scale-[0.99]"
            >
                <svg class="size-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#EA4335" d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z" />
                    <path fill="#34A853" d="M3.9 7.4l3 2.2C7.7 7.4 9.7 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 8.3 3 5.1 5.1 3.9 7.4z" />
                    <path fill="#4A90E2" d="M12 21.4c2.4 0 4.5-.8 6-2.2l-2.9-2.3c-.8.5-1.8.9-3.1.9-3.5 0-4.9-2.4-5.1-3.6l-3 2.3C5.1 19.3 8.3 21.4 12 21.4z" />
                    <path fill="#FBBC05" d="M6.9 14.2c-.2-.6-.4-1.2-.4-2s.1-1.4.4-2l-3-2.3C3.5 9.2 3.2 10.5 3.2 12s.3 2.8.9 4l2.8-1.8z" />
                </svg>
                المتابعة بحساب جوجل
            </a>

            <div class="relative my-6">
                <div class="absolute inset-0 flex items-center">
                    <div class="w-full border-t border-border" />
                </div>
                <div class="relative flex justify-center text-xs">
                    <span class="bg-white px-3 font-semibold text-brand-muted">
                        أو بالبريد الإلكتروني
                    </span>
                </div>
            </div>

            <Form
                v-bind="loginForm"
                :reset-on-success="['password']"
                v-slot="{ errors, processing }"
                class="flex flex-col gap-6"
            >
                <div class="grid gap-5">
                    <div class="grid gap-2">
                        <Label for="email" class="flex items-center gap-2 font-bold text-brand-green">
                            <Mail class="size-4 text-brand-orange" />
                            البريد الإلكتروني أو اسم المستخدم
                        </Label>
                        <Input
                            id="email"
                            type="text"
                            inputmode="email"
                            name="email"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="username"
                            placeholder="admin@madbouli.com"
                            dir="ltr"
                            class="rounded-2xl border-2 border-border bg-brand-cream/50 px-4 py-3 text-base focus-visible:border-brand-orange focus-visible:ring-brand-orange/30"
                        />
                        <InputError :message="errors.email" />
                    </div>

                    <div class="grid gap-2">
                        <div class="flex items-center justify-between gap-2">
                            <Label for="password" class="flex items-center gap-2 font-bold text-brand-green">
                                <KeyRound class="size-4 text-brand-orange" />
                                كلمة المرور
                            </Label>
                            <TextLink
                                v-if="canResetPassword"
                                :href="request()"
                                class="text-xs font-semibold text-brand-orange hover:underline"
                                :tabindex="5"
                            >
                                نسيت كلمة المرور؟
                            </TextLink>
                        </div>
                        <PasswordInput
                            id="password"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="••••••••"
                            class="rounded-2xl border-2 border-border bg-brand-cream/50 px-4 py-3 pe-10 text-base focus-visible:border-brand-orange focus-visible:ring-brand-orange/30"
                        />
                        <InputError :message="errors.password" />
                    </div>

                    <Label for="remember" class="flex cursor-pointer items-center gap-3 text-sm text-brand-muted">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>تذكرني على هذا الجهاز</span>
                    </Label>

                    <button
                        type="submit"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-2xl bg-brand-orange py-3.5 text-base font-bold text-white shadow-lg transition hover:bg-brand-orange/90 hover:shadow-xl disabled:opacity-50"
                        :tabindex="4"
                        :disabled="processing"
                        data-test="login-button"
                    >
                        <Loader2 v-if="processing" class="size-5 animate-spin" />
                        <LogIn v-else class="size-5" />
                        {{ processing ? 'جاري تسجيل الدخول...' : 'تسجيل الدخول' }}
                    </button>
                </div>
            </Form>
        </div>
    </div>
</template>
