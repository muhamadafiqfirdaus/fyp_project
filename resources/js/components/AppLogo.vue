<script setup lang="ts">
defineProps<{
    inverse?: boolean;
}>();
</script>

<template>
    <div class="grid flex-1 text-left text-sm">
        <span
            class="truncate text-[10px] tracking-[0.22em] uppercase"
            :class="inverse ? 'text-white/70' : 'text-muted-foreground'"
            >Alumni Network</span
        >
    </div>
</template>
