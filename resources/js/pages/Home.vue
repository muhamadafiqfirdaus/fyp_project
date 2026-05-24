<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BriefcaseBusiness,
    Building2,
    CalendarDays,
    CheckCircle2,
    MessageCircle,
    ShieldCheck,
    UserRound,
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

const roles = [
    {
        number: '01',
        title: 'Students',
        description: 'Find alumni, request mentorship, join events, and apply.',
        icon: UserRound,
    },
    {
        number: '02',
        title: 'Alumni',
        description: 'Mentor students, post opportunities, and grow networks.',
        icon: Users,
    },
    {
        number: '03',
        title: 'Employers',
        description: 'Publish internships and jobs for MMU talent.',
        icon: Building2,
    },
    {
        number: '04',
        title: 'Admins',
        description:
            'Review approvals, events, postings, and platform activity.',
        icon: ShieldCheck,
    },
];

const modules = [
    {
        number: '01',
        title: 'Mentorship',
        description: 'Structured student and alumni mentor conversations.',
        icon: MessageCircle,
    },
    {
        number: '02',
        title: 'Jobs & internships',
        description:
            'Approved career opportunities with posting expiry control.',
        icon: BriefcaseBusiness,
    },
    {
        number: '03',
        title: 'Alumni directory',
        description: 'Searchable alumni profiles by company, field, and year.',
        icon: Users,
    },
    {
        number: '04',
        title: 'Events',
        description:
            'Online and offline events with registrations and posters.',
        icon: CalendarDays,
    },
];

const workflowItems = [
    'Account approval keeps the community verified.',
    'Role-based dashboards show only relevant modules.',
    'Mentorship, events, postings, and messages stay connected.',
];
</script>

<template>
    <Head title="MMU Connect" />

    <div class="min-h-screen bg-slate-50 text-slate-950">
        <header class="border-b border-slate-300 bg-white">
            <div
                class="mx-auto flex w-full max-w-7xl items-center justify-between px-6 py-5"
            >
                <Link
                    href="/"
                    class="text-lg font-bold tracking-tight text-blue-700"
                    aria-label="MMU Connect home"
                >
                    MMU Connect
                </Link>

                <div class="flex items-center gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="dashboard()"
                            class="inline-flex h-10 items-center gap-2 rounded-md bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                        >
                            Open dashboard
                            <ArrowRight class="size-4" />
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="hidden text-sm font-semibold text-slate-700 transition hover:text-blue-700 sm:inline"
                        >
                            Log in
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="inline-flex h-10 items-center rounded-md bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                        >
                            Create account
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main>
            <section class="border-b border-slate-300 bg-white">
                <div
                    class="mx-auto grid w-full max-w-7xl border-x border-slate-200 lg:grid-cols-[minmax(0,1.35fr)_minmax(320px,0.65fr)]"
                >
                    <div class="px-6 py-16 md:px-10 lg:py-24">
                        <p
                            class="text-sm font-semibold tracking-wide text-red-600 uppercase"
                        >
                            Alumni engagement platform
                        </p>
                        <h1
                            class="mt-6 max-w-4xl text-6xl leading-none font-semibold tracking-tight text-slate-950 md:text-8xl lg:text-9xl"
                        >
                            MMU Connect
                        </h1>
                        <p
                            class="mt-8 max-w-2xl text-xl leading-9 text-slate-600"
                        >
                            Connect students, alumni, and employers through
                            mentorship, events, jobs, and direct networking.
                        </p>

                        <div class="mt-10 flex flex-wrap gap-3">
                            <template v-if="$page.props.auth.user">
                                <Link
                                    :href="dashboard()"
                                    class="inline-flex h-12 items-center gap-2 rounded-md bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700"
                                >
                                    Open dashboard
                                    <ArrowRight class="size-4" />
                                </Link>
                            </template>
                            <template v-else>
                                <Link
                                    :href="login()"
                                    class="inline-flex h-12 items-center gap-2 rounded-md bg-blue-600 px-5 text-sm font-semibold text-white transition hover:bg-blue-700"
                                >
                                    Log in
                                    <ArrowRight class="size-4" />
                                </Link>
                                <Link
                                    v-if="canRegister"
                                    :href="register()"
                                    class="inline-flex h-12 items-center rounded-md border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-800 transition hover:border-blue-300 hover:text-blue-700"
                                >
                                    Create account
                                </Link>
                            </template>
                        </div>
                    </div>

                    <aside
                        class="border-t border-slate-200 bg-slate-50 px-6 py-8 md:px-10 lg:border-t-0 lg:border-l"
                    >
                        <p class="text-sm font-semibold text-slate-500">
                            Platform workflow
                        </p>
                        <div class="mt-6 space-y-4">
                            <div
                                v-for="item in workflowItems"
                                :key="item"
                                class="flex gap-3 border-b border-slate-200 pb-4 last:border-b-0 last:pb-0"
                            >
                                <CheckCircle2
                                    class="mt-0.5 size-5 shrink-0 text-blue-600"
                                />
                                <p class="text-sm leading-6 text-slate-700">
                                    {{ item }}
                                </p>
                            </div>
                        </div>
                    </aside>
                </div>
            </section>

            <section class="mx-auto w-full max-w-7xl px-6 py-12 md:py-16">
                <div
                    class="mb-6 flex flex-col justify-between gap-3 md:flex-row md:items-end"
                >
                    <div>
                        <p class="text-sm font-semibold text-red-600">
                            Role paths
                        </p>
                        <h2 class="mt-2 text-3xl font-semibold tracking-tight">
                            One platform, four account types
                        </h2>
                    </div>
                    <p class="max-w-md text-sm leading-6 text-slate-600">
                        Each role enters the same system with tools matched to
                        their campus workflow.
                    </p>
                </div>

                <div
                    class="grid border border-slate-300 bg-white lg:grid-cols-4"
                >
                    <article
                        v-for="role in roles"
                        :key="role.title"
                        class="border-b border-slate-300 p-5 last:border-b-0 lg:border-r lg:border-b-0 lg:last:border-r-0"
                    >
                        <div class="flex items-start justify-between gap-4">
                            <p class="text-4xl font-semibold text-blue-600">
                                {{ role.number }}
                            </p>
                            <component
                                :is="role.icon"
                                class="size-5 text-red-600"
                            />
                        </div>
                        <h2 class="mt-8 text-xl font-semibold">
                            {{ role.title }}
                        </h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">
                            {{ role.description }}
                        </p>
                    </article>
                </div>
            </section>

            <section class="border-y border-slate-300 bg-white">
                <div class="mx-auto w-full max-w-7xl px-6 py-12 md:py-16">
                    <div
                        class="flex flex-col justify-between gap-4 md:flex-row md:items-end"
                    >
                        <div>
                            <p class="text-sm font-semibold text-red-600">
                                Core modules
                            </p>
                            <h2 class="mt-2 text-2xl font-semibold">
                                Built around the actual campus workflow
                            </h2>
                        </div>
                    </div>

                    <div
                        class="mt-8 grid border border-slate-300 md:grid-cols-2"
                    >
                        <article
                            v-for="module in modules"
                            :key="module.title"
                            class="border-b border-slate-300 p-5 md:odd:border-r md:[&:nth-last-child(-n+2)]:border-b-0"
                        >
                            <div class="flex items-start gap-5">
                                <p
                                    class="w-12 shrink-0 text-2xl font-semibold text-blue-600"
                                >
                                    {{ module.number }}
                                </p>
                                <div
                                    class="rounded-md bg-blue-50 p-3 text-blue-700"
                                >
                                    <component
                                        :is="module.icon"
                                        class="size-5"
                                    />
                                </div>
                                <div>
                                    <h3 class="font-semibold">
                                        {{ module.title }}
                                    </h3>
                                    <p
                                        class="mt-1 text-sm leading-6 text-slate-600"
                                    >
                                        {{ module.description }}
                                    </p>
                                </div>
                            </div>
                        </article>
                    </div>
                </div>
            </section>

            <section class="mx-auto w-full max-w-7xl px-6 py-12 md:py-16">
                <div
                    class="border border-slate-300 bg-white p-6 md:flex md:items-center md:justify-between md:p-8"
                >
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight">
                            Continue to your MMU Connect workspace
                        </h2>
                        <p class="mt-2 text-sm text-slate-600">
                            Use one account to access the modules available to
                            your role.
                        </p>
                    </div>

                    <div class="mt-5 flex gap-3 md:mt-0">
                        <template v-if="$page.props.auth.user">
                            <Link
                                :href="dashboard()"
                                class="inline-flex h-10 items-center rounded-md bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Open dashboard
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="inline-flex h-10 items-center rounded-md bg-blue-600 px-4 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Log in
                            </Link>
                            <Link
                                v-if="canRegister"
                                href="/register/employer"
                                class="inline-flex h-10 items-center rounded-md border border-slate-300 px-4 text-sm font-semibold text-slate-800 transition hover:border-blue-300 hover:text-blue-700"
                            >
                                Employer registration
                            </Link>
                        </template>
                    </div>
                </div>
            </section>
        </main>
    </div>
</template>
