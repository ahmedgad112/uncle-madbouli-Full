<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import type { Props as ManagePasskeysProps } from '@/components/ManagePasskeys.vue';
import ManagePasskeys from '@/components/ManagePasskeys.vue';
import type { Props as ManageTwoFactorProps } from '@/components/ManageTwoFactor.vue';
import ManageTwoFactor from '@/components/ManageTwoFactor.vue';
import DeleteUser from '@/components/DeleteUser.vue';
import { Button } from '@/components/ui/button';
import { link as linkGoogle, unlink as unlinkGoogle } from '@/routes/settings/google';
import { edit } from '@/routes/security';
import type { User } from '@/types';

type Props = ManagePasskeysProps & ManageTwoFactorProps;

defineProps<Props>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'الأمان',
                href: edit(),
            },
        ],
    },
});

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const googleLinked = computed(() => Boolean(user.value?.google_id));
</script>

<template>
    <Head title="الأمان" />

    <div class="space-y-6">
        <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
            <div class="mb-5 border-b border-border/50 pb-4">
                <h2 class="text-lg font-black text-brand-green">حساب جوجل</h2>
                <p class="mt-1 text-sm font-semibold text-brand-muted">
                    اربط حساب جوجل لتسجيل الدخول بسرعة
                </p>
            </div>

            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm font-semibold text-brand-muted">
                    <template v-if="googleLinked">
                        حساب جوجل مرتبط حاليًا. يمكنك تسجيل الدخول بجوجل بنفس بريد هذا الحساب.
                    </template>
                    <template v-else>
                        اربط جوجل لتسجيل دخول الموظفين بنقرة واحدة يجب أن يطابق بريد جوجل
                        <span class="font-black text-brand-green" dir="ltr">{{ user.email }}</span>.
                    </template>
                </p>

                <a
                    v-if="!googleLinked"
                    :href="linkGoogle.url()"
                    data-test="link-google-account"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-2xl bg-brand-orange px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90"
                >
                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                        <path
                            fill="currentColor"
                            d="M12 10.2v3.6h5.1c-.2 1.2-1.5 3.6-5.1 3.6-3.1 0-5.6-2.5-5.6-5.6S8.9 6.2 12 6.2c1.8 0 2.9.7 3.6 1.4l2.4-2.4C16.6 3.8 14.5 3 12 3 6.9 3 2.8 7.1 2.8 12.2S6.9 21.4 12 21.4c5.2 0 8.6-3.6 8.6-8.8 0-.6-.1-1-.1-1.4H12z"
                        />
                    </svg>
                    ربط جوجل
                </a>

                <Form v-else v-bind="unlinkGoogle.form()" #default="{ processing }">
                    <Button
                        type="submit"
                        variant="outline"
                        :disabled="processing"
                        data-test="unlink-google-account"
                        class="rounded-2xl border-border font-bold text-brand-green"
                    >
                        إلغاء ربط جوجل
                    </Button>
                </Form>
            </div>
        </section>

        <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
            <ManageTwoFactor
                :canManageTwoFactor="canManageTwoFactor"
                :requiresConfirmation="requiresConfirmation"
                :twoFactorEnabled="twoFactorEnabled"
            />
        </section>

        <section class="rounded-3xl border border-border/60 bg-white p-5 shadow-sm sm:p-6">
            <ManagePasskeys
                :canManagePasskeys="canManagePasskeys"
                :passkeys="passkeys"
            />
        </section>

        <DeleteUser />
    </div>
</template>
