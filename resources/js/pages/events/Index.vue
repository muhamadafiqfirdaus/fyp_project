<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CalendarDays, MapPin, Monitor, SearchX, Users } from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';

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

const formatDateBadge = (value: string | null) => {
    if (!value) {
        return {
            month: 'TBA',
            day: '--',
        };
    }

    const date = new Date(value);

    return {
        month: new Intl.DateTimeFormat(undefined, { month: 'short' }).format(
            date,
        ),
        day: new Intl.DateTimeFormat(undefined, { day: '2-digit' }).format(
            date,
        ),
    };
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

    <div class="space-y-6 p-4">
        <Heading
            title="Events"
            description="Browse and join published online and offline events."
        />

        <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="event in events"
                :key="event.id"
                class="overflow-hidden rounded-lg border bg-card"
            >
                <div class="relative h-36 bg-muted">
                    <img
                        v-if="event.poster_url"
                        :src="event.poster_url"
                        alt="Event poster"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center bg-muted text-sm font-medium text-muted-foreground"
                    >
                        Event poster
                    </div>

                    <div
                        class="absolute top-4 left-4 min-w-16 rounded-md bg-background/95 px-3 py-2 text-center shadow-sm"
                    >
                        <p
                            class="text-xs font-semibold text-muted-foreground uppercase"
                        >
                            {{ formatDateBadge(event.starts_at).month }}
                        </p>
                        <p class="text-xl font-semibold">
                            {{ formatDateBadge(event.starts_at).day }}
                        </p>
                    </div>

                    <div class="absolute top-4 right-4 flex flex-wrap gap-2">
                        <Badge variant="secondary" class="capitalize">
                            {{ event.mode }}
                        </Badge>
                        <Badge v-if="event.is_registered">Joined</Badge>
                        <Badge v-else-if="event.is_full" variant="destructive">
                            Full
                        </Badge>
                    </div>
                </div>

                <div class="space-y-4 p-4">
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
                            <CalendarDays class="mt-0.5 size-4 text-primary" />
                            <span>{{ formatDateTime(event.starts_at) }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <component
                                :is="
                                    event.mode === 'offline' ? MapPin : Monitor
                                "
                                class="mt-0.5 size-4 text-primary"
                            />
                            <span class="line-clamp-2">{{
                                eventVenue(event)
                            }}</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <Users class="size-4 text-primary" />
                            <span>
                                {{ event.attendees_count }} attending ·
                                {{ seatsLabel(event) }}
                            </span>
                        </div>
                    </div>

                    <Link
                        :href="event.show_url"
                        class="inline-flex h-9 w-full items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                    >
                        View details
                    </Link>
                </div>
            </article>

            <div
                v-if="events.length === 0"
                class="col-span-full flex flex-col items-center gap-3 rounded-lg border border-dashed p-8 text-center"
            >
                <SearchX class="size-8 text-muted-foreground" />
                <div>
                    <p class="font-medium">
                        No published events available yet.
                    </p>
                    <p class="text-sm text-muted-foreground">
                        Check back later for upcoming events.
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
