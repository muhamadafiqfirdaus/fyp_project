<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type Attendee = {
    id: number;
    name: string | null;
    role: string | null;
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

    return new Date(value).toLocaleString();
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
</script>

<template>
    <Head :title="event.title" />

    <div class="space-y-6 p-4">
        <div class="flex items-center justify-between">
            <Heading
                :title="event.title"
                description="Event details and attendee list."
            />
            <Link
                href="/events"
                class="text-sm text-primary underline underline-offset-4"
                >Back to events</Link
            >
        </div>

        <section class="grid gap-6 lg:grid-cols-3">
            <article
                class="space-y-4 rounded-lg border bg-card p-4 lg:col-span-2"
            >
                <img
                    v-if="event.poster_url"
                    :src="event.poster_url"
                    alt="Event poster"
                    class="max-h-80 w-full rounded-md border object-cover"
                />

                <div class="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary" class="capitalize">{{
                        event.mode
                    }}</Badge>
                    <Badge v-if="event.is_registered" variant="default"
                        >Joined</Badge
                    >
                    <Badge v-else-if="event.is_full" variant="destructive"
                        >Full</Badge
                    >
                </div>

                <p class="text-sm text-muted-foreground">
                    {{ event.description }}
                </p>

                <div class="grid gap-2 text-sm md:grid-cols-2">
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
                    <p v-else>
                        <span class="font-medium">Meeting URL:</span>
                        {{ event.meeting_url || '-' }}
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

                <div
                    v-if="event.mode === 'offline' && event.location"
                    class="space-y-2"
                >
                    <p class="text-sm font-medium">Map</p>
                    <iframe
                        :src="mapEmbedLink()"
                        class="h-72 w-full rounded-md border"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                    ></iframe>
                    <a
                        :href="mapLink()"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Open in Google Maps
                    </a>
                </div>

                <div class="flex flex-wrap gap-2">
                    <Form
                        v-if="canCurrentUserRegister() && !event.is_registered"
                        :action="event.register_url"
                        method="post"
                        v-slot="{ processing, errors }"
                    >
                        <Button
                            type="submit"
                            :disabled="processing || event.is_full"
                            >Join event</Button
                        >
                        <InputError :message="errors.event" class="mt-2" />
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
                            :disabled="processing"
                            >Leave event</Button
                        >
                    </Form>
                    <p
                        v-else
                        class="rounded-md border border-secondary px-3 py-2 text-sm text-muted-foreground"
                    >
                        Only alumni can attend this event.
                    </p>
                </div>
            </article>

            <aside class="rounded-lg border bg-card p-4">
                <h2 class="mb-3 text-sm font-medium">
                    Attendees ({{ event.attendees_count }})
                </h2>
                <ul class="space-y-2">
                    <li
                        v-for="attendee in event.attendees"
                        :key="attendee.id"
                        class="rounded-md border px-3 py-2 text-sm"
                    >
                        <p class="font-medium">{{ attendee.name || '-' }}</p>
                        <p class="text-xs text-muted-foreground capitalize">
                            {{ attendee.role || '-' }}
                        </p>
                    </li>
                    <li
                        v-if="event.attendees.length === 0"
                        class="text-sm text-muted-foreground"
                    >
                        No attendees yet.
                    </li>
                </ul>
            </aside>
        </section>
    </div>
</template>
