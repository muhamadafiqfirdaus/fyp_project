<script setup lang="ts">
defineProps<{
    inverse?: boolean;
}>();
</script>

<template>
    <div class="flex min-w-0 flex-1 items-center text-left text-sm">
        <span
            class="truncate text-base font-bold tracking-wide"
            :class="
                inverse ? 'text-white drop-shadow-sm' : 'text-muted-foreground'
            "
            >MMU Connect</span
        >
    </div>
</template>
