<script setup lang="ts">
import AdminAuthLayout from '@/layouts/auth/AdminAuthLayout.vue';

const { title = '', description = '' } = defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <AdminAuthLayout :title="title" :description="description">
        <slot />
    </AdminAuthLayout>
</template>
