<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import AppLogo from '@/components/AppLogo.vue';
import { home } from '@/routes';

withDefaults(
    defineProps<{
        title?: string;
        description?: string;
        variant?: 'default' | 'split-image';
        contentWidth?: 'md' | 'lg';
    }>(),
    {
        variant: 'default',
        contentWidth: 'md',
    },
);

</script>

<template>
    <div
        v-if="variant === 'split-image'"
        class="flex min-h-svh flex-col bg-[#faf8ff] text-[#1a1b21]"
    >
        <header
            class="sticky top-0 z-50 w-full border-b border-[#c5c5d3] bg-[#faf8ff]"
        >
            <div class="flex h-16 items-center px-8 lg:px-12">
                <Link
                    :href="home()"
                    class="inline-flex items-center text-[#00236f]"
                >
                    <span class="text-xl font-bold">MMU Connect</span>
                </Link>
            </div>
        </header>

        <main class="flex w-full flex-grow">
            <section
                class="relative hidden w-1/2 bg-[#f4f3fa] lg:block"
                aria-hidden="true"
            >
                <img
                    src="/images/login-photo.png"
                    alt=""
                    class="h-full w-full object-cover contrast-105 saturate-110"
                />
            </section>

            <section
                class="flex w-full items-center justify-center p-8 sm:p-12 lg:w-1/2 xl:p-12"
            >
                <div
                    class="w-full space-y-8"
                    :class="
                        contentWidth === 'lg' ? 'max-w-2xl' : 'max-w-md'
                    "
                >
                    <div class="space-y-2 text-center sm:text-left">
                        <h1
                            class="text-4xl leading-[44px] font-bold tracking-tight"
                        >
                            {{ title }}
                        </h1>
                        <p class="text-base leading-6 text-[#444651]">
                            {{ description }}
                        </p>
                    </div>
                    <slot />
                </div>
            </section>
        </main>
    </div>

    <div
        v-else
        class="flex min-h-svh items-center justify-center bg-background p-3 sm:p-5 lg:p-6"
    >
        <div
            class="fade-in-up grid w-full max-w-6xl overflow-hidden rounded-lg border border-border bg-card shadow-sm lg:grid-cols-[0.75fr_1.25fr]"
        >
            <section
                class="hidden border-r border-border bg-foreground p-7 text-background lg:flex lg:flex-col lg:justify-between"
            >
                <div>
                    <Link
                        :href="home()"
                        class="inline-flex items-center gap-3 font-medium"
                    >
                        <AppLogo inverse />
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
                        <AppLogo />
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
