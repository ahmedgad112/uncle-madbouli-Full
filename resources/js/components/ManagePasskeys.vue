<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import { KeyRound } from '@lucide/vue';
import { destroy } from '@/actions/Laravel/Passkeys/Http/Controllers/PasskeyRegistrationController';
import PasskeyItem from '@/components/PasskeyItem.vue';
import PasskeyRegister from '@/components/PasskeyRegister.vue';
import type { Passkey } from '@/types/auth';

export type Props = {
    canManagePasskeys?: boolean;
    passkeys?: Passkey[];
};

withDefaults(defineProps<Props>(), {
    canManagePasskeys: false,
    passkeys: () => [],
});

const handleDelete = (id: number, onError: () => void) => {
    router.delete(destroy.url(id), {
        preserveScroll: true,
        onError,
    });
};

const handleRegisterSuccess = () => {
    router.reload();
};
</script>

<template>
    <div v-if="canManagePasskeys" class="space-y-5">
        <div class="border-b border-border/50 pb-4">
            <h2 class="text-lg font-black text-brand-green">مفاتيح المرور</h2>
            <p class="mt-1 text-sm font-semibold text-brand-muted">
                إدارة مفاتيح المرور لتسجيل الدخول بدون كلمة مرور
            </p>
        </div>

        <div class="overflow-hidden rounded-2xl border border-border/70 bg-brand-cream/20">
            <template v-if="passkeys.length">
                <PasskeyItem
                    v-for="passkey in passkeys"
                    :key="passkey.id"
                    :passkey="passkey"
                    @remove="handleDelete"
                />
            </template>

            <div v-else class="p-8 text-center">
                <div
                    class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20"
                >
                    <KeyRound class="h-7 w-7" />
                </div>
                <p class="font-black text-brand-green">لا توجد مفاتيح مرور بعد</p>
                <p class="mt-1 text-sm font-semibold text-brand-muted">
                    أضف مفتاح مرور لتسجيل الدخول بدون كلمة مرور
                </p>
            </div>
        </div>

        <PasskeyRegister @success="handleRegisterSuccess" />
    </div>
</template>
