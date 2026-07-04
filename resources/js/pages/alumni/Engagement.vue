<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    EmptyState,
    PageHeader,
    SectionCard,
    StatCard,
} from '@/components/patterns';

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

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <PageHeader eyebrow="Alumni gamification" title="Engagement">
            <template #actions>
                <Link
                    href="/dashboard"
                    class="inline-flex h-9 items-center justify-center rounded-md border border-border px-3 text-sm font-medium transition-colors hover:bg-secondary"
                >
                    Back to dashboard
                </Link>
            </template>
        </PageHeader>

        <section class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Total points"
                :value="engagement.summary.total_points"
            />
            <StatCard
                label="This month"
                :value="engagement.summary.points_this_month"
            />
            <StatCard
                label="Today"
                :value="engagement.summary.points_today"
            />
            <StatCard
                label="Leaderboard rank"
                :value="
                    engagement.current_user_rank === null
                        ? '-'
                        : `#${engagement.current_user_rank}`
                "
            />
        </section>

        <SectionCard
            :title="engagement.level.current.name"
            :description="
                engagement.level.next
                    ? `${engagement.level.progress.points_to_next} points to ${engagement.level.next.name}.`
                    : 'Highest engagement level reached.'
            "
        >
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
        </SectionCard>

        <section class="grid gap-6 xl:grid-cols-[0.9fr_1.1fr]">
            <SectionCard title="Earning rules">
                <div class="space-y-3">
                    <div
                        v-for="rule in engagement.rules"
                        :key="rule.label"
                        class="border-t border-border pt-3 first:border-t-0 first:pt-0"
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
            </SectionCard>

            <SectionCard title="Recent points">
                <div class="space-y-3">
                    <div
                        v-for="log in engagement.recent"
                        :key="`${log.action}-${log.awarded_on}-${log.points}`"
                        class="flex items-start justify-between gap-4 border-t border-border pt-3 text-sm first:border-t-0 first:pt-0"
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
                    <EmptyState
                        v-if="engagement.recent.length === 0"
                        message="No points earned yet."
                    />
                </div>
            </SectionCard>
        </section>

        <SectionCard title="Leaderboard">
            <div class="space-y-3">
                <div
                    v-for="entry in engagement.leaderboard"
                    :key="entry.id ?? entry.name"
                    class="grid gap-3 border-t border-border pt-3 text-sm first:border-t-0 first:pt-0 md:grid-cols-[minmax(0,1fr)_140px] md:items-center"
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
                <EmptyState
                    v-if="engagement.leaderboard.length === 0"
                    message="No alumni engagement points recorded yet."
                />
            </div>
        </SectionCard>
    </div>
</template>
