<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogoIcon from '@/components/AppLogoIcon.vue';
import { home } from '@/routes';

defineProps<{
    title?: string;
    description?: string;
}>();
</script>

<template>
    <div
        class="soft-grid relative flex min-h-svh flex-col items-center justify-center gap-6 bg-background p-6 md:p-10"
    >
        <div
            class="pointer-events-none absolute top-0 right-[-4rem] h-56 w-56 rounded-full bg-primary/20 blur-3xl"
        ></div>
        <div
            class="pointer-events-none absolute bottom-[-3rem] left-[-3rem] h-48 w-48 rounded-full bg-accent/20 blur-3xl"
        ></div>

        <div class="fade-in-up auth-spotlight w-full max-w-xl p-8 md:p-10">
            <div class="relative z-10 flex flex-col gap-8">
                <div class="flex flex-col items-center gap-4">
                    <Link
                        :href="home()"
                        class="flex flex-col items-center gap-2 font-medium"
                    >
                        <div class="mb-1 flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-primary via-violet-600 to-fuchsia-500">
                            <AppLogoIcon
                                class="size-6 fill-current text-white"
                            />
                        </div>
                        <span class="sr-only">{{ title }}</span>
                    </Link>
                    <div class="space-y-2 text-center">
                        <h1 class="text-2xl font-semibold tracking-tight">
                            {{ title }}
                        </h1>
                        <p class="text-center text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </div>
        </div>
    </div>
</template>
