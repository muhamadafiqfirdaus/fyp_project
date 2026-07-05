<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import { statusBadgeVariants } from './statusBadge';
import type { StatusBadgeVariants } from './statusBadge';

const props = defineProps<{
    tone?: StatusBadgeVariants['tone'];
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <span :class="cn(statusBadgeVariants({ tone: props.tone }), props.class)">
        <slot />
    </span>
</template>
