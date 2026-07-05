<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    BadgeCheck,
    BarChart3,
    BriefcaseBusiness,
    CalendarDays,
    Clock3,
    MessageCircle,
    ShieldCheck,
    Sparkles,
    TrendingUp,
    Users,
} from 'lucide-vue-next';
import { computed } from 'vue';
import ApexChart from '@/components/ApexChart.vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';

type CountMap = Record<string, number>;

type GrowthMetric = { value: number; change_pct: number | null };

type Summary = {
    pending_users: number;
    pending_postings: number;
    upcoming_events: number;
    open_mentorship_requests: number;
};

type RecentUser = {
    id: number;
    name: string;
    email: string;
    role: string;
    status: string;
    created_at: string | null;
};

type RecentPosting = {
    id: number;
    title: string;
    type: string;
    status: string;
    owner: string | null;
    created_at: string | null;
};

type RecentMentorshipRequest = {
    id: number;
    title: string;
    status: string;
    student: string | null;
    alumni: string | null;
    created_at: string | null;
};

type TopContributor = {
    id: number | null;
    name: string;
    email: string | null;
    role: string | null;
    total_points: number;
};

type UserRegistrationPoint = {
    label: string;
    total: number;
    student: number;
    alumni: number;
    employer: number;
    admin: number;
};

type MonthlyActivityPoint = {
    label: string;
    postings: number;
    events: number;
    mentorship_requests: number;
};

type EngagementDailyPoint = { label: string; points: number };

const props = defineProps<{
    summary: Summary;
    growth: {
        new_users: GrowthMetric;
        new_postings: GrowthMetric;
        new_events: GrowthMetric;
        new_mentorship_requests: GrowthMetric;
    };
    rates: {
        mentorship_acceptance: number | null;
        posting_approval: number | null;
        event_fill: number | null;
        email_verification: number | null;
    };
    users: {
        total: number;
        by_status: CountMap;
        by_role: CountMap;
    };
    postings: {
        total: number;
        by_status: CountMap;
        renewed_recently: number;
    };
    events: {
        total: number;
        by_status: CountMap;
        upcoming: number;
        registrations: number;
        full_events: number;
        average_registrations: number;
    };
    mentorship: {
        total: number;
        by_status: CountMap;
        messages: number;
    };
    engagement: {
        total_points: number;
        points_today: number;
        points_this_week: number;
        top_contributors: TopContributor[];
        points_by_action: { action: string; points: number }[];
        active_alumni_30d: number;
    };
    charts: {
        user_registrations: UserRegistrationPoint[];
        monthly_activity: MonthlyActivityPoint[];
        engagement_daily: EngagementDailyPoint[];
    };
    recent: {
        users: RecentUser[];
        postings: RecentPosting[];
        mentorship_requests: RecentMentorshipRequest[];
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin dashboard',
                href: '/admin/dashboard',
            },
        ],
    },
});

const actionCards = [
    {
        label: 'Pending users',
        value: props.summary.pending_users,
        href: '/admin/user-approvals',
        icon: Users,
    },
    {
        label: 'Pending postings',
        value: props.summary.pending_postings,
        href: '/admin/posting-approvals',
        icon: BriefcaseBusiness,
    },
    {
        label: 'Upcoming events',
        value: props.summary.upcoming_events,
        href: '/admin/events',
        icon: CalendarDays,
    },
    {
        label: 'Open mentorship',
        value: props.summary.open_mentorship_requests,
        href: '/admin/mentorship',
        icon: MessageCircle,
    },
];

const statusVariant = (status: string) => {
    if (['active', 'approved', 'published', 'accepted'].includes(status)) {
        return 'default';
    }

    if (['suspended', 'rejected', 'cancelled', 'expired'].includes(status)) {
        return 'destructive';
    }

    return 'secondary';
};

const formatLabel = (value: string) =>
    value
        .replaceAll('_', ' ')
        .split(' ')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');

const formatDate = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString();
};

const countEntries = (counts: CountMap) => Object.entries(counts);

const postingStatusTotal = computed(() =>
    Math.max(
        Object.values(props.postings.by_status).reduce(
            (sum, value) => sum + value,
            0,
        ),
        1,
    ),
);

const postingStatusRows = computed(() =>
    countEntries(props.postings.by_status).map(([status, count]) => ({
        status,
        count,
        percentage: Math.round((count / postingStatusTotal.value) * 100),
    })),
);

const topContributorMax = computed(() =>
    Math.max(
        ...props.engagement.top_contributors.map(
            (contributor) => contributor.total_points,
        ),
        1,
    ),
);

const percentageWidth = (value: number, max: number) =>
    `${Math.max(Math.round((value / max) * 100), value > 0 ? 3 : 0)}%`;

// Chart series computeds
const registrationSeries = computed(() => [
    {
        name: 'Registrations',
        data: props.charts.user_registrations.map((point) => point.total),
    },
]);

const registrationCategories = computed(() =>
    props.charts.user_registrations.map((point) => point.label),
);

const engagementSeries = computed(() => [
    {
        name: 'Points awarded',
        data: props.charts.engagement_daily.map((point) => point.points),
    },
]);

const engagementCategories = computed(() =>
    props.charts.engagement_daily.map((point) => point.label),
);

const activitySeries = computed(() => [
    {
        name: 'Postings',
        data: props.charts.monthly_activity.map((p) => p.postings),
    },
    {
        name: 'Events',
        data: props.charts.monthly_activity.map((p) => p.events),
    },
    {
        name: 'Mentorship',
        data: props.charts.monthly_activity.map((p) => p.mentorship_requests),
    },
]);

const activityCategories = computed(() =>
    props.charts.monthly_activity.map((point) => point.label),
);

const rateCards = computed(() => [
    {
        label: 'Mentorship acceptance',
        value: props.rates.mentorship_acceptance,
    },
    { label: 'Posting approval', value: props.rates.posting_approval },
    { label: 'Event fill', value: props.rates.event_fill },
    { label: 'Email verification', value: props.rates.email_verification },
]);

const growthCards = computed(() => [
    {
        label: 'New users this month',
        metric: props.growth.new_users,
        icon: Users,
    },
    {
        label: 'New postings',
        metric: props.growth.new_postings,
        icon: BriefcaseBusiness,
    },
    {
        label: 'New events',
        metric: props.growth.new_events,
        icon: CalendarDays,
    },
    {
        label: 'New mentorship requests',
        metric: props.growth.new_mentorship_requests,
        icon: MessageCircle,
    },
]);

const formatAction = (action: string) =>
    action.replaceAll('_', ' ').replace(/^\w/, (c) => c.toUpperCase());

const maxActionPoints = computed(() =>
    Math.max(...props.engagement.points_by_action.map((e) => e.points), 1),
);
</script>

<template>
    <Head title="Admin dashboard" />

    <div class="space-y-6 p-4 md:p-6">
        <Heading
            title="Admin analytics dashboard"
            description="Monitor approvals, platform activity, and engagement from one operating view."
        />

        <!-- 1. Growth cards -->
        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div
                v-for="card in growthCards"
                :key="card.label"
                class="rounded-lg border border-border bg-card p-5"
            >
                <div class="flex items-center justify-between">
                    <span class="rounded-md bg-primary/10 p-2">
                        <component
                            :is="card.icon"
                            class="size-5 text-primary"
                        />
                    </span>
                    <Badge
                        v-if="card.metric.change_pct !== null"
                        :class="
                            card.metric.change_pct >= 0
                                ? 'bg-success/10 text-success'
                                : 'bg-destructive/10 text-destructive'
                        "
                        variant="secondary"
                    >
                        {{ card.metric.change_pct >= 0 ? '↑' : '↓' }}
                        {{ Math.abs(card.metric.change_pct) }}%
                    </Badge>
                    <Badge v-else-if="card.metric.value > 0" variant="secondary"
                        >New</Badge
                    >
                </div>
                <p class="mt-4 text-3xl font-semibold text-foreground">
                    {{ card.metric.value }}
                </p>
                <p class="mt-1 text-sm font-medium text-muted-foreground">
                    {{ card.label }}
                </p>
            </div>
        </section>

        <!-- 2. Needs-attention cards -->
        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <Link
                v-for="item in actionCards"
                :key="item.label"
                :href="item.href"
                class="surface-card flex items-center justify-between p-5"
            >
                <div>
                    <p class="text-sm text-muted-foreground">
                        {{ item.label }}
                    </p>
                    <p class="mt-2 text-3xl font-semibold">
                        {{ item.value }}
                    </p>
                </div>
                <span
                    class="inline-flex rounded-lg bg-primary/10 p-3 text-primary"
                >
                    <component :is="item.icon" class="size-5" />
                </span>
            </Link>
        </section>

        <!-- 3. Chart row 1: registrations area + engagement line -->
        <section class="grid gap-4 xl:grid-cols-2">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <TrendingUp class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">
                        User registrations (6 months)
                    </h2>
                </div>
                <div class="mt-4">
                    <ApexChart
                        type="area"
                        :series="registrationSeries"
                        :options="{
                            xaxis: { categories: registrationCategories },
                        }"
                    />
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Sparkles class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">
                        Engagement points (30 days)
                    </h2>
                </div>
                <div class="mt-4">
                    <ApexChart
                        type="line"
                        :series="engagementSeries"
                        :options="{
                            xaxis: {
                                categories: engagementCategories,
                                tickAmount: 6,
                            },
                        }"
                    />
                </div>
            </article>
        </section>

        <!-- 4. Chart row 2: activity bar + rates radial -->
        <section class="grid gap-4 xl:grid-cols-2">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BarChart3 class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">
                        Platform activity (6 months)
                    </h2>
                </div>
                <div class="mt-4">
                    <ApexChart
                        type="bar"
                        :series="activitySeries"
                        :options="{
                            xaxis: { categories: activityCategories },
                            plotOptions: {
                                bar: { columnWidth: '60%', borderRadius: 3 },
                            },
                        }"
                    />
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <ShieldCheck class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Health rates</h2>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-2">
                    <div
                        v-for="rate in rateCards"
                        :key="rate.label"
                        class="flex flex-col items-center"
                    >
                        <ApexChart
                            type="radialBar"
                            :height="140"
                            :series="[rate.value ?? 0]"
                            :options="{
                                plotOptions: {
                                    radialBar: {
                                        hollow: { size: '55%' },
                                        dataLabels: {
                                            name: { show: false },
                                            value: {
                                                fontSize: '14px',
                                                offsetY: 5,
                                            },
                                        },
                                    },
                                },
                                labels: [rate.label],
                            }"
                        />
                        <p
                            class="text-center text-xs font-medium text-muted-foreground"
                        >
                            {{ rate.label }}
                            <span v-if="rate.value === null" class="block"
                                >No data yet</span
                            >
                        </p>
                    </div>
                </div>
            </article>
        </section>

        <!-- 5. Engagement breakdown -->
        <section class="grid gap-4 xl:grid-cols-2">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Sparkles class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Points by activity</h2>
                </div>
                <div class="mt-5 space-y-4">
                    <div
                        v-for="entry in engagement.points_by_action"
                        :key="entry.action"
                        class="space-y-1"
                    >
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-muted-foreground">{{
                                formatAction(entry.action)
                            }}</span>
                            <span class="font-medium"
                                >{{ entry.points }} pts</span
                            >
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width:
                                        (entry.points / maxActionPoints) * 100 +
                                        '%',
                                }"
                            ></div>
                        </div>
                    </div>
                    <p
                        v-if="engagement.points_by_action.length === 0"
                        class="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground"
                    >
                        No engagement recorded yet.
                    </p>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <TrendingUp class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Engagement stats</h2>
                </div>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-md border px-4 py-3">
                        <p class="text-sm text-muted-foreground">
                            Active alumni (30d)
                        </p>
                        <p class="mt-1 text-2xl font-semibold">
                            {{ engagement.active_alumni_30d }}
                        </p>
                    </div>
                    <div class="rounded-md border px-4 py-3">
                        <p class="text-sm text-muted-foreground">
                            Total points
                        </p>
                        <p class="mt-1 text-2xl font-semibold">
                            {{ engagement.total_points }}
                        </p>
                    </div>
                    <div class="rounded-md border px-4 py-3">
                        <p class="text-sm text-muted-foreground">Today</p>
                        <p class="mt-1 text-2xl font-semibold">
                            {{ engagement.points_today }}
                        </p>
                    </div>
                    <div class="rounded-md border px-4 py-3">
                        <p class="text-sm text-muted-foreground">This week</p>
                        <p class="mt-1 text-2xl font-semibold">
                            {{ engagement.points_this_week }}
                        </p>
                    </div>
                </div>
            </article>
        </section>

        <!-- 6. Top contributors + supporting stats -->
        <section class="grid gap-4 xl:grid-cols-3">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Sparkles class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Top engaged alumni</h2>
                </div>
                <div class="mt-5 space-y-4">
                    <div
                        v-for="contributor in engagement.top_contributors"
                        :key="contributor.id ?? contributor.name"
                        class="space-y-2"
                    >
                        <div
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="truncate font-medium">
                                {{ contributor.name }}
                            </span>
                            <span class="shrink-0 text-primary">
                                {{ contributor.total_points }} pts
                            </span>
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: percentageWidth(
                                        contributor.total_points,
                                        topContributorMax,
                                    ),
                                }"
                            ></div>
                        </div>
                    </div>
                    <p
                        v-if="engagement.top_contributors.length === 0"
                        class="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground"
                    >
                        No alumni engagement points recorded yet.
                    </p>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BarChart3 class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Posting status</h2>
                </div>
                <div class="mt-5 space-y-4">
                    <div
                        v-for="row in postingStatusRows"
                        :key="row.status"
                        class="space-y-2"
                    >
                        <div
                            class="flex items-center justify-between gap-3 text-sm"
                        >
                            <span class="text-muted-foreground">
                                {{ formatLabel(row.status) }}
                            </span>
                            <span class="font-medium">
                                {{ row.count }}
                                {{ row.count === 1 ? 'posting' : 'postings' }}
                                · {{ row.percentage }}%
                            </span>
                        </div>
                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{ width: `${row.percentage}%` }"
                            ></div>
                        </div>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <ShieldCheck class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Users</h2>
                </div>
                <p class="mt-3 text-3xl font-semibold">{{ users.total }}</p>
                <p class="text-sm text-muted-foreground">Total accounts</p>

                <div class="mt-5 space-y-3">
                    <div
                        v-for="[status, count] in countEntries(users.by_status)"
                        :key="status"
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-muted-foreground capitalize">
                            {{ status }}
                        </span>
                        <Badge :variant="statusVariant(status)">
                            {{ count }}
                        </Badge>
                    </div>
                </div>

                <div class="mt-5 border-t pt-4">
                    <p class="mb-3 text-sm font-medium">Role breakdown</p>
                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <div
                            v-for="[role, count] in countEntries(users.by_role)"
                            :key="role"
                            class="rounded-md border px-3 py-2"
                        >
                            <p class="text-muted-foreground capitalize">
                                {{ role }}
                            </p>
                            <p class="text-lg font-semibold">{{ count }}</p>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <!-- Additional stats: jobs, events, mentorship -->
        <section class="grid gap-4 xl:grid-cols-3">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BriefcaseBusiness class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Jobs & internships</h2>
                </div>
                <p class="mt-3 text-3xl font-semibold">
                    {{ postings.total }}
                </p>
                <p class="text-sm text-muted-foreground">Total postings</p>

                <div class="mt-5 space-y-3">
                    <div
                        v-for="[status, count] in countEntries(
                            postings.by_status,
                        )"
                        :key="status"
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-muted-foreground capitalize">
                            {{ status }}
                        </span>
                        <Badge :variant="statusVariant(status)">
                            {{ count }}
                        </Badge>
                    </div>
                </div>

                <div
                    class="mt-5 flex items-center justify-between rounded-md border px-3 py-2 text-sm"
                >
                    <span class="text-muted-foreground"
                        >Renewed in 30 days</span
                    >
                    <span class="font-semibold">{{
                        postings.renewed_recently
                    }}</span>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <CalendarDays class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Events</h2>
                </div>
                <p class="mt-3 text-3xl font-semibold">{{ events.total }}</p>
                <p class="text-sm text-muted-foreground">Total events</p>

                <div class="mt-5 space-y-3">
                    <div
                        v-for="[status, count] in countEntries(
                            events.by_status,
                        )"
                        :key="status"
                        class="flex items-center justify-between text-sm"
                    >
                        <span class="text-muted-foreground capitalize">
                            {{ status }}
                        </span>
                        <Badge :variant="statusVariant(status)">
                            {{ count }}
                        </Badge>
                    </div>
                </div>

                <div class="mt-5 grid grid-cols-3 gap-2 text-sm">
                    <div class="rounded-md border px-3 py-2">
                        <p class="text-muted-foreground">Joined</p>
                        <p class="text-lg font-semibold">
                            {{ events.registrations }}
                        </p>
                    </div>
                    <div class="rounded-md border px-3 py-2">
                        <p class="text-muted-foreground">Full</p>
                        <p class="text-lg font-semibold">
                            {{ events.full_events }}
                        </p>
                    </div>
                    <div class="rounded-md border px-3 py-2">
                        <p class="text-muted-foreground">Avg</p>
                        <p class="text-lg font-semibold">
                            {{ events.average_registrations }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <MessageCircle class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Mentorship</h2>
                </div>
                <div class="mt-5 grid gap-3 md:grid-cols-2">
                    <div
                        v-for="[status, count] in countEntries(
                            mentorship.by_status,
                        )"
                        :key="status"
                        class="rounded-md border px-4 py-3"
                    >
                        <p class="text-muted-foreground capitalize">
                            {{ status }}
                        </p>
                        <p class="mt-1 text-2xl font-semibold">
                            {{ count }}
                        </p>
                    </div>
                </div>
                <p class="mt-4 text-sm text-muted-foreground">
                    {{ mentorship.messages }} mentorship messages sent.
                </p>
            </article>
        </section>

        <!-- Recent tables -->
        <section class="grid gap-4 xl:grid-cols-3">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Clock3 class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Latest users</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="user in recent.users"
                        :key="user.id"
                        class="rounded-md border px-3 py-2 text-sm"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-medium">{{ user.name }}</p>
                            <Badge :variant="statusVariant(user.status)">
                                {{ user.status }}
                            </Badge>
                        </div>
                        <p class="text-muted-foreground">{{ user.email }}</p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatLabel(user.role) }} ·
                            {{ formatDate(user.created_at) }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BriefcaseBusiness class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Latest postings</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="posting in recent.postings"
                        :key="posting.id"
                        class="rounded-md border px-3 py-2 text-sm"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-medium">{{ posting.title }}</p>
                            <Badge :variant="statusVariant(posting.status)">
                                {{ posting.status }}
                            </Badge>
                        </div>
                        <p class="text-muted-foreground">
                            {{ posting.owner ?? '-' }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatLabel(posting.type) }} ·
                            {{ formatDate(posting.created_at) }}
                        </p>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BadgeCheck class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Latest mentorship</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="request in recent.mentorship_requests"
                        :key="request.id"
                        class="rounded-md border px-3 py-2 text-sm"
                    >
                        <div class="flex items-center justify-between gap-3">
                            <p class="font-medium">{{ request.title }}</p>
                            <Badge :variant="statusVariant(request.status)">
                                {{ request.status }}
                            </Badge>
                        </div>
                        <p class="text-muted-foreground">
                            {{ request.student ?? '-' }} to
                            {{ request.alumni ?? '-' }}
                        </p>
                        <p class="text-xs text-muted-foreground">
                            {{ formatDate(request.created_at) }}
                        </p>
                    </div>
                </div>
            </article>
        </section>
    </div>
</template>
