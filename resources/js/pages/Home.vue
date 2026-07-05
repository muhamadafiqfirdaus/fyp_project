<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    BriefcaseBusiness,
    Building2,
    CheckCircle2,
    GraduationCap,
    Handshake,
    MessageCircle,
    Network,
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

const audiences = [
    {
        title: 'Students',
        icon: GraduationCap,
        accent: 'bg-primary/10 text-primary',
        checkColor: 'text-primary',
        benefits: [
            'Access exclusive job & internship boards.',
            'Connect with alumni mentors in your field.',
            'Register for career development events.',
        ],
    },
    {
        title: 'Alumni',
        icon: Users,
        accent: 'bg-primary/10 text-primary',
        checkColor: 'text-primary',
        benefits: [
            'Expand your professional network globally.',
            'Give back by mentoring current students.',
            'Stay updated on university news & reunions.',
        ],
    },
    {
        title: 'Employers',
        icon: Building2,
        accent: 'bg-secondary text-secondary-foreground',
        checkColor: 'text-muted-foreground',
        benefits: [
            'Recruit top-tier university talent directly.',
            'Post job listings and track applications.',
            'Partner for campus recruitment drives.',
        ],
    },
];

const features = [
    {
        title: 'Direct Messaging',
        description:
            'Secure, built-in communication to connect instantly with peers and mentors.',
        icon: MessageCircle,
    },
    {
        title: 'Mentorship Programs',
        description:
            'Structured mentor requests to pair students with experienced industry professionals.',
        icon: Handshake,
    },
    {
        title: 'Event Management',
        description:
            'RSVP to webinars, career fairs, and alumni meetups directly within the platform.',
        icon: Network,
    },
    {
        title: 'Alumni Directory',
        description:
            'A comprehensive, searchable database of graduates across industries and locations.',
        icon: BriefcaseBusiness,
    },
];

const footerLinks = [
    'Privacy Policy',
    'Terms of Service',
    'Contact Us',
    'Support',
];
</script>

<template>
    <Head title="MMU Connect" />

    <div
        class="flex min-h-screen flex-col bg-background font-sans text-foreground"
    >
        <header
            class="sticky top-0 z-50 w-full border-b border-border bg-card shadow-sm"
        >
            <div
                class="flex w-full items-center justify-between gap-6 px-6 py-3 md:px-10 xl:px-16"
            >
                <Link
                    href="/"
                    class="flex items-center text-2xl font-bold text-primary"
                    aria-label="MMU Connect home"
                >
                    MMU Connect
                </Link>

                <div class="flex items-center gap-3">
                    <template v-if="$page.props.auth.user">
                        <Link
                            :href="dashboard()"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90 active:scale-95"
                        >
                            Dashboard
                        </Link>
                    </template>
                    <template v-else>
                        <Link
                            :href="login()"
                            class="text-sm font-medium text-primary transition hover:underline"
                        >
                            Login
                        </Link>
                        <Link
                            v-if="canRegister"
                            :href="register()"
                            class="rounded-lg bg-primary px-4 py-2 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90 active:scale-95"
                        >
                            Register
                        </Link>
                    </template>
                </div>
            </div>
        </header>

        <main class="flex-grow">
            <section
                class="mx-auto mt-8 grid max-w-7xl grid-cols-1 items-center gap-12 px-6 py-12 lg:grid-cols-2"
            >
                <div class="space-y-6">
                    <h1
                        class="max-w-xl text-4xl leading-[1.2] font-bold tracking-tight text-foreground"
                    >
                        Connecting Students, Alumni, and Employers.
                    </h1>
                    <p class="max-w-xl text-lg leading-7 text-muted-foreground">
                        A dedicated platform for mentorship, career
                        opportunities, and global networking within the
                        university ecosystem.
                    </p>

                    <div class="flex flex-wrap gap-4 pt-2">
                        <Link
                            :href="canRegister ? register() : login()"
                            class="inline-flex items-center gap-2 rounded-lg bg-primary px-8 py-4 text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90 active:scale-95"
                        >
                            Join the Community
                            <ArrowRight class="size-4" />
                        </Link>
                        <a
                            href="#audiences"
                            class="inline-flex items-center rounded-lg border border-border bg-background px-8 py-4 text-sm font-medium text-foreground transition hover:bg-secondary active:scale-95"
                        >
                            Learn More
                        </a>
                    </div>
                </div>

                <div
                    class="relative hidden h-[400px] overflow-hidden rounded-xl border border-border bg-card lg:block"
                >
                    <img
                        src="/images/home-photo.jpg"
                        alt="Students and alumni networking"
                        class="h-full w-full object-cover"
                    />
                </div>
            </section>

            <div class="mx-auto my-8 h-px max-w-7xl bg-border"></div>

            <section
                id="audiences"
                class="mx-auto max-w-7xl px-6 py-12"
                aria-labelledby="audience-heading"
            >
                <div class="mb-8 text-center">
                    <h2
                        id="audience-heading"
                        class="text-3xl leading-9 font-semibold text-foreground"
                    >
                        Who is MMU Connect For?
                    </h2>
                    <p
                        class="mx-auto mt-2 max-w-2xl text-base text-muted-foreground"
                    >
                        Tailored resources and networks for every member of our
                        university community.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                    <article
                        v-for="audience in audiences"
                        :key="audience.title"
                        class="rounded-lg border border-border bg-card p-6 transition hover:shadow-sm"
                    >
                        <div
                            class="mb-4 flex size-12 items-center justify-center rounded-lg"
                            :class="audience.accent"
                        >
                            <component :is="audience.icon" class="size-7" />
                        </div>
                        <h3
                            class="mb-4 text-2xl leading-8 font-semibold text-foreground"
                        >
                            {{ audience.title }}
                        </h3>
                        <ul
                            class="space-y-2 text-sm leading-5 text-muted-foreground"
                        >
                            <li
                                v-for="benefit in audience.benefits"
                                :key="benefit"
                                class="flex items-start gap-2"
                            >
                                <CheckCircle2
                                    class="mt-0.5 size-5 shrink-0"
                                    :class="audience.checkColor"
                                />
                                <span>{{ benefit }}</span>
                            </li>
                        </ul>
                    </article>
                </div>
            </section>

            <section
                class="border-y border-border bg-secondary py-12"
                aria-labelledby="features-heading"
            >
                <div class="mx-auto max-w-7xl px-6">
                    <div class="mb-8">
                        <h2
                            id="features-heading"
                            class="text-3xl leading-9 font-semibold text-foreground"
                        >
                            Platform Features
                        </h2>
                        <p class="mt-1 text-base text-muted-foreground">
                            Streamlined tools to build your network and advance
                            your career.
                        </p>
                    </div>

                    <div
                        class="grid grid-cols-1 gap-x-6 gap-y-8 sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <div
                            v-for="feature in features"
                            :key="feature.title"
                            class="flex items-start gap-4"
                        >
                            <component
                                :is="feature.icon"
                                class="mt-1 size-6 shrink-0 text-primary"
                            />
                            <div>
                                <h3
                                    class="mb-1 text-xl leading-7 font-semibold text-foreground"
                                >
                                    {{ feature.title }}
                                </h3>
                                <p
                                    class="text-sm leading-5 text-muted-foreground"
                                >
                                    {{ feature.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="h-12"></div>
        </main>

        <footer class="mt-auto border-t border-border bg-secondary py-6">
            <div
                class="mx-auto flex max-w-7xl flex-col items-center justify-between gap-4 px-6 md:flex-row"
            >
                <div class="flex flex-col items-center gap-1 md:items-start">
                    <span class="text-sm font-bold text-primary">
                        MMU Connect
                    </span>
                    <p class="text-sm text-muted-foreground">
                        © 2026 MMU Connect. All rights reserved.
                    </p>
                </div>
                <nav
                    class="flex flex-wrap justify-center gap-4 text-sm text-muted-foreground"
                    aria-label="Footer navigation"
                >
                    <a
                        v-for="link in footerLinks"
                        :key="link"
                        href="#"
                        class="opacity-80 transition hover:text-primary hover:underline hover:opacity-100"
                    >
                        {{ link }}
                    </a>
                </nav>
            </div>
        </footer>
    </div>
</template>
