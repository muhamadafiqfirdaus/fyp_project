<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    ExternalLink,
    MapPin,
    Monitor,
    Ticket,
    Users,
} from 'lucide-vue-next';
import GeneratedEventCover from '@/components/GeneratedEventCover.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type Attendee = {
    id: number;
    name: string | null;
    role: string | null;
    profile_photo_url: string | null;
};

type EventDetail = {
    id: number;
    title: string;
    description: string;
    mode: 'online' | 'offline';
    starts_at: string | null;
    ends_at: string | null;
    capacity: number | null;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    meeting_url: string | null;
    poster_url: string | null;
    attendees_count: number;
    slots_left: number | null;
    is_full: boolean;
    is_registered: boolean;
    can_register: boolean;
    register_url: string;
    unregister_url: string;
    attendees: Attendee[];
};

const props = defineProps<{
    event: EventDetail;
}>();
const page = usePage();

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
        dateStyle: 'full',
        timeStyle: 'short',
    }).format(new Date(value));
};

const hasCoordinates = () =>
    props.event.latitude !== null && props.event.longitude !== null;
const mapQuery = () => {
    if (hasCoordinates()) {
        return encodeURIComponent(
            `${props.event.latitude},${props.event.longitude}`,
        );
    }

    return encodeURIComponent(props.event.location ?? '');
};

const mapLink = () =>
    `https://www.google.com/maps/search/?api=1&query=${mapQuery()}`;
const mapEmbedLink = () =>
    `https://www.google.com/maps?q=${mapQuery()}&output=embed`;

const canCurrentUserRegister = () => {
    const role = (page.props.auth as { user?: { role?: string } })?.user?.role;

    return role === 'alumni' && props.event.can_register;
};

const seatsLabel = () => {
    if (props.event.capacity === null) {
        return 'Open capacity';
    }

    return `${props.event.slots_left ?? 0} of ${props.event.capacity} seats left`;
};

const attendeeInitials = (name: string | null) =>
    (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();
</script>

<template>
    <Head :title="event.title" />

    <div class="space-y-6 p-4">
        <Link
            href="/events"
            class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to events
        </Link>

        <section
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,1.2fr)_420px]"
        >
            <article class="overflow-hidden rounded-lg border bg-card">
                <div class="h-96 bg-muted lg:h-112">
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
                        />
                    </div>
                </div>
            </article>

            <aside class="h-fit rounded-lg border bg-card p-5">
                <div class="space-y-2">
                    <p class="text-sm font-medium text-muted-foreground">
                        Event information
                    </p>
                    <h1 class="text-3xl font-semibold tracking-tight">
                        {{ event.title }}
                    </h1>
                    <p
                        class="line-clamp-3 text-sm leading-6 text-muted-foreground"
                    >
                        {{ event.description }}
                    </p>
                    <div class="flex flex-wrap gap-2 pt-2">
                        <Badge variant="secondary" class="capitalize">
                            {{ event.mode }}
                        </Badge>
                        <Badge v-if="event.is_registered">Joined</Badge>
                        <Badge v-else-if="event.is_full" variant="destructive">
                            Full
                        </Badge>
                    </div>
                </div>

                <div
                    class="mt-5 grid gap-4 border-y border-border py-5 text-sm"
                >
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <CalendarDays class="mt-0.5 size-4 text-primary" />
                        <div>
                            <p class="font-medium">Date & time</p>
                            <p class="text-muted-foreground">
                                {{ formatDateTime(event.starts_at) }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <component
                            :is="event.mode === 'offline' ? MapPin : Monitor"
                            class="mt-0.5 size-4 text-primary"
                        />
                        <div>
                            <p class="font-medium">
                                {{
                                    event.mode === 'offline'
                                        ? 'Location'
                                        : 'Access'
                                }}
                            </p>
                            <p class="text-muted-foreground">
                                {{
                                    event.mode === 'offline'
                                        ? event.location || '-'
                                        : event.meeting_url ||
                                          'Register to access the online link.'
                                }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Monitor class="mt-0.5 size-4 text-primary" />
                        <div>
                            <p class="font-medium">Event type</p>
                            <p class="text-muted-foreground capitalize">
                                {{ event.mode }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Ticket class="mt-0.5 size-4 text-primary" />
                        <div>
                            <p class="font-medium">Availability</p>
                            <p class="text-muted-foreground">
                                {{ seatsLabel() }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Users class="mt-0.5 size-4 text-primary" />
                        <div>
                            <p class="font-medium">Attendees</p>
                            <p class="text-muted-foreground">
                                {{ event.attendees_count }} joined
                            </p>
                        </div>
                    </div>
                </div>

                <div class="mt-5">
                    <Form
                        v-if="canCurrentUserRegister() && !event.is_registered"
                        :action="event.register_url"
                        method="post"
                        v-slot="{ processing, errors }"
                        class="space-y-2"
                    >
                        <Button
                            type="submit"
                            class="w-full"
                            :disabled="processing || event.is_full"
                        >
                            Join event
                        </Button>
                        <InputError :message="errors.event" />
                    </Form>

                    <Form
                        v-else-if="canCurrentUserRegister()"
                        :action="event.unregister_url"
                        method="post"
                        v-slot="{ processing }"
                    >
                        <input type="hidden" name="_method" value="DELETE" />
                        <Button
                            type="submit"
                            variant="secondary"
                            class="w-full"
                            :disabled="processing"
                        >
                            Leave event
                        </Button>
                    </Form>
                    <p
                        v-else
                        class="rounded-md border bg-muted/30 px-4 py-3 text-sm text-muted-foreground"
                    >
                        Only alumni can attend this event.
                    </p>
                </div>
            </aside>
        </section>

        <section class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">
            <article class="space-y-6">
                <div class="space-y-3 rounded-lg border bg-card p-5">
                    <h2 class="text-lg font-semibold">About this event</h2>
                    <p class="leading-7 text-muted-foreground">
                        {{ event.description }}
                    </p>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <div class="rounded-lg border bg-card p-5">
                        <div class="mb-3 flex items-center gap-2">
                            <CalendarDays class="size-4 text-primary" />
                            <h2 class="font-semibold">Schedule</h2>
                        </div>
                        <div class="space-y-2 text-sm">
                            <p>
                                <span class="font-medium">Starts:</span>
                                {{ formatDateTime(event.starts_at) }}
                            </p>
                            <p>
                                <span class="font-medium">Ends:</span>
                                {{ formatDateTime(event.ends_at) }}
                            </p>
                        </div>
                    </div>

                    <div class="rounded-lg border bg-card p-5">
                        <div class="mb-3 flex items-center gap-2">
                            <component
                                :is="
                                    event.mode === 'offline' ? MapPin : Monitor
                                "
                                class="size-4 text-primary"
                            />
                            <h2 class="font-semibold">
                                {{
                                    event.mode === 'offline'
                                        ? 'Location'
                                        : 'Online access'
                                }}
                            </h2>
                        </div>
                        <p class="text-sm text-muted-foreground">
                            {{
                                event.mode === 'offline'
                                    ? event.location || '-'
                                    : event.meeting_url ||
                                      'Register to access the online link.'
                            }}
                        </p>
                    </div>
                </div>

                <div
                    v-if="event.mode === 'offline' && event.location"
                    class="space-y-3 rounded-lg border bg-card p-5"
                >
                    <div class="flex items-center justify-between gap-3">
                        <h2 class="font-semibold">Map</h2>
                        <a
                            :href="mapLink()"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex items-center gap-2 text-sm font-medium text-primary"
                        >
                            Open in Google Maps
                            <ExternalLink class="size-4" />
                        </a>
                    </div>
                    <iframe
                        :src="mapEmbedLink()"
                        class="h-80 w-full rounded-md border"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                </div>
            </article>

            <aside class="h-fit rounded-lg border bg-card p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-semibold">Attendees</h2>
                    <Badge variant="secondary">
                        {{ event.attendees_count }}
                    </Badge>
                </div>

                <ul class="space-y-3">
                    <li
                        v-for="attendee in event.attendees"
                        :key="attendee.id"
                        class="flex items-center gap-3"
                    >
                        <div
                            class="flex size-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        >
                            <img
                                v-if="attendee.profile_photo_url"
                                :src="attendee.profile_photo_url"
                                :alt="`${attendee.name || 'Attendee'} profile photo`"
                                class="size-full rounded-full object-cover"
                            />
                            <span v-else>
                                {{ attendeeInitials(attendee.name) }}
                            </span>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-medium">
                                {{ attendee.name || '-' }}
                            </p>
                            <p class="text-xs text-muted-foreground capitalize">
                                {{ attendee.role || '-' }}
                            </p>
                        </div>
                    </li>
                    <li
                        v-if="event.attendees.length === 0"
                        class="rounded-md border border-dashed p-4 text-sm text-muted-foreground"
                    >
                        No attendees yet.
                    </li>
                </ul>
            </aside>
        </section>
    </div>
</template>
