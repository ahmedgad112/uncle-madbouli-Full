<script setup lang="ts">
import { usePasskeyRegister } from '@laravel/passkeys/vue';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const emit = defineEmits<{
    success: [];
}>();

const getDefaultPasskeyName = () => {
    const ua = navigator.userAgent;

    const browser = [
        { pattern: /Edg|Edge/, name: 'Edge' },
        { pattern: /OPR|Opera|OPiOS/, name: 'Opera' },
        { pattern: /Firefox|FxiOS/, name: 'Firefox' },
        { pattern: /Chrome|CriOS/, name: 'Chrome' },
        { pattern: /Safari/, name: 'Safari' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    const os = [
        { pattern: /iPhone/, name: 'iPhone' },
        { pattern: /iPad|Macintosh(?=.*Mobile)/, name: 'iPad' },
        { pattern: /Android/, name: 'Android' },
        { pattern: /Mac/, name: 'Mac' },
        { pattern: /Windows/, name: 'Windows' },
    ].find(({ pattern }) => pattern.test(ua))?.name;

    return [browser, os].filter(Boolean).join(' on ') || '';
};

const name = ref(getDefaultPasskeyName());
const showForm = ref(false);

const { register, isLoading, error, isSupported } = usePasskeyRegister({
    onSuccess: () => {
        name.value = '';
        showForm.value = false;
        emit('success');
    },
});

const handleSubmit = async (event: Event) => {
    event.preventDefault();

    if (!name.value.trim()) {
        return;
    }

    await register(name.value);
};

const handleCancel = () => {
    showForm.value = false;
    name.value = '';
};
</script>

<template>
    <div v-if="!isSupported" class="text-sm font-semibold text-brand-muted">
        مفاتيح المرور غير مدعومة في هذا المتصفح.
    </div>

    <Button
        v-else-if="!showForm"
        variant="outline"
        class="rounded-2xl font-bold text-brand-green"
        @click="showForm = true"
    >
        إضافة مفتاح مرور
    </Button>

    <form
        v-else
        @submit="handleSubmit"
        class="space-y-4 rounded-2xl border border-border/70 bg-brand-cream/30 p-4"
    >
        <div class="grid gap-2">
            <Label for="passkey-name" class="font-bold text-brand-green">اسم مفتاح المرور</Label>
            <Input
                id="passkey-name"
                type="text"
                v-model="name"
                placeholder="مثال: هاتف أندرويد، لابتوب العمل"
                class="mt-1 block h-11 w-full rounded-2xl border-border bg-white px-4 text-sm font-semibold text-brand-green"
                autofocus
            />
            <p class="text-xs font-semibold text-brand-muted">
                الاسم يساعدك على تمييز المفتاح لاحقًا.
            </p>
        </div>

        <InputError v-if="error" :message="error" />

        <div class="flex gap-2">
            <Button
                type="submit"
                :disabled="isLoading || !name.trim()"
                class="rounded-2xl bg-brand-orange font-bold text-white hover:bg-brand-orange/90"
            >
                {{ isLoading ? 'جاري التسجيل...' : 'تسجيل مفتاح المرور' }}
            </Button>
            <Button type="button" variant="ghost" class="font-bold text-brand-muted" @click="handleCancel">
                إلغاء
            </Button>
        </div>
    </form>
</template>
