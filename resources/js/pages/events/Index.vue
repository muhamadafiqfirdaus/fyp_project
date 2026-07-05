<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, MapPin, Monitor, Users } from 'lucide-vue-next';
import GeneratedEventCover from '@/components/GeneratedEventCover.vue';
import {
    EmptyState,
    PageHeader,
    StatusBadge,
    statusTone,
} from '@/components/patterns';

type EventItem = {
    id: number;
    title: string;
    description: string;
    mode: 'online' | 'offline';
    starts_at: string | null;
    ends_at: string | null;
    capacity: number | null;
    location: string | null;
    meeting_url: string | null;
    poster_url: string | null;
    attendees_count: number;
    slots_left: number | null;
    is_full: boolean;
    is_registered: boolean;
    show_url: string;
};

defineProps<{
    events: EventItem[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Events',
                href: '/events',
            },
        ],
    },
});

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
};

const eventVenue = (event: EventItem) =>
    event.mode === 'offline'
        ? event.location || 'Location to be announced'
        : 'Online session';

const seatsLabel = (event: EventItem) => {
    if (event.capacity === null) {
        return 'Open capacity';
    }

    return `${event.slots_left ?? 0} seats left`;
};
</script>

<template>
    <Head title="Events" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <PageHeader
            title="Events"
            subtitle="Browse and join published online and offline events."
        />

        <section class="grid gap-6 md:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="event in events"
                :key="event.id"
                class="interactive-card group flex flex-col overflow-hidden rounded-lg border"
            >
                <div class="h-36 bg-muted">
                    <img
                        v-if="event.poster_url"
                        :src="event.poster_url"
                        alt="Event poster"
                        class="h-full w-full object-cover"
                    />
                    <div v-else class="h-full w-full">
                        <GeneratedEventCover
                            :title="event.title"
                            :mode="event.mode"
                            compact
                        />
                    </div>
                </div>

                <div class="flex flex-1 flex-col space-y-4 p-4">
                    <div class="flex flex-wrap gap-2">
                        <StatusBadge :tone="statusTone(event.mode)">
                            {{ event.mode }}
                        </StatusBadge>
                        <StatusBadge v-if="event.is_registered" tone="success">
                            Joined
                        </StatusBadge>
                        <StatusBadge v-else-if="event.is_full" tone="danger">
                            Full
                        </StatusBadge>
                    </div>

                    <div class="space-y-2">
                        <h2 class="line-clamp-2 text-lg font-semibold">
                            {{ event.title }}
                        </h2>
                        <p class="line-clamp-3 text-sm text-muted-foreground">
                            {{ event.description }}
                        </p>
                    </div>

                    <div class="grid gap-2 text-sm">
                        <div class="flex items-start gap-2">
                            <CalendarDays
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <span>{{ formatDateTime(event.starts_at) }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <component
                                :is="
                                    event.mode === 'offline' ? MapPin : Monitor
                                "
                                class="mt-0.5 size-4 text-muted-foreground"
                            />
                            <span class="line-clamp-2">{{
                                eventVenue(event)
                            }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Users class="size-4 text-muted-foreground" />
                            <span>
                                {{ event.attendees_count }} attending ·
                                {{ seatsLabel(event) }}
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="event.show_url"
                        class="mt-auto inline-flex h-9 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                    >
                        View details
                    </Link>
                </div>
            </article>

            <EmptyState
                v-if="events.length === 0"
                message="No published events available yet."
                class="col-span-full"
            />
        </section>
    </div>
</template>
