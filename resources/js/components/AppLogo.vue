<script setup lang="ts">
defineProps<{
    inverse?: boolean;
}>();

const darkLogoUrl =
    'https://img.icons8.com/?size=100&id=42437&format=png&color=000000';
const lightLogoUrl =
    'https://img.icons8.com/?size=100&id=42437&format=png&color=FFFFFF';
</script>

<template>
    <div class="flex min-w-0 flex-1 items-center gap-2 text-left text-sm">
        <img
            :src="inverse ? lightLogoUrl : darkLogoUrl"
            alt="MMU Connect logo"
            class="size-8 shrink-0 object-contain"
            loading="eager"
        />
        <span
            class="truncate text-sm font-semibold"
            :class="inverse ? 'text-white/70' : 'text-muted-foreground'"
            >MMU Connect</span
        >
    </div>
</template>
