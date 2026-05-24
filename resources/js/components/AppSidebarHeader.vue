<script setup lang="ts">
import { computed } from 'vue';
import NotificationBell from '@/components/NotificationBell.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';

const props = withDefaults(
    defineProps<{
        breadcrumbs?: BreadcrumbItem[];
    }>(),
    {
        breadcrumbs: () => [],
    },
);

const currentSection = computed(() => {
    return props.breadcrumbs.at(-1)?.title ?? 'Overview';
});
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border bg-background px-6 transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <div class="min-w-0">
                <p class="truncate text-sm leading-tight font-semibold">
                    {{ currentSection }}
                </p>
            </div>
        </div>

        <NotificationBell variant="sidebar" />
    </header>
</template>
