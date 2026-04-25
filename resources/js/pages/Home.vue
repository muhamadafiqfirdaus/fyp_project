<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarDays,
    MessageCircle,
    Users,
} from 'lucide-vue-next';
import { dashboard, login, register } from '@/routes';

withDefaults(
    defineProps<{
        canRegister: boolean;
    }>(),
    {
        canRegister: true,
    },
);

const highlights = [
    {
        title: 'Mentorship matching',
        description:
            'Connect students with alumni mentors by domain and career goals.',
        icon: MessageCircle,
    },
    {
        title: 'Opportunity board',
        description:
            'Publish and browse internships or full-time roles in one workflow.',
        icon: BriefcaseBusiness,
    },
    {
        title: 'Event coordination',
        description:
            'Promote alumni sessions and track registrations for each event.',
        icon: CalendarDays,
    },
    {
        title: 'Community directory',
        description:
            'Find alumni profiles, industries, and networking pathways quickly.',
        icon: Users,
    },
];
</script>

<template>
    <Head title="Home" />

    <div class="min-h-screen bg-background text-foreground">
        <main
            class="mx-auto flex min-h-screen w-full max-w-6xl items-center px-6 py-16"
        >
            <section class="surface-card w-full overflow-hidden p-8 md:p-12">
                <p class="text-xs tracking-[0.2em] text-primary uppercase">
                    MMU Connect
                </p>
                <h1
                    class="mt-3 text-3xl font-semibold tracking-tight md:text-5xl"
                >
                    Digital alumni engagement and career collaboration platform
                </h1>
                <p class="mt-4 max-w-3xl text-muted-foreground">
                    A unified space for students, alumni, employers, and admins
                    to manage mentorship, opportunities, and events.
                </p>

                <div class="mt-8 flex flex-wrap gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="dashboard()"
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:opacity-95"
                        >
                            Open dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="rounded-md border border-primary bg-primary px-4 py-2 text-sm font-medium text-primary-foreground transition hover:opacity-95"
                        >
                            Log in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="rounded-md border border-border bg-card px-4 py-2 text-sm font-medium transition hover:bg-secondary/60"
                        >
                            Register
                        </Link>
                    </template>
                </div>

                <div class="mt-10 grid gap-4 md:grid-cols-2">
                    <article
                        v-for="item in highlights"
                        :key="item.title"
                        class="rounded-xl border border-border/80 bg-card/70 p-5"
                    >
                        <component
                            :is="item.icon"
                            class="size-5 text-primary"
                        />
                        <h2 class="mt-3 text-base font-semibold">
                            {{ item.title }}
                        </h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ item.description }}
                        </p>
                    </article>
                </div>
            </section>
        </main>
    </div>
</template>
