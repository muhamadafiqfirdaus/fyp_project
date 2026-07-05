<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    description?: string;
    linkHref?: string;
    linkLabel?: string;
}>();
</script>

<template>
    <article class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-foreground">
                    {{ title }}
                </h2>
                <p
                    v-if="description"
                    class="mt-1 text-sm text-muted-foreground"
                >
                    {{ description }}
                </p>
            </div>
            <Link
                v-if="linkHref"
                :href="linkHref"
                class="shrink-0 text-sm font-medium text-primary hover:underline"
            >
                {{ linkLabel ?? 'Open' }}
            </Link>
        </div>
        <div class="mt-4">
            <slot />
        </div>
    </article>
</template>
