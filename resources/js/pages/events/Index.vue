<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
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

    return new Date(value).toLocaleString();
};
</script>

<template>
    <Head title="Events" />

    <div class="space-y-6 p-4">
        <Heading
            title="Events"
            description="Browse and join published online and offline events."
        />

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="event in events"
                :key="event.id"
                class="overflow-hidden rounded-lg border bg-card"
            >
                <img
                    v-if="event.poster_url"
                    :src="event.poster_url"
                    alt="Event poster"
                    class="h-40 w-full object-cover"
                />
                <div class="space-y-3 p-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-base font-medium">{{ event.title }}</h2>
                        <Badge variant="secondary" class="capitalize">{{
                            event.mode
                        }}</Badge>
                    </div>

                    <p class="text-sm text-muted-foreground">
                        {{ event.description }}
                    </p>

                    <div class="space-y-1 text-sm">
                        <p>
                            <span class="font-medium">Starts:</span>
                            {{ formatDateTime(event.starts_at) }}
                        </p>
                        <p>
                            <span class="font-medium">Ends:</span>
                            {{ formatDateTime(event.ends_at) }}
                        </p>
                        <p v-if="event.mode === 'offline'">
                            <span class="font-medium">Location:</span>
                            {{ event.location || '-' }}
                        </p>
                        <p>
                            <span class="font-medium">Attendees:</span>
                            {{ event.attendees_count }}
                        </p>
                        <p v-if="event.capacity !== null">
                            <span class="font-medium">Slots left:</span>
                            {{ event.slots_left ?? 0 }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2">
                        <Badge v-if="event.is_registered" variant="default"
                            >Joined</Badge
                        >
                        <Badge v-else-if="event.is_full" variant="destructive"
                            >Full</Badge
                        >
                    </div>

                    <Link
                        :href="event.show_url"
                        class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                    >
                        View details
                    </Link>
                </div>
            </article>

            <div
                v-if="events.length === 0"
                class="col-span-full rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No published events available yet.
            </div>
        </section>
    </div>
</template>
