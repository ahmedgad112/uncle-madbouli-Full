<script setup lang="ts">
import AdminPageHeader from '@/components/admin/AdminPageHeader.vue';
import Can from '@/components/admin/Can.vue';
import { Head, useForm } from '@inertiajs/vue3';
import {
    Award,
    CheckCircle2,
    Clock,
    FileText,
    Image as ImageIcon,
    Layout,
    MapPin,
    Megaphone,
    MessageSquareQuote,
    Plus,
    Power,
    Sparkles,
    Trash2,
    Truck,
    Wallet,
} from '@lucide/vue';
import { computed, ref } from 'vue';

type StatItem = { value: string; label: string };
type FeatureItem = { title: string; desc: string };
type TestimonialItem = { name: string; role: string; text: string; rating: number };
type PaymentMethodItem = {
    key: string;
    label: string;
    account_number: string | null;
    is_enabled: boolean;
};


type AreaOption = {
    id: number;
    name: string;
    delivery_fee: number;
    is_active: boolean;
};

type Governorate = {
    id: number;
    name: string;
    is_active: boolean;
    areas: AreaOption[];
};

type AreaRow = {
    id: number | null;
    name: string;
    delivery_fee: number;
    is_active: boolean;
};

type GovernorateRow = {
    uid: string;
    id: number | null;
    name: string;
    is_active: boolean;
    areas: AreaRow[];
};

type ShopSettings = {
    delivery_fee: number;
    announcement_text: string | null;
    announcement_link_text: string | null;
    hotline_phone: string | null;
    opening_hours: string | null;
    contact_email: string | null;
    header_subtitle: string | null;
    hero_badge_text: string | null;
    hero_title_1: string | null;
    hero_title_2: string | null;
    hero_description: string | null;
    hero_search_placeholder: string | null;
    hero_cta_menu_text: string | null;
    hero_cta_offers_text: string | null;
    hero_cta_register_text: string | null;
    hero_image: string | null;
    hero_image_url: string;
    hero_stats: StatItem[] | null;
    features: FeatureItem[] | null;
    testimonials_eyebrow: string | null;
    testimonials_title: string | null;
    testimonials: TestimonialItem[] | null;
    storefront_title: string | null;
    storefront_subtitle: string | null;
    footer_about_text: string | null;
    footer_brand_subtitle: string | null;
    footer_branches_title: string | null;
    footer_contact_title: string | null;
    copyright_text: string | null;
    is_service_paused?: boolean;
    auto_close_outside_hours?: boolean;
    closed_message?: string | null;
    opens_at?: string | null;
    closes_at?: string | null;
    payment_methods?: PaymentMethodItem[] | null;
};


const defaultStats: StatItem[] = [
    { value: '٣٢+ طبقة', label: 'فرد يدوي تقليدي' },
    { value: '٣٥ دقيقة', label: 'متوسط التوصيل' },
    { value: '١٠٠٪', label: 'سمن بلدي طبيعي' },
    { value: '3', label: 'فروع لخدمتكم يومياً' },
];

const defaultFeatures: FeatureItem[] = [
    { title: 'مكونات طازجة يومياً', desc: 'دقيق فاخر، سمن بلدي صافي ١٠٠٪، وخضروات وأجبان كل صباح' },
    { title: 'طعم مصري أصيل', desc: 'فرد يدوي تقليدي وخبز في أفران حجرية بقرمشة ذهبية' },
    { title: 'يُصنع بحب وشغف', desc: 'كل فطيرة تُفرد وتُحشى عند الطلب خصيصاً لتصلك طازجة' },
    { title: 'توصيل سريع وساخن', desc: 'عبوات حرارية تحافظ على القرمشة والحرارة خلال ٣٥-٤٥ دقيقة' },
];

const defaultTestimonials: TestimonialItem[] = [
    {
        name: 'أحمد محمود',
        role: 'عميل دائم',
        text: 'بطلب من موقع عم مدبولي من فترة، والمنيو واضح وسهل أختار منه. الفطير طعمه زي زمان والتوصيل وصل ساخن.',
        rating: 5,
    },
    {
        name: 'سارة حسن',
        role: 'عميلة',
        text: 'الطلب من الموقع سهل جداً ومن غير ما أتصل، والتغليف محترم والأكل وصل طازج. تجربة مريحة من أول مرة.',
        rating: 5,
    },
    {
        name: 'محمد مصطفى',
        role: 'عميل',
        text: 'كل الأصناف في مكان واحد: فطير ومشلتت ومخبوزات. بطلب من الموقع للعيلة كل أسبوع والخدمة محترمة جداً.',
        rating: 5,
    },
];

const defaultPaymentMethods: PaymentMethodItem[] = [
    { key: 'cash_on_delivery', label: 'كاش عند التوصيل', account_number: null, is_enabled: true },
    { key: 'instapay', label: 'إنستا باي', account_number: null, is_enabled: true },
    { key: 'vodafone_cash', label: 'فودافون كاش', account_number: null, is_enabled: true },
    { key: 'visa', label: 'دفع فيزا', account_number: null, is_enabled: true },
];

const BRANCHES_STAT_INDEX = 3;


const props = defineProps<{
    settings?: ShopSettings;
    governorates: Governorate[];
    active_branch_count?: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'إعدادات المتجر والنصوص', href: '/admin/delivery-fee' },
        ],
    },
});

const liveBranchCount = computed(() => String(props.active_branch_count ?? 0));

function withLiveBranchCount(stats: StatItem[]): StatItem[] {
    return stats.map((stat, index) =>
        index === BRANCHES_STAT_INDEX ? { ...stat, value: liveBranchCount.value } : { ...stat },
    );
}

let rowCounter = 0;

function nextRowUid(): string {
    rowCounter += 1;

    return `governorate-row-${rowCounter}`;
}

const governorateForm = useForm<{ governorates: GovernorateRow[] }>({
    governorates: props.governorates.map((governorate) => ({
        uid: nextRowUid(),
        id: governorate.id,
        name: governorate.name,
        is_active: governorate.is_active,
        areas: governorate.areas.map((area) => ({ ...area })),
    })),
});

const expandedGovernorates = ref<Record<string, boolean>>(
    Object.fromEntries(governorateForm.governorates.map((row) => [row.uid, true])),
);

const governorateErrors = computed(() =>
    Object.entries(governorateForm.errors)
        .filter(([key]) => key === 'governorates' || key.startsWith('governorates.'))
        .map(([, message]) => message),
);

function toggleGovernorateAreas(uid: string): void {
    expandedGovernorates.value[uid] = !expandedGovernorates.value[uid];
}

function addGovernorate(): void {
    const uid = nextRowUid();

    governorateForm.governorates.push({
        uid,
        id: null,
        name: '',
        is_active: true,
        areas: [],
    });
    expandedGovernorates.value[uid] = true;
}

function removeGovernorate(index: number): void {
    if (governorateForm.governorates.length <= 1) {
        return;
    }

    governorateForm.governorates.splice(index, 1);
}

function addArea(governorateIndex: number): void {
    governorateForm.governorates[governorateIndex].areas.push({
        id: null,
        name: '',
        delivery_fee: 0,
        is_active: true,
    });
}

function removeArea(governorateIndex: number, areaIndex: number): void {
    governorateForm.governorates[governorateIndex].areas.splice(areaIndex, 1);
}

function clockValue(value: string | null | undefined, fallback: string): string {
    if (!value) {
        return fallback;
    }

    return value.slice(0, 5);
}

const serviceForm = useForm({
    is_service_paused: Boolean(props.settings?.is_service_paused),
    auto_close_outside_hours: Boolean(props.settings?.auto_close_outside_hours),
    closed_message:
        props.settings?.closed_message ??
        'عذراً، الموقع مغلق حالياً وخدمة الطلبات متوقفة. نرحب بكم مجدداً خلال مواعيد العمل.',
    opens_at: clockValue(props.settings?.opens_at, '09:00'),
    closes_at: clockValue(props.settings?.closes_at, '23:00'),
});

const headerForm = useForm({
    announcement_text: props.settings?.announcement_text ?? 'تصفّح باقاتنا المختارة واطلب أكثر من صنف بسعر مميز',
    announcement_link_text: props.settings?.announcement_link_text ?? 'شاهد العروض',
    hotline_phone: props.settings?.hotline_phone ?? '19850',
    opening_hours: props.settings?.opening_hours ?? 'من الساعة 9:00 صباحاً حتى 11:00 مساءً',
    contact_email: props.settings?.contact_email ?? 'contact@uncle-madbouli.com',
    header_subtitle: props.settings?.header_subtitle ?? 'طعم زمان.. على كيف كيفك',
});

const heroForm = useForm({
    hero_image: null as File | null,
    remove_hero_image: false,
    hero_badge_text: props.settings?.hero_badge_text ?? 'مخبز وفطاطري مصري فاخر · سمن بلدي صافي',
    hero_title_1: props.settings?.hero_title_1 ?? 'فطير مصري أصيل...',
    hero_title_2: props.settings?.hero_title_2 ?? 'طبقات من السمن البلدي والقرمشة الذهبية',
    hero_description:
        props.settings?.hero_description ??
        'فطير مشلتت، فطير شرقي حادق وحلو، وبيتزا مخبوزة على الحجر تُحضر طازجة عند الطلب وتصلك ساخنة لحد باب بيتك.',
    hero_search_placeholder: props.settings?.hero_search_placeholder ?? 'ابحث عن فطير، مشلتت، بيتزا...',
    hero_cta_menu_text: props.settings?.hero_cta_menu_text ?? 'اطلب الآن',
    hero_cta_offers_text: props.settings?.hero_cta_offers_text ?? 'تصفح المنيو',
    hero_cta_register_text: props.settings?.hero_cta_register_text ?? 'إنشاء حساب',
});

const statsForm = useForm({
    hero_stats: withLiveBranchCount(
        props.settings?.hero_stats?.length ? [...props.settings.hero_stats] : defaultStats.map((s) => ({ ...s })),
    ),
});

const featuresForm = useForm({
    features: props.settings?.features?.length ? [...props.settings.features] : defaultFeatures.map((f) => ({ ...f })),
});

const testimonialsForm = useForm({
    testimonials_eyebrow: props.settings?.testimonials_eyebrow ?? 'آراء عملائنا',
    testimonials_title: props.settings?.testimonials_title ?? 'كلمات نسعد بها كل يوم',
    testimonials: props.settings?.testimonials?.length
        ? props.settings.testimonials.map((t) => ({ ...t }))
        : defaultTestimonials.map((t) => ({ ...t })),
});

const catalogForm = useForm({
    storefront_title: props.settings?.storefront_title ?? 'منيو عم مدبولي',
    storefront_subtitle:
        props.settings?.storefront_subtitle ?? 'استكشف أصناف الفطير والمخبوزات الطازجة',
});

const footerForm = useForm({
    footer_about_text:
        props.settings?.footer_about_text ??
        'طعم زمان.. على كيف كيفك — فطير مشلتت ومخبوزات مصرية أصيلة تُفرد وتُخبز طازجة عند الطلب.',
    footer_brand_subtitle: props.settings?.footer_brand_subtitle ?? 'طعم زمان.. على كيف كيفك',
    footer_branches_title: props.settings?.footer_branches_title ?? 'فروعنا',
    footer_contact_title: props.settings?.footer_contact_title ?? 'ساعات العمل والتواصل',
    copyright_text: props.settings?.copyright_text ?? 'جميع الحقوق محفوظة — عم مدبولي',
});

const paymentMethodsForm = useForm({
    payment_methods: props.settings?.payment_methods?.length
        ? props.settings.payment_methods.map((method) => ({
              key: method.key,
              label: method.label,
              account_number: method.account_number ?? '',
              is_enabled: method.is_enabled !== false,
          }))
        : defaultPaymentMethods.map((method) => ({ ...method, account_number: method.account_number ?? '' })),
});

function addPaymentMethod(): void {
    paymentMethodsForm.payment_methods.push({
        key: '',
        label: '',
        account_number: '',
        is_enabled: true,
    });
}

function removePaymentMethod(index: number): void {
    if (paymentMethodsForm.payment_methods.length <= 1) {
        return;
    }

    paymentMethodsForm.payment_methods.splice(index, 1);
}

const heroPreviewUrl = ref(props.settings?.hero_image_url ?? '/images/hero_bg.jpg');
const heroFileInput = ref<HTMLInputElement | null>(null);

const hasCustomHeroImage = computed(() => Boolean(props.settings?.hero_image) && !heroForm.remove_hero_image);

function onHeroImageChange(event: Event): void {
    const input = event.target as HTMLInputElement;
    const file = input.files?.[0] ?? null;

    heroForm.hero_image = file;
    heroForm.remove_hero_image = false;

    if (file) {
        heroPreviewUrl.value = URL.createObjectURL(file);
    }
}

function clearHeroImage(): void {
    heroForm.hero_image = null;
    heroForm.remove_hero_image = true;
    heroPreviewUrl.value = '/images/hero_bg.jpg';

    if (heroFileInput.value) {
        heroFileInput.value.value = '';
    }
}

function submitService(): void {
    serviceForm
        .transform((data) => ({
            ...data,
            is_service_paused: data.is_service_paused ? 1 : 0,
            auto_close_outside_hours: data.auto_close_outside_hours ? 1 : 0,
        }))
        .put('/admin/delivery-fee', {
            preserveScroll: true,
        });
}

function submitGovernorates(): void {
    governorateForm.put('/admin/governorates', {
        preserveScroll: true,
    });
}

function submitSection(
    form: { put: (url: string, options?: object) => void; transform?: (callback: (data: Record<string, unknown>) => Record<string, unknown>) => unknown },
    options: { forceFormData?: boolean } = {},
): void {
    form.put('/admin/delivery-fee', {
        preserveScroll: true,
        forceFormData: options.forceFormData ?? false,
    });
}

function submitHero(): void {
    const needsFormData = Boolean(heroForm.hero_image) || heroForm.remove_hero_image;

    heroForm
        .transform((data) => ({
            ...data,
            remove_hero_image: data.remove_hero_image ? 1 : 0,
            hero_image: data.hero_image ?? undefined,
        }))
        .put('/admin/delivery-fee', {
            preserveScroll: true,
            forceFormData: needsFormData,
        });
}
</script>

<template>
    <Head title="إدارة نصوص وإعدادات متجر العميل" />

    <div class="mx-auto max-w-4xl space-y-5 pb-8 sm:space-y-6 sm:pb-12">
        <AdminPageHeader
            title="إعدادات المتجر والنصوص العامة"
            subtitle="التحكم الكامل في صورة الهيرو، الإحصائيات، المميزات، الآراء، والنصوص الظاهرة للعميل"
            :icon="Layout"
        />

        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitService"
        >
            <div
                class="flex items-center gap-3 border-b border-border/40 px-6 py-4 text-white"
                :class="serviceForm.is_service_paused ? 'bg-gradient-to-r from-rose-700 to-rose-600' : 'bg-gradient-to-r from-brand-green to-brand-green/90'"
            >
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Power class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">حالة الخدمة ومواعيد العمل</h2>
                    <p class="text-xs text-white/80">إيقاف الطلبات من الموقع وإظهار رسالة الإغلاق للعملاء</p>
                </div>
            </div>
            <div class="space-y-5 p-6">
                <div
                    class="flex flex-col gap-4 rounded-2xl border p-4 sm:flex-row sm:items-center sm:justify-between"
                    :class="serviceForm.is_service_paused ? 'border-rose-200 bg-rose-50' : 'border-emerald-200 bg-emerald-50/70'"
                >
                    <div>
                        <p class="text-sm font-black" :class="serviceForm.is_service_paused ? 'text-rose-800' : 'text-emerald-800'">
                            {{ serviceForm.is_service_paused ? 'الخدمة متوقفة حالياً' : 'الخدمة متاحة للعملاء' }}
                        </p>
                        <p class="mt-1 text-xs font-semibold" :class="serviceForm.is_service_paused ? 'text-rose-700/80' : 'text-emerald-700/80'">
                            {{ serviceForm.is_service_paused ? 'لن يتمكن العملاء من إضافة طلبات حتى تعيد تشغيل الخدمة' : 'يمكن للعملاء التصفح وإتمام الطلبات حسب مواعيد العمل' }}
                        </p>
                    </div>
                    <label class="inline-flex cursor-pointer items-center gap-3">
                        <span class="text-xs font-bold text-brand-green">إيقاف الخدمة</span>
                        <span class="relative inline-flex h-8 w-14 items-center">
                            <input v-model="serviceForm.is_service_paused" type="checkbox" class="peer sr-only" />
                            <span class="absolute inset-0 rounded-full bg-emerald-500 transition peer-checked:bg-rose-600"></span>
                            <span class="absolute start-1 size-6 rounded-full bg-white shadow transition peer-checked:start-7"></span>
                        </span>
                    </label>
                </div>

                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">رسالة الإغلاق الظاهرة للعميل</label>
                    <textarea
                        v-model="serviceForm.closed_message"
                        rows="3"
                        class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none"
                    />
                    <p v-if="serviceForm.errors.closed_message" class="mt-1.5 text-xs font-bold text-destructive">
                        {{ serviceForm.errors.closed_message }}
                    </p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 flex items-center gap-1.5 text-xs font-bold text-brand-green">
                            <Clock class="size-3.5" />
                            بداية العمل
                        </label>
                        <input
                            v-model="serviceForm.opens_at"
                            type="time"
                            dir="ltr"
                            class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none"
                        />
                        <p v-if="serviceForm.errors.opens_at" class="mt-1.5 text-xs font-bold text-destructive">
                            {{ serviceForm.errors.opens_at }}
                        </p>
                    </div>
                    <div>
                        <label class="mb-2 flex items-center gap-1.5 text-xs font-bold text-brand-green">
                            <Clock class="size-3.5" />
                            نهاية العمل
                        </label>
                        <input
                            v-model="serviceForm.closes_at"
                            type="time"
                            dir="ltr"
                            class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none"
                        />
                        <p v-if="serviceForm.errors.closes_at" class="mt-1.5 text-xs font-bold text-destructive">
                            {{ serviceForm.errors.closes_at }}
                        </p>
                    </div>
                </div>

                <label class="flex cursor-pointer items-start gap-3 rounded-2xl border border-border/60 bg-brand-cream/20 p-4">
                    <input
                        v-model="serviceForm.auto_close_outside_hours"
                        type="checkbox"
                        class="mt-0.5 size-4 rounded border-amber-300 accent-brand-orange"
                    />
                    <span>
                        <span class="block text-sm font-bold text-brand-green">إغلاق المتجر تلقائياً خارج مواعيد العمل</span>
                        <span class="mt-1 block text-xs font-semibold text-brand-muted">
                            عند التفعيل تُوقف الطلبات تلقائياً قبل ساعة الفتح وبعد ساعة الإغلاق، مع الإبقاء على زر الإيقاف اليدوي لأي ظرف طارئ
                        </span>
                    </span>
                </label>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="serviceForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ serviceForm.processing ? 'جاري الحفظ...' : 'حفظ حالة الخدمة والمواعيد' }}
                    </button>
                </div>
            </Can>
        </form>

        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(paymentMethodsForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Wallet class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">طرق الدفع</h2>
                    <p class="text-xs text-white/80">أضف الطرق الظاهرة عند إتمام الطلب مع أرقام التحويل</p>
                </div>
            </div>
            <div class="space-y-4 p-6">
                <p v-if="paymentMethodsForm.errors.payment_methods" class="text-xs font-bold text-destructive">
                    {{ paymentMethodsForm.errors.payment_methods }}
                </p>
                <div
                    v-for="(method, index) in paymentMethodsForm.payment_methods"
                    :key="index"
                    class="rounded-2xl border border-border/60 bg-brand-cream/20 p-4"
                >
                    <div class="mb-3 flex items-center justify-between gap-3">
                        <p class="text-xs font-black text-brand-orange">طريقة {{ index + 1 }}</p>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1 rounded-xl border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-[11px] font-bold text-rose-700 transition hover:bg-rose-100 disabled:opacity-40"
                            :disabled="paymentMethodsForm.payment_methods.length <= 1"
                            @click="removePaymentMethod(index)"
                        >
                            <Trash2 class="size-3.5" />
                            حذف
                        </button>
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">اسم الطريقة</label>
                            <input
                                v-model="method.label"
                                type="text"
                                required
                                placeholder="مثال: فودافون كاش"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-bold focus:border-brand-orange focus:outline-none"
                            />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">رقم الحساب / المحفظة</label>
                            <input
                                v-model="method.account_number"
                                type="text"
                                dir="ltr"
                                placeholder="010xxxxxxxx"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none"
                            />
                        </div>
                    </div>
                    <label class="mt-3 flex cursor-pointer items-center gap-2">
                        <input v-model="method.is_enabled" type="checkbox" class="size-4 rounded border-border" />
                        <span class="text-xs font-bold text-brand-green">مفعّلة للعملاء</span>
                    </label>
                </div>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl border border-dashed border-brand-orange/40 bg-orange-50 px-4 py-3 text-sm font-bold text-brand-orange transition hover:bg-orange-100"
                    @click="addPaymentMethod"
                >
                    <Plus class="size-4" />
                    إضافة طريقة دفع
                </button>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button
                        type="submit"
                        :disabled="paymentMethodsForm.processing"
                        class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8"
                    >
                        <CheckCircle2 class="size-4" />
                        {{ paymentMethodsForm.processing ? 'جاري الحفظ...' : 'حفظ طرق الدفع' }}
                    </button>
                </div>
            </Can>
        </form>

        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitGovernorates"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Truck class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">المحافظات والمناطق وأسعار التوصيل</h2>
                    <p class="text-xs text-white/80">كل منطقة لها سعر توصيل مستقل. المحافظة للتجميع فقط، والسعر يتحسب من المنطقة</p>
                </div>
            </div>
            <div class="space-y-3 p-6">
                <ul v-if="governorateErrors.length" class="space-y-1 rounded-2xl border border-rose-200 bg-rose-50 p-3">
                    <li v-for="message in governorateErrors" :key="message" class="text-xs font-bold text-destructive">{{ message }}</li>
                </ul>

                <div
                    v-for="(row, index) in governorateForm.governorates"
                    :key="row.uid"
                    class="overflow-hidden rounded-2xl border border-border/60 bg-brand-cream/20"
                >
                    <div class="grid grid-cols-[1fr_auto] items-end gap-3 p-4 sm:grid-cols-[1fr_4.5rem_auto]">
                        <div class="col-span-2 sm:col-span-1">
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">اسم المحافظة</label>
                            <input
                                v-model="row.name"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="مثال: القاهرة"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-bold focus:border-brand-orange focus:outline-none"
                            />
                        </div>
                        <label class="flex cursor-pointer items-center gap-2 pb-2.5">
                            <input
                                v-model="row.is_active"
                                type="checkbox"
                                class="size-4 rounded border-amber-300 accent-brand-orange"
                            />
                            <span class="text-xs font-bold text-brand-green">نشطة</span>
                        </label>
                        <div class="flex items-center gap-2 pb-0.5">
                            <button
                                type="button"
                                class="inline-flex items-center gap-1 rounded-xl border border-brand-green/20 bg-white px-3 py-2 text-[11px] font-bold text-brand-green transition hover:bg-brand-cream"
                                @click="toggleGovernorateAreas(row.uid)"
                            >
                                <MapPin class="size-3.5" />
                                المناطق ({{ row.areas.length }})
                            </button>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-xl border border-rose-200 bg-rose-50 p-2 text-rose-700 transition hover:bg-rose-100 disabled:opacity-40"
                                :disabled="governorateForm.governorates.length <= 1"
                                :aria-label="`حذف ${row.name || 'المحافظة'}`"
                                @click="removeGovernorate(index)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                    </div>

                    <div v-if="expandedGovernorates[row.uid]" class="space-y-2 border-t border-border/50 bg-white/70 p-4">
                        <p v-if="!row.areas.length" class="text-xs font-semibold text-brand-muted">
                            أضف مناطق لهذه المحافظة. سعر التوصيل يتحدد لكل منطقة على حدة.
                        </p>
                        <div
                            v-for="(area, areaIndex) in row.areas"
                            :key="area.id ?? `new-${areaIndex}`"
                            class="grid grid-cols-[1fr_6.5rem_auto] items-center gap-3 sm:grid-cols-[1fr_7rem_auto_auto]"
                        >
                            <input
                                v-model="area.name"
                                type="text"
                                required
                                maxlength="255"
                                placeholder="اسم المنطقة"
                                class="min-w-0 rounded-xl border border-border bg-white px-3 py-2 text-sm font-semibold focus:border-brand-orange focus:outline-none"
                            />
                            <div>
                                <label class="mb-1 block text-[11px] font-bold text-brand-green">سعر التوصيل</label>
                                <input
                                    v-model.number="area.delivery_fee"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    required
                                    class="w-full rounded-xl border border-border bg-white px-2 py-2 text-sm font-black text-brand-orange focus:border-brand-orange focus:outline-none"
                                />
                            </div>
                            <label class="flex cursor-pointer items-center gap-2">
                                <input
                                    v-model="area.is_active"
                                    type="checkbox"
                                    class="size-4 rounded border-amber-300 accent-brand-orange"
                                />
                                <span class="text-xs font-bold text-brand-green">نشطة</span>
                            </label>
                            <button
                                type="button"
                                class="inline-flex items-center rounded-xl border border-rose-200 bg-rose-50 p-2 text-rose-700 transition hover:bg-rose-100"
                                :aria-label="`حذف ${area.name || 'المنطقة'}`"
                                @click="removeArea(index, areaIndex)"
                            >
                                <Trash2 class="size-3.5" />
                            </button>
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-2 rounded-xl border border-dashed border-brand-orange/40 bg-orange-50 px-3 py-2 text-xs font-bold text-brand-orange transition hover:bg-orange-100"
                            @click="addArea(index)"
                        >
                            <Plus class="size-3.5" />
                            إضافة منطقة
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-2xl border border-dashed border-brand-orange/40 bg-orange-50 px-4 py-3 text-sm font-bold text-brand-orange transition hover:bg-orange-100"
                    @click="addGovernorate"
                >
                    <Plus class="size-4" />
                    إضافة محافظة
                </button>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="governorateForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ governorateForm.processing ? 'جاري الحفظ...' : 'حفظ المحافظات والمناطق' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 2. Header -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(headerForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Megaphone class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">الشريط الإعلاني والهيدر والمعلومات العامة</h2>
                    <p class="text-xs text-white/80">تخصيص الإعلان العلوي، الخط الساخن، وساعات العمل</p>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-xs font-bold text-brand-green">نص الشريط الإعلاني العلوي</label>
                    <input v-model="headerForm.announcement_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">نص زر الإعلان العلوي</label>
                    <input v-model="headerForm.announcement_link_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">الوصف أسفل اللوجو في الهيدر</label>
                    <input v-model="headerForm.header_subtitle" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">الخط الساخن للتواصل</label>
                    <input v-model="headerForm.hotline_phone" type="text" dir="ltr" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">البريد الإلكتروني للتواصل</label>
                    <input v-model="headerForm.contact_email" type="email" dir="ltr" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-xs font-bold text-brand-green">ساعات وأوقات العمل اليومية</label>
                    <input v-model="headerForm.opening_hours" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="headerForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ headerForm.processing ? 'جاري الحفظ...' : 'حفظ نصوص الهيدر والتواصل' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 3. Hero -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitHero"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Sparkles class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">الشاشة الرئيسية (Hero)</h2>
                    <p class="text-xs text-white/80">الصورة الخلفية، العناوين، وأزرار الدعوة للإجراء</p>
                </div>
            </div>

            <div class="space-y-5 p-6">
                <div>
                    <label class="mb-2 flex items-center gap-2 text-xs font-bold text-brand-green">
                        <ImageIcon class="size-3.5" />
                        صورة خلفية الهيرو
                    </label>
                    <div class="overflow-hidden rounded-2xl border border-border bg-brand-cream/30">
                        <img :src="heroPreviewUrl" alt="معاينة صورة الهيرو" class="h-40 w-full object-cover sm:h-52" />
                    </div>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <label class="inline-flex cursor-pointer items-center justify-center rounded-xl border border-brand-green/20 bg-white px-4 py-2 text-xs font-bold text-brand-green transition hover:bg-brand-cream">
                            اختيار صورة جديدة
                            <input ref="heroFileInput" type="file" accept="image/*" class="hidden" @change="onHeroImageChange" />
                        </label>
                        <button
                            v-if="hasCustomHeroImage || heroForm.hero_image"
                            type="button"
                            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2 text-xs font-bold text-rose-700 transition hover:bg-rose-100"
                            @click="clearHeroImage"
                        >
                            استعادة الصورة الافتراضية
                        </button>
                    </div>
                    <p v-if="heroForm.errors.hero_image" class="mt-1.5 text-xs font-bold text-destructive">{{ heroForm.errors.hero_image }}</p>
                    <p class="mt-1.5 text-[11px] text-brand-muted">يفضّل صورة أفقية عالية الجودة، بحد أقصى 5 ميجابايت.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-xs font-bold text-brand-green">نص البادج المنبثق</label>
                        <input v-model="heroForm.hero_badge_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">العنوان الرئيسي (السطر الأول)</label>
                        <input v-model="heroForm.hero_title_1" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">العنوان الملون (السطر الثاني)</label>
                        <input v-model="heroForm.hero_title_2" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-xs font-bold text-brand-green">الوصف الرئيسي</label>
                        <textarea v-model="heroForm.hero_description" rows="2" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-xs font-bold text-brand-green">نص مربع البحث السريع</label>
                        <input v-model="heroForm.hero_search_placeholder" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">نص زر القائمة</label>
                        <input v-model="heroForm.hero_cta_menu_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">نص زر العروض</label>
                        <input v-model="heroForm.hero_cta_offers_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div class="sm:col-span-2">
                        <label class="mb-2 block text-xs font-bold text-brand-green">نص زر إنشاء حساب</label>
                        <input v-model="heroForm.hero_cta_register_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="heroForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ heroForm.processing ? 'جاري الحفظ...' : 'حفظ الشاشة الرئيسية' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 4. Stats -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(statsForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Award class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">إحصائيات الهيرو</h2>
                    <p class="text-xs text-white/80">سنوات الخبرة، عدد العملاء، الفروع، وغيرها</p>
                </div>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div
                    v-for="(stat, index) in statsForm.hero_stats"
                    :key="index"
                    class="rounded-2xl border border-border/60 bg-brand-cream/20 p-4"
                >
                    <p class="mb-3 text-xs font-black text-brand-orange">إحصائية {{ index + 1 }}</p>
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">القيمة (مثل +35)</label>
                            <input
                                v-model="stat.value"
                                type="text"
                                class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-bold focus:border-brand-orange focus:outline-none disabled:cursor-not-allowed disabled:bg-brand-cream/60 disabled:text-brand-muted"
                                :disabled="index === BRANCHES_STAT_INDEX"
                                :readonly="index === BRANCHES_STAT_INDEX"
                            />
                            <p v-if="index === BRANCHES_STAT_INDEX" class="mt-1.5 text-[11px] font-semibold text-brand-muted">
                                يتحدث تلقائياً من عدد الفروع النشطة في صفحة الفروع
                            </p>
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">الوصف</label>
                            <input v-model="stat.label" type="text" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="statsForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ statsForm.processing ? 'جاري الحفظ...' : 'حفظ الإحصائيات' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 5. Features -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(featuresForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <Award class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">مميزات المتجر</h2>
                    <p class="text-xs text-white/80">الأربعة عناصر تحت الشاشة الرئيسية</p>
                </div>
            </div>
            <div class="grid gap-4 p-6 sm:grid-cols-2">
                <div
                    v-for="(feature, index) in featuresForm.features"
                    :key="index"
                    class="rounded-2xl border border-border/60 bg-brand-cream/20 p-4"
                >
                    <p class="mb-3 text-xs font-black text-brand-orange">ميزة {{ index + 1 }}</p>
                    <div class="space-y-3">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">العنوان</label>
                            <input v-model="feature.title" type="text" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-bold focus:border-brand-orange focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">الوصف</label>
                            <input v-model="feature.desc" type="text" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="featuresForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ featuresForm.processing ? 'جاري الحفظ...' : 'حفظ المميزات' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 6. Testimonials -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(testimonialsForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <MessageSquareQuote class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">آراء العملاء</h2>
                    <p class="text-xs text-white/80">عنوان القسم يظهر في الصفحة الرئيسية — التقييمات تُؤخذ تلقائياً من آراء العملاء عند توفرها</p>
                </div>
            </div>
            <div class="space-y-5 p-6">
                <p class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-xs font-semibold leading-relaxed text-brand-green">
                    قسم «كلمات نسعد بها كل يوم» يعرض تقييمات العملاء الحقيقية تلقائياً. النصوص أدناه تُستخدم فقط إذا لم تتوفر آراء بعد.
                </p>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">العنوان الفرعي الصغير</label>
                        <input v-model="testimonialsForm.testimonials_eyebrow" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                    <div>
                        <label class="mb-2 block text-xs font-bold text-brand-green">العنوان الرئيسي للقسم</label>
                        <input v-model="testimonialsForm.testimonials_title" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                    </div>
                </div>
                <div
                    v-for="(review, index) in testimonialsForm.testimonials"
                    :key="index"
                    class="rounded-2xl border border-border/60 bg-brand-cream/20 p-4"
                >
                    <p class="mb-3 text-xs font-black text-brand-orange">رأي {{ index + 1 }}</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">اسم العميل</label>
                            <input v-model="review.name" type="text" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">الصفة</label>
                            <input v-model="review.role" type="text" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                        </div>
                        <div class="sm:col-span-2">
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">نص الرأي</label>
                            <textarea v-model="review.text" rows="2" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                        </div>
                        <div>
                            <label class="mb-1.5 block text-[11px] font-bold text-brand-green">التقييم (1-5)</label>
                            <input v-model.number="review.rating" type="number" min="1" max="5" class="w-full rounded-xl border border-border bg-white px-3 py-2.5 text-sm font-bold focus:border-brand-orange focus:outline-none" />
                        </div>
                    </div>
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="testimonialsForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ testimonialsForm.processing ? 'جاري الحفظ...' : 'حفظ آراء العملاء' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 7. Catalog -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(catalogForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <FileText class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">عناوين قائمة المنتجات</h2>
                    <p class="text-xs text-white/80">العنوان والوصف الظاهرين في صفحة القائمة</p>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">عنوان قائمة المنتجات</label>
                    <input v-model="catalogForm.storefront_title" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">وصف قائمة المنتجات</label>
                    <input v-model="catalogForm.storefront_subtitle" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="catalogForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ catalogForm.processing ? 'جاري الحفظ...' : 'حفظ عناوين القائمة' }}
                    </button>
                </div>
            </Can>
        </form>

        <!-- 8. Footer -->
        <form
            class="overflow-hidden rounded-3xl border border-border/50 bg-white shadow-sm"
            @submit.prevent="submitSection(footerForm)"
        >
            <div class="flex items-center gap-3 border-b border-border/40 bg-gradient-to-r from-brand-green to-brand-green/90 px-6 py-4 text-white">
                <div class="flex size-9 items-center justify-center rounded-xl bg-white/10 ring-1 ring-white/20">
                    <FileText class="size-4 stroke-[2.2]" />
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-white">نصوص الفوتر</h2>
                    <p class="text-xs text-white/80">نبذة المتجر وعناوين الأقسام وحقوق النشر — الفروع تُدار من صفحة الفروع</p>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label class="mb-2 block text-xs font-bold text-brand-green">فقرة "عن المتجر"</label>
                    <textarea v-model="footerForm.footer_about_text" rows="3" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">الوصف أسفل اسم المتجر</label>
                    <input v-model="footerForm.footer_brand_subtitle" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">عنوان قسم الفروع</label>
                    <input v-model="footerForm.footer_branches_title" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">عنوان قسم التواصل</label>
                    <input v-model="footerForm.footer_contact_title" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
                <div>
                    <label class="mb-2 block text-xs font-bold text-brand-green">نص حقوق النشر</label>
                    <input v-model="footerForm.copyright_text" type="text" class="w-full rounded-2xl border border-border bg-brand-cream/30 px-4 py-3 text-sm font-semibold focus:border-brand-orange focus:outline-none" />
                </div>
            </div>
            <Can permission="orders.update">
                <div class="border-t border-border/40 bg-brand-cream/40 px-6 py-4">
                    <button type="submit" :disabled="footerForm.processing" class="inline-flex w-full items-center justify-center gap-2.5 rounded-2xl bg-gradient-to-r from-brand-orange via-amber-600 to-brand-orange py-3.5 text-sm font-black text-white shadow-lg shadow-brand-orange/20 transition hover:scale-[1.01] disabled:opacity-50 sm:w-auto sm:min-w-52 sm:px-8">
                        <CheckCircle2 class="size-4" />
                        {{ footerForm.processing ? 'جاري الحفظ...' : 'حفظ نصوص الفوتر' }}
                    </button>
                </div>
            </Can>
        </form>
    </div>
</template>
