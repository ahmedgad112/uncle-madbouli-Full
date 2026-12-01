<script setup lang="ts">
import { Form } from '@inertiajs/vue3';
import { useTemplateRef } from 'vue';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';

const passwordInput = useTemplateRef('passwordInput');
</script>

<template>
    <section class="rounded-3xl border border-rose-200 bg-rose-50/70 p-5 shadow-sm sm:p-6">
        <div class="mb-4 space-y-1">
            <h2 class="text-lg font-black text-rose-700">حذف الحساب</h2>
            <p class="text-sm font-semibold text-rose-700/80">
                حذف الحساب نهائي ولن يمكن استرجاع البيانات بعده
            </p>
        </div>

        <div class="space-y-4 rounded-2xl border border-rose-200 bg-white/80 p-4">
            <div class="space-y-1 text-rose-700">
                <p class="font-black">تحذير</p>
                <p class="text-sm font-semibold">
                    أكمل بحذر. هذا الإجراء لا يمكن التراجع عنه.
                </p>
            </div>

            <Dialog>
                <DialogTrigger as-child>
                    <Button
                        variant="destructive"
                        data-test="delete-user-button"
                        class="rounded-2xl font-bold"
                    >
                        حذف الحساب
                    </Button>
                </DialogTrigger>
                <DialogContent>
                    <Form
                        v-bind="ProfileController.destroy.form()"
                        reset-on-success
                        @error="() => passwordInput?.focus()"
                        :options="{ preserveScroll: true }"
                        class="space-y-6"
                        v-slot="{ errors, processing, reset, clearErrors }"
                    >
                        <DialogHeader class="space-y-3">
                            <DialogTitle>هل أنت متأكد من حذف حسابك؟</DialogTitle>
                            <DialogDescription>
                                بعد حذف الحساب سيتم مسح كل البيانات المرتبطة به نهائيًا.
                                أدخل كلمة المرور للتأكيد.
                            </DialogDescription>
                        </DialogHeader>

                        <div class="grid gap-2">
                            <Label for="password" class="sr-only">كلمة المرور</Label>
                            <PasswordInput
                                id="password"
                                name="password"
                                ref="passwordInput"
                                placeholder="كلمة المرور"
                            />
                            <InputError :message="errors.password" />
                        </div>

                        <DialogFooter class="gap-2">
                            <DialogClose as-child>
                                <Button
                                    variant="secondary"
                                    class="font-bold"
                                    @click="
                                        () => {
                                            clearErrors();
                                            reset();
                                        }
                                    "
                                >
                                    إلغاء
                                </Button>
                            </DialogClose>

                            <Button
                                type="submit"
                                variant="destructive"
                                :disabled="processing"
                                data-test="confirm-delete-user-button"
                                class="font-bold"
                            >
                                تأكيد حذف الحساب
                            </Button>
                        </DialogFooter>
                    </Form>
                </DialogContent>
            </Dialog>
        </div>
    </section>
</template>
