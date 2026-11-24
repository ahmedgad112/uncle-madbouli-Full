<script setup lang="ts">
import {
    Check,
    ChevronDown,
    LayoutGrid,
    X,
} from '@lucide/vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed, onMounted, onUnmounted, ref } from 'vue';
import StorefrontProductCard from '@/components/storefront/StorefrontProductCard.vue';

type ProductSize = {
    id: string;
    label: string;
    price: number;
};

type Product = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: 'kg' | 'piece' | 'box';
    category_id: number | null;
    category_name?: string | null;
    is_best_seller?: boolean;
    image: string | null;
    stock_quantity: number;
    is_low_stock: boolean;
    is_out_of_stock: boolean;
    low_stock_threshold: number;
    average_rating: number | null;
    reviews_count: number;
    sizes?: ProductSize[];
    allows_addons?: boolean;
};

type Category = {
    id: number;
    label: string;
    image?: string | null;
};

const props = defineProps<{
    products: Product[];
    categories: Category[];
    filters: { q: string; category: number | null };
}>();

const page = usePage();
const shopSettings = computed(() => (page.props.shopSettings ?? {}) as {
    storefront_title?: string;
    storefront_subtitle?: string;
});

const activeCategory = ref<number | 'all'>(props.filters.category ?? 'all');
const isCategoryPickerOpen = ref(false);
const searchQuery = ref(props.filters.q);
const searchInputRef = ref<HTMLInputElement | null>(null);

const categoryNameById = computed(() =>
    Object.fromEntries(props.categories.map((category) => [category.id, category.label])),
);

function handleKeyDown(e: KeyboardEvent): void {
    if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
        e.preventDefault();
        searchInputRef.value?.focus();
    }
}

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
    window.addEventListener('hashchange', handleCategoriesHash);
    window.addEventListener('storefront:open-categories', handleOpenCategoriesEvent);
    handleCategoriesHash();
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
    window.removeEventListener('hashchange', handleCategoriesHash);
    window.removeEventListener('storefront:open-categories', handleOpenCategoriesEvent);
});

const storefrontCategories = computed(() => [
    { id: 'all' as const, label: 'جميع الأصناف' },
    ...props.categories,
]);

const activeCategoryLabel = computed(
    () => storefrontCategories.value.find((cat) => cat.id === activeCategory.value)?.label ?? 'جميع الأصناف',
);

function openCategoryPicker(): void {
    isCategoryPickerOpen.value = true;
}

function closeCategoryPicker(): void {
    isCategoryPickerOpen.value = false;
}

function selectCategory(categoryId: number | 'all'): void {
    activeCategory.value = categoryId;
    isCategoryPickerOpen.value = false;

    requestAnimationFrame(() => {
        document.getElementById('products')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    });
}

function handleOpenCategoriesEvent(): void {
    openCategoryPicker();
}

function handleCategoriesHash(): void {
    if (window.location.hash === '#categories') {
        openCategoryPicker();
    }
}

const filteredProducts = computed(() => {
    let result = props.products;

    if (activeCategory.value !== 'all') {
        result = result.filter((p) => p.category_id === activeCategory.value);
    }

    if (searchQuery.value.trim() !== '') {
        const query = searchQuery.value.trim().toLowerCase();
        result = result.filter((p) =>
            p.name.toLowerCase().includes(query) ||
            (p.description && p.description.toLowerCase().includes(query))
        );
    }

    return result;
});

function productForCard(product: Product) {
    return {
        id: product.id,
        name: product.name,
        description: product.description,
        price: product.price,
        unit_type: product.unit_type,
        category_id: product.category_id,
        category_name:
            product.category_name ??
            (product.category_id ? categoryNameById.value[product.category_id] ?? null : null),
        image: product.image,
        stock_quantity: product.stock_quantity,
        is_out_of_stock: product.is_out_of_stock,
        is_best_seller: product.is_best_seller ?? false,
        sizes: product.sizes ?? [],
        allows_addons: product.allows_addons ?? false,
    };
}
</script>

<template>
    <Head title="المنيو" />

    <section class="page-banner">
        <div class="container">
            <h1 class="page-banner__title">
                {{ shopSettings.storefront_title || 'منيو عم مدبولي' }}
            </h1>
            <p class="page-banner__subtitle">
                {{
                    shopSettings.storefront_subtitle ||
                        'استكشف أصناف الفطير والمخبوزات الطازجة — لحوم، فراخ، جبن، حلو، مشلتت، بيتزا، ومشروبات.'
                }}
            </p>
        </div>
    </section>

    <section id="products" class="section">
        <div class="container">
            <div class="menu-controls">
                <div
                    id="categories"
                    class="category-tabs hidden sm:flex"
                    role="tablist"
                    aria-label="أقسام المنيو"
                >
                    <button
                        v-for="cat in storefrontCategories"
                        :key="cat.id"
                        type="button"
                        class="category-tab"
                        :class="{ 'is-active': activeCategory === cat.id }"
                        @click="selectCategory(cat.id)"
                    >
                        <img
                            v-if="typeof cat.id === 'number' && cat.image"
                            :src="cat.image"
                            :alt="cat.label"
                            class="category-tab__thumb"
                            loading="lazy"
                            decoding="async"
                        />
                        {{ cat.label }}
                    </button>
                </div>

                <div id="categories-mobile" class="scroll-mt-24 sm:hidden">
                    <button
                        type="button"
                        class="category-tab flex w-full items-center justify-between gap-3 !min-h-[48px] !px-4"
                        @click="openCategoryPicker"
                    >
                        <span class="flex min-w-0 items-center gap-2.5">
                            <LayoutGrid class="size-4 shrink-0 opacity-80" />
                            <span class="min-w-0 text-right">
                                <span class="block text-[11px] font-semibold opacity-75">الأقسام</span>
                                <span class="block truncate">{{ activeCategoryLabel }}</span>
                            </span>
                        </span>
                        <ChevronDown class="size-5 shrink-0" />
                    </button>
                </div>

                <div class="search-box">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true" />
                    <input
                        ref="searchInputRef"
                        v-model="searchQuery"
                        type="search"
                        enterkeyhint="search"
                        class="search-input"
                        placeholder="ابحث عن فطير، مشلتت، بيتزا..."
                        aria-label="بحث في المنيو"
                    />
                </div>
            </div>

            <teleport to="body">
                <div
                    v-if="isCategoryPickerOpen"
                    class="fixed inset-0 z-[60] flex items-end bg-black/50 sm:hidden"
                    @click.self="closeCategoryPicker"
                >
                    <div class="max-h-[75dvh] w-full overflow-hidden rounded-t-3xl bg-white shadow-2xl">
                        <div class="mx-auto mt-2 h-1 w-10 rounded-full bg-border" />

                        <div class="flex items-center justify-between border-b border-border px-4 py-3">
                            <div>
                                <p class="text-sm font-black">اختر القسم</p>
                                <p class="text-[11px] opacity-70">{{ storefrontCategories.length }} أقسام متاحة</p>
                            </div>
                            <button
                                type="button"
                                class="flex size-9 items-center justify-center rounded-full bg-brand-cream"
                                @click="closeCategoryPicker"
                            >
                                <X class="size-4" />
                            </button>
                        </div>

                        <div class="max-h-[60dvh] space-y-1.5 overflow-y-auto px-3 py-3 pb-[max(1rem,env(safe-area-inset-bottom))]">
                            <button
                                v-for="cat in storefrontCategories"
                                :key="cat.id"
                                type="button"
                                class="category-tab flex w-full items-center justify-between gap-3 !min-h-[48px] !px-4"
                                :class="{ 'is-active': activeCategory === cat.id }"
                                @click="selectCategory(cat.id)"
                            >
                                <span class="flex min-w-0 items-center gap-2.5">
                                    <img
                                        v-if="typeof cat.id === 'number' && cat.image"
                                        :src="cat.image"
                                        :alt="cat.label"
                                        class="category-tab__thumb"
                                        loading="lazy"
                                        decoding="async"
                                    />
                                    <span class="truncate text-sm font-bold">{{ cat.label }}</span>
                                </span>
                                <Check
                                    v-if="activeCategory === cat.id"
                                    class="size-4 shrink-0"
                                />
                            </button>
                        </div>
                    </div>
                </div>
            </teleport>

            <p
                v-if="searchQuery"
                class="mb-6 rounded-lg border border-border bg-brand-cream/40 px-4 py-3 text-sm"
            >
                نتائج البحث عن: <strong>"{{ searchQuery }}"</strong> ({{ filteredProducts.length }} منتج)
                <button type="button" class="remove-btn ms-2 !text-[0.8rem]" @click="searchQuery = ''">إلغاء البحث</button>
            </p>

            <div v-if="filteredProducts.length === 0" class="empty-state">
                <div class="empty-state__icon">
                    <i class="fa-solid fa-wheat-awn" aria-hidden="true" />
                </div>
                <h2 class="section-title">لم نجد منتجات تطابق اختيارك</h2>
                <p class="section-subtitle">جرب البحث بكلمة أخرى أو اختر قسماً آخر.</p>
                <button
                    type="button"
                    class="btn btn--primary"
                    style="margin-top: 12px"
                    @click="searchQuery = ''; selectCategory('all')"
                >
                    إعادة ضبط الفلاتر
                </button>
            </div>

            <div v-else class="products-grid">
                <StorefrontProductCard
                    v-for="product in filteredProducts"
                    :key="product.id"
                    :product="productForCard(product)"
                />
            </div>
        </div>
    </section>

</template>