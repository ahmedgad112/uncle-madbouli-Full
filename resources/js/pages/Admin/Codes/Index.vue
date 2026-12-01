<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import AdminEmptyState from '@/components/admin/AdminEmptyState.vue';
import Can from '@/components/admin/Can.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { Tag, Plus, CheckCircle2, XCircle, Edit3, Trash2, Ticket, Layers } from '@lucide/vue';
import { computed, ref } from 'vue';

type DiscountCode = {
    id: number;
    code: string;
    discount_percentage: string;
    is_active: boolean;
    max_uses: number | null;
    times_used: number;
    expires_at: string | null;
    orders_count: number;
    is_usable: boolean;
};

defineProps<{ codes: DiscountCode[] }>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'أكواد الخصم', href: '/admin/codes' },
        ],
    },
});

const showForm = ref(false);
const editingCode = ref<DiscountCode | null>(null);
const createMode = ref<'single' | 'bulk'>('single');
const bulkMode = ref<'manual' | 'generate'>('generate');

const form = useForm({
    code: '',
    codes_text: '',
    quantity: 5,
    prefix: '',
    discount_percentage: 10,
    is_active: true,
    max_uses: '' as string | number,
    expires_at: '',
});

const formTitle = computed(() => {
    if (editingCode.value) {
        return 'تعديل كود الخصم';
    }

    return createMode.value === 'bulk' ? 'إنشاء عدة أكواد خصم' : 'إضافة كود جديد';
});

function resetForm(code: DiscountCode | null = null): void {
    form.clearErrors();
    form.code = code?.code ?? '';
    form.codes_text = '';
    form.quantity = 5;
    form.prefix = '';
    form.discount_percentage = code ? Number(code.discount_percentage) : 10;
    form.is_active = code?.is_active ?? true;
    form.max_uses = code?.max_uses ?? '';
    form.expires_at = code?.expires_at ? code.expires_at.slice(0, 16) : '';
    createMode.value = 'single';
    bulkMode.value = 'generate';
}

function openCreate(mode: 'single' | 'bulk' = 'single'): void {
    editingCode.value = null;
    resetForm();
    createMode.value = mode;
    showForm.value = true;
}

function openEdit(code: DiscountCode): void {
    editingCode.value = code;
    resetForm(code);
    showForm.value = true;
}

function sharedPayload() {
    return {
        discount_percentage: form.discount_percentage,
        is_active: form.is_active,
        max_uses: form.max_uses === '' ? null : Number(form.max_uses),
        expires_at: form.expires_at === '' ? null : form.expires_at,
    };
}

function submit(): void {
    const options = {
        preserveScroll: true,
        onSuccess: () => {
            showForm.value = false;
        },
    };

    if (editingCode.value) {
        form
            .transform(() => ({
                code: form.code,
                ...sharedPayload(),
            }))
            .put(`/admin/codes/${editingCode.value.id}`, options);

        return;
    }

    if (createMode.value === 'bulk') {
        const payload =
            bulkMode.value === 'manual'
                ? {
                      mode: 'manual' as const,
                      codes: form.codes_text
                          .split(/\r?\n/)
                          .map((code) => code.trim())
                          .filter((code) => code !== ''),
                      ...sharedPayload(),
                  }
                : {
                      mode: 'generate' as const,
                      quantity: Number(form.quantity),
                      prefix: form.prefix.trim() === '' ? null : form.prefix.trim(),
                      ...sharedPayload(),
                  };

        form.transform(() => payload).post('/admin/codes/bulk', options);

        return;
    }

    form
        .transform(() => ({
            code: form.code,
            ...sharedPayload(),
        }))
        .post('/admin/codes', options);
}

function deleteCode(id: number): void {
    if (confirm('هل أنت متأكد من حذف هذا الكود؟')) {
        router.delete(`/admin/codes/${id}`);
    }
}

function formatDate(value: string | null): string {
    if (!value) return 'غير محدد';
    return new Date(value).toLocaleString('ar-EG', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    });
}
</script>

<template>
    <Head title="أكواد الخصم والإنقاص" />

    <div class="space-y-6 pb-6">
        <AdminPageHeader
            title="أكواد التخفيض"
            subtitle="إنشاء كوبونات الخصم وتحديد النسبة وسقف الاستخدام والتاريخ"
            :icon="Tag"
            :badge="`${codes.length} كود`"
        >
            <template #actions>
                <Can permission="codes.create">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-2xl border border-brand-orange/40 bg-white px-5 py-2.5 text-sm font-bold text-brand-orange shadow-sm transition hover:bg-brand-orange/5 active:scale-95"
                            @click="openCreate('bulk')"
                        >
                            <Layers class="size-4 stroke-[2.5]" />
                            إنشاء عدة أكواد
                        </button>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-2xl bg-brand-orange px-5 py-2.5 text-sm font-bold text-white shadow-sm shadow-brand-orange/20 transition hover:bg-brand-orange/90 active:scale-95"
                            @click="openCreate('single')"
                        >
                            <Plus class="size-4 stroke-[2.5]" />
                            إنشاء كود جديد
                        </button>
                    </div>
                </Can>
            </template>
        </AdminPageHeader>

        <!-- Form Card -->
        <transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="opacity-0 -translate-y-2 scale-98"
            enter-to-class="opacity-100 translate-y-0 scale-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100 translate-y-0 scale-100"
            leave-to-class="opacity-0 -translate-y-2 scale-98"
        >
            <div
                v-if="showForm"
                class="rounded-3xl border border-brand-orange/30 bg-gradient-to-br from-white via-brand-cream/20 to-white p-6 shadow-md"
            >
                <form class="space-y-4" @submit.prevent="submit">
                    <div class="flex items-center justify-between border-b border-border/40 pb-3">
                        <h2 class="text-lg font-black text-brand-green">
                            {{ formTitle }}
                        </h2>
                        <button
                            type="button"
                            class="rounded-full p-1 text-brand-muted hover:bg-brand-cream hover:text-brand-green"
                            @click="showForm = false"
                        >
                            ✕
                        </button>
                    </div>

                    <div
                        v-if="!editingCode && createMode === 'bulk'"
                        class="flex flex-wrap gap-2 rounded-2xl bg-white p-2 ring-1 ring-border/50"
                    >
                        <button
                            type="button"
                            class="rounded-xl px-4 py-2 text-sm font-bold transition"
                            :class="
                                bulkMode === 'generate'
                                    ? 'bg-brand-orange text-white'
                                    : 'text-brand-muted hover:bg-brand-cream'
                            "
                            @click="bulkMode = 'generate'"
                        >
                            توليد تلقائي
                        </button>
                        <button
                            type="button"
                            class="rounded-xl px-4 py-2 text-sm font-bold transition"
                            :class="
                                bulkMode === 'manual'
                                    ? 'bg-brand-orange text-white'
                                    : 'text-brand-muted hover:bg-brand-cream'
                            "
                            @click="bulkMode = 'manual'"
                        >
                            كتابة الأكواد يدويًا
                        </button>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div v-if="editingCode || createMode === 'single'">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">رمز الكود <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.code"
                                name="code"
                                type="text"
                                required
                                dir="ltr"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 font-mono text-base font-black tracking-widest text-brand-orange uppercase transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="EID2026"
                            />
                            <p v-if="form.errors.code" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.code }}</p>
                        </div>

                        <template v-else-if="bulkMode === 'generate'">
                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">عدد الأكواد <span class="text-brand-orange">*</span></label>
                                <input
                                    v-model="form.quantity"
                                    name="quantity"
                                    type="number"
                                    min="1"
                                    max="50"
                                    required
                                    class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                />
                                <p class="mt-1 text-[11px] font-semibold text-brand-muted">من 1 إلى 50 كود في المرة الواحدة</p>
                                <p v-if="form.errors.quantity" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.quantity }}</p>
                            </div>

                            <div>
                                <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">بادئة اختيارية</label>
                                <input
                                    v-model="form.prefix"
                                    name="prefix"
                                    type="text"
                                    dir="ltr"
                                    maxlength="20"
                                    class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 font-mono text-sm font-black tracking-widest text-brand-orange uppercase transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                    placeholder="RAMADAN"
                                />
                                <p class="mt-1 text-[11px] font-semibold text-brand-muted">مثال: RAMADAN-A3F9K2</p>
                                <p v-if="form.errors.prefix" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.prefix }}</p>
                            </div>
                        </template>

                        <div v-else class="sm:col-span-2">
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">الأكواد <span class="text-brand-orange">*</span></label>
                            <textarea
                                v-model="form.codes_text"
                                name="codes"
                                rows="5"
                                required
                                dir="ltr"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 font-mono text-sm font-bold tracking-wider text-brand-orange uppercase transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="EID01&#10;EID02&#10;EID03"
                            />
                            <p class="mt-1 text-[11px] font-semibold text-brand-muted">اكتب كل كود في سطر مستقل (حتى 50 كود)</p>
                            <p v-if="form.errors.codes" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.codes }}</p>
                            <p v-if="form.errors['codes.0']" class="mt-1 text-xs font-bold text-destructive">{{ form.errors['codes.0'] }}</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">نسبة الخصم (%) <span class="text-brand-orange">*</span></label>
                            <input
                                v-model="form.discount_percentage"
                                name="discount_percentage"
                                type="number"
                                min="0.01"
                                max="100"
                                step="0.01"
                                required
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-bold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.discount_percentage" class="mt-1 text-xs font-bold text-destructive">
                                {{ form.errors.discount_percentage }}
                            </p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">سقف مرات الاستخدام</label>
                            <input
                                v-model="form.max_uses"
                                name="max_uses"
                                type="number"
                                min="1"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                                placeholder="اكتب رقم أو اتركه خالي بدون حد"
                            />
                            <p class="mt-1 text-[11px] font-semibold text-brand-muted">عدد المرات المسموح باستخدام كل كود</p>
                        </div>

                        <div>
                            <label class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-brand-muted">تاريخ انتهاء الكود</label>
                            <input
                                v-model="form.expires_at"
                                name="expires_at"
                                type="datetime-local"
                                class="w-full rounded-2xl border border-border bg-white px-4 py-2.5 text-sm font-semibold text-brand-green transition focus:border-brand-orange focus:outline-none focus:ring-2 focus:ring-brand-orange/20"
                            />
                            <p v-if="form.errors.expires_at" class="mt-1 text-xs font-bold text-destructive">{{ form.errors.expires_at }}</p>
                        </div>
                    </div>

                    <label class="inline-flex cursor-pointer items-center gap-2 rounded-2xl bg-white px-4 py-2 ring-1 ring-border/50">
                        <input v-model="form.is_active" type="checkbox" class="size-4 rounded border-border text-brand-orange focus:ring-brand-orange" />
                        <span class="text-sm font-bold text-brand-green">تفعيل الكود للاستخدام الآن</span>
                    </label>

                    <div class="flex items-center gap-3 pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="rounded-2xl bg-brand-orange px-6 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-brand-orange/90 disabled:opacity-50"
                        >
                            <template v-if="form.processing">جاري الحفظ...</template>
                            <template v-else-if="!editingCode && createMode === 'bulk'">إنشاء الأكواد</template>
                            <template v-else>حفظ الكود</template>
                        </button>
                        <button
                            type="button"
                            class="rounded-2xl border border-border bg-white px-5 py-2.5 text-sm font-bold text-brand-muted hover:bg-brand-cream"
                            @click="showForm = false"
                        >
                            إلغاء
                        </button>
                    </div>
                </form>
            </div>
        </transition>

        <AdminEmptyState
            v-if="codes.length === 0"
            title="لا توجد أكواد خصم"
            description="أنشئ كود الخصم الأول لجذب المزيد من الطلبات للعملاء"
            :icon="Tag"
        />

        <div v-else class="grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="code in codes"
                :key="code.id"
                class="group relative overflow-hidden rounded-3xl border border-border/60 bg-white p-6 shadow-sm transition duration-200 hover:-translate-y-1 hover:border-brand-orange/40 hover:shadow-md"
            >
                <div class="flex items-start justify-between gap-3 border-b border-dashed border-border/60 pb-4">
                    <div class="flex items-center gap-3">
                        <div class="flex size-11 items-center justify-center rounded-2xl bg-brand-orange/10 text-brand-orange ring-1 ring-brand-orange/20">
                            <Ticket class="size-6 stroke-[2]" />
                        </div>
                        <div>
                            <p class="font-mono text-lg font-black tracking-widest text-brand-green group-hover:text-brand-orange transition" dir="ltr">
                                {{ code.code }}
                            </p>
                            <span
                                class="mt-1 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[11px] font-extrabold ring-1"
                                :class="code.is_usable ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-rose-50 text-rose-700 ring-rose-200'"
                            >
                                <CheckCircle2 v-if="code.is_usable" class="size-3" />
                                <XCircle v-else class="size-3" />
                                {{ code.is_usable ? 'متاح للاستخدام' : 'منتهي / معطل' }}
                            </span>
                        </div>
                    </div>

                    <div class="text-right">
                        <span class="text-3xl font-black text-brand-orange tracking-tight">
                            {{ code.discount_percentage }}%
                        </span>
                        <p class="text-[10px] font-bold text-brand-muted uppercase">خصم</p>
                    </div>
                </div>

                <div class="mt-4 space-y-2 text-xs font-semibold text-brand-muted">
                    <div class="flex items-center justify-between">
                        <span>الاستخدامات:</span>
                        <span class="font-bold text-brand-green">{{ code.times_used }} <template v-if="code.max_uses">/ {{ code.max_uses }}</template></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>عدد الطلبات:</span>
                        <span class="font-bold text-brand-green">{{ code.orders_count }} طلب</span>
                    </div>
                    <div class="flex items-center justify-between text-[11px]">
                        <span>تاريخ الانتهاء:</span>
                        <span class="font-bold text-brand-muted/80">{{ formatDate(code.expires_at) }}</span>
                    </div>
                </div>

                <div class="mt-5 flex items-center justify-end gap-2 border-t border-border/40 pt-3">
                    <Can permission="codes.update">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-brand-cream/80 text-brand-orange transition hover:bg-brand-orange hover:text-white"
                            title="تعديل"
                            @click="openEdit(code)"
                        >
                            <Edit3 class="size-4" />
                        </button>
                    </Can>
                    <Can permission="codes.delete">
                        <button
                            type="button"
                            class="inline-flex size-9 items-center justify-center rounded-xl bg-rose-50 text-destructive transition hover:bg-destructive hover:text-white"
                            title="حذف"
                            @click="deleteCode(code.id)"
                        >
                            <Trash2 class="size-4" />
                        </button>
                    </Can>
                </div>
            </article>
        </div>
    </div>
</template>
