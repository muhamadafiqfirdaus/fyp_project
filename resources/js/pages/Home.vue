<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BriefcaseBusiness,
    Building2,
    CalendarDays,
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
        title: 'Students',
        description: 'Find alumni, request mentorship, join events, and apply.',
        icon: UserRound,
    },
    {
        title: 'Alumni',
        description: 'Mentor students, post opportunities, and grow networks.',
        icon: Users,
    },
    {
        title: 'Employers',
        description: 'Publish internships and jobs for MMU talent.',
        icon: Building2,
    },
    {
        title: 'Admins',
        description:
            'Review approvals, events, postings, and platform activity.',
        icon: ShieldCheck,
    },
];

const modules = [
    {
        title: 'Mentorship',
        description: 'Structured student and alumni mentor conversations.',
        icon: MessageCircle,
    },
    {
        title: 'Jobs & internships',
        description:
            'Approved career opportunities with posting expiry control.',
        icon: BriefcaseBusiness,
    },
    {
        title: 'Alumni directory',
        description: 'Searchable alumni profiles by company, field, and year.',
        icon: Users,
    },
    {
        title: 'Events',
        description:
            'Online and offline events with registrations and posters.',
        icon: CalendarDays,
    },
];
</script>

<template>
    <Head title="MMU Connect" />

    <div class="min-h-screen bg-slate-50 text-slate-950">
        <header class="border-b-2 border-slate-300 bg-white">
            <div
                class="mx-auto flex w-full max-w-6xl items-center justify-between px-6 py-5"
            >
                <Link
                    href="/"
                    class="text-lg font-bold text-blue-700"
                    aria-label="MMU Connect home"
                >
                    MMU Connect
                </Link>
            </div>
        </header>

        <main>
            <section class="border-b border-slate-200 bg-white">
                <div class="mx-auto w-full max-w-6xl px-6 py-14 lg:py-20">
                    <div class="max-w-3xl">
                        <p class="text-sm font-semibold text-red-600 uppercase">
                            Alumni engagement platform
                        </p>
                        <h1
                            class="mt-4 text-4xl leading-tight font-semibold md:text-6xl"
                        >
                            MMU Connect
                        </h1>
                        <p
                            class="mt-5 max-w-2xl text-lg leading-8 text-slate-600"
                        >
                            Connect students, alumni, and employers through
                            mentorship, events, jobs, and direct networking.
                        </p>

                        <div class="mt-8 flex flex-wrap gap-3">
                            <template v-if="$page.props.auth.user">
                                <Link
                                    :href="dashboard()"
                                    class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                                >
                                    Open dashboard
                                    <ArrowRight class="size-4" />
                                </Link>
                            </template>
                            <template v-else>
                                <Link
                                    :href="login()"
                                    class="inline-flex items-center gap-2 rounded-md bg-blue-600 px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700"
                                >
                                    Log in
                                    <ArrowRight class="size-4" />
                                </Link>
                                <Link
                                    v-if="canRegister"
                                    :href="register()"
                                    class="rounded-md border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-800 transition hover:border-blue-300 hover:text-blue-700"
                                >
                                    Create account
                                </Link>
                            </template>
                        </div>
                    </div>
                </div>
            </section>

            <section class="mx-auto w-full max-w-6xl px-6 py-12">
                <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <article
                        v-for="role in roles"
                        :key="role.title"
                        class="rounded-lg border border-slate-200 bg-white p-5"
                    >
                        <component
                            :is="role.icon"
                            class="size-5 text-blue-600"
                        />
                        <h2 class="mt-4 font-semibold">{{ role.title }}</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">
                            {{ role.description }}
                        </p>
                    </article>
                </div>
            </section>

            <section class="border-y border-slate-200 bg-white">
                <div class="mx-auto w-full max-w-6xl px-6 py-12">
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

                    <div class="mt-8 grid gap-4 md:grid-cols-2">
                        <article
                            v-for="module in modules"
                            :key="module.title"
                            class="rounded-lg border border-slate-200 p-5"
                        >
                            <div class="flex items-start gap-4">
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

            <section class="mx-auto w-full max-w-6xl px-6 py-12">
                <div
                    class="rounded-lg border border-slate-200 bg-white p-6 md:flex md:items-center md:justify-between"
                >
                    <div>
                        <h2 class="text-xl font-semibold">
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
                                class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Open dashboard
                            </Link>
                        </template>
                        <template v-else>
                            <Link
                                :href="login()"
                                class="rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700"
                            >
                                Log in
                            </Link>
                            <Link
                                v-if="canRegister"
                                href="/register/employer"
                                class="rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-800 transition hover:border-blue-300 hover:text-blue-700"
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
