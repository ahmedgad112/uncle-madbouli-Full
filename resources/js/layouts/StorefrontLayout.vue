<script setup lang="ts">
import { Form, Link, router, usePage } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import CartToast from '@/components/storefront/CartToast.vue';
import ProductQuickOrderModal from '@/components/storefront/ProductQuickOrderModal.vue';
import StorefrontClosedBanner from '@/components/storefront/StorefrontClosedBanner.vue';
import { Toaster } from '@/components/ui/sonner';
import { hydrateCart, useCartState } from '@/lib/cartStore';
import { CART_ADDED_EVENT } from '@/lib/flashToast';
import { closeQuickOrder, quickOrderOpen, quickOrderProduct } from '@/lib/quickOrder';
import { useStorefrontService } from '@/lib/storefrontService';

type ShopSettings = {
    announcement_text?: string;
    announcement_link_text?: string;
    hotline_phone?: string;
    opening_hours?: string;
    contact_email?: string;
    header_subtitle?: string;
    footer_about_text?: string;
    footer_brand_subtitle?: string;
    footer_branches_title?: string;
    footer_contact_title?: string;
    copyright_text?: string;
};

const page = usePage();
const cartState = useCartState();
const customer = computed(() => page.props.auth?.customer as { name: string } | null);
const cartCount = computed(() => cartState.count);
const currentUrl = computed(() => page.url);
const shopSettings = computed(() => (page.props.shopSettings ?? {}) as ShopSettings);
const { isServiceClosed } = useStorefrontService();

const hasCheckoutCta = computed(() => {
    const path = (currentUrl.value ?? '/').split('?')[0] ?? '/';
    const onCartOrCheckout =
        path === '/cart'
        || path.startsWith('/cart/')
        || path === '/checkout'
        || path.startsWith('/checkout/');

    if (onCartOrCheckout) {
        return false;
    }

    return cartState.count > 0 || cartState.subtotal > 0 || cartState.items.length > 0;
});

const drawer = ref<HTMLDialogElement | null>(null);
const drawerOpen = ref(false);
const checkoutCtaPulse = ref(false);

let checkoutCtaPulseTimer: ReturnType<typeof setTimeout> | null = null;

// Seed once from the first shared props payload. Do not re-hydrate on every
// Inertia navigation — prefetch/history restores often carry a stale empty
// cart and would wipe the live badge after add-to-cart AJAX updates.
hydrateCart(page.props.cart as { count?: number; subtotal?: number; items?: unknown[] } | undefined);

function onCartAdded(): void {
    checkoutCtaPulse.value = false;
    nextTick(() => {
        checkoutCtaPulse.value = true;
    });

    if (checkoutCtaPulseTimer) {
        clearTimeout(checkoutCtaPulseTimer);
    }

    checkoutCtaPulseTimer = setTimeout(() => {
        checkoutCtaPulse.value = false;
    }, 750);
}

onMounted(() => {
    window.addEventListener(CART_ADDED_EVENT, onCartAdded);
});

onUnmounted(() => {
    window.removeEventListener(CART_ADDED_EVENT, onCartAdded);
    if (checkoutCtaPulseTimer) {
        clearTimeout(checkoutCtaPulseTimer);
    }
});

const customerLoginUrl = computed(() => {
    const path = (currentUrl.value ?? '/').split('#')[0] || '/';

    if (path.startsWith('/customer/login') || path.startsWith('/customer/register')) {
        return '/customer/login';
    }

    return `/customer/login?redirect=${encodeURIComponent(path)}`;
});

const navItems = computed(() => [
    {
        key: 'home',
        href: '/',
        label: 'الرئيسية',
        icon: 'fa-solid fa-house',
        match: (url: string) => url === '/',
    },
    {
        key: 'menu',
        href: '/menu',
        label: 'المنيو',
        icon: 'fa-solid fa-utensils',
        match: (url: string) => url.startsWith('/menu') || url.startsWith('/products'),
    },
    {
        key: 'track',
        href: '/track',
        label: 'تتبع طلبك',
        icon: 'fa-solid fa-location-dot',
        match: (url: string) => url.startsWith('/track') || url.startsWith('/customer/orders'),
    },
    {
        key: 'about',
        href: '/about',
        label: 'قصتنا',
        icon: 'fa-solid fa-book-open',
        match: (url: string) => url.startsWith('/about'),
    },
    {
        key: 'contact',
        href: '/contact',
        label: 'تواصل معنا',
        icon: 'fa-solid fa-phone',
        match: (url: string) => url.startsWith('/contact'),
    },
]);

function openDrawer(): void {
    if (drawer.value && !drawer.value.open) {
        drawer.value.showModal();
        drawerOpen.value = true;
        nextTick(() => drawer.value?.querySelector<HTMLButtonElement>('#mobile-menu-close')?.focus());
    }
}

function closeDrawer(): void {
    if (drawer.value?.open) {
        drawer.value.close();
    }
    drawerOpen.value = false;
}

watch(() => page.url, closeDrawer);

function openCategoriesPicker(): void {
    closeDrawer();
    if (currentUrl.value.startsWith('/menu')) {
        window.dispatchEvent(new CustomEvent('storefront:open-categories'));
        document.getElementById('categories')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
    }
    router.visit('/menu#categories');
}
</script>

<template>
    <div class="storefront-theme app-root" :class="{ 'has-checkout-cta': hasCheckoutCta }">
        <StorefrontClosedBanner />

        <header class="site-header">
            <div class="container site-header__inner">
                <Link href="/" prefetch class="brand-link">
                    <span class="brand-mark">
                        <img src="/images/brand-logo.png" alt="عم مدبولي" />
                    </span>
                    <span>عم مدبولي</span>
                </Link>

                <nav class="nav-links" aria-label="التنقل الرئيسي">
                    <Link
                        v-for="item in navItems"
                        :key="item.key"
                        :href="item.href"
                        prefetch
                        class="nav-link"
                        :class="{ 'nav-link--active': item.match(currentUrl) }"
                    >
                        {{ item.label }}
                    </Link>
                </nav>

                <div class="header-actions">
                    <Link
                        :href="customer ? '/customer/profile' : customerLoginUrl"
                        prefetch
                        class="cart-trigger"
                        :aria-label="customer ? 'حسابي' : 'تسجيل الدخول'"
                        :title="customer ? 'حسابي' : 'تسجيل الدخول'"
                    >
                        <i class="fa-regular fa-user"></i>
                    </Link>
                    <Link
                        href="/cart"
                        prefetch
                        class="cart-trigger"
                        data-cart-target
                        aria-label="سلة الطلبات"
                    >
                        <i class="fa-solid fa-bag-shopping"></i>
                        <span
                            v-if="cartCount > 0"
                            class="cart-badge tabular-nums"
                        >{{ cartCount }}</span>
                    </Link>
                    <Link href="/menu" prefetch class="btn btn--primary btn--sm header-order-cta">
                        اطلب الآن
                    </Link>
                    <button
                        type="button"
                        class="mobile-menu-btn"
                        aria-label="فتح القائمة"
                        aria-controls="mobile-drawer"
                        :aria-expanded="drawerOpen"
                        @click="openDrawer"
                    >
                        <i class="fa-solid fa-bars"></i>
                    </button>
                </div>
            </div>

            <dialog
                id="mobile-drawer"
                ref="drawer"
                class="mobile-drawer"
                :class="{ 'is-open': drawerOpen }"
                aria-label="قائمة التنقل"
                @close="drawerOpen = false"
                @click.self="closeDrawer"
            >
                <div class="mobile-drawer__head">
                    <span class="brand-link">
                        <span class="brand-mark">
                            <img src="/images/brand-logo.png" alt="" />
                        </span>
                        <span>عم مدبولي</span>
                    </span>
                    <button
                        type="button"
                        class="mobile-menu-btn"
                        id="mobile-menu-close"
                        aria-label="إغلاق القائمة"
                        @click="closeDrawer"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </button>
                </div>
                <nav class="mobile-drawer__nav" aria-label="قائمة الموبايل">
                    <Link
                        v-for="item in navItems"
                        :key="`m-${item.key}`"
                        :href="item.href"
                        prefetch
                        class="mobile-drawer__link"
                        :class="{ 'mobile-drawer__link--active': item.match(currentUrl) }"
                        @click="closeDrawer"
                    >
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i :class="item.icon"></i>
                        </span>
                        <span class="mobile-drawer__label">{{ item.label }}</span>
                    </Link>
                    <button type="button" class="mobile-drawer__link" @click="openCategoriesPicker">
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i class="fa-solid fa-layer-group"></i>
                        </span>
                        <span class="mobile-drawer__label">الأقسام</span>
                    </button>
                    <Link
                        href="/offers"
                        prefetch
                        class="mobile-drawer__link"
                        :class="{ 'mobile-drawer__link--active': currentUrl.startsWith('/offers') }"
                        @click="closeDrawer"
                    >
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i class="fa-solid fa-percent"></i>
                        </span>
                        <span class="mobile-drawer__label">العروض</span>
                    </Link>
                    <Link
                        href="/branches"
                        prefetch
                        class="mobile-drawer__link"
                        :class="{ 'mobile-drawer__link--active': currentUrl.startsWith('/branches') }"
                        @click="closeDrawer"
                    >
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i class="fa-solid fa-truck"></i>
                        </span>
                        <span class="mobile-drawer__label">بيانات التوصيل</span>
                    </Link>
                    <Link
                        href="/cart"
                        prefetch
                        class="mobile-drawer__link"
                        :class="{ 'mobile-drawer__link--active': currentUrl.startsWith('/cart') }"
                        @click="closeDrawer"
                    >
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i class="fa-solid fa-bag-shopping"></i>
                        </span>
                        <span class="mobile-drawer__label">سلة الطلبات</span>
                        <span
                            v-if="cartCount > 0"
                            class="mobile-drawer__badge tabular-nums"
                        >{{ cartCount }}</span>
                    </Link>
                    <Link
                        :href="customer ? '/customer/profile' : customerLoginUrl"
                        prefetch
                        class="mobile-drawer__link"
                        @click="closeDrawer"
                    >
                        <span class="mobile-drawer__icon" aria-hidden="true">
                            <i class="fa-regular fa-user"></i>
                        </span>
                        <span class="mobile-drawer__label">حسابي</span>
                    </Link>
                    <Form
                        v-if="customer"
                        action="/customer/logout"
                        method="post"
                        class="contents"
                    >
                        <button type="submit" class="mobile-drawer__link" @click="closeDrawer">
                            <span class="mobile-drawer__icon" aria-hidden="true">
                                <i class="fa-solid fa-right-from-bracket"></i>
                            </span>
                            <span class="mobile-drawer__label">تسجيل الخروج</span>
                        </button>
                    </Form>
                </nav>
                <Link
                    href="/menu"
                    prefetch
                    class="btn btn--primary btn--full mobile-drawer__cta"
                    @click="closeDrawer"
                >
                    اطلب الآن
                </Link>
            </dialog>
        </header>

        <main>
            <slot />
        </main>

        <footer class="site-footer">
            <div class="container">
                <div class="footer-grid">
                    <div>
                        <div class="footer-brand-lockup">
                            <img src="/images/brand-logo.png" alt="عم مدبولي" />
                            <h2 class="footer-brand">عم مدبولي</h2>
                        </div>
                        <p class="footer-copy">
                            {{ shopSettings.footer_about_text || shopSettings.footer_brand_subtitle || 'طعم زمان.. على كيف كيفك' }}
                        </p>
                        <div class="footer-socials">
                            <a
                                href="https://www.facebook.com/share/1FhQyU6Afz/"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="social-btn"
                                aria-label="Facebook"
                            >
                                <i class="fa-brands fa-facebook-f"></i>
                            </a>
                            <a
                                href="https://wa.me/201125300373"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="social-btn"
                                aria-label="WhatsApp"
                            >
                                <i class="fa-brands fa-whatsapp"></i>
                            </a>
                        </div>
                    </div>

                    <div>
                        <h3 class="footer-heading">روابط سريعة</h3>
                        <ul class="footer-list">
                            <li><Link href="/" prefetch>الرئيسية</Link></li>
                            <li><Link href="/menu" prefetch>المنيو</Link></li>
                            <li><Link href="/track" prefetch>تتبع طلبك</Link></li>
                            <li>
                                <Link :href="customer ? '/customer/profile' : customerLoginUrl" prefetch>
                                    حسابي
                                </Link>
                            </li>
                            <li><Link href="/branches" prefetch>بيانات التوصيل</Link></li>
                            <li><Link href="/about" prefetch>قصتنا</Link></li>
                            <li><Link href="/contact" prefetch>تواصل معنا</Link></li>
                            <li><Link href="/cart" prefetch>سلة الطلبات</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="footer-heading">{{ shopSettings.footer_contact_title || 'بيانات التواصل' }}</h3>
                        <ul class="footer-list">
                            <li>
                                <a :href="`tel:${shopSettings.hotline_phone || '01125300373'}`" dir="ltr">
                                    {{ shopSettings.hotline_phone || '01125300373' }}
                                </a>
                            </li>
                            <li>
                                <a :href="`mailto:${shopSettings.contact_email || 'orders@feteerhouse.eg'}`">
                                    {{ shopSettings.contact_email || 'orders@feteerhouse.eg' }}
                                </a>
                            </li>
                            <li>١١ شارع العيسوي الرئيسي، من شارع محمد نجيب، الإسكندرية</li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="footer-heading">مواعيد العمل</h3>
                        <ul class="footer-list">
                            <li>{{ shopSettings.opening_hours || 'يومياً من ١٠:٠٠ صباحاً حتى ٢:٠٠ بعد منتصف الليل' }}</li>
                            <li v-if="!isServiceClosed">التوصيل متاح في مناطق الإسكندرية</li>
                        </ul>
                    </div>
                </div>

                <div class="footer-bottom">
                    <span>
                        © {{ new Date().getFullYear() }}
                        {{ shopSettings.copyright_text || 'عم مدبولي · جميع الحقوق محفوظة' }}
                    </span>
                    <Link href="/menu" prefetch class="footer-order-link">اطلب الآن</Link>
                </div>
            </div>
        </footer>

        <ProductQuickOrderModal
            v-if="quickOrderProduct"
            :key="quickOrderProduct.id"
            :product="quickOrderProduct"
            :open="quickOrderOpen"
            @close="closeQuickOrder"
        />
        <CartToast :pulse="checkoutCtaPulse" />
        <Toaster />
    </div>
</template>

<style scoped>
.footer-order-link {
    color: var(--color-accent);
    font-weight: 600;
}
</style>
