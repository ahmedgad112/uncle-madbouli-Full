<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    index as confirmOptions,
    store as confirmStore,
} from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyConfirmationController';
import InputError from '@/components/InputError.vue';
import PasskeyVerify from '@/components/PasskeyVerify.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { store } from '@/routes/password/confirm';

defineOptions({
    layout: {
        title: 'تأكيد كلمة المرور',
        description:
            'هذه منطقة آمنة في النظام. أكّد كلمة المرور قبل المتابعة.',
    },
});
</script>

<template>
    <Head title="تأكيد كلمة المرور" />

    <PasskeyVerify
        :routes="{
            options: confirmOptions(),
            submit: confirmStore(),
        }"
        label="التأكيد بمفتاح المرور"
        loading-label="جاري التأكيد..."
        separator="أو أكّد بكلمة المرور"
    />

    <Form
        v-bind="store.form()"
        reset-on-success
        v-slot="{ errors, processing }"
    >
        <div class="space-y-6">
            <div class="grid gap-2">
                <Label htmlFor="password" class="font-bold text-brand-green">كلمة المرور</Label>
                <PasswordInput
                    id="password"
                    name="password"
                    class="mt-1 block h-11 w-full rounded-2xl border-border bg-brand-cream/30 px-4 text-sm font-semibold text-brand-green"
                    required
                    autocomplete="current-password"
                    autofocus
                    placeholder="كلمة المرور"
                />

                <InputError :message="errors.password" />
            </div>

            <div class="flex items-center">
                <Button
                    class="w-full rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
                    :disabled="processing"
                    data-test="confirm-password-button"
                >
                    <Spinner v-if="processing" />
                    تأكيد كلمة المرور
                </Button>
            </div>
        </div>
    </Form>
</template>
