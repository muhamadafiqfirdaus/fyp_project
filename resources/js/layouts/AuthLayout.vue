<script setup lang="ts">
import AuthLayout from '@/layouts/auth/AuthSimpleLayout.vue';

const {
    title = '',
    description = '',
    variant = 'default',
    contentWidth = 'md',
} = defineProps<{
    title?: string;
    description?: string;
    variant?: 'default' | 'split-image';
    contentWidth?: 'md' | 'lg';
}>();
</script>

<template>
    <AuthLayout
        :title="title"
        :description="description"
        :variant="variant"
        :content-width="contentWidth"
    >
        <slot />
    </AuthLayout>
</template>
