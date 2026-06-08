<script setup lang="ts">
defineProps<{
    inverse?: boolean;
}>();
</script>

<template>
    <div class="flex min-w-0 flex-1 items-center text-left text-sm">
        <span
            class="truncate text-sm font-semibold"
            :class="inverse ? 'text-white/70' : 'text-muted-foreground'"
            >MMU Connect</span
        >
    </div>
</template>
