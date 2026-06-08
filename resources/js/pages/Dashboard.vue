<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    BriefcaseBusiness,
    Building2,
    CalendarDays,
    CheckCircle2,
    Clock3,
    ExternalLink,
    MapPin,
    MessageCircle,
    Plus,
    Search,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { dashboard } from '@/routes';
import { edit as editProfile } from '@/routes/profile';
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
    leaderboard: {
        id: number | null;
        name: string;
        company: string | null;
        total_points: number;
        rank: number;
    }[];
    current_user_rank: number | null;
    level: {
        current: {
            name: string;
            min_points: number;
        };
        next: {
            name: string;
            min_points: number;
        } | null;
        progress: {
            percentage: number;
            points_to_next: number;
            current_points: number;
            next_points: number;
        };
    };
    engagement_href: string;
};

type ActionItem = {
    label: string;
    description: string;
    href: string;
    priority: 'high' | 'medium' | 'low';
};

type ProfileCompletionItem = {
    key: string;
    label: string;
    complete: boolean;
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

type StudentMentor = {
    id: number;
    name: string;
    job_title: string | null;
    company: string | null;
    industry: string | null;
    href: string;
};

type StudentPosting = {
    id: number;
    title: string;
    type: 'job' | 'internship';
    company_name: string | null;
    location: string | null;
    expires_at: string | null;
    href: string;
};

type AlumniDashboard = {
    profile: {
        completion: {
            required: number;
            filled: number;
            percentage: number;
            complete: boolean;
            items: ProfileCompletionItem[];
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
        available_upcoming: number;
        next: DashboardEvent[];
        href: string;
    };
};

type StudentDashboard = {
    profile: {
        completion: {
            required: number;
            filled: number;
            percentage: number;
            complete: boolean;
            items: ProfileCompletionItem[];
        };
        student_id: string | null;
        faculty: string | null;
        program: string | null;
    };
    action_items: ActionItem[];
    mentorship: {
        pending: number;
        active: number;
        completion_pending: number;
        completed: number;
        latest: {
            id: number;
            title: string | null;
            status: string;
            alumni_name: string | null;
            href: string;
        } | null;
        href: string;
    };
    mentors: {
        available: number;
        featured: StudentMentor[];
        href: string;
    };
    postings: {
        available: number;
        latest: StudentPosting[];
        href: string;
    };
    events: {
        available_upcoming: number;
        next: DashboardEvent[];
        href: string;
    };
};

type EmployerDashboard = {
    profile: {
        completion: {
            required: number;
            filled: number;
            percentage: number;
            complete: boolean;
            items: ProfileCompletionItem[];
        };
        company_name: string | null;
        industry: string | null;
        company_website: string | null;
        company_description: string | null;
        company_logo_path: string | null;
    };
    action_items: ActionItem[];
    postings: {
        active: number;
        pending: number;
        expired: number;
        rejected: number;
        expiring_soon: number;
        latest: DashboardPosting[];
        href: string;
        create_href: string;
    };
    messages: {
        conversations: number;
        posting_conversations: number;
        latest_count: number;
        href: string;
    };
};

const props = defineProps<{
    engagement?: AlumniEngagement | null;
    alumniDashboard?: AlumniDashboard | null;
    studentDashboard?: StudentDashboard | null;
    employerDashboard?: EmployerDashboard | null;
}>();

const page = usePage();
const user = computed(() => page.props.auth.user as User);
const roleLabel = computed(
    () => user.value.role.charAt(0).toUpperCase() + user.value.role.slice(1),
);
const completion = computed(
    () =>
        props.alumniDashboard?.profile.completion.percentage ??
        props.studentDashboard?.profile.completion.percentage ??
        props.employerDashboard?.profile.completion.percentage ??
        user.value.profile_completion?.percentage ??
        0,
);
const isAlumniDashboard = computed(
    () => user.value.role === 'alumni' && props.alumniDashboard !== null,
);
const isStudentDashboard = computed(
    () => user.value.role === 'student' && props.studentDashboard !== null,
);
const isEmployerDashboard = computed(
    () => user.value.role === 'employer' && props.employerDashboard !== null,
);

const alumniHeadline = computed(() => {
    const profile = props.alumniDashboard?.profile;

    if (!profile) {
        return 'Alumni workspace';
    }

    return [profile.job_title, profile.company].filter(Boolean).join(' at ');
});

const profileCompletionMessage = computed(() => {
    const profile =
        props.alumniDashboard?.profile.completion ??
        props.studentDashboard?.profile.completion ??
        props.employerDashboard?.profile.completion;

    if (!profile) {
        return 'Complete your profile to improve visibility.';
    }

    return profile.complete
        ? 'All required profile fields are completed.'
        : `${profile.required - profile.filled} required field still needs attention.`;
});

const priorityClass = (priority: ActionItem['priority']) => {
    if (priority === 'high') {
        return 'border-red-200 bg-red-50 text-red-900';
    }

    if (priority === 'medium') {
        return 'border-amber-200 bg-amber-50 text-amber-900';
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
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">
                            Engagement points
                        </h2>
                        <Link
                            :href="
                                engagement?.engagement_href ??
                                '/alumni/engagement'
                            "
                            class="text-sm font-medium text-primary"
                        >
                            Open
                        </Link>
                    </div>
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
                    <div
                        v-if="engagement?.level"
                        class="mt-5 border-t border-border/70 pt-4"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="text-sm font-medium">
                                {{ engagement.level.current.name }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ engagement.level.progress.percentage }}%
                            </p>
                        </div>
                        <div
                            class="mt-3 h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: `${engagement.level.progress.percentage}%`,
                                }"
                            ></div>
                        </div>
                        <p class="mt-2 text-xs text-muted-foreground">
                            <span v-if="engagement.level.next">
                                {{ engagement.level.progress.points_to_next }}
                                points to {{ engagement.level.next.name }}.
                            </span>
                            <span v-else
                                >Highest engagement level reached.</span
                            >
                        </p>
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
                        <div class="min-w-0">
                            <span class="block font-medium">
                                {{
                                    alumniDashboard.mentorship.latest.title ||
                                    'Mentorship request'
                                }}
                            </span>
                            <span class="mt-1 block text-muted-foreground">
                                {{
                                    alumniDashboard.mentorship.latest
                                        .student_name || 'Student'
                                }}
                            </span>
                        </div>
                    </Link>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Available jobs
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ alumniDashboard.postings.approved }}
                                approved opportunities.
                            </p>
                        </div>
                        <Link
                            :href="alumniDashboard.postings.href"
                            class="text-sm font-medium text-primary"
                        >
                            Manage
                        </Link>
                    </div>
                    <div class="mt-4 space-y-3">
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
                                <BriefcaseBusiness
                                    class="mt-0.5 size-4 shrink-0 text-primary"
                                />
                            </div>
                        </Link>
                        <p
                            v-if="alumniDashboard.postings.latest.length === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No available approved jobs right now.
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
                            No upcoming published events.
                        </p>
                    </div>
                </article>
            </section>

            <section class="grid gap-4 lg:grid-cols-[0.85fr_1.15fr]">
                <article class="surface-card p-5">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p
                                class="text-xs font-medium tracking-[0.18em] text-muted-foreground uppercase"
                            >
                                Profile
                            </p>
                            <h2 class="mt-1 text-base font-semibold">
                                Profile completeness
                            </h2>
                        </div>
                        <span class="text-2xl font-semibold">
                            {{ completion }}%
                        </span>
                    </div>
                    <div class="mt-4">
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${completion}%` }"
                            ></div>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            {{ profileCompletionMessage }}
                        </p>
                    </div>
                    <div class="mt-5 grid gap-2 text-sm sm:grid-cols-2">
                        <div
                            v-for="item in alumniDashboard.profile.completion
                                .items"
                            :key="item.key"
                            class="flex items-center gap-2"
                        >
                            <CheckCircle2
                                v-if="item.complete"
                                class="size-4 shrink-0 text-primary"
                            />
                            <Clock3
                                v-else
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                            <span
                                :class="
                                    item.complete
                                        ? 'text-foreground'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ item.label }}
                            </span>
                        </div>
                    </div>
                    <Link
                        :href="editProfile()"
                        class="mt-5 inline-flex h-10 items-center justify-center rounded-md border border-border px-4 text-sm font-medium text-foreground transition-colors hover:bg-secondary"
                    >
                        Edit profile
                    </Link>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Alumni engagement ranking
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Your current rank:
                                <span class="font-medium text-foreground">
                                    {{
                                        engagement?.current_user_rank
                                            ? `#${engagement.current_user_rank}`
                                            : 'Not ranked yet'
                                    }}
                                </span>
                            </p>
                        </div>
                        <Link
                            :href="
                                engagement?.engagement_href ??
                                '/alumni/engagement'
                            "
                            class="text-sm font-medium text-primary"
                        >
                            Open
                        </Link>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div
                            v-for="alumni in engagement?.leaderboard ?? []"
                            :key="`${alumni.rank}-${alumni.id ?? alumni.name}`"
                            class="flex items-center justify-between gap-4 border-t border-border/70 pt-3"
                        >
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                                >
                                    #{{ alumni.rank }}
                                </span>
                                <div class="min-w-0">
                                    <p class="line-clamp-1 text-sm font-medium">
                                        {{ alumni.name }}
                                    </p>
                                    <p
                                        class="line-clamp-1 text-xs text-muted-foreground"
                                    >
                                        {{
                                            alumni.company ||
                                            'Company not added'
                                        }}
                                    </p>
                                </div>
                            </div>
                            <span
                                class="shrink-0 rounded-full border border-border px-2.5 py-1 text-xs font-medium"
                            >
                                {{ alumni.total_points }} pts
                            </span>
                        </div>
                        <p
                            v-if="(engagement?.leaderboard.length ?? 0) === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No alumni ranking data yet.
                        </p>
                    </div>
                </article>
            </section>
        </template>

        <template v-else-if="isStudentDashboard && studentDashboard">
            <section
                class="flex flex-col gap-4 border-b border-border/70 pb-5 lg:flex-row lg:items-end lg:justify-between"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium text-muted-foreground">
                        Student dashboard
                    </p>
                    <h1
                        class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Welcome back, {{ user.name }}
                    </h1>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="studentDashboard.mentors.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground"
                    >
                        <Search class="size-4" />
                        Find mentor
                    </Link>
                    <Link
                        :href="studentDashboard.postings.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md border border-border px-3 text-sm font-medium"
                    >
                        <BriefcaseBusiness class="size-4" />
                        Browse jobs
                    </Link>
                </div>
            </section>

            <section class="grid gap-4 xl:grid-cols-3">
                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Mentorship</h2>
                        <Link
                            :href="studentDashboard.mentorship.href"
                            class="text-sm font-medium text-primary"
                        >
                            Open
                        </Link>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Pending</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.mentorship.pending }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Active</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.mentorship.active }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Pending completion
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    studentDashboard.mentorship
                                        .completion_pending
                                }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Completed
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.mentorship.completed }}
                            </p>
                        </div>
                    </div>
                    <Link
                        v-if="studentDashboard.mentorship.latest"
                        :href="studentDashboard.mentorship.latest.href"
                        class="mt-4 flex items-start gap-3 border-t border-border/70 pt-4 text-sm"
                    >
                        <MessageCircle class="mt-0.5 size-4 text-primary" />
                        <div class="min-w-0">
                            <span class="block font-medium">
                                {{
                                    studentDashboard.mentorship.latest.title ||
                                    'Mentorship request'
                                }}
                            </span>
                            <span class="text-muted-foreground">
                                {{
                                    studentDashboard.mentorship.latest
                                        .alumni_name || 'Alumni mentor'
                                }}
                            </span>
                        </div>
                    </Link>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Available mentors
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ studentDashboard.mentors.available }} alumni
                                open to mentorship.
                            </p>
                        </div>
                        <Link
                            :href="studentDashboard.mentors.href"
                            class="text-sm font-medium text-primary"
                        >
                            Browse
                        </Link>
                    </div>
                    <div class="mt-4 space-y-3">
                        <Link
                            v-for="mentor in studentDashboard.mentors.featured"
                            :key="mentor.id"
                            :href="mentor.href"
                            class="block border-t border-border/70 pt-3"
                        >
                            <p class="line-clamp-1 text-sm font-medium">
                                {{ mentor.name }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{
                                    [mentor.job_title, mentor.company]
                                        .filter(Boolean)
                                        .join(' at ') || 'Alumni mentor'
                                }}
                            </p>
                            <p
                                v-if="mentor.industry"
                                class="mt-1 text-xs text-muted-foreground"
                            >
                                {{ mentor.industry }}
                            </p>
                        </Link>
                        <p
                            v-if="
                                studentDashboard.mentors.featured.length === 0
                            "
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No mentors available right now.
                        </p>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Jobs & internships
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ studentDashboard.postings.available }}
                                approved opportunities.
                            </p>
                        </div>
                        <Link
                            :href="studentDashboard.postings.href"
                            class="text-sm font-medium text-primary"
                        >
                            Browse
                        </Link>
                    </div>
                    <div class="mt-4 space-y-3">
                        <Link
                            v-for="posting in studentDashboard.postings.latest"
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
                                        <span v-if="posting.company_name">
                                            · {{ posting.company_name }}
                                        </span>
                                    </p>
                                    <p
                                        v-if="posting.location"
                                        class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <MapPin class="size-3" />
                                        {{ posting.location }}
                                    </p>
                                </div>
                                <Building2
                                    class="mt-0.5 size-4 shrink-0 text-primary"
                                />
                            </div>
                        </Link>
                        <p
                            v-if="studentDashboard.postings.latest.length === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No approved opportunities right now.
                        </p>
                    </div>
                </article>
            </section>

            <section class="grid gap-4 lg:grid-cols-[0.9fr_1.1fr]">
                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Upcoming events
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                {{ studentDashboard.events.available_upcoming }}
                                published events to view.
                            </p>
                        </div>
                        <Link
                            :href="studentDashboard.events.href"
                            class="text-sm font-medium text-primary"
                        >
                            Browse
                        </Link>
                    </div>
                    <div class="mt-4 space-y-3">
                        <Link
                            v-for="event in studentDashboard.events.next"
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
                            v-if="studentDashboard.events.next.length === 0"
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No upcoming published events.
                        </p>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <h2 class="text-base font-semibold">Student snapshot</h2>
                    <div class="mt-4 grid gap-3 md:grid-cols-3">
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Mentors</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.mentors.available }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Opportunities
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.postings.available }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Events</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ studentDashboard.events.available_upcoming }}
                            </p>
                        </div>
                    </div>
                </article>
            </section>
        </template>

        <template v-else-if="isEmployerDashboard && employerDashboard">
            <section
                class="flex flex-col gap-4 border-b border-border/70 pb-5 lg:flex-row lg:items-end lg:justify-between"
            >
                <div class="min-w-0">
                    <p class="text-sm font-medium text-muted-foreground">
                        Employer dashboard
                    </p>
                    <h1
                        class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl"
                    >
                        Welcome back, {{ user.name }}
                    </h1>
                    <p class="mt-2 text-sm text-muted-foreground">
                        {{
                            employerDashboard.profile.company_name ||
                            'Company profile'
                        }}
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <Link
                        :href="employerDashboard.postings.create_href"
                        class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground"
                    >
                        <Plus class="size-4" />
                        Post opportunity
                    </Link>
                    <Link
                        :href="employerDashboard.messages.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md border border-border px-3 text-sm font-medium"
                    >
                        <MessageCircle class="size-4" />
                        Messages
                    </Link>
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
                                Items that need employer attention.
                            </p>
                        </div>
                        <Link
                            :href="employerDashboard.postings.create_href"
                            class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground"
                        >
                            <Plus class="size-4" />
                            Post
                        </Link>
                    </div>

                    <div class="mt-4 grid gap-3 md:grid-cols-2">
                        <Link
                            v-for="item in employerDashboard.action_items"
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
                            v-if="employerDashboard.action_items.length === 0"
                            class="rounded-md border border-dashed p-4 text-sm text-muted-foreground md:col-span-2"
                        >
                            No urgent employer actions.
                        </div>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Company profile</h2>
                        <span class="text-2xl font-semibold">
                            {{ completion }}%
                        </span>
                    </div>
                    <div class="mt-4">
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${completion}%` }"
                            ></div>
                        </div>
                        <p class="mt-3 text-sm text-muted-foreground">
                            {{ profileCompletionMessage }}
                        </p>
                    </div>
                    <div class="mt-5 grid gap-2 text-sm sm:grid-cols-2">
                        <div
                            v-for="item in employerDashboard.profile.completion
                                .items"
                            :key="item.key"
                            class="flex items-center gap-2"
                        >
                            <CheckCircle2
                                v-if="item.complete"
                                class="size-4 shrink-0 text-primary"
                            />
                            <Clock3
                                v-else
                                class="size-4 shrink-0 text-muted-foreground"
                            />
                            <span
                                :class="
                                    item.complete
                                        ? 'text-foreground'
                                        : 'text-muted-foreground'
                                "
                            >
                                {{ item.label }}
                            </span>
                        </div>
                    </div>
                    <div class="mt-5 border-t border-border/70 pt-4">
                        <p class="text-sm font-medium">Company description</p>
                        <p
                            class="mt-2 line-clamp-3 text-sm leading-6 text-muted-foreground"
                        >
                            {{
                                employerDashboard.profile.company_description ||
                                'Add a company description so students understand your organization.'
                            }}
                        </p>
                    </div>
                    <Link
                        :href="editProfile()"
                        class="mt-5 inline-flex h-10 items-center justify-center rounded-md border border-border px-4 text-sm font-medium text-foreground transition-colors hover:bg-secondary"
                    >
                        Edit profile
                    </Link>
                </article>
            </section>

            <section class="grid gap-4 xl:grid-cols-3">
                <article class="surface-card p-5 xl:col-span-2">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-base font-semibold">
                                Posting overview
                            </h2>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Track approval, expiry, and renewal status.
                            </p>
                        </div>
                        <Link
                            :href="employerDashboard.postings.href"
                            class="text-sm font-medium text-primary"
                        >
                            Manage
                        </Link>
                    </div>

                    <div class="mt-4 grid gap-3 md:grid-cols-4">
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Active</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ employerDashboard.postings.active }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Pending</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ employerDashboard.postings.pending }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Expiring soon
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ employerDashboard.postings.expiring_soon }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">Expired</p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ employerDashboard.postings.expired }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-5 space-y-3">
                        <Link
                            v-for="posting in employerDashboard.postings.latest"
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
                                    class="shrink-0 rounded-full border px-2 py-0.5 text-xs font-medium capitalize"
                                >
                                    {{ posting.status }}
                                </span>
                            </div>
                        </Link>
                        <p
                            v-if="
                                employerDashboard.postings.latest.length === 0
                            "
                            class="border-t border-border/70 pt-3 text-sm text-muted-foreground"
                        >
                            No postings yet.
                        </p>
                    </div>
                </article>

                <article class="surface-card p-5">
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="text-base font-semibold">Messages</h2>
                        <Link
                            :href="employerDashboard.messages.href"
                            class="text-sm font-medium text-primary"
                        >
                            Open
                        </Link>
                    </div>
                    <div class="mt-4 grid grid-cols-2 gap-3">
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                Conversations
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{ employerDashboard.messages.conversations }}
                            </p>
                        </div>
                        <div class="rounded-md border border-border p-3">
                            <p class="text-xs text-muted-foreground">
                                From postings
                            </p>
                            <p class="mt-1 text-2xl font-semibold">
                                {{
                                    employerDashboard.messages
                                        .posting_conversations
                                }}
                            </p>
                        </div>
                    </div>
                    <p
                        class="mt-4 border-t border-border/70 pt-3 text-sm text-muted-foreground"
                    >
                        {{
                            employerDashboard.messages.latest_count > 0
                                ? `${employerDashboard.messages.latest_count} candidate messages received.`
                                : 'No candidate messages yet.'
                        }}
                    </p>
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
