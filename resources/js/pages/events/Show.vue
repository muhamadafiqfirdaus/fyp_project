<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    CalendarDays,
    MapPin,
    Monitor,
    Ticket,
    Users,
} from 'lucide-vue-next';
import GeneratedEventCover from '@/components/GeneratedEventCover.vue';
import InputError from '@/components/InputError.vue';
import {
    PageHeader,
    SectionCard,
    StatusBadge,
    statusTone,
} from '@/components/patterns';
import { Button } from '@/components/ui/button';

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
</script>

<template>
    <Head :title="event.title" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <PageHeader :title="event.title" eyebrow="Event">
            <template #actions>
                <Link
                    href="/events"
                    class="inline-flex h-9 items-center gap-2 rounded-md border border-border px-3 text-sm font-medium transition-colors hover:bg-secondary"
                >
                    <ArrowLeft class="size-4" />
                    Back to events
                </Link>
            </template>
        </PageHeader>

        <section
            class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.2fr)_420px]"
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

            <SectionCard title="Event information">
                <div class="space-y-2">
                    <p
                        class="line-clamp-3 text-sm leading-6 text-muted-foreground"
                    >
                        {{ event.description }}
                    </p>
                    <div class="flex flex-wrap gap-2 pt-2">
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
                </div>

                <div
                    class="mt-5 grid gap-4 border-y border-border py-5 text-sm"
                >
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <CalendarDays
                            class="mt-0.5 size-4 text-muted-foreground"
                        />
                        <div>
                            <p class="font-medium">Date & time</p>
                            <p class="text-muted-foreground">
                                {{ formatDateTime(event.starts_at) }}
                            </p>
                        </div>
                    </div>
                    <div
                        v-if="event.mode === 'offline'"
                        class="grid grid-cols-[1rem_1fr] items-start gap-3"
                    >
                        <MapPin class="mt-0.5 size-4 text-muted-foreground" />
                        <div>
                            <p class="font-medium">Location</p>
                            <p class="text-muted-foreground">
                                {{ event.location || '-' }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Monitor class="mt-0.5 size-4 text-muted-foreground" />
                        <div>
                            <p class="font-medium">Event type</p>
                            <p class="text-muted-foreground capitalize">
                                {{ event.mode }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Ticket class="mt-0.5 size-4 text-muted-foreground" />
                        <div>
                            <p class="font-medium">Availability</p>
                            <p class="text-muted-foreground">
                                {{ seatsLabel() }}
                            </p>
                        </div>
                    </div>
                    <div class="grid grid-cols-[1rem_1fr] items-start gap-3">
                        <Users class="mt-0.5 size-4 text-muted-foreground" />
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
            </SectionCard>
        </section>

        <section class="flex flex-col gap-6">
            <SectionCard title="About this event">
                <p class="leading-7 text-muted-foreground">
                    {{ event.description }}
                </p>
            </SectionCard>

            <div class="grid gap-6 md:grid-cols-2">
                <SectionCard title="Schedule">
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
                </SectionCard>

                <SectionCard
                    :title="
                        event.mode === 'offline' ? 'Location' : 'Online access'
                    "
                >
                    <p class="text-sm text-muted-foreground">
                        {{
                            event.mode === 'offline'
                                ? event.location || '-'
                                : event.meeting_url ||
                                  'Register to access the online link.'
                        }}
                    </p>
                </SectionCard>
            </div>

            <SectionCard
                v-if="event.mode === 'offline' && event.location"
                title="Map"
                :link-href="mapLink()"
                link-label="Open in Google Maps"
            >
                <iframe
                    :src="mapEmbedLink()"
                    class="h-80 w-full rounded-md border"
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                ></iframe>
            </SectionCard>
        </section>
    </div>
</template>
