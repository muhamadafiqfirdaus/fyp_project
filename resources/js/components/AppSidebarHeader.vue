<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import Breadcrumbs from '@/components/Breadcrumbs.vue';
import { SidebarTrigger } from '@/components/ui/sidebar';
import type { BreadcrumbItem } from '@/types';
import type { User } from '@/types/auth';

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

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const roleLabel = computed(() => {
    return user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1);
});
const statusLabel = computed(() => {
    return user.value.status.charAt(0).toUpperCase() + user.value.status.slice(1);
});
</script>

<template>
    <header
        class="sticky top-0 z-20 flex h-16 shrink-0 items-center gap-2 border-b border-sidebar-border/70 bg-background/70 px-6 backdrop-blur-md transition-[width,height] ease-linear group-has-data-[collapsible=icon]/sidebar-wrapper:h-12 md:px-4"
    >
        <div class="flex min-w-0 items-center gap-2">
            <SidebarTrigger class="-ml-1" />
            <div class="min-w-0">
                <template v-if="breadcrumbs && breadcrumbs.length > 0">
                    <Breadcrumbs :breadcrumbs="breadcrumbs" />
                </template>
                <p class="truncate text-sm font-semibold leading-tight">
                    {{ currentSection }}
                </p>
            </div>
        </div>

        <div class="ml-auto hidden items-center gap-2 lg:flex">
            <span
                class="rounded-full border border-border/80 bg-card/70 px-3 py-1 text-xs text-muted-foreground"
                >{{ roleLabel }}</span
            >
            <span
                class="rounded-full border border-border/80 bg-card/70 px-3 py-1 text-xs tracking-wide text-muted-foreground uppercase"
                >{{ statusLabel }}</span
            >
        </div>
    </header>
</template>
