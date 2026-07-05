<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import {
    Award,
    BriefcaseBusiness,
    CalendarDays,
    CheckCircle2,
    Clock3,
    MapPin,
    MessageCircle,
    Plus,
    Search,
} from 'lucide-vue-next';
import { computed } from 'vue';
import {
    EmptyState,
    PageHeader,
    SectionCard,
    StatCard,
    StatusBadge,
    statusTone,
} from '@/components/patterns';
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

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-6">
        <template v-if="isAlumniDashboard && alumniDashboard">
            <PageHeader
                eyebrow="Alumni dashboard"
                :title="`Welcome back, ${user.name}`"
                :subtitle="alumniHeadline || 'Alumni profile'"
            >
                <template #actions>
                    <Link
                        :href="alumniDashboard.postings.create_href"
                        class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <Plus class="size-4" />
                        Post
                    </Link>
                </template>
            </PageHeader>

            <section class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                <SectionCard
                    title="Next actions"
                    description="Items that need alumni attention."
                >
                    <div class="grid gap-3 md:grid-cols-2">
                        <Link
                            v-for="item in alumniDashboard.action_items"
                            :key="item.label"
                            :href="item.href"
                            class="rounded-lg border border-border p-4 transition-colors hover:border-primary/50 hover:bg-secondary/40"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-foreground">
                                        {{ item.label }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>
                                <StatusBadge :tone="statusTone(item.priority)">
                                    {{ item.priority }}
                                </StatusBadge>
                            </div>
                        </Link>

                        <EmptyState
                            v-if="alumniDashboard.action_items.length === 0"
                            message="No urgent alumni actions."
                            class="md:col-span-2"
                        />
                    </div>
                </SectionCard>

                <SectionCard
                    title="Engagement points"
                    :link-href="
                        engagement?.engagement_href ?? '/alumni/engagement'
                    "
                >
                    <div class="grid grid-cols-3 gap-3">
                        <StatCard
                            label="Total"
                            :value="engagement?.total_points ?? 0"
                        />
                        <StatCard
                            label="Month"
                            :value="engagement?.points_this_month ?? 0"
                        />
                        <StatCard
                            label="Today"
                            :value="engagement?.points_today ?? 0"
                        />
                    </div>
                    <div
                        v-if="engagement?.level"
                        class="mt-5 border-t border-border pt-4"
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
                            class="flex items-center justify-between gap-3 border-t border-border pt-2 text-sm"
                        >
                            <span class="text-muted-foreground">
                                {{ item.description || 'Engagement points' }}
                            </span>
                            <span class="font-medium">+{{ item.points }}</span>
                        </div>
                        <p
                            v-if="(engagement?.recent.length ?? 0) === 0"
                            class="border-t border-border pt-3 text-sm text-muted-foreground"
                        >
                            No points earned yet.
                        </p>
                    </div>
                </SectionCard>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <SectionCard title="Mentorship" link-href="/mentorship">
                    <div class="grid grid-cols-2 gap-3">
                        <StatCard
                            label="Pending"
                            :value="alumniDashboard.mentorship.pending_requests"
                        />
                        <StatCard
                            label="Active"
                            :value="alumniDashboard.mentorship.active"
                        />
                        <StatCard
                            label="Pending completion"
                            :value="
                                alumniDashboard.mentorship.completion_pending
                            "
                        />
                        <StatCard
                            label="Completed"
                            :value="alumniDashboard.mentorship.completed"
                        />
                    </div>
                    <Link
                        v-if="alumniDashboard.mentorship.latest"
                        :href="alumniDashboard.mentorship.latest.href"
                        class="mt-4 flex items-start gap-3 border-t border-border pt-4 text-sm"
                    >
                        <MessageCircle
                            class="mt-0.5 size-4 text-muted-foreground"
                        />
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
                </SectionCard>

                <SectionCard
                    title="Available jobs"
                    :description="`${alumniDashboard.postings.approved} approved opportunities.`"
                    :link-href="alumniDashboard.postings.href"
                    link-label="Manage"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="posting in alumniDashboard.postings.latest"
                            :key="posting.id"
                            :href="posting.href"
                            class="block border-t border-border pt-3 first:border-t-0 first:pt-0"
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
                                <StatusBadge :tone="statusTone(posting.status)">
                                    {{ posting.status }}
                                </StatusBadge>
                            </div>
                        </Link>
                        <EmptyState
                            v-if="alumniDashboard.postings.latest.length === 0"
                            message="No available approved jobs right now."
                        />
                    </div>
                </SectionCard>

                <SectionCard
                    title="Events"
                    :link-href="alumniDashboard.events.href"
                    link-label="Browse"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="event in alumniDashboard.events.next"
                            :key="event.id ?? event.href"
                            :href="event.href"
                            class="flex items-start gap-3 border-t border-border pt-3 first:border-t-0 first:pt-0"
                        >
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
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
                        <EmptyState
                            v-if="alumniDashboard.events.next.length === 0"
                            message="No upcoming published events."
                        />
                    </div>
                </SectionCard>
            </section>

            <section class="grid gap-6 lg:grid-cols-[0.85fr_1.15fr]">
                <SectionCard title="Profile completeness">
                    <div class="flex items-start justify-between gap-4">
                        <p class="text-sm text-muted-foreground">
                            {{ profileCompletionMessage }}
                        </p>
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
                                class="size-4 shrink-0 text-success"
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
                </SectionCard>

                <SectionCard
                    title="Alumni engagement ranking"
                    :link-href="
                        engagement?.engagement_href ?? '/alumni/engagement'
                    "
                >
                    <p class="-mt-2 mb-3 text-sm text-muted-foreground">
                        Your current rank:
                        <span class="font-medium text-foreground">
                            {{
                                engagement?.current_user_rank
                                    ? `#${engagement.current_user_rank}`
                                    : 'Not ranked yet'
                            }}
                        </span>
                    </p>
                    <div class="space-y-3">
                        <div
                            v-for="alumni in engagement?.leaderboard ?? []"
                            :key="`${alumni.rank}-${alumni.id ?? alumni.name}`"
                            class="flex items-center justify-between gap-4 border-t border-border pt-3 first:border-t-0 first:pt-0"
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
                            <StatusBadge tone="info">
                                {{ alumni.total_points }} pts
                            </StatusBadge>
                        </div>
                        <EmptyState
                            v-if="(engagement?.leaderboard.length ?? 0) === 0"
                            message="No alumni ranking data yet."
                        />
                    </div>
                </SectionCard>
            </section>
        </template>

        <template v-else-if="isStudentDashboard && studentDashboard">
            <PageHeader
                eyebrow="Student dashboard"
                :title="`Welcome back, ${user.name}`"
            >
                <template #actions>
                    <Link
                        :href="studentDashboard.mentors.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <Search class="size-4" />
                        Find mentor
                    </Link>
                    <Link
                        :href="studentDashboard.postings.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md border border-border px-3 text-sm font-medium transition-colors hover:bg-secondary"
                    >
                        <BriefcaseBusiness class="size-4" />
                        Browse jobs
                    </Link>
                </template>
            </PageHeader>

            <section class="grid gap-6 xl:grid-cols-3">
                <SectionCard
                    title="Mentorship"
                    :link-href="studentDashboard.mentorship.href"
                >
                    <div class="grid grid-cols-2 gap-3">
                        <StatCard
                            label="Pending"
                            :value="studentDashboard.mentorship.pending"
                        />
                        <StatCard
                            label="Active"
                            :value="studentDashboard.mentorship.active"
                        />
                        <StatCard
                            label="Pending completion"
                            :value="
                                studentDashboard.mentorship.completion_pending
                            "
                        />
                        <StatCard
                            label="Completed"
                            :value="studentDashboard.mentorship.completed"
                        />
                    </div>
                    <Link
                        v-if="studentDashboard.mentorship.latest"
                        :href="studentDashboard.mentorship.latest.href"
                        class="mt-4 flex items-start gap-3 border-t border-border pt-4 text-sm"
                    >
                        <MessageCircle
                            class="mt-0.5 size-4 text-muted-foreground"
                        />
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
                </SectionCard>

                <SectionCard
                    title="Available mentors"
                    :description="`${studentDashboard.mentors.available} alumni open to mentorship.`"
                    :link-href="studentDashboard.mentors.href"
                    link-label="Browse"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="mentor in studentDashboard.mentors.featured"
                            :key="mentor.id"
                            :href="mentor.href"
                            class="block border-t border-border pt-3 first:border-t-0 first:pt-0"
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
                        <EmptyState
                            v-if="
                                studentDashboard.mentors.featured.length === 0
                            "
                            message="No mentors available right now."
                        />
                    </div>
                </SectionCard>

                <SectionCard
                    title="Jobs & internships"
                    :description="`${studentDashboard.postings.available} approved opportunities.`"
                    :link-href="studentDashboard.postings.href"
                    link-label="Browse"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="posting in studentDashboard.postings.latest"
                            :key="posting.id"
                            :href="posting.href"
                            class="block border-t border-border pt-3 first:border-t-0 first:pt-0"
                        >
                            <div class="min-w-0">
                                <p class="line-clamp-1 text-sm font-medium">
                                    {{ posting.title }}
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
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
                        </Link>
                        <EmptyState
                            v-if="studentDashboard.postings.latest.length === 0"
                            message="No approved opportunities right now."
                        />
                    </div>
                </SectionCard>
            </section>

            <section class="grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
                <SectionCard
                    title="Upcoming events"
                    :description="`${studentDashboard.events.available_upcoming} published events to view.`"
                    :link-href="studentDashboard.events.href"
                    link-label="Browse"
                >
                    <div class="space-y-3">
                        <Link
                            v-for="event in studentDashboard.events.next"
                            :key="event.id ?? event.href"
                            :href="event.href"
                            class="flex items-start gap-3 border-t border-border pt-3 first:border-t-0 first:pt-0"
                        >
                            <CalendarDays
                                class="mt-0.5 size-4 shrink-0 text-muted-foreground"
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
                        <EmptyState
                            v-if="studentDashboard.events.next.length === 0"
                            message="No upcoming published events."
                        />
                    </div>
                </SectionCard>

                <SectionCard title="Student snapshot">
                    <div class="grid gap-3 md:grid-cols-3">
                        <StatCard
                            label="Mentors"
                            :value="studentDashboard.mentors.available"
                        />
                        <StatCard
                            label="Opportunities"
                            :value="studentDashboard.postings.available"
                        />
                        <StatCard
                            label="Events"
                            :value="studentDashboard.events.available_upcoming"
                        />
                    </div>
                </SectionCard>
            </section>
        </template>

        <template v-else-if="isEmployerDashboard && employerDashboard">
            <PageHeader
                eyebrow="Employer dashboard"
                :title="`Welcome back, ${user.name}`"
                :subtitle="
                    employerDashboard.profile.company_name || 'Company profile'
                "
            >
                <template #actions>
                    <Link
                        :href="employerDashboard.postings.create_href"
                        class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        <Plus class="size-4" />
                        Post opportunity
                    </Link>
                    <Link
                        :href="employerDashboard.messages.href"
                        class="inline-flex h-9 items-center gap-2 rounded-md border border-border px-3 text-sm font-medium transition-colors hover:bg-secondary"
                    >
                        <MessageCircle class="size-4" />
                        Messages
                    </Link>
                </template>
            </PageHeader>

            <section class="grid gap-6 lg:grid-cols-[1.2fr_0.8fr]">
                <SectionCard
                    title="Next actions"
                    description="Items that need employer attention."
                >
                    <div class="grid gap-3 md:grid-cols-2">
                        <Link
                            v-for="item in employerDashboard.action_items"
                            :key="item.label"
                            :href="item.href"
                            class="rounded-lg border border-border p-4 transition-colors hover:border-primary/50 hover:bg-secondary/40"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <p class="font-medium text-foreground">
                                        {{ item.label }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ item.description }}
                                    </p>
                                </div>
                                <StatusBadge :tone="statusTone(item.priority)">
                                    {{ item.priority }}
                                </StatusBadge>
                            </div>
                        </Link>

                        <EmptyState
                            v-if="employerDashboard.action_items.length === 0"
                            message="No urgent employer actions."
                            class="md:col-span-2"
                        />
                    </div>
                </SectionCard>

                <SectionCard title="Company profile">
                    <div class="flex items-start justify-between gap-4">
                        <p class="text-sm text-muted-foreground">
                            {{ profileCompletionMessage }}
                        </p>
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
                                class="size-4 shrink-0 text-success"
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
                    <div class="mt-5 border-t border-border pt-4">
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
                </SectionCard>
            </section>

            <section class="grid gap-6 xl:grid-cols-3">
                <SectionCard
                    title="Posting overview"
                    description="Track approval, expiry, and renewal status."
                    :link-href="employerDashboard.postings.href"
                    link-label="Manage"
                    class="xl:col-span-2"
                >
                    <div class="grid gap-3 md:grid-cols-4">
                        <StatCard
                            label="Active"
                            :value="employerDashboard.postings.active"
                        />
                        <StatCard
                            label="Pending"
                            :value="employerDashboard.postings.pending"
                        />
                        <StatCard
                            label="Expiring soon"
                            :value="employerDashboard.postings.expiring_soon"
                        />
                        <StatCard
                            label="Expired"
                            :value="employerDashboard.postings.expired"
                        />
                    </div>

                    <div class="mt-5 space-y-3">
                        <Link
                            v-for="posting in employerDashboard.postings.latest"
                            :key="posting.id"
                            :href="posting.href"
                            class="block border-t border-border pt-3 first:border-t-0 first:pt-0"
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
                                <StatusBadge :tone="statusTone(posting.status)">
                                    {{ posting.status }}
                                </StatusBadge>
                            </div>
                        </Link>
                        <EmptyState
                            v-if="
                                employerDashboard.postings.latest.length === 0
                            "
                            message="No postings yet."
                        />
                    </div>
                </SectionCard>

                <SectionCard
                    title="Messages"
                    :link-href="employerDashboard.messages.href"
                >
                    <div class="grid grid-cols-2 gap-3">
                        <StatCard
                            label="Conversations"
                            :value="employerDashboard.messages.conversations"
                        />
                        <StatCard
                            label="From postings"
                            :value="
                                employerDashboard.messages.posting_conversations
                            "
                        />
                    </div>
                    <p
                        class="mt-4 border-t border-border pt-3 text-sm text-muted-foreground"
                    >
                        {{
                            employerDashboard.messages.latest_count > 0
                                ? `${employerDashboard.messages.latest_count} candidate messages received.`
                                : 'No candidate messages yet.'
                        }}
                    </p>
                </SectionCard>
            </section>
        </template>

        <template v-else>
            <PageHeader
                eyebrow="Dashboard"
                :title="`Welcome back, ${user.name}`"
                :subtitle="`${roleLabel} account · ${user.status}`"
            />

            <section class="grid gap-4 md:grid-cols-3">
                <Link
                    v-if="user.role === 'student' || user.role === 'alumni'"
                    href="/postings"
                    class="rounded-xl border border-border bg-card p-6 shadow-sm transition-colors hover:border-primary/50 hover:bg-secondary/40"
                >
                    <div
                        class="mb-3 inline-flex rounded-lg bg-primary/10 p-2 text-primary"
                    >
                        <BriefcaseBusiness class="size-5" />
                    </div>
                    <p class="font-medium">Jobs & internships</p>
                </Link>
                <Link
                    href="/events"
                    class="rounded-xl border border-border bg-card p-6 shadow-sm transition-colors hover:border-primary/50 hover:bg-secondary/40"
                >
                    <div
                        class="mb-3 inline-flex rounded-lg bg-primary/10 p-2 text-primary"
                    >
                        <CalendarDays class="size-5" />
                    </div>
                    <p class="font-medium">Events</p>
                </Link>
                <Link
                    href="/mentorship"
                    class="rounded-xl border border-border bg-card p-6 shadow-sm transition-colors hover:border-primary/50 hover:bg-secondary/40"
                >
                    <div
                        class="mb-3 inline-flex rounded-lg bg-primary/10 p-2 text-primary"
                    >
                        <MessageCircle class="size-5" />
                    </div>
                    <p class="font-medium">Mentorship</p>
                </Link>
                <Link
                    v-if="user.role === 'admin'"
                    href="/admin/dashboard"
                    class="rounded-xl border border-border bg-card p-6 shadow-sm transition-colors hover:border-primary/50 hover:bg-secondary/40"
                >
                    <div
                        class="mb-3 inline-flex rounded-lg bg-primary/10 p-2 text-primary"
                    >
                        <Award class="size-5" />
                    </div>
                    <p class="font-medium">Admin analytics</p>
                </Link>
                <Link
                    v-if="user.role === 'employer'"
                    href="/employer/postings"
                    class="rounded-xl border border-border bg-card p-6 shadow-sm transition-colors hover:border-primary/50 hover:bg-secondary/40"
                >
                    <div
                        class="mb-3 inline-flex rounded-lg bg-primary/10 p-2 text-primary"
                    >
                        <Clock3 class="size-5" />
                    </div>
                    <p class="font-medium">Employer postings</p>
                </Link>
            </section>
        </template>
    </div>
</template>
