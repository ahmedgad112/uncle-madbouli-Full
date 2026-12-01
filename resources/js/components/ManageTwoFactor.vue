<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { ShieldCheck } from '@lucide/vue';
import { onUnmounted, ref } from 'vue';
import TwoFactorRecoveryCodes from '@/components/TwoFactorRecoveryCodes.vue';
import TwoFactorSetupModal from '@/components/TwoFactorSetupModal.vue';
import { Button } from '@/components/ui/button';
import { useTwoFactorAuth } from '@/composables/useTwoFactorAuth';
import { disable, enable } from '@/routes/two-factor';

export type Props = {
    canManageTwoFactor?: boolean;
    requiresConfirmation?: boolean;
    twoFactorEnabled?: boolean;
};

withDefaults(defineProps<Props>(), {
    canManageTwoFactor: false,
    requiresConfirmation: false,
    twoFactorEnabled: false,
});

const { hasSetupData, clearTwoFactorAuthData } = useTwoFactorAuth();
const showSetupModal = ref<boolean>(false);

onUnmounted(() => clearTwoFactorAuthData());
</script>

<template>
    <div v-if="canManageTwoFactor" class="space-y-5">
        <div class="border-b border-border/50 pb-4">
            <h2 class="text-lg font-black text-brand-green">التحقق بخطوتين</h2>
            <p class="mt-1 text-sm font-semibold text-brand-muted">
                أضف طبقة حماية إضافية عند تسجيل الدخول
            </p>
        </div>

        <div v-if="!twoFactorEnabled" class="flex flex-col items-start space-y-4">
            <p class="text-sm font-semibold text-brand-muted">
                عند تفعيل التحقق بخطوتين سيُطلب منك رمز أمان أثناء الدخول.
                يمكن الحصول على الرمز من تطبيق المصادقة على هاتفك.
            </p>

            <div>
                <Button
                    v-if="hasSetupData"
                    class="rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
                    @click="showSetupModal = true"
                >
                    <ShieldCheck />
                    متابعة الإعداد
                </Button>
                <Form
                    v-else
                    v-bind="enable.form()"
                    @success="showSetupModal = true"
                    #default="{ processing }"
                >
                    <Button
                        type="submit"
                        :disabled="processing"
                        class="rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
                    >
                        تفعيل التحقق بخطوتين
                    </Button>
                </Form>
            </div>
        </div>

        <div v-else class="flex flex-col items-start space-y-4">
            <p class="text-sm font-semibold text-brand-muted">
                سيتم طلب رمز أمان عشوائي أثناء الدخول من تطبيق المصادقة على هاتفك.
            </p>

            <div class="relative inline">
                <Form v-bind="disable.form()" #default="{ processing }">
                    <Button
                        variant="destructive"
                        type="submit"
                        :disabled="processing"
                        class="rounded-2xl font-bold"
                    >
                        إيقاف التحقق بخطوتين
                    </Button>
                </Form>
            </div>

            <TwoFactorRecoveryCodes />
        </div>

        <TwoFactorSetupModal
            v-model:isOpen="showSetupModal"
            :requiresConfirmation="requiresConfirmation"
            :twoFactorEnabled="twoFactorEnabled"
        />
    </div>
</template>
