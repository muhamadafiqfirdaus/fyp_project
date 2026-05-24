<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    AlertTriangle,
    BarChart3,
    CheckCircle2,
    Clock3,
    MessageCircle,
    Timer,
    TrendingUp,
    UserRound,
    UsersRound,
    XCircle,
} from 'lucide-vue-next';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';

type CountMap = Record<string, number>;

type MonthlyRequestPoint = {
    label: string;
    total: number;
    completed: number;
    pending: number;
};

type TopMentor = {
    id: number | null;
    name: string;
    email: string | null;
    active_requests: number;
    total_requests: number;
    completed_requests: number;
    messages_count: number;
};

type MentorshipRequest = {
    id: number;
    title: string | null;
    message: string | null;
    status: string;
    student: {
        name: string | null;
        email: string | null;
        avatar: string | null;
    };
    alumni: {
        name: string | null;
        email: string | null;
        avatar: string | null;
    };
    created_at: string | null;
    responded_at: string | null;
    messages_count: number;
};

const props = defineProps<{
    summary: {
        total: number;
        messages: number;
        by_status: CountMap;
    };
    analytics: {
        active_mentorships: number;
        completion_rate: number;
        average_response_hours: number | null;
        stale_pending: number;
        monthly_requests: MonthlyRequestPoint[];
        top_mentors: TopMentor[];
    };
    requests: {
        data: MentorshipRequest[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Admin dashboard',
                href: '/admin/dashboard',
            },
            {
                title: 'Mentorship',
                href: '/admin/mentorship',
            },
        ],
    },
});

const statusCards = [
    {
        label: 'Pending',
        status: 'pending',
        icon: Clock3,
    },
    {
        label: 'Accepted',
        status: 'accepted',
        icon: CheckCircle2,
    },
    {
        label: 'Completion pending',
        status: 'completion_pending',
        icon: Clock3,
    },
    {
        label: 'Completed',
        status: 'completed',
        icon: CheckCircle2,
    },
    {
        label: 'Rejected',
        status: 'rejected',
        icon: XCircle,
    },
];

const statusVariant = (status: string) => {
    if (['accepted', 'completed'].includes(status)) {
        return 'default';
    }

    if (status === 'rejected') {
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

const maxMonthlyRequests = computed(() =>
    Math.max(...props.analytics.monthly_requests.map((item) => item.total), 1),
);

const topMentorMax = computed(() =>
    Math.max(
        ...props.analytics.top_mentors.map((mentor) => mentor.total_requests),
        1,
    ),
);

const percentageWidth = (value: number, max: number) =>
    `${Math.max(Math.round((value / max) * 100), value > 0 ? 3 : 0)}%`;

const formatResponseTime = (hours: number | null) => {
    if (hours === null) {
        return 'No responses';
    }

    if (hours < 24) {
        return `${hours}h`;
    }

    return `${Math.round((hours / 24) * 10) / 10}d`;
};

const changePage = (url: string | null) => {
    if (!url) {
        return;
    }

    router.get(
        url,
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
};
</script>

<template>
    <Head title="Admin mentorship" />

    <div class="space-y-6 p-4">
        <Heading
            title="Mentorship"
            description="Read-only overview of student and alumni mentorship activity."
        />

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Total requests</p>
                    <UsersRound class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ summary.total }}
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Messages sent</p>
                    <MessageCircle class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ summary.messages }}
                </p>
            </div>

            <div
                v-for="item in statusCards.slice(0, 2)"
                :key="item.status"
                class="surface-card p-5"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">
                        {{ item.label }}
                    </p>
                    <component :is="item.icon" class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ summary.by_status[item.status] ?? 0 }}
                </p>
            </div>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">
                        Active mentorships
                    </p>
                    <TrendingUp class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ analytics.active_mentorships }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Accepted or waiting for completion
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Completion rate</p>
                    <CheckCircle2 class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ analytics.completion_rate }}%
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Completed from all requests
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Avg response</p>
                    <Timer class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ formatResponseTime(analytics.average_response_hours) }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    From request to alumni response
                </p>
            </div>

            <div class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">
                        Pending over 7 days
                    </p>
                    <AlertTriangle class="size-5 text-primary" />
                </div>
                <p class="mt-4 text-3xl font-semibold">
                    {{ analytics.stale_pending }}
                </p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Requests that may need follow-up
                </p>
            </div>
        </section>

        <section class="grid gap-4 xl:grid-cols-2">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <BarChart3 class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">
                        Monthly request trend
                    </h2>
                </div>

                <div
                    class="mt-5 flex h-48 items-end gap-3 border-b border-l border-border/80 px-2 pt-4"
                >
                    <div
                        v-for="month in analytics.monthly_requests"
                        :key="month.label"
                        class="flex min-w-0 flex-1 flex-col items-center gap-2"
                    >
                        <div class="flex h-36 w-full items-end justify-center">
                            <div
                                class="w-full max-w-10 rounded-t-md bg-primary"
                                :style="{
                                    height: percentageWidth(
                                        month.total,
                                        maxMonthlyRequests,
                                    ),
                                }"
                                :title="`${month.total} requests`"
                            ></div>
                        </div>
                        <p
                            class="w-full truncate text-center text-xs text-muted-foreground"
                        >
                            {{ month.label }}
                        </p>
                    </div>
                </div>

                <div class="mt-4 grid gap-2 text-sm md:grid-cols-2">
                    <div
                        v-for="month in analytics.monthly_requests"
                        :key="`${month.label}-detail`"
                        class="rounded-md border px-3 py-2"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-medium">{{ month.label }}</p>
                            <p class="text-primary">{{ month.total }}</p>
                        </div>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ month.completed }} completed ·
                            {{ month.pending }} pending
                        </p>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <UsersRound class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Top active mentors</h2>
                </div>

                <div class="mt-5 space-y-4">
                    <div
                        v-for="mentor in analytics.top_mentors"
                        :key="mentor.id ?? mentor.name"
                        class="space-y-2 rounded-md border px-3 py-3"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate font-medium">
                                    {{ mentor.name }}
                                </p>
                                <p
                                    class="truncate text-sm text-muted-foreground"
                                >
                                    {{ mentor.email ?? '-' }}
                                </p>
                            </div>
                            <Badge variant="secondary">
                                {{ mentor.active_requests }} active
                            </Badge>
                        </div>

                        <div
                            class="h-2 overflow-hidden rounded-full bg-secondary"
                        >
                            <div
                                class="h-full rounded-full bg-primary"
                                :style="{
                                    width: percentageWidth(
                                        mentor.total_requests,
                                        topMentorMax,
                                    ),
                                }"
                            ></div>
                        </div>

                        <p class="text-xs text-muted-foreground">
                            {{ mentor.total_requests }} total ·
                            {{ mentor.completed_requests }} completed ·
                            {{ mentor.messages_count }} messages
                        </p>
                    </div>

                    <p
                        v-if="analytics.top_mentors.length === 0"
                        class="rounded-md border px-3 py-4 text-center text-sm text-muted-foreground"
                    >
                        No mentor activity recorded yet.
                    </p>
                </div>
            </article>
        </section>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">
                    Recent mentorship requests
                </h2>
                <p class="text-sm text-muted-foreground">
                    Showing {{ requests.from ?? 0 }}-{{ requests.to ?? 0 }} of
                    {{ requests.total }} requests
                </p>
            </div>

            <div v-if="requests.data.length > 0" class="space-y-4">
                <article
                    v-for="request in requests.data"
                    :key="request.id"
                    class="surface-card overflow-hidden"
                >
                    <div
                        class="grid divide-y divide-border lg:grid-cols-[minmax(0,1fr)_300px] lg:divide-x lg:divide-y-0"
                    >
                        <div class="space-y-4 p-5">
                            <div
                                class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between"
                            >
                                <div class="min-w-0">
                                    <p
                                        class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                                    >
                                        Request #{{ request.id }}
                                    </p>
                                    <h3 class="mt-2 text-lg font-semibold">
                                        {{
                                            request.title ||
                                            'Mentorship request'
                                        }}
                                    </h3>
                                </div>

                                <Badge
                                    class="w-fit shrink-0"
                                    :variant="statusVariant(request.status)"
                                >
                                    {{ formatLabel(request.status) }}
                                </Badge>
                            </div>

                            <p
                                v-if="request.message"
                                class="line-clamp-3 text-sm text-muted-foreground"
                            >
                                {{ request.message }}
                            </p>

                            <div class="grid gap-3 text-sm md:grid-cols-3">
                                <div
                                    class="rounded-md border border-border bg-muted/20 p-3"
                                >
                                    <p
                                        class="text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Created
                                    </p>
                                    <p class="mt-2">
                                        {{ formatDate(request.created_at) }}
                                    </p>
                                </div>
                                <div
                                    class="rounded-md border border-border bg-muted/20 p-3"
                                >
                                    <p
                                        class="text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Responded
                                    </p>
                                    <p class="mt-2">
                                        {{ formatDate(request.responded_at) }}
                                    </p>
                                </div>
                                <div
                                    class="rounded-md border border-border bg-muted/20 p-3"
                                >
                                    <p
                                        class="text-xs font-medium text-muted-foreground uppercase"
                                    >
                                        Messages
                                    </p>
                                    <p class="mt-2">
                                        {{ request.messages_count }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <aside class="space-y-4 bg-muted/20 p-5">
                            <section>
                                <p
                                    class="text-xs font-medium text-muted-foreground uppercase"
                                >
                                    Student
                                </p>
                                <div class="mt-3 flex items-start gap-3">
                                    <img
                                        v-if="request.student.avatar"
                                        :src="request.student.avatar"
                                        :alt="request.student.name || 'Student'"
                                        class="size-10 shrink-0 rounded-full object-cover"
                                    />
                                    <span
                                        v-else
                                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
                                    >
                                        <UserRound class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium">
                                            {{ request.student.name || '-' }}
                                        </p>
                                        <p
                                            class="mt-1 truncate text-sm text-muted-foreground"
                                        >
                                            {{ request.student.email || '-' }}
                                        </p>
                                    </div>
                                </div>
                            </section>

                            <section>
                                <p
                                    class="text-xs font-medium text-muted-foreground uppercase"
                                >
                                    Alumni mentor
                                </p>
                                <div class="mt-3 flex items-start gap-3">
                                    <img
                                        v-if="request.alumni.avatar"
                                        :src="request.alumni.avatar"
                                        :alt="
                                            request.alumni.name ||
                                            'Alumni mentor'
                                        "
                                        class="size-10 shrink-0 rounded-full object-cover"
                                    />
                                    <span
                                        v-else
                                        class="inline-flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary"
                                    >
                                        <UserRound class="size-4" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="font-medium">
                                            {{ request.alumni.name || '-' }}
                                        </p>
                                        <p
                                            class="mt-1 truncate text-sm text-muted-foreground"
                                        >
                                            {{ request.alumni.email || '-' }}
                                        </p>
                                    </div>
                                </div>
                            </section>
                        </aside>
                    </div>
                </article>
            </div>

            <div
                v-else
                class="surface-card p-8 text-center text-muted-foreground"
            >
                No mentorship requests found.
            </div>

            <section
                class="flex flex-col gap-3 rounded-lg border border-border/80 bg-card p-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <p class="text-sm text-muted-foreground">
                    Page {{ requests.current_page }} of
                    {{ requests.last_page }} ({{ requests.total }} records)
                </p>

                <div v-if="requests.last_page > 1" class="flex gap-2">
                    <button
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-md border border-border bg-background px-3 text-sm font-medium transition-colors hover:bg-muted disabled:pointer-events-none disabled:opacity-50"
                        :disabled="!requests.prev_page_url"
                        @click="changePage(requests.prev_page_url)"
                    >
                        Previous
                    </button>
                    <button
                        type="button"
                        class="inline-flex h-9 items-center justify-center rounded-md border border-border bg-background px-3 text-sm font-medium transition-colors hover:bg-muted disabled:pointer-events-none disabled:opacity-50"
                        :disabled="!requests.next_page_url"
                        @click="changePage(requests.next_page_url)"
                    >
                        Next
                    </button>
                </div>
            </section>
        </section>
    </div>
</template>
