<script setup lang="ts">
import {
    ArrowRight,
    Banknote,
    Check,
    CheckCircle2,
    Copy,
    CreditCard,
    Loader2,
    Mail,
    MapPin,
    MessageSquare,
    Phone,
    Smartphone,
    Store,
    ImagePlus,
    Tag,
    Truck,
    User,
    Wallet,
    X,
} from '@lucide/vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, type Component } from 'vue';
import { setCart } from '@/lib/cartStore';
import { useStorefrontService } from '@/lib/storefrontService';

type CartItem = {
    type?: 'product' | 'offer';
    line_key?: string;
    product_id: number | null;
    offer_id?: number | null;
    name: string;
    unit_type: string;
    unit_price: number;
    quantity: number;
    total_price: number;
    size_label?: string | null;
    addon_names?: string[];
    notes?: string;
};

type Cart = {
    count: number;
    subtotal: number;
    items: CartItem[];
};

type Discount = {
    code: string;
    discount_percentage: number;
    discount_amount: number;
    total: number;
};

type CustomerData = {
    name: string;
    phone: string;
    address: string | null;
    email: string | null;
    governorate: string | null;
    area: string | null;
    needs_area: boolean;
};

type Branch = {
    id: number;
    name: string;
    phone: string | null;
    address: string | null;
};

type FulfillmentType = 'delivery' | 'pickup';

type CheckoutPreferences = {
    fulfillment_type: FulfillmentType;
    branch_id: number | null;
};

type PaymentMethodOption = {
    key: string;
    label: string;
    account_number: string | null;
    is_enabled: boolean;
};

const props = defineProps<{
    cart: Cart;
    discount: Discount | null;
    customer: CustomerData;
    delivery_fee: number;
    branches: Branch[];
    checkout_preferences: CheckoutPreferences;
    payment_methods: PaymentMethodOption[];
}>();

const form = useForm({
    fulfillment_type: props.checkout_preferences.fulfillment_type,
    branch_id: props.checkout_preferences.branch_id,
    payment_method: props.payment_methods[0]?.key ?? '',
    payment_sender_number: '',
    payment_reference: '',
    payment_proof: null as File | null,
    card_number: '',
    card_expiry: '',
    card_cvv: '',
    order_notes: '',
});

const paymentMethodIcons: Record<string, Component> = {
    cash_on_delivery: Banknote,
    instapay: Smartphone,
    vodafone_cash: Wallet,
    visa: CreditCard,
};

const proofPreviewUrl = ref<string | null>(null);
const copiedAccountNumber = ref<string | null>(null);
const isCardFlipped = ref(false);
let copiedResetTimer: ReturnType<typeof setTimeout> | null = null;

const discountForm = useForm({
    code: '',
});

const { isServiceClosed, closedMessage } = useStorefrontService();

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
    offer: 'عرض',
};

const isPickup = computed(() => form.fulfillment_type === 'pickup');

const selectedPaymentMethod = computed(() =>
    props.payment_methods.find((method) => method.key === form.payment_method) ?? null,
);

const requiresTransferProof = computed(
    () =>
        form.payment_method !== '' &&
        form.payment_method !== 'cash_on_delivery' &&
        form.payment_method !== 'visa',
);

const requiresCardDetails = computed(() => form.payment_method === 'visa');

const cardNumberDigits = computed(() => form.card_number.replace(/\D/g, '').slice(0, 16));

const cardNumberDisplay = computed(() => {
    const digits = cardNumberDigits.value.padEnd(16, ' ');
    const groups: string[] = [];

    for (let index = 0; index < 16; index += 4) {
        const chunk = digits.slice(index, index + 4);
        const rendered = [...chunk]
            .map((char, offset) => {
                const absolute = index + offset;

                if (char === ' ') {
                    return '•';
                }

                // Only the last four entered digits stay visible; earlier digits are masked.
                const revealFrom = Math.max(0, cardNumberDigits.value.length - 4);

                return absolute >= revealFrom ? char : '•';
            })
            .join('');

        groups.push(rendered);
    }

    return groups.join(' ');
});

const cardExpiryDisplay = computed(() => {
    const value = form.card_expiry.trim();

    if (value === '') {
        return 'MM/YY';
    }

    return value.padEnd(5, '•');
});

const cardCvvDisplay = computed(() => {
    if (form.card_cvv === '') {
        return '•••';
    }

    return form.card_cvv.padEnd(3, '•').slice(0, Math.max(3, form.card_cvv.length));
});

const cardholderDisplay = computed(() => {
    const name = props.customer.name?.trim();

    return name && name !== '' ? name : 'CARDHOLDER';
});

const effectiveDeliveryFee = computed(() => (isPickup.value ? 0 : props.delivery_fee));

const selectedBranch = computed(() =>
    props.branches.find((branch) => branch.id === form.branch_id) ?? null,
);

const deliveryPlaceLabel = computed(() => props.customer.area ?? props.customer.governorate);

const payableTotal = computed(() => {
    if (!isPickup.value && props.discount) {
        return props.discount.total - props.delivery_fee + effectiveDeliveryFee.value;
    }

    return props.cart.subtotal + effectiveDeliveryFee.value;
});

const canSubmit = computed(() => {
    const hasFulfillment = isPickup.value
        ? form.branch_id !== null
        : Boolean(props.customer.address && props.customer.governorate && !props.customer.needs_area);

    if (!hasFulfillment) {
        return false;
    }

    if (requiresTransferProof.value) {
        return form.payment_sender_number.trim() !== '' && form.payment_proof !== null;
    }

    if (requiresCardDetails.value) {
        return (
            form.card_number.replace(/\D/g, '').length >= 12 &&
            /^(0[1-9]|1[0-2])\s*\/\s*\d{2}$/.test(form.card_expiry.trim()) &&
            /^\d{3,4}$/.test(form.card_cvv.trim())
        );
    }

    return true;
});

function paymentIconFor(key: string): Component {
    return paymentMethodIcons[key] ?? Wallet;
}

function formatCardNumber(value: string): string {
    return value
        .replace(/\D/g, '')
        .slice(0, 19)
        .replace(/(\d{4})(?=\d)/g, '$1 ')
        .trim();
}

function formatCardExpiry(value: string): string {
    const digits = value.replace(/\D/g, '').slice(0, 4);

    if (digits.length <= 2) {
        return digits;
    }

    return `${digits.slice(0, 2)}/${digits.slice(2)}`;
}

function onCardNumberInput(event: Event): void {
    form.card_number = formatCardNumber((event.target as HTMLInputElement).value);
}

function onCardExpiryInput(event: Event): void {
    form.card_expiry = formatCardExpiry((event.target as HTMLInputElement).value);
}

function onCardCvvInput(event: Event): void {
    form.card_cvv = (event.target as HTMLInputElement).value.replace(/\D/g, '').slice(0, 4);
}

function setCardFlipped(flipped: boolean): void {
    isCardFlipped.value = flipped;
}

function setFulfillmentType(type: FulfillmentType): void {
    form.fulfillment_type = type;

    if (type === 'delivery') {
        form.branch_id = null;
    }
}

function onProofChange(event: Event): void {
    const file = (event.target as HTMLInputElement).files?.[0] ?? null;
    form.payment_proof = file;

    if (proofPreviewUrl.value) {
        URL.revokeObjectURL(proofPreviewUrl.value);
        proofPreviewUrl.value = null;
    }

    proofPreviewUrl.value = file ? URL.createObjectURL(file) : null;
}

function submit(): void {
    if (isServiceClosed.value) {
        return;
    }

    form.post('/checkout', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            setCart({ count: 0, subtotal: 0, items: [] });
        },
    });
}

function applyDiscount(): void {
    discountForm
        .transform((data) => ({
            ...data,
            fulfillment_type: form.fulfillment_type,
            branch_id: form.branch_id,
        }))
        .post('/checkout/discount', {
            preserveScroll: true,
            onSuccess: () => {
                discountForm.reset('code');
            },
        });
}

function removeDiscount(): void {
    discountForm
        .transform(() => ({
            fulfillment_type: form.fulfillment_type,
            branch_id: form.branch_id,
        }))
        .delete('/checkout/discount', { preserveScroll: true });
}

function itemKey(item: CartItem): string {
    return item.line_key || (item.type === 'offer' ? `offer-${item.offer_id}` : `product-${item.product_id}`);
}

async function copyAccountNumber(accountNumber: string, event?: Event): Promise<void> {
    event?.stopPropagation();
    event?.preventDefault();

    const value = accountNumber.trim();

    if (value === '') {
        return;
    }

    try {
        if (navigator.clipboard?.writeText) {
            await navigator.clipboard.writeText(value);
        } else {
            const input = document.createElement('input');
            input.value = value;
            input.setAttribute('readonly', '');
            input.style.position = 'fixed';
            input.style.opacity = '0';
            document.body.appendChild(input);
            input.select();
            document.execCommand('copy');
            document.body.removeChild(input);
        }

        copiedAccountNumber.value = value;

        if (copiedResetTimer !== null) {
            clearTimeout(copiedResetTimer);
        }

        copiedResetTimer = setTimeout(() => {
            copiedAccountNumber.value = null;
            copiedResetTimer = null;
        }, 1800);
    } catch {
        copiedAccountNumber.value = null;
    }
}

function isAccountCopied(accountNumber: string | null | undefined): boolean {
    return Boolean(accountNumber && copiedAccountNumber.value === accountNumber);
}
</script>

<template>
    <Head title="إتمام الطلب" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">إتمام الطلب</h1>
            <p class="page-banner__subtitle">راجع بياناتك وأكّد طلبك</p>
        </div>
    </section>

    <section class="section section--checkout">
        <div class="container">
            <div
                v-if="isServiceClosed"
                class="alert-success is-visible mb-6 !border !border-red-200 !bg-red-50 !text-red-800"
                role="alert"
            >
                {{ closedMessage }}
            </div>

            <div class="checkout-layout">
                <div class="checkout-main">
                    <div class="panel">
                        <div class="checkout-panel-title checkout-panel-title--row">
                            <span>ملخص الطلب ({{ cart.count }})</span>
                            <Link href="/cart" class="checkout-edit-link">تعديل</Link>
                        </div>

                        <div
                            v-for="item in cart.items"
                            :key="itemKey(item)"
                            class="checkout-line"
                        >
                            <div class="checkout-line__body">
                                <p class="checkout-line__name">
                                    <span v-if="item.type === 'offer'" style="color: var(--color-accent)">عرض · </span>
                                    {{ item.name }}
                                </p>
                                <p
                                    v-if="item.size_label || item.addon_names?.length || item.notes"
                                    class="checkout-line__meta"
                                >
                                    <span v-if="item.size_label">{{ item.size_label }}</span>
                                    <span v-if="item.addon_names?.length">
                                        <span v-if="item.size_label"> · </span>
                                        {{ item.addon_names.join(' + ') }}
                                    </span>
                                    <span v-if="item.notes">
                                        <span v-if="item.size_label || item.addon_names?.length"> · </span>
                                        ملاحظة: {{ item.notes }}
                                    </span>
                                </p>
                                <p class="checkout-line__meta">
                                    {{ item.quantity }} {{ unitLabels[item.unit_type] ?? item.unit_type }}
                                    × {{ item.unit_price.toLocaleString('ar-EG') }} ج.م
                                </p>
                            </div>
                            <p class="checkout-line__price">{{ item.total_price.toLocaleString('ar-EG') }} ج.م</p>
                        </div>
                    </div>

                    <div v-if="!isPickup" class="panel">
                        <h2 class="checkout-panel-title">
                            <Tag class="size-4" />
                            كود الخصم
                        </h2>
                        <div v-if="discount" class="payment-option" style="margin-block: 0">
                            <div>
                                <p class="font-semibold">
                                    تم تطبيق الكود
                                    <span dir="ltr" class="font-bold">{{ discount.code }}</span>
                                    ({{ discount.discount_percentage }}%)
                                </p>
                                <p class="mt-1 text-sm">
                                    توفير {{ discount.discount_amount.toLocaleString('ar-EG') }} ج.م
                                </p>
                            </div>
                            <button type="button" class="btn btn--outline btn--sm" @click="removeDiscount">
                                <X class="size-4" />
                            </button>
                        </div>
                        <form v-else class="flex flex-wrap gap-2" @submit.prevent="applyDiscount">
                            <input
                                v-model="discountForm.code"
                                type="text"
                                dir="ltr"
                                placeholder="كود الخصم"
                                class="search-input min-w-0 flex-1 uppercase"
                            />
                            <button
                                type="submit"
                                :disabled="discountForm.processing || !discountForm.code"
                                class="btn btn--primary"
                            >
                                تطبيق
                            </button>
                        </form>
                        <p v-if="discountForm.errors.code" class="field__error mt-2 !block">{{ discountForm.errors.code }}</p>
                    </div>

                    <div class="panel">
                        <h2 class="checkout-panel-title">
                            <Truck class="size-4" />
                            طريقة الاستلام
                        </h2>
                        <div class="checkout-choice-grid">
                            <button
                                type="button"
                                class="checkout-choice"
                                :class="{ 'is-selected': form.fulfillment_type === 'delivery' }"
                                @click="setFulfillmentType('delivery')"
                            >
                                <Truck class="size-5" />
                                توصيل
                            </button>
                            <button
                                type="button"
                                class="checkout-choice"
                                :class="{ 'is-selected': form.fulfillment_type === 'pickup' }"
                                @click="setFulfillmentType('pickup')"
                            >
                                <Store class="size-5" />
                                استلام فرع
                            </button>
                        </div>

                        <div v-if="isPickup" class="mt-4 grid gap-3">
                            <div class="field" :class="{ 'has-error': form.errors.branch_id }">
                                <label for="branch_id">
                                    <Store class="inline size-4" />
                                    اختر الفرع
                                </label>
                                <select id="branch_id" v-model="form.branch_id">
                                    <option :value="null" disabled>— اختر فرعاً —</option>
                                    <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                                        {{ branch.name }}
                                    </option>
                                </select>
                                <span v-if="form.errors.branch_id" class="field__error">{{ form.errors.branch_id }}</span>
                            </div>

                            <div v-if="selectedBranch" class="contact-item">
                                <span class="contact-item__icon"><MapPin class="size-4" /></span>
                                <div>
                                    <p class="font-bold">{{ selectedBranch.name }}</p>
                                    <p v-if="selectedBranch.address" class="mt-1 text-sm opacity-80">{{ selectedBranch.address }}</p>
                                    <p v-if="selectedBranch.phone" class="mt-1 text-sm opacity-80" dir="ltr">{{ selectedBranch.phone }}</p>
                                </div>
                            </div>

                            <p v-if="branches.length === 0" class="field__error !block text-sm">
                                لا توجد فروع متاحة للاستلام حالياً.
                            </p>
                        </div>
                    </div>

                    <div v-if="!isPickup" class="panel">
                        <h2 class="checkout-panel-title">
                            <MapPin class="size-4" />
                            بيانات التوصيل
                        </h2>
                        <div class="contact-cards">
                            <div class="contact-item">
                                <span class="contact-item__icon"><User class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">الاسم</p>
                                    <p class="font-bold">{{ customer.name }}</p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-item__icon"><Phone class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">الهاتف</p>
                                    <p class="font-bold" dir="ltr">{{ customer.phone }}</p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-item__icon"><MapPin class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">المحافظة</p>
                                    <p v-if="customer.governorate" class="font-bold">
                                        {{ customer.governorate }}<template v-if="customer.area"> — {{ customer.area }}</template>
                                    </p>
                                    <p v-else class="text-sm text-red-600">
                                        لم تُختر محافظة بعد —
                                        <Link href="/customer/profile" class="underline">حدّث حسابك</Link>
                                    </p>
                                    <p v-if="customer.needs_area" class="text-sm text-red-600">
                                        لم تُختر منطقة بعد —
                                        <Link href="/customer/profile" class="underline">حدّث حسابك</Link>
                                    </p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-item__icon"><MapPin class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">العنوان</p>
                                    <p v-if="customer.address" class="font-bold">{{ customer.address }}</p>
                                    <p v-else class="text-sm text-red-600">
                                        لم تُضف عنواناً بعد —
                                        <Link href="/customer/profile" class="underline">حدّث حسابك</Link>
                                    </p>
                                </div>
                            </div>
                            <div v-if="customer.email" class="contact-item">
                                <span class="contact-item__icon"><Mail class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">البريد</p>
                                    <p class="truncate font-bold" dir="ltr">{{ customer.email }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-else class="panel">
                        <h2 class="checkout-panel-title">
                            <User class="size-4" />
                            بيانات التواصل
                        </h2>
                        <div class="contact-cards">
                            <div class="contact-item">
                                <span class="contact-item__icon"><User class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">الاسم</p>
                                    <p class="font-bold">{{ customer.name }}</p>
                                </div>
                            </div>
                            <div class="contact-item">
                                <span class="contact-item__icon"><Phone class="size-4" /></span>
                                <div>
                                    <p class="text-xs font-semibold opacity-70">الهاتف</p>
                                    <p class="font-bold" dir="ltr">{{ customer.phone }}</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="panel checkout-pay-panel">
                        <h2 class="checkout-panel-title">
                            <Wallet class="size-4" />
                            طريقة الدفع
                        </h2>

                        <div v-if="payment_methods.length === 0" class="field__error !block text-sm">
                            لا توجد طرق دفع مفعّلة حالياً. تواصل مع المتجر.
                        </div>

                        <div v-else class="checkout-pay-grid">
                            <button
                                v-for="method in payment_methods"
                                :key="method.key"
                                type="button"
                                class="checkout-pay-option"
                                :class="{ 'is-selected': form.payment_method === method.key }"
                                @click="form.payment_method = method.key"
                            >
                                <span class="checkout-pay-option__head">
                                    <span class="checkout-pay-option__icon" aria-hidden="true">
                                        <component :is="paymentIconFor(method.key)" class="size-4" />
                                    </span>
                                    <span class="checkout-pay-option__label">{{ method.label }}</span>
                                </span>
                                <span
                                    v-if="method.account_number"
                                    class="checkout-pay-option__account-row"
                                >
                                    <span class="checkout-pay-option__account" dir="ltr">
                                        {{ method.account_number }}
                                    </span>
                                    <button
                                        type="button"
                                        class="checkout-copy-btn"
                                        :class="{ 'is-copied': isAccountCopied(method.account_number) }"
                                        :aria-label="isAccountCopied(method.account_number) ? 'تم النسخ' : 'نسخ الرقم'"
                                        @click="copyAccountNumber(method.account_number, $event)"
                                    >
                                        <Check v-if="isAccountCopied(method.account_number)" class="size-3.5" />
                                        <Copy v-else class="size-3.5" />
                                        <span>{{ isAccountCopied(method.account_number) ? 'تم النسخ' : 'نسخ' }}</span>
                                    </button>
                                </span>
                            </button>
                        </div>

                        <div class="checkout-payment-slot">
                            <div
                                v-if="selectedPaymentMethod?.account_number || requiresTransferProof || requiresCardDetails"
                                class="checkout-payment-details"
                            >
                                <div
                                    v-if="selectedPaymentMethod?.account_number"
                                    class="checkout-transfer-note"
                                >
                                    <span class="checkout-transfer-note__icon"><Wallet class="size-4" /></span>
                                    <div class="checkout-transfer-note__body">
                                        <p class="text-xs font-semibold opacity-70">حوّل على الرقم التالي</p>
                                        <div class="checkout-transfer-note__number-row">
                                            <p class="font-bold" dir="ltr">{{ selectedPaymentMethod.account_number }}</p>
                                            <button
                                                type="button"
                                                class="checkout-copy-btn"
                                                :class="{ 'is-copied': isAccountCopied(selectedPaymentMethod.account_number) }"
                                                :aria-label="isAccountCopied(selectedPaymentMethod.account_number) ? 'تم النسخ' : 'نسخ الرقم'"
                                                @click="copyAccountNumber(selectedPaymentMethod.account_number, $event)"
                                            >
                                                <Check v-if="isAccountCopied(selectedPaymentMethod.account_number)" class="size-3.5" />
                                                <Copy v-else class="size-3.5" />
                                                <span>{{ isAccountCopied(selectedPaymentMethod.account_number) ? 'تم النسخ' : 'نسخ' }}</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <div v-if="requiresTransferProof" class="checkout-transfer-fields">
                                    <div class="field" :class="{ 'has-error': form.errors.payment_proof }">
                                        <label for="payment_proof">صورة التحويل</label>
                                        <label
                                            for="payment_proof"
                                            class="mt-2 flex w-full cursor-pointer flex-col items-center gap-2 rounded-2xl border border-dashed border-border bg-white px-4 py-4 text-center"
                                        >
                                            <img
                                                v-if="proofPreviewUrl"
                                                :src="proofPreviewUrl"
                                                alt="معاينة صورة التحويل"
                                                class="max-h-28 rounded-xl object-contain"
                                            />
                                            <ImagePlus v-else class="size-6 opacity-60" />
                                            <span class="text-sm font-semibold">
                                                {{ form.payment_proof ? 'تغيير الصورة' : 'ارفع صورة إثبات التحويل' }}
                                            </span>
                                        </label>
                                        <input
                                            id="payment_proof"
                                            class="sr-only"
                                            type="file"
                                            accept="image/jpeg,image/png,image/webp"
                                            @change="onProofChange"
                                        />
                                        <span v-if="form.errors.payment_proof" class="field__error">{{ form.errors.payment_proof }}</span>
                                    </div>

                                    <div class="field" :class="{ 'has-error': form.errors.payment_sender_number }">
                                        <label for="payment_sender_number">الرقم الذي حوّلت منه</label>
                                        <input
                                            id="payment_sender_number"
                                            v-model="form.payment_sender_number"
                                            name="payment_sender_number"
                                            type="text"
                                            inputmode="tel"
                                            dir="ltr"
                                            placeholder="01xxxxxxxxx"
                                        />
                                        <span v-if="form.errors.payment_sender_number" class="field__error">
                                            {{ form.errors.payment_sender_number }}
                                        </span>
                                    </div>

                                    <div class="field" :class="{ 'has-error': form.errors.payment_reference }">
                                        <label for="payment_reference">الرقم المرجعي (اختياري)</label>
                                        <input
                                            id="payment_reference"
                                            v-model="form.payment_reference"
                                            name="payment_reference"
                                            type="text"
                                            dir="ltr"
                                            placeholder="رقم العملية إن وجد"
                                        />
                                        <span v-if="form.errors.payment_reference" class="field__error">
                                            {{ form.errors.payment_reference }}
                                        </span>
                                    </div>
                                </div>

                                <div v-if="requiresCardDetails" class="checkout-transfer-fields">
                                    <div class="visa-preview" aria-hidden="true">
                                        <div class="visa-preview__scene">
                                            <div class="visa-preview__card" :class="{ 'is-flipped': isCardFlipped }">
                                                <div class="visa-preview__face visa-preview__face--front">
                                                    <div class="visa-preview__top">
                                                        <span class="visa-preview__chip"></span>
                                                        <span class="visa-preview__brand">VISA</span>
                                                    </div>
                                                    <p class="visa-preview__number" dir="ltr">{{ cardNumberDisplay }}</p>
                                                    <div class="visa-preview__meta">
                                                        <div>
                                                            <span class="visa-preview__meta-label">Card Holder</span>
                                                            <span class="visa-preview__meta-value">{{ cardholderDisplay }}</span>
                                                        </div>
                                                        <div>
                                                            <span class="visa-preview__meta-label">Expires</span>
                                                            <span class="visa-preview__meta-value" dir="ltr">{{ cardExpiryDisplay }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                                <div class="visa-preview__face visa-preview__face--back">
                                                    <div class="visa-preview__strip"></div>
                                                    <div class="visa-preview__cvv-row">
                                                        <span class="visa-preview__meta-label">CVV</span>
                                                        <span class="visa-preview__cvv" dir="ltr">{{ cardCvvDisplay }}</span>
                                                    </div>
                                                    <span class="visa-preview__brand visa-preview__brand--back">VISA</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="field" :class="{ 'has-error': form.errors.card_number }">
                                        <label for="card_number">رقم البطاقة</label>
                                        <input
                                            id="card_number"
                                            :value="form.card_number"
                                            name="card_number"
                                            type="text"
                                            inputmode="numeric"
                                            autocomplete="cc-number"
                                            dir="ltr"
                                            placeholder="XXXX XXXX XXXX XXXX"
                                            @focus="setCardFlipped(false)"
                                            @input="onCardNumberInput"
                                        />
                                        <span v-if="form.errors.card_number" class="field__error">
                                            {{ form.errors.card_number }}
                                        </span>
                                    </div>

                                    <div class="checkout-card-row">
                                        <div class="field" :class="{ 'has-error': form.errors.card_expiry }">
                                            <label for="card_expiry">الانتهاء</label>
                                            <input
                                                id="card_expiry"
                                                :value="form.card_expiry"
                                                name="card_expiry"
                                                type="text"
                                                inputmode="numeric"
                                                autocomplete="cc-exp"
                                                dir="ltr"
                                                placeholder="MM/YY"
                                                @focus="setCardFlipped(false)"
                                                @input="onCardExpiryInput"
                                            />
                                            <span v-if="form.errors.card_expiry" class="field__error">
                                                {{ form.errors.card_expiry }}
                                            </span>
                                        </div>

                                        <div class="field" :class="{ 'has-error': form.errors.card_cvv }">
                                            <label for="card_cvv">CVV</label>
                                            <input
                                                id="card_cvv"
                                                :value="form.card_cvv"
                                                name="card_cvv"
                                                type="password"
                                                inputmode="numeric"
                                                autocomplete="cc-csc"
                                                dir="ltr"
                                                placeholder="***"
                                                @focus="setCardFlipped(true)"
                                                @blur="setCardFlipped(false)"
                                                @input="onCardCvvInput"
                                            />
                                            <span v-if="form.errors.card_cvv" class="field__error">
                                                {{ form.errors.card_cvv }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <span v-if="form.errors.payment_method" class="field__error mt-3 !block">
                            {{ form.errors.payment_method }}
                        </span>
                    </div>

                    <form class="panel" @submit.prevent="submit">
                        <div class="summary-rows mb-4 sm:hidden">
                            <div class="summary-row">
                                <span>مجموع المنتجات</span>
                                <span class="tabular-nums">{{ cart.subtotal.toLocaleString('ar-EG') }} ج.م</span>
                            </div>
                            <div v-if="discount && !isPickup" class="summary-row">
                                <span>الخصم ({{ discount.discount_percentage }}%)</span>
                                <span class="tabular-nums">- {{ discount.discount_amount.toLocaleString('ar-EG') }} ج.م</span>
                            </div>
                            <div v-if="!isPickup" class="summary-row">
                                <span>رسوم التوصيل</span>
                                <span class="tabular-nums">{{ delivery_fee.toLocaleString('ar-EG') }} ج.م</span>
                            </div>
                            <div class="summary-row summary-row--total">
                                <span>الإجمالي</span>
                                <span class="tabular-nums">{{ payableTotal.toLocaleString('ar-EG') }} ج.م</span>
                            </div>
                        </div>

                        <h2 class="checkout-panel-title">
                            <MessageSquare class="size-4" />
                            تفاصيل إضافية
                        </h2>
                        <div class="field" :class="{ 'has-error': form.errors.order_notes }">
                            <label for="order_notes">ملاحظات (اختياري)</label>
                            <input
                                id="order_notes"
                                v-model="form.order_notes"
                                name="order_notes"
                                type="text"
                                :placeholder="isPickup ? 'مثال: سأستلم بعد الساعة 5' : 'مثال: اتصل قبل التوصيل'"
                            />
                            <span v-if="form.errors.order_notes" class="field__error">{{ form.errors.order_notes }}</span>
                        </div>
                    </form>
                </div>

                <aside class="panel checkout-aside max-sm:hidden">
                    <h2 class="checkout-panel-title">الإجمالي</h2>
                    <div class="summary-rows">
                        <div class="summary-row">
                            <span>مجموع المنتجات</span>
                            <span class="tabular-nums">{{ cart.subtotal.toLocaleString('ar-EG') }} ج.م</span>
                        </div>
                        <div v-if="discount && !isPickup" class="summary-row">
                            <span>الخصم ({{ discount.discount_percentage }}%)</span>
                            <span class="tabular-nums">- {{ discount.discount_amount.toLocaleString('ar-EG') }} ج.م</span>
                        </div>
                        <div v-if="!isPickup" class="summary-row">
                            <span>رسوم التوصيل{{ deliveryPlaceLabel ? ` (${deliveryPlaceLabel})` : '' }}</span>
                            <span class="tabular-nums">{{ delivery_fee.toLocaleString('ar-EG') }} ج.م</span>
                        </div>
                        <div class="summary-row summary-row--total">
                            <span>الإجمالي</span>
                            <span class="tabular-nums">{{ payableTotal.toLocaleString('ar-EG') }} ج.م</span>
                        </div>
                    </div>

                    <button
                        type="button"
                        :disabled="form.processing || !canSubmit || isServiceClosed"
                        class="checkout-confirm-btn mt-5"
                        @click="submit"
                    >
                        <Loader2 v-if="form.processing" class="size-5 animate-spin" />
                        <CheckCircle2 v-else class="size-5" />
                        <span>{{ form.processing ? 'جاري إرسال الطلب...' : 'تأكيد الطلب' }}</span>
                    </button>
                </aside>
            </div>

            <div class="checkout-back-row mt-5">
                <Link href="/cart" class="btn btn--ghost checkout-back-link">
                    <ArrowRight class="size-4" />
                    العودة للسلة
                </Link>
            </div>
        </div>
    </section>

    <Teleport to="body">
        <div class="checkout-confirm-bar sm:hidden">
            <div class="checkout-confirm-bar__inner">
                <button
                    type="button"
                    :disabled="form.processing || !canSubmit || isServiceClosed"
                    class="checkout-confirm-btn"
                    @click="submit"
                >
                    <Loader2 v-if="form.processing" class="size-5 animate-spin" />
                    <CheckCircle2 v-else class="size-5" />
                    <span>
                        {{ form.processing ? 'جاري الإرسال...' : `تأكيد الطلب · ${payableTotal.toLocaleString('ar-EG')} ج.م` }}
                    </span>
                </button>
            </div>
        </div>
    </Teleport>
</template>
