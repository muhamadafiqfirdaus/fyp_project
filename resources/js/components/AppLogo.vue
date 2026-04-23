<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import AppLogoIcon from '@/components/AppLogoIcon.vue';

const page = usePage();
const appName = computed(() => {
    return (page.props.name as string) || 'MMU Connect';
});
</script>

<template>
    <div
        class="flex aspect-square size-9 items-center justify-center rounded-xl bg-gradient-to-br from-primary via-violet-600 to-fuchsia-500 text-sidebar-primary-foreground shadow-[0_10px_22px_-10px_rgba(99,9,156,0.75)]"
    >
        <AppLogoIcon class="size-5 fill-current text-white" />
    </div>
    <div class="ml-1.5 grid flex-1 text-left text-sm">
        <span
            class="truncate text-[10px] tracking-[0.22em] text-muted-foreground uppercase"
            >Alumni Network</span
        >
        <span class="truncate leading-tight font-semibold">{{ appName }}</span>
    </div>
</template>
