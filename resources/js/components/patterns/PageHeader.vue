<script setup lang="ts">
defineProps<{
    eyebrow?: string;
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <section
        class="flex flex-col gap-4 border-b border-border pb-6 lg:flex-row lg:items-end lg:justify-between"
    >
        <div class="min-w-0">
            <p
                v-if="eyebrow"
                class="text-xs font-medium tracking-[0.14em] text-muted-foreground uppercase"
            >
                {{ eyebrow }}
            </p>
            <h1
                class="mt-1 text-2xl font-semibold tracking-tight text-foreground md:text-3xl"
            >
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-2 text-sm text-muted-foreground">
                {{ subtitle }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <slot name="actions" />
        </div>
    </section>
</template>
