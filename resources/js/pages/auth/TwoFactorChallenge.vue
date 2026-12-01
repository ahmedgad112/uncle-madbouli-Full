<script setup lang="ts">
import { Form, Head, setLayoutProps } from '@inertiajs/vue3';
import { computed, ref, watchEffect } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    InputOTP,
    InputOTPGroup,
    InputOTPSlot,
} from '@/components/ui/input-otp';
import { store } from '@/routes/two-factor/login';
import type { TwoFactorConfigContent } from '@/types';

const showRecoveryInput = ref<boolean>(false);
const code = ref<string>('');

const authConfigContent = computed<TwoFactorConfigContent>(() => {
    if (showRecoveryInput.value) {
        return {
            title: 'كود الاسترداد',
            description:
                'أدخل أحد أكواد الاسترداد الاحتياطية لتأكيد الدخول إلى حسابك.',
            buttonText: 'الدخول برمز تطبيق المصادقة',
        };
    }

    return {
        title: 'رمز التحقق',
        description:
            'أدخل رمز التحقق الظاهر في تطبيق المصادقة على هاتفك.',
        buttonText: 'الدخول بكود استرداد',
    };
});

watchEffect(() => {
    setLayoutProps({
        title: authConfigContent.value.title,
        description: authConfigContent.value.description,
    });
});

const toggleRecoveryMode = (clearErrors: () => void): void => {
    showRecoveryInput.value = !showRecoveryInput.value;
    clearErrors();
    code.value = '';
};
</script>

<template>
    <Head title="التحقق بخطوتين" />

    <div class="space-y-6">
        <template v-if="!showRecoveryInput">
            <Form
                v-bind="store.form()"
                class="space-y-4"
                reset-on-error
                @error="code = ''"
                #default="{ errors, processing, clearErrors }"
            >
                <input type="hidden" name="code" :value="code" />
                <div class="flex flex-col items-center justify-center space-y-3 text-center">
                    <div class="flex w-full items-center justify-center" dir="ltr">
                        <InputOTP
                            id="otp"
                            v-model="code"
                            :maxlength="6"
                            :disabled="processing"
                            autofocus
                            class="justify-center"
                            dir="ltr"
                        >
                            <InputOTPGroup class="gap-0" dir="ltr">
                                <InputOTPSlot
                                    v-for="index in 6"
                                    :key="index"
                                    :index="index - 1"
                                    class="h-11 w-11 text-base font-bold text-brand-green"
                                />
                            </InputOTPGroup>
                        </InputOTP>
                    </div>
                    <InputError :message="errors.code" />
                </div>

                <Button
                    type="submit"
                    class="w-full rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
                    :disabled="processing"
                >
                    متابعة
                </Button>

                <div class="text-center text-sm font-semibold text-brand-muted">
                    <span>أو يمكنك </span>
                    <button
                        type="button"
                        class="font-black text-brand-green underline decoration-brand-orange/40 underline-offset-4 transition-colors hover:decoration-brand-orange"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        {{ authConfigContent.buttonText }}
                    </button>
                </div>
            </Form>
        </template>

        <template v-else>
            <Form
                v-bind="store.form()"
                class="space-y-4"
                reset-on-error
                #default="{ errors, processing, clearErrors }"
            >
                <Input
                    name="recovery_code"
                    type="text"
                    placeholder="أدخل كود الاسترداد"
                    :autofocus="showRecoveryInput"
                    required
                    dir="ltr"
                    class="h-11 rounded-2xl border-border bg-brand-cream/30 px-4 text-center text-sm font-bold tracking-wider text-brand-green"
                />
                <InputError :message="errors.recovery_code" />

                <Button
                    type="submit"
                    class="w-full rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
                    :disabled="processing"
                >
                    متابعة
                </Button>

                <div class="text-center text-sm font-semibold text-brand-muted">
                    <span>أو يمكنك </span>
                    <button
                        type="button"
                        class="font-black text-brand-green underline decoration-brand-orange/40 underline-offset-4 transition-colors hover:decoration-brand-orange"
                        @click="() => toggleRecoveryMode(clearErrors)"
                    >
                        {{ authConfigContent.buttonText }}
                    </button>
                </div>
            </Form>
        </template>
    </div>
</template>
