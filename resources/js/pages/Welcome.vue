<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { dashboard, login, register } from '@/routes';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);
</script>

<template>
    <Head title="Welcome" />

    <div class="min-h-screen bg-background text-foreground">
        <main
            class="mx-auto flex min-h-screen w-full max-w-5xl items-center px-6 py-16"
        >
            <section
                class="w-full rounded-2xl border border-border bg-card p-8 shadow-sm md:p-12"
            >
                <h1 class="text-lg font-medium text-primary">FYP Project</h1>
                <h1
                    class="mt-3 text-3xl font-semibold tracking-tight md:text-4xl"
                >
                    A focused platform for students and alumni.
                </h1>
                <p class="mt-4 max-w-3xl text-muted-foreground">
                    Connect talent with opportunities, streamline employer
                    verification, and manage approvals in one clean workflow.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="dashboard()"
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:bg-accent"
                        >
                            Go to dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:bg-accent"
                        >
                            Log in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:bg-accent"
                        >
                            Register
                        </Link>
                    </template>
                </div>

                <div class="mt-10 grid gap-4 md:grid-cols-3">
                    <article
                        class="rounded-lg border border-border bg-background p-4"
                    >
                        <h2 class="font-medium">lorem ipsum</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Lorem ipsum dolor sit amet consectetur adipisicing
                            elit.
                        </p>
                    </article>
                    <article
                        class="rounded-lg border border-border bg-background p-4"
                    >
                        <h2 class="font-medium">lorem ipsum</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Lorem ipsum dolor sit amet consectetur adipisicing
                            elit.
                        </p>
                    </article>
                    <article
                        class="rounded-lg border border-border bg-background p-4"
                    >
                        <h2 class="font-medium">lorem ipsum</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Lorem ipsum dolor sit amet consectetur adipisicing
                            elit.
                        </p>
                    </article>
                </div>
            </section>
        </main>
    </div>
</template>
