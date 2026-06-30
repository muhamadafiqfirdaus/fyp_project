<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    Award,
    CheckCircle2,
    Clock3,
    Medal,
    Sparkles,
    Trophy,
} from 'lucide-vue-next';

type Level = {
    name: string;
    min_points: number;
};

type Rule = {
    label: string;
    points: number;
    description: string;
};

type RecentLog = {
    points: number;
    action: string;
    description: string | null;
    awarded_on: string | null;
};

type LeaderboardEntry = {
    id: number | null;
    name: string;
    company: string | null;
    profile_photo_url: string;
    total_points: number;
    rank: number;
};

type EngagementPayload = {
    summary: {
        total_points: number;
        points_today: number;
        points_this_month: number;
    };
    level: {
        current: Level;
        next: Level | null;
        progress: {
            percentage: number;
            points_to_next: number;
            current_points: number;
            next_points: number;
        };
    };
    recent: RecentLog[];
    rules: Rule[];
    leaderboard: LeaderboardEntry[];
    current_user_rank: number | null;
};

defineProps<{
    engagement: EngagementPayload;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Engagement',
                href: '/alumni/engagement',
            },
        ],
    },
});

const formatDate = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
    }).format(new Date(value));
};

const formatAction = (value: string) =>
    value
        .replaceAll('_', ' ')
        .split(' ')
        .map((word) => word.charAt(0).toUpperCase() + word.slice(1))
        .join(' ');
</script>

<template>
    <Head title="Engagement" />

    <div class="space-y-5 p-5 md:p-6">
        <section
            class="flex flex-col gap-4 border-b border-border/70 pb-5 lg:flex-row lg:items-end lg:justify-between"
        >
            <div class="min-w-0">
                <p class="text-sm font-medium text-muted-foreground">
                    Alumni gamification
                </p>
                <h1
                    class="mt-1 text-2xl font-semibold tracking-tight md:text-3xl"
                >
                    Engagement
                </h1>
            </div>
            <Link
                href="/dashboard"
                class="inline-flex h-9 items-center justify-center rounded-md border border-border px-3 text-sm font-medium"
            >
                Back to dashboard
            </Link>
        </section>

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
            <article class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Total points</p>
                    <Sparkles class="size-5 text-primary" />
                </div>
                <p class="mt-3 text-3xl font-semibold">
                    {{ engagement.summary.total_points }}
                </p>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">This month</p>
                    <Clock3 class="size-5 text-primary" />
                </div>
                <p class="mt-3 text-3xl font-semibold">
                    {{ engagement.summary.points_this_month }}
                </p>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">Today</p>
                    <CheckCircle2 class="size-5 text-primary" />
                </div>
                <p class="mt-3 text-3xl font-semibold">
                    {{ engagement.summary.points_today }}
                </p>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm text-muted-foreground">
                        Leaderboard rank
                    </p>
                    <Trophy class="size-5 text-primary" />
                </div>
                <p class="mt-3 text-3xl font-semibold">
                    {{
                        engagement.current_user_rank === null
                            ? '-'
                            : `#${engagement.current_user_rank}`
                    }}
                </p>
            </article>
        </section>

        <section class="surface-card p-5">
            <div
                class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="min-w-0">
                    <div class="flex items-center gap-3">
                        <Medal class="size-5 text-primary" />
                        <h2 class="text-base font-semibold">
                            {{ engagement.level.current.name }}
                        </h2>
                    </div>
                    <p class="mt-2 text-sm text-muted-foreground">
                        <span v-if="engagement.level.next">
                            {{ engagement.level.progress.points_to_next }}
                            points to
                            {{ engagement.level.next.name }}.
                        </span>
                        <span v-else> Highest engagement level reached. </span>
                    </p>
                </div>
                <div class="w-full lg:max-w-md">
                    <div class="h-2 overflow-hidden rounded-full bg-secondary">
                        <div
                            class="h-full rounded-full bg-primary"
                            :style="{
                                width: `${engagement.level.progress.percentage}%`,
                            }"
                        ></div>
                    </div>
                    <div
                        class="mt-2 flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span>
                            {{ engagement.level.progress.current_points }} pts
                        </span>
                        <span>
                            {{ engagement.level.progress.next_points }} pts
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <section class="grid gap-4 xl:grid-cols-[0.9fr_1.1fr]">
            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Award class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Earning rules</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="rule in engagement.rules"
                        :key="rule.label"
                        class="border-t border-border/70 pt-3"
                    >
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium">
                                    {{ rule.label }}
                                </p>
                                <p class="mt-1 text-xs text-muted-foreground">
                                    {{ rule.description }}
                                </p>
                            </div>
                            <span
                                class="shrink-0 rounded-full border px-2 py-0.5 text-xs font-medium"
                            >
                                +{{ rule.points }}
                            </span>
                        </div>
                    </div>
                </div>
            </article>

            <article class="surface-card p-5">
                <div class="flex items-center gap-3">
                    <Clock3 class="size-5 text-primary" />
                    <h2 class="text-base font-semibold">Recent points</h2>
                </div>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="log in engagement.recent"
                        :key="`${log.action}-${log.awarded_on}-${log.points}`"
                        class="flex items-start justify-between gap-4 border-t border-border/70 pt-3 text-sm"
                    >
                        <div class="min-w-0">
                            <p class="font-medium">
                                {{
                                    log.description || formatAction(log.action)
                                }}
                            </p>
                            <p class="mt-1 text-xs text-muted-foreground">
                                {{ formatDate(log.awarded_on) }}
                            </p>
                        </div>
                        <span class="font-semibold text-primary">
                            +{{ log.points }}
                        </span>
                    </div>
                    <p
                        v-if="engagement.recent.length === 0"
                        class="border-t border-border/70 pt-4 text-sm text-muted-foreground"
                    >
                        No points earned yet.
                    </p>
                </div>
            </article>
        </section>

        <section class="surface-card p-5">
            <div class="flex items-center gap-3">
                <Trophy class="size-5 text-primary" />
                <h2 class="text-base font-semibold">Leaderboard</h2>
            </div>
            <div class="mt-4 divide-y divide-border/70">
                <div
                    v-for="entry in engagement.leaderboard"
                    :key="entry.id ?? entry.name"
                    class="grid gap-3 py-3 text-sm md:grid-cols-[minmax(0,1fr)_140px] md:items-center"
                >
                    <div class="flex min-w-0 items-center gap-3">
                        <p class="w-9 shrink-0 font-semibold">
                            #{{ entry.rank }}
                        </p>
                        <img
                            :src="entry.profile_photo_url"
                            :alt="`${entry.name} profile photo`"
                            class="size-10 shrink-0 rounded-full border object-cover"
                        />
                        <div class="min-w-0">
                            <p class="truncate font-medium">
                                {{ entry.name }}
                            </p>
                            <p
                                class="mt-1 truncate text-xs text-muted-foreground"
                            >
                                {{ entry.company || 'Alumni contributor' }}
                            </p>
                        </div>
                    </div>
                    <p class="font-semibold text-primary md:text-right">
                        {{ entry.total_points }} pts
                    </p>
                </div>
                <p
                    v-if="engagement.leaderboard.length === 0"
                    class="py-4 text-sm text-muted-foreground"
                >
                    No alumni engagement points recorded yet.
                </p>
            </div>
        </section>
    </div>
</template>
