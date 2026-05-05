<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    BriefcaseBusiness,
    CalendarDays,
    CheckCircle2,
    Clock3,
    ExternalLink,
    GraduationCap,
    MessageCircle,
    Plus,
    UserRoundCheck,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import type { User } from '@/types/auth';

type EngagementRule = {
    label: string;
    points: number;
    description: string;
};

type EngagementLog = {
    points: number;
    description: string | null;
    awarded_on: string | null;
};

type AlumniEngagement = {
    total_points: number;
    points_today: number;
    points_this_month: number;
    recent: EngagementLog[];
    rules: EngagementRule[];
};

type ActionItem = {
    label: string;
    description: string;
    href: string;
    priority: 'high' | 'medium' | 'low';
};

type DashboardPosting = {
    id: number;
    title: string;
    type: 'job' | 'internship';
    status: 'pending' | 'approved' | 'rejected' | 'expired';
    expires_at: string | null;
    href: string;
};

type DashboardEvent = {
    id: number | null;
    title: string | null;
    starts_at: string | null;
    mode: 'online' | 'offline' | null;
    location: string | null;
    href: string;
};

type AlumniDashboard = {
    profile: {
        completion: {
            required: number;
            filled: number;
            percentage: number;
            complete: boolean;
        };
        job_title: string | null;
        company: string | null;
        industry: string | null;
        open_to_mentorship: boolean;
    };
    action_items: ActionItem[];
    mentorship: {
        pending_requests: number;
        active: number;
        completion_pending: number;
        completed: number;
        latest: {
            id: number;
            title: string | null;
            status: string;
            student_name: string | null;
            href: string;
        } | null;
    };
    postings: {
        approved: number;
        pending: number;
        expired: number;
        rejected: number;
        expiring_soon: number;
        latest: DashboardPosting[];
        href: string;
        create_href: string;
    };
    events: {
        upcoming_joined: number;
        next: DashboardEvent[];
        href: string;
    };
};

const props = defineProps<{
    engagement?: AlumniEngagement | null;
    alumniDashboard?: AlumniDashboard | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const roleLabel = computed(
    () => user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1),
);
const completion = computed(
    () =>
        props.alumniDashboard?.profile.completion.percentage ??
        user.value.profile_completion?.percentage ??
        0,
);
const isAlumniDashboard = computed(
    () => user.value.role === 'alumni' && props.alumniDashboard !== null,
);

const alumniHeadline = computed(() => {
    const profile = props.alumniDashboard?.profile;

    if (!profile) {
        return 'Alumni workspace';
    }

    return [profile.job_title, profile.company].filter(Boolean).join(' at ');
});

const priorityClass = (priority: ActionItem['priority']) => {
    if (priority === 'high') {
        return 'border-red-500/30 bg-red-500/10 text-red-200';
    }

    if (priority === 'medium') {
        return 'border-amber-500/30 bg-amber-500/10 text-amber-200';
    }

    return 'border-border bg-card text-muted-foreground';
};

const statusClass = (status: DashboardPosting['status'] | string) => {
    if (status === 'approved') {
        return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200';
    }

    if (status === 'pending') {
        return 'border-amber-500/30 bg-amber-500/10 text-amber-200';
    }

    if (status === 'expired' || status === 'rejected') {
        return 'border-red-500/30 bg-red-500/10 text-red-200';
    }

    return 'border-border bg-card text-muted-foreground';
};

const formatDate = (value: string | null) => {
    if (!value) {
        return 'No date';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
};

const formatPostingType = (type: DashboardPosting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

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

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6">
        <template v-if="isAlumniDashboard && alumniDashboard">
            <section
                class="flex flex-col gap-4 border-b border-border/70 pb-5 lg:flex-row lg:items-end lg:justify-between"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium text-muted-foreground">
                        Alumni dashboard
                    </p>
                    <h1
                        class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Welcome back, {{ user.name }}
                    </h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{ alumniHeadline || 'Alumni profile' }}
                    </p>
                </div>
            </section>

            <section class="grid gap-4 lg:grid-cols-[1.2fr_0.8fr]">
                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Next actions
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Items that need alumni attention.
                            </p>
                        </div>
                        <Link
                            :href="alumniDashboard.postings.create_href"
                            class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground"
                        >
                            <Plus class="size-4" />
                            Post
                        </Link>
                    </div>

                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <Link
                            v-for="item in alumniDashboard.action_items"
                            :key="item.label"
                            :href="item.href"
                            class="rounded-md border p-4 transition-colors hover:border-primary/50"
                            :class="priorityClass(item.priority)"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-medium">
                                        {{ item.label }}
                                    </p>
                                    <p class="mt-1 text-sm opacity-80">
                                        {{ item.description }}
                                    </p>
                                </div>
                                <ExternalLink class="mt-0.5 size-4 shrink-0" />
                            </div>
                        </Link>

                        <div
                            v-if="alumniDashboard.action_items.length === 0"
                            class="rounded-md border border-dashed p-4 text-sm text-muted-foreground md:col-span-2"
                        >
                            No urgent alumni actions.
                        </div>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <h2 class="text-base font-semibold">Engagement points</h2>
                    <div class="mt-4 grid grid-cols-3 gap-3">
                        <div>
                            <p class="text-xs text-muted-foreground">Total</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ engagement?.total_points ?? 0 }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Month</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ engagement?.points_this_month ?? 0 }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-muted-foreground">Today</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ engagement?.points_today ?? 0 }}
                            </p>
                        </div>
                    </div>
                    <div class="mt-5 space-y-2">
                        <div
                            v-for="item in engagement?.recent ?? []"
                            :key="`${item.description}-${item.awarded_on}-${item.points}`"
                            class="flex items-center justify-between gap-3 border-t border-border/70 pt-2 text-sm"
                        >
                            <span class="text-muted-foreground">
                                {{ item.description || 'Engagement points' }}
                            </span>
                            <span class="font-medium">+{{ item.points }}</span>
                        </div>
                        <p
                            v-if="(engagement?.recent.length ?? 0) === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No points earned yet.
                        </p>
                    </div>
                </article>
            </section>

            <section class="grid gap-4 xl:grid-cols-3">
                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Mentorship</h2>
                        <Link
                            href="/mentorship"
                            class="text-sm font-medium text-primary"
                        >
                            Open
                        </Link>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Pending</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    alumniDashboard.mentorship.pending_requests
                                }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Active</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ alumniDashboard.mentorship.active }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Pending completion
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    alumniDashboard.mentorship
                                        .completion_pending
                                }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Completed
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ alumniDashboard.mentorship.completed }}
                            </p>
                        </div>
                    </div>
                    <Link
                        v-if="alumniDashboard.mentorship.latest"
                        :href="alumniDashboard.mentorship.latest.href"
                        class="mt-4 flex items-start gap-3 border-t border-border/70 pt-4 text-sm"
                    >
                        <MessageCircle class="mt-0.5 size-4 text-primary" />
                        <span>
                            <span class="block font-medium">
                                {{
                                    alumniDashboard.mentorship.latest.title ||
                                    'Mentorship request'
                                }}
                            </span>
                            <span class="text-muted-foreground">
                                {{
                                    alumniDashboard.mentorship.latest
                                        .student_name || 'Student'
                                }}
                                ·
                                {{ alumniDashboard.mentorship.latest.status }}
                            </span>
                        </span>
                    </Link>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">
                            Jobs & internships
                        </h2>
                        <Link
                            :href="alumniDashboard.postings.href"
                            class="text-sm font-medium text-primary"
                        >
                            Manage
                        </Link>
                    </div>
                    <div class="mt-4 grid grid-cols-4 gap-2 text-center">
                        <div>
                            <p class="text-lg font-semibold">
                                {{ alumniDashboard.postings.approved }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Approved
                            </p>
                        </div>
                        <div>
                            <p class="text-lg font-semibold">
                                {{ alumniDashboard.postings.pending }}
                            </p>
                            <p class="text-xs text-muted-foreground">Pending</p>
                        </div>
                        <div>
                            <p class="text-lg font-semibold">
                                {{ alumniDashboard.postings.expired }}
                            </p>
                            <p class="text-xs text-muted-foreground">Expired</p>
                        </div>
                        <div>
                            <p class="text-lg font-semibold">
                                {{ alumniDashboard.postings.expiring_soon }}
                            </p>
                            <p class="text-xs text-muted-foreground">Soon</p>
                        </div>
                    </div>
                    <div class="mt-5 space-y-3">
                        <Link
                            v-for="posting in alumniDashboard.postings.latest"
                            :key="posting.id"
                            :href="posting.href"
                            class="block border-t border-border/70 pt-3"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="line-clamp-1 text-sm font-medium">
                                        {{ posting.title }}
                                    </p>
                                    <p
                                        class="mt-1 text-xs text-muted-foreground"
                                    >
                                        {{ formatPostingType(posting.type) }}
                                        <span v-if="posting.expires_at">
                                            · expires {{ posting.expires_at }}
                                        </span>
                                    </p>
                                </div>
                                <span
                                    class="rounded-full border px-2 py-0.5 text-xs capitalize"
                                    :class="statusClass(posting.status)"
                                >
                                    {{ posting.status }}
                                </span>
                            </div>
                        </Link>
                        <p
                            v-if="alumniDashboard.postings.latest.length === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No alumni postings yet.
                        </p>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Events</h2>
                        <Link
                            :href="alumniDashboard.events.href"
                            class="text-sm font-medium text-primary"
                        >
                            Browse
                        </Link>
                    </div>
                    <div class="mt-4 space-y-3">
                        <Link
                            v-for="event in alumniDashboard.events.next"
                            :key="event.id ?? event.href"
                            :href="event.href"
                            class="flex items-start gap-3 border-t border-border/70 pt-3"
                        >
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            <span class="min-w-0 text-sm">
                                <span class="line-clamp-1 font-medium">
                                    {{ event.title || 'Event' }}
                                </span>
                                <span class="mt-1 block text-muted-foreground">
                                    {{ formatDate(event.starts_at) }}
                                </span>
                                <span class="mt-1 block text-xs capitalize">
                                    {{
                                        event.mode === 'offline'
                                            ? event.location ||
                                              'Location pending'
                                            : 'Online'
                                    }}
                                </span>
                            </span>
                        </Link>
                        <p
                            v-if="alumniDashboard.events.next.length === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No joined upcoming events.
                        </p>
                    </div>
                </article>
            </section>

            <section class="grid gap-4 lg:grid-cols-[0.8fr_1.2fr]">
                <article class="surface-card p-5">
                    <h2 class="text-base font-semibold">Profile health</h2>
                    <div class="mt-4">
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${completion}%` }"
                            ></div>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            {{ alumniDashboard.profile.completion.filled }} of
                            {{ alumniDashboard.profile.completion.required }}
                            required fields completed.
                        </p>
                    </div>
                    <div class="mt-5 grid gap-2 text-sm">
                        <div class="flex items-center gap-2">
                            <UserRoundCheck class="size-4 text-primary" />
                            <span>
                                {{
                                    alumniDashboard.profile.industry ||
                                    'Industry not set'
                                }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <GraduationCap class="size-4 text-primary" />
                            <span>{{ roleLabel }}</span>
                        </div>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <h2 class="text-base font-semibold">Point earning rules</h2>
                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <div
                            v-for="rule in engagement?.rules ?? []"
                            :key="rule.label"
                            class="flex items-start gap-3 border-t border-border/70 pt-3"
                        >
                            <CheckCircle2
                                class="mt-0.5 size-4 shrink-0 text-primary"
                            />
                            <div class="min-w-0">
                                <div
                                    class="flex items-start justify-between gap-3"
                                >
                                    <p class="text-sm font-medium">
                                        {{ rule.label }}
                                    </p>
                                    <span
                                        class="shrink-0 rounded-full border px-2 py-0.5 text-xs font-medium"
                                    >
                                        +{{ rule.points }}
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ rule.description }}
                                </p>
                            </div>
                        </div>
                    </div>
                </article>
            </section>
        </template>

        <template v-else>
            <section class="surface-card p-6">
                <p class="text-sm font-medium text-muted-foreground">
                    Dashboard
                </p>
                <h1 class="mt-1 text-2xl font-semibold tracking-tight">
                    Welcome back, {{ user.name }}
                </h1>
                <p class="mt-2 text-sm text-muted-foreground">
                    {{ roleLabel }} account · {{ user.status }}
                </p>
            </section>

            <section class="grid gap-4 md:grid-cols-3">
                <Link
                    v-if="user.role === 'student' || user.role === 'alumni'"
                    href="/postings"
                    class="surface-card p-5"
                >
                    <BriefcaseBusiness class="size-5 text-primary" />
                    <p class="mt-3 font-medium">Jobs & internships</p>
                </Link>
                <Link href="/events" class="surface-card p-5">
                    <CalendarDays class="size-5 text-primary" />
                    <p class="mt-3 font-medium">Events</p>
                </Link>
                <Link href="/mentorship" class="surface-card p-5">
                    <MessageCircle class="size-5 text-primary" />
                    <p class="mt-3 font-medium">Mentorship</p>
                </Link>
                <Link
                    v-if="user.role === 'admin'"
                    href="/admin/dashboard"
                    class="surface-card p-5"
                >
                    <Award class="size-5 text-primary" />
                    <p class="mt-3 font-medium">Admin analytics</p>
                </Link>
                <Link
                    v-if="user.role === 'employer'"
                    href="/employer/postings"
                    class="surface-card p-5"
                >
                    <Clock3 class="size-5 text-primary" />
                    <p class="mt-3 font-medium">Employer postings</p>
                </Link>
            </section>
        </template>
    </div>
</template>
