<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import {
    CheckCircle2,
    Clock3,
    MessageCircle,
    UserRound,
    UsersRound,
    XCircle,
} from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';

type CountMap = Record<string, number>;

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

defineProps<{
    summary: {
        total: number;
        messages: number;
        by_status: CountMap;
    };
    requests: MentorshipRequest[];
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

        <section class="surface-card p-5">
            <div
                class="grid gap-3 md:grid-cols-3 xl:grid-cols-5"
                aria-label="Mentorship status counts"
            >
                <div
                    v-for="item in statusCards"
                    :key="item.status"
                    class="rounded-md border border-border bg-muted/20 p-3"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-sm text-muted-foreground">
                            {{ item.label }}
                        </p>
                        <component
                            :is="item.icon"
                            class="size-4 text-primary"
                        />
                    </div>
                    <p class="mt-3 text-xl font-semibold">
                        {{ summary.by_status[item.status] ?? 0 }}
                    </p>
                </div>
            </div>
        </section>

        <section class="space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-lg font-semibold">
                    Recent mentorship requests
                </h2>
                <p class="text-sm text-muted-foreground">
                    Showing latest {{ requests.length }} requests
                </p>
            </div>

            <div v-if="requests.length > 0" class="space-y-4">
                <article
                    v-for="request in requests"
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
        </section>
    </div>
</template>
