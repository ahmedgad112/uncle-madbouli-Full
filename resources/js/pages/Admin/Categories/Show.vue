<script setup lang="ts">
import AdminCardRow from '@/components/admin/AdminCardRow.vue';
import AdminRecordCard from '@/components/admin/AdminRecordCard.vue';
import Can from '@/components/admin/Can.vue';
import { useCan } from '@/composables/useCan';
import { Head, Link, router } from '@inertiajs/vue3';

type Category = {
    id: number;
    name: string;
    description: string | null;
    sort_order: number;
    is_active: boolean;
    products_count: number;
};

type Product = {
    id: number;
    name: string;
    description: string | null;
    price: string;
    unit_type: string;
    image: string | null;
    is_available: boolean;
};

defineProps<{
    category: Category;
    products: Product[];
}>();

const { can } = useCan();

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'لوحة التحكم', href: '/admin/dashboard' },
            { title: 'الأقسام', href: '/admin/categories' },
            { title: 'منتجات القسم', href: '#' },
        ],
    },
});

const unitLabels: Record<string, string> = {
    kg: 'كجم',
    piece: 'قطعة',
    box: 'علبة',
};

function formatPrice(price: string): string {
    return Number(price).toLocaleString('ar-EG');
}

function deleteProduct(id: number) {
    if (confirm('هل أنت متأكد من حذف هذا المنتج؟')) {
        router.delete(`/admin/products/${id}`);
    }
}
</script>

<template>
    <Head :title="category.name" />

    <div>
        <Link href="/admin/categories" class="mb-4 inline-block text-sm text-brand-orange">
            ← العودة للأقسام
        </Link>

        <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl font-bold text-brand-green">{{ category.name }}</h1>
                    <span
                        class="rounded-full px-2.5 py-1 text-xs font-semibold"
                        :class="category.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                    >
                        {{ category.is_active ? 'نشط' : 'متوقف' }}
                    </span>
                </div>
                <p v-if="category.description" class="mt-2 text-sm text-brand-muted">
                    {{ category.description }}
                </p>
                <p class="mt-1 text-sm text-brand-muted">
                    {{ category.products_count }} منتج · ترتيب {{ category.sort_order }}
                </p>
            </div>
            <Can permission="products.create">
                <Link
                    :href="`/admin/products/create?category_id=${category.id}`"
                    class="rounded-2xl bg-brand-orange px-5 py-2.5 font-semibold text-white shadow-sm transition hover:bg-brand-orange/90"
                >
                    + منتج في هذا القسم
                </Link>
            </Can>
        </div>

        <div
            v-if="!can('products.view')"
            class="rounded-3xl bg-white p-10 text-center shadow-sm ring-1 ring-border/50"
        >
            <p class="font-semibold text-brand-green">ليس لديك صلاحية عرض منتجات هذا القسم</p>
            <p class="mt-1 text-sm text-brand-muted">اطلب تفعيل صلاحية عرض المنتجات من مدير النظام</p>
        </div>

        <template v-else>
            <div
                v-if="products.length === 0"
                class="rounded-3xl bg-white p-10 text-center shadow-sm ring-1 ring-border/50"
            >
                <p class="font-semibold text-brand-green">لا توجد منتجات في هذا القسم</p>
                <p class="mt-1 text-sm text-brand-muted">أضف منتجات واربطها بهذا القسم</p>
                <Can permission="products.create">
                    <Link
                        :href="`/admin/products/create?category_id=${category.id}`"
                        class="mt-4 inline-block rounded-2xl bg-brand-orange px-5 py-2 font-semibold text-white"
                    >
                        + إضافة منتج
                    </Link>
                </Can>
            </div>

            <template v-else>
                <div class="space-y-3 md:hidden">
                    <AdminRecordCard
                        v-for="product in products"
                        :key="product.id"
                        :title="product.name"
                    >
                        <div class="mb-2 flex items-center gap-3">
                            <img
                                v-if="product.image"
                                :src="product.image"
                                class="size-12 rounded-xl object-cover ring-1 ring-border/50"
                            />
                            <span
                                class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                :class="product.is_available ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                            >
                                {{ product.is_available ? 'متاح' : 'غير متاح' }}
                            </span>
                        </div>
                        <AdminCardRow label="السعر">{{ formatPrice(product.price) }} ج.م</AdminCardRow>
                        <AdminCardRow label="الوحدة">{{ unitLabels[product.unit_type] ?? product.unit_type }}</AdminCardRow>
                        <template #actions>
                            <Can permission="products.update">
                                <Link :href="`/admin/products/${product.id}/edit`" class="text-sm font-semibold text-brand-orange">
                                    تعديل
                                </Link>
                            </Can>
                            <Can permission="products.delete">
                                <button type="button" class="text-sm font-semibold text-destructive" @click="deleteProduct(product.id)">
                                    حذف
                                </button>
                            </Can>
                        </template>
                    </AdminRecordCard>
                </div>

                <div class="hidden overflow-hidden rounded-3xl bg-white shadow-sm ring-1 ring-border/50 md:block">
                    <table class="w-full text-sm">
                        <thead class="border-b border-border bg-brand-cream/80">
                            <tr>
                                <th class="px-5 py-3.5 text-right font-bold text-brand-green">المنتج</th>
                                <th class="px-5 py-3.5 text-right font-bold text-brand-green">السعر</th>
                                <th class="px-5 py-3.5 text-right font-bold text-brand-green">الوحدة</th>
                                <th class="px-5 py-3.5 text-right font-bold text-brand-green">الحالة</th>
                                <th class="px-5 py-3.5 text-right font-bold text-brand-green">إجراءات</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-border/60">
                            <tr
                                v-for="product in products"
                                :key="product.id"
                                class="transition hover:bg-brand-cream/30"
                            >
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <img
                                            v-if="product.image"
                                            :src="product.image"
                                            class="size-11 rounded-xl object-cover ring-1 ring-border/50"
                                        />
                                        <div
                                            v-else
                                            class="flex size-11 items-center justify-center rounded-xl bg-brand-cream text-brand-muted ring-1 ring-border/50"
                                        >
                                            —
                                        </div>
                                        <div>
                                            <span class="font-semibold text-brand-green">{{ product.name }}</span>
                                            <p
                                                v-if="product.description"
                                                class="mt-0.5 line-clamp-1 text-xs text-brand-muted"
                                            >
                                                {{ product.description }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-5 py-4 font-medium text-brand-green">
                                    {{ formatPrice(product.price) }} ج.م
                                </td>
                                <td class="px-5 py-4 text-brand-muted">
                                    {{ unitLabels[product.unit_type] ?? product.unit_type }}
                                </td>
                                <td class="px-5 py-4">
                                    <span
                                        class="rounded-full px-2.5 py-1 text-xs font-semibold"
                                        :class="product.is_available ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                                    >
                                        {{ product.is_available ? 'متاح' : 'غير متاح' }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex gap-3">
                                        <Can permission="products.update">
                                            <Link
                                                :href="`/admin/products/${product.id}/edit`"
                                                class="font-semibold text-brand-orange hover:underline"
                                            >
                                                تعديل
                                            </Link>
                                        </Can>
                                        <Can permission="products.delete">
                                            <button
                                                type="button"
                                                class="font-semibold text-red-600 hover:underline"
                                                @click="deleteProduct(product.id)"
                                            >
                                                حذف
                                            </button>
                                        </Can>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </template>
    </div>
</template>
