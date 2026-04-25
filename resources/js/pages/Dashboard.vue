<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarDays,
    ChartNoAxesColumn,
    GraduationCap,
    MessageCircle,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import PlaceholderPattern from '@/components/PlaceholderPattern.vue';
import { dashboard } from '@/routes';
import type { User } from '@/types/auth';

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const completion = computed(
    () => user.value.profile_completion?.percentage ?? 0,
);
const roleLabel = computed(() => {
    return user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1);
});

const metrics = computed(() => [
    {
        label: 'Profile completion',
        value: `${completion.value}%`,
        helper:
            completion.value >= 80
                ? 'Strong profile health'
                : 'Update profile to improve visibility',
        icon: ChartNoAxesColumn,
    },
    {
        label: 'Role',
        value: roleLabel.value,
        helper: 'Access is tailored by role permissions',
        icon: GraduationCap,
    },
    {
        label: 'Account status',
        value: user.value.status,
        helper: 'Approval and access state',
        icon: Users,
    },
    {
        label: 'Workspace',
        value: 'MMU Connect',
        helper: 'Student, alumni, and employer ecosystem',
        icon: BriefcaseBusiness,
    },
]);

const quickLinks = computed(() => {
    const links = [
        { title: 'Mentorship', href: '/mentorship', icon: MessageCircle },
        { title: 'Events', href: '/events', icon: CalendarDays },
    ];

    if (user.value.role === 'student' || user.value.role === 'alumni') {
        links.unshift({
            title: 'Jobs & internships',
            href: '/postings',
            icon: BriefcaseBusiness,
        });
    }

    if (user.value.role === 'admin') {
        links.unshift({
            title: 'User approvals',
            href: '/admin/user-approvals',
            icon: Users,
        });
    }

    return links.slice(0, 4);
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Dashboard',
                href: dashboard(),
            },
        ],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <div
        class="fade-in-up flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6"
    >
        <section class="surface-card relative overflow-hidden p-6 md:p-7">
            <div
                class="pointer-events-none absolute -top-12 -right-12 h-40 w-40 rounded-full bg-primary/15 blur-3xl"
            ></div>
            <p class="text-xs tracking-[0.2em] text-muted-foreground uppercase">
                Workspace
            </p>
            <h1 class="mt-2 text-2xl font-semibold tracking-tight md:text-3xl">
                Welcome back, {{ user.name }}
            </h1>
            <p class="mt-2 max-w-2xl text-sm text-muted-foreground">
                Manage mentorship requests, events, and opportunities from one
                unified alumni engagement dashboard.
            </p>
            <div class="mt-5 flex flex-wrap gap-2">
                <span
                    class="rounded-full border border-border/80 bg-card/80 px-3 py-1 text-xs uppercase"
                    >{{ roleLabel }}</span
                >
                <span
                    class="rounded-full border border-border/80 bg-card/80 px-3 py-1 text-xs uppercase"
                    >{{ user.status }}</span
                >
                <span
                    class="rounded-full border border-border/80 bg-card/80 px-3 py-1 text-xs uppercase"
                    >Profile {{ completion }}%</span
                >
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <article
                v-for="item in metrics"
                :key="item.label"
                class="surface-card p-4"
            >
                <div
                    class="mb-3 inline-flex rounded-lg bg-secondary/70 p-2 text-primary"
                >
                    <component :is="item.icon" class="size-4" />
                </div>
                <p class="text-xs text-muted-foreground">{{ item.label }}</p>
                <p class="mt-1 text-xl font-semibold capitalize">
                    {{ item.value }}
                </p>
                <p class="mt-1 text-xs text-muted-foreground">
                    {{ item.helper }}
                </p>
            </article>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <article class="surface-card lg:col-span-2">
                <header
                    class="flex items-center justify-between border-b border-border/70 px-5 py-4"
                >
                    <div>
                        <h2 class="text-base font-semibold">
                            Activity snapshot
                        </h2>
                        <p class="text-xs text-muted-foreground">
                            Use this area for role-specific trends and KPIs.
                        </p>
                    </div>
                </header>
                <div class="relative min-h-[20rem] overflow-hidden p-4">
                    <PlaceholderPattern />
                </div>
            </article>

            <article class="surface-card p-5">
                <h2 class="text-base font-semibold">Quick access</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Jump into the modules you will use most often.
                </p>
                <div class="mt-4 space-y-2">
                    <Link
                        v-for="link in quickLinks"
                        :key="link.href"
                        :href="link.href"
                        class="flex items-center gap-3 rounded-lg border border-border/80 bg-card/70 px-3 py-2 text-sm transition hover:bg-secondary/70"
                    >
                        <component
                            :is="link.icon"
                            class="size-4 text-primary"
                        />
                        <span>{{ link.title }}</span>
                    </Link>
                </div>
            </article>
        </section>

        <section class="surface-card">
            <header
                class="flex items-center justify-between border-b border-border/70 px-5 py-4"
            >
                <div>
                    <h2 class="text-base font-semibold">Workspace canvas</h2>
                    <p class="text-xs text-muted-foreground">
                        Extend this panel with upcoming events, mentorship
                        queue, or posting insights.
                    </p>
                </div>
                <Link
                    :href="dashboard()"
                    class="text-sm text-primary underline underline-offset-4"
                    >Refresh view</Link
                >
            </header>
            <div class="relative min-h-[20rem] overflow-hidden p-4">
                <PlaceholderPattern />
            </div>
        </section>
    </div>
</template>
