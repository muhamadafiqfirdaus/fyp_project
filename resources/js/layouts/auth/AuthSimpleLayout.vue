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
        class="flex min-h-svh items-center justify-center bg-background p-3 sm:p-5 lg:p-6"
    >
        <div
            class="fade-in-up grid w-full max-w-6xl overflow-hidden rounded-lg border border-border bg-card shadow-[0_24px_70px_-42px_rgba(34,21,51,0.55)] lg:grid-cols-[0.75fr_1.25fr]"
        >
            <section
                class="hidden border-r border-border bg-foreground p-7 text-background lg:flex lg:flex-col lg:justify-between"
            >
                <div>
                    <Link
                        :href="home()"
                        class="inline-flex items-center gap-3 font-medium"
                    >
                        <div
                            class="flex h-11 w-11 items-center justify-center rounded-lg bg-background text-foreground"
                        >
                            <AppLogoIcon
                                class="size-6 fill-current text-foreground"
                            />
                        </div>
                        <span class="text-lg">MMU Connect</span>
                    </Link>

                    <div class="mt-12 max-w-sm space-y-3">
                        <p class="text-sm font-medium text-background/70">
                            Alumni engagement platform
                        </p>
                        <h1 class="text-4xl font-semibold tracking-tight">
                            Start where your MMU network already is.
                        </h1>
                        <p class="text-sm leading-6 text-background/70">
                            Sign in to manage your profile, opportunities,
                            events, and mentorship activity.
                        </p>
                    </div>
                </div>
            </section>

            <section class="p-5 sm:p-6 lg:p-7">
                <div class="mb-5 flex flex-col gap-3">
                    <Link
                        :href="home()"
                        class="inline-flex items-center gap-3 font-medium lg:hidden"
                    >
                        <div
                            class="flex h-10 w-10 items-center justify-center rounded-lg bg-primary text-primary-foreground"
                        >
                            <AppLogoIcon
                                class="size-6 fill-current text-primary-foreground"
                            />
                        </div>
                        <span>MMU Connect</span>
                    </Link>
                    <div class="space-y-2">
                        <h1 class="text-2xl font-semibold tracking-tight">
                            {{ title }}
                        </h1>
                        <p class="text-sm text-muted-foreground">
                            {{ description }}
                        </p>
                    </div>
                </div>
                <slot />
            </section>
        </div>
    </div>
</template>
