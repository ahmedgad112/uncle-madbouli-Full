<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import SecurityController from '@/actions/App/Http/Controllers/Settings/SecurityController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import type { User } from '@/types';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'الحساب',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user as User);
</script>

<template>
    <Head title="الحساب" />

    <div class="space-y-6">
        <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 border-b border-border/50 pb-4">
                <h2 class="text-lg font-black text-brand-green">بيانات الحساب</h2>
                <p class="mt-1 text-sm font-semibold text-brand-muted">
                    الاسم والبريد الظاهرين على حسابك
                </p>
            </div>

            <Form
                v-bind="ProfileController.update.form()"
                class="space-y-5"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="name" class="text-sm font-bold text-brand-green">الاسم</Label>
                    <Input
                        id="name"
                        class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                        name="name"
                        :default-value="user.name"
                        required
                        autocomplete="name"
                        placeholder="اسمك الكامل"
                    />
                    <InputError class="mt-1" :message="errors.name" />
                </div>

                <div class="grid gap-2">
                    <Label for="email" class="text-sm font-bold text-brand-green">البريد الإلكتروني</Label>
                    <Input
                        id="email"
                        type="email"
                        class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                        name="email"
                        :default-value="user.email"
                        required
                        autocomplete="username"
                        placeholder="example@email.com"
                        dir="ltr"
                    />
                    <InputError class="mt-1" :message="errors.email" />
                </div>

                <div v-if="page.props.mustVerifyEmail && !user.email_verified_at" class="rounded-2xl bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800 ring-1 ring-amber-200">
                    البريد الإلكتروني غير مفعّل.
                    <Link
                        :href="send()"
                        as="button"
                        class="ms-1 font-black text-brand-orange underline underline-offset-4"
                    >
                        اضغط هنا لإعادة إرسال رسالة التفعيل
                    </Link>

                    <div
                        v-if="page.props.status === 'verification-link-sent'"
                        class="mt-2 font-bold text-emerald-700"
                    >
                        تم إرسال رابط تفعيل جديد إلى بريدك.
                    </div>
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <Button
                        :disabled="processing"
                        data-test="update-profile-button"
                        class="rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-orange/90"
                    >
                        حفظ البيانات
                    </Button>
                </div>
            </Form>
        </section>

        <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 border-b border-border/50 pb-4">
                <h2 class="text-lg font-black text-brand-green">تغيير كلمة المرور</h2>
                <p class="mt-1 text-sm font-semibold text-brand-muted">
                    استخدم كلمة مرور قوية لحماية حسابك
                </p>
            </div>

            <Form
                v-bind="SecurityController.update.form()"
                :options="{ preserveScroll: true }"
                reset-on-success
                :reset-on-error="['password', 'password_confirmation', 'current_password']"
                class="space-y-5"
                v-slot="{ errors, processing }"
            >
                <div class="grid gap-2">
                    <Label for="current_password" class="text-sm font-bold text-brand-green">كلمة المرور الحالية</Label>
                    <PasswordInput
                        id="current_password"
                        name="current_password"
                        class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                        autocomplete="current-password"
                        placeholder="كلمة المرور الحالية"
                    />
                    <InputError :message="errors.current_password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password" class="text-sm font-bold text-brand-green">كلمة المرور الجديدة</Label>
                    <PasswordInput
                        id="password"
                        name="password"
                        class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                        autocomplete="new-password"
                        placeholder="كلمة المرور الجديدة"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label for="password_confirmation" class="text-sm font-bold text-brand-green">تأكيد كلمة المرور</Label>
                    <PasswordInput
                        id="password_confirmation"
                        name="password_confirmation"
                        class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                        autocomplete="new-password"
                        placeholder="أعد كتابة كلمة المرور"
                        :passwordrules="passwordRules"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>

                <div class="flex items-center gap-3 pt-1">
                    <Button
                        :disabled="processing"
                        data-test="update-password-button"
                        class="rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white hover:bg-brand-orange/90"
                    >
                        تحديث كلمة المرور
                    </Button>
                </div>
            </Form>
        </section>
    </div>
</template>
