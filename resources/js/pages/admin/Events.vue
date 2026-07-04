<script setup lang="ts">
import { Form, Head, router } from '@inertiajs/vue3';
import * as L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import {
    CalendarDays,
    Edit3,
    MapPin,
    Monitor,
    Plus,
    Search,
    Trash2,
    Users,
} from 'lucide-vue-next';
import { computed, nextTick, ref, watch } from 'vue';
import GeneratedEventCover from '@/components/GeneratedEventCover.vue';
import InputError from '@/components/InputError.vue';
import {
    EmptyState,
    PageHeader,
    SectionCard,
    StatCard,
    StatusBadge,
    statusTone,
} from '@/components/patterns';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type AdminEvent = {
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
    status: 'draft' | 'published' | 'cancelled';
    poster_url: string | null;
    attendees_count: number;
    update_url: string;
    delete_url: string;
};

type LocationSearchResult = {
    display_name: string;
    lat: string;
    lon: string;
};

type StatusFilter = 'all' | AdminEvent['status'] | 'past';

const props = defineProps<{
    events: AdminEvent[];
    store_url: string;
    new_event_id?: number;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Events',
                href: '/admin/events',
            },
        ],
    },
});

const createDialogOpen = ref(false);
const openEditEventId = ref<number | null>(null);
const activeFilter = ref<StatusFilter>('all');

watch(
    () => props.new_event_id,
    (id) => {
        if (id) {
            createDialogOpen.value = false;
        }
    },
    { immediate: true },
);

const statusFilters: { label: string; value: StatusFilter }[] = [
    { label: 'All', value: 'all' },
    { label: 'Draft', value: 'draft' },
    { label: 'Published', value: 'published' },
    { label: 'Cancelled', value: 'cancelled' },
    { label: 'Past', value: 'past' },
];

const now = () => new Date();

const isPastEvent = (event: AdminEvent) =>
    event.starts_at ? new Date(event.starts_at) < now() : false;

const eventCounts = (status: AdminEvent['status']) =>
    props.events.filter((event) => event.status === status).length;

const upcomingEvents = computed(
    () =>
        props.events.filter(
            (event) =>
                event.status === 'published' &&
                event.starts_at !== null &&
                new Date(event.starts_at) >= now(),
        ).length,
);

const totalRegistrations = computed(() =>
    props.events.reduce((total, event) => total + event.attendees_count, 0),
);

const fullEvents = computed(
    () =>
        props.events.filter(
            (event) =>
                event.capacity !== null &&
                event.capacity > 0 &&
                event.attendees_count >= event.capacity,
        ).length,
);

const filteredEvents = computed(() => {
    if (activeFilter.value === 'all') {
        return props.events;
    }

    if (activeFilter.value === 'past') {
        return props.events.filter(isPastEvent);
    }

    return props.events.filter((event) => event.status === activeFilter.value);
});

const filterCount = (filter: StatusFilter) => {
    if (filter === 'all') {
        return props.events.length;
    }

    if (filter === 'past') {
        return props.events.filter(isPastEvent).length;
    }

    return eventCounts(filter);
};

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Intl.DateTimeFormat(undefined, {
        dateStyle: 'medium',
        timeStyle: 'short',
    }).format(new Date(value));
};

const eventPlaceLabel = (event: AdminEvent) =>
    event.mode === 'offline'
        ? event.location || 'Location not set'
        : event.meeting_url || 'Meeting link not set';

const capacityLabel = (event: AdminEvent) =>
    event.capacity
        ? `${event.attendees_count} / ${event.capacity} registered`
        : `${event.attendees_count} registered`;

const deleteEvent = (deleteUrl: string) => {
    if (window.confirm('Delete this event? This cannot be undone.')) {
        router.delete(deleteUrl);
    }
};

const createLocationQuery = ref('');
const createLocationResults = ref<LocationSearchResult[]>([]);
const createLocationSearching = ref(false);
const createLocationError = ref<string | null>(null);

const editLocationQuery = ref<Record<number, string>>({});
const editLocationResults = ref<Record<number, LocationSearchResult[]>>({});
const editLocationSearching = ref<Record<number, boolean>>({});
const editLocationError = ref<Record<number, string | null>>({});

const createLatitude = ref<string>('');
const createLongitude = ref<string>('');
let createMap: L.Map | null = null;
let createMarker: L.Marker | null = null;

const setLeafletDefaultIcon = () => {
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: markerIcon2x,
        iconUrl: markerIcon,
        shadowUrl: markerShadow,
    });
};

const setCreatePin = (lat: number, lng: number, updateLocationText = false) => {
    createLatitude.value = lat.toFixed(7);
    createLongitude.value = lng.toFixed(7);

    if (!createMap) {
        return;
    }

    if (createMarker) {
        createMarker.setLatLng([lat, lng]);
    } else {
        createMarker = L.marker([lat, lng]).addTo(createMap);
    }

    createMap.setView([lat, lng], 15);

    if (updateLocationText) {
        const coordinateLabel = `${lat.toFixed(6)}, ${lng.toFixed(6)}`;
        createLocationQuery.value = coordinateLabel;
    }
};

const initializeCreateMap = () => {
    if (createMap) {
        createMap.invalidateSize();

        return;
    }

    const mapContainer = document.getElementById('create-location-map');

    if (!mapContainer) {
        return;
    }

    createMap = L.map(mapContainer).setView([3.139, 101.6869], 12);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(createMap);

    createMap.on('click', (event: L.LeafletMouseEvent) => {
        setCreatePin(event.latlng.lat, event.latlng.lng, true);
    });
};

watch(createDialogOpen, async (open) => {
    if (!open) {
        return;
    }

    setLeafletDefaultIcon();
    await nextTick();
    initializeCreateMap();
});

const fetchLocations = async (query: string) => {
    const response = await fetch(
        `https://nominatim.openstreetmap.org/search?format=json&limit=5&q=${encodeURIComponent(query)}`,
        {
            headers: {
                Accept: 'application/json',
            },
        },
    );

    if (!response.ok) {
        throw new Error('Failed to search location.');
    }

    return (await response.json()) as LocationSearchResult[];
};

const searchCreateLocation = async () => {
    const query = createLocationQuery.value.trim();

    if (!query) {
        createLocationError.value = 'Please enter a location keyword first.';
        createLocationResults.value = [];

        return;
    }

    createLocationSearching.value = true;
    createLocationError.value = null;

    try {
        createLocationResults.value = await fetchLocations(query);

        if (createLocationResults.value.length === 0) {
            createLocationError.value = 'No matching location found.';
        }
    } catch {
        createLocationError.value =
            'Unable to search location right now. Please try again.';
        createLocationResults.value = [];
    } finally {
        createLocationSearching.value = false;
    }
};

const pickCreateLocation = (result: LocationSearchResult) => {
    const lat = Number(result.lat);
    const lng = Number(result.lon);

    createLocationQuery.value = result.display_name;
    createLocationResults.value = [];
    createLocationError.value = null;

    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        setCreatePin(lat, lng);
    }
};

const searchEditLocation = async (eventId: number) => {
    const query = (editLocationQuery.value[eventId] ?? '').trim();

    if (!query) {
        editLocationError.value[eventId] =
            'Please enter a location keyword first.';
        editLocationResults.value[eventId] = [];

        return;
    }

    editLocationSearching.value[eventId] = true;
    editLocationError.value[eventId] = null;

    try {
        const results = await fetchLocations(query);
        editLocationResults.value[eventId] = results;

        if (results.length === 0) {
            editLocationError.value[eventId] = 'No matching location found.';
        }
    } catch {
        editLocationError.value[eventId] =
            'Unable to search location right now. Please try again.';
        editLocationResults.value[eventId] = [];
    } finally {
        editLocationSearching.value[eventId] = false;
    }
};

const pickEditLocation = (eventId: number, result: LocationSearchResult) => {
    const lat = Number(result.lat);
    const lng = Number(result.lon);
    const latitudeInput = document.getElementById(
        `latitude-${eventId}`,
    ) as HTMLInputElement | null;
    const longitudeInput = document.getElementById(
        `longitude-${eventId}`,
    ) as HTMLInputElement | null;

    editLocationQuery.value[eventId] = result.display_name;
    editLocationResults.value[eventId] = [];
    editLocationError.value[eventId] = null;

    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        if (latitudeInput) {
            latitudeInput.value = lat.toFixed(7);
        }

        if (longitudeInput) {
            longitudeInput.value = lng.toFixed(7);
        }
    }
};
</script>

<template>
    <Head title="Event management" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <PageHeader
            title="Event management"
            subtitle="Create, publish, and monitor events for students and alumni."
        >
            <template #actions>
                <Dialog v-model:open="createDialogOpen">
                    <DialogTrigger as-child>
                        <Button>
                            <Plus class="size-4" />
                            Create event
                        </Button>
                    </DialogTrigger>
                    <DialogContent
                        class="max-h-[88vh] overflow-y-auto sm:max-w-4xl"
                    >
                        <DialogHeader>
                            <DialogTitle>Create event</DialogTitle>
                            <DialogDescription>
                                New events are published immediately after
                                creation.
                            </DialogDescription>
                        </DialogHeader>

                        <Form
                            :action="store_url"
                            method="post"
                            v-slot="{ processing, errors }"
                            class="space-y-5"
                        >
                            <div class="grid gap-4 md:grid-cols-2">
                                <div class="grid gap-2 md:col-span-2">
                                    <label
                                        for="title"
                                        class="text-sm font-medium"
                                    >
                                        Title
                                    </label>
                                    <Input id="title" name="title" required />
                                    <InputError :message="errors.title" />
                                </div>

                                <div class="grid gap-2 md:col-span-2">
                                    <label
                                        for="description"
                                        class="text-sm font-medium"
                                    >
                                        Description
                                    </label>
                                    <textarea
                                        id="description"
                                        name="description"
                                        rows="3"
                                        required
                                        class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                    />
                                    <InputError :message="errors.description" />
                                </div>

                                <div class="grid gap-2">
                                    <label
                                        for="mode"
                                        class="text-sm font-medium"
                                    >
                                        Mode
                                    </label>
                                    <select
                                        id="mode"
                                        name="mode"
                                        required
                                        class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                    >
                                        <option value="online">Online</option>
                                        <option value="offline">Offline</option>
                                    </select>
                                    <InputError :message="errors.mode" />
                                </div>

                                <div class="grid gap-2">
                                    <label
                                        for="capacity"
                                        class="text-sm font-medium"
                                    >
                                        Capacity
                                    </label>
                                    <Input
                                        id="capacity"
                                        name="capacity"
                                        type="number"
                                        min="1"
                                        placeholder="Optional"
                                    />
                                    <InputError :message="errors.capacity" />
                                </div>

                                <div class="grid gap-2">
                                    <label
                                        for="starts_at"
                                        class="text-sm font-medium"
                                    >
                                        Starts at
                                    </label>
                                    <Input
                                        id="starts_at"
                                        name="starts_at"
                                        type="datetime-local"
                                        required
                                    />
                                    <InputError :message="errors.starts_at" />
                                </div>

                                <div class="grid gap-2">
                                    <label
                                        for="ends_at"
                                        class="text-sm font-medium"
                                    >
                                        Ends at
                                    </label>
                                    <Input
                                        id="ends_at"
                                        name="ends_at"
                                        type="datetime-local"
                                    />
                                    <InputError :message="errors.ends_at" />
                                </div>

                                <div class="grid gap-2 md:col-span-2">
                                    <label
                                        for="meeting_url"
                                        class="text-sm font-medium"
                                    >
                                        Online meeting URL
                                    </label>
                                    <Input
                                        id="meeting_url"
                                        name="meeting_url"
                                        placeholder="https://..."
                                    />
                                    <InputError :message="errors.meeting_url" />
                                </div>

                                <div class="grid gap-2 md:col-span-2">
                                    <label
                                        for="create_location_search"
                                        class="text-sm font-medium"
                                    >
                                        Offline location
                                    </label>
                                    <input
                                        type="hidden"
                                        name="location"
                                        :value="createLocationQuery"
                                    />
                                    <input
                                        type="hidden"
                                        name="latitude"
                                        :value="createLatitude"
                                    />
                                    <input
                                        type="hidden"
                                        name="longitude"
                                        :value="createLongitude"
                                    />
                                    <div class="flex gap-2">
                                        <Input
                                            id="create_location_search"
                                            v-model="createLocationQuery"
                                            placeholder="Search venue, building, or address"
                                        />
                                        <Button
                                            type="button"
                                            variant="secondary"
                                            :disabled="createLocationSearching"
                                            @click="searchCreateLocation"
                                        >
                                            <Search class="size-4" />
                                            Search
                                        </Button>
                                    </div>
                                    <InputError :message="errors.location" />
                                    <p
                                        v-if="createLocationError"
                                        class="text-xs text-destructive"
                                    >
                                        {{ createLocationError }}
                                    </p>
                                    <ul
                                        v-if="createLocationResults.length > 0"
                                        class="max-h-40 space-y-1 overflow-auto rounded-md border p-2"
                                    >
                                        <li
                                            v-for="result in createLocationResults"
                                            :key="result.display_name"
                                        >
                                            <button
                                                type="button"
                                                class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                                @click="
                                                    pickCreateLocation(result)
                                                "
                                            >
                                                {{ result.display_name }}
                                            </button>
                                        </li>
                                    </ul>
                                    <div
                                        id="create-location-map"
                                        class="admin-event-map relative z-0 h-64 overflow-hidden rounded-md border"
                                    ></div>
                                    <p
                                        v-if="createLatitude && createLongitude"
                                        class="text-xs text-muted-foreground"
                                    >
                                        Pinned coordinates: {{ createLatitude }},
                                        {{ createLongitude }}
                                    </p>
                                </div>

                                <div class="grid gap-2 md:col-span-2">
                                    <label
                                        for="poster"
                                        class="text-sm font-medium"
                                    >
                                        Poster image
                                    </label>
                                    <Input
                                        id="poster"
                                        name="poster"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                    />
                                    <InputError :message="errors.poster" />
                                </div>
                            </div>

                            <Button type="submit" :disabled="processing">
                                <Plus class="size-4" />
                                Create event
                            </Button>
                        </Form>
                    </DialogContent>
                </Dialog>
            </template>
        </PageHeader>

        <section class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Published"
                :value="eventCounts('published')"
            />
            <StatCard label="Upcoming" :value="upcomingEvents" />
            <StatCard label="Registrations" :value="totalRegistrations" />
            <StatCard label="Full events" :value="fullEvents" />
        </section>

        <SectionCard title="Events">
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="filter in statusFilters"
                    :key="filter.value"
                    type="button"
                    class="rounded-md border px-3 py-2 text-sm font-medium"
                    :class="
                        activeFilter === filter.value
                            ? 'border-primary bg-primary text-primary-foreground'
                            : 'border-border bg-card text-muted-foreground hover:bg-muted'
                    "
                    @click="activeFilter = filter.value"
                >
                    {{ filter.label }}
                    <span class="ml-1 text-xs opacity-75">
                        {{ filterCount(filter.value) }}
                    </span>
                </button>
            </div>

            <div v-if="filteredEvents.length > 0" class="mt-4 space-y-3">
                <div
                    v-for="event in filteredEvents"
                    :key="event.id"
                    class="border-t border-border pt-3 first:border-t-0 first:pt-0"
                >
                    <div
                        class="grid gap-4 md:grid-cols-[112px_minmax(0,1fr)_auto] md:items-center"
                    >
                        <div class="h-24 overflow-hidden rounded-md border">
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

                        <div class="min-w-0 space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="truncate text-base font-semibold">
                                    {{ event.title }}
                                </h2>
                                <StatusBadge
                                    :tone="statusTone(event.status)"
                                >
                                    {{ event.status }}
                                </StatusBadge>
                                <StatusBadge :tone="statusTone(event.mode)">
                                    {{ event.mode }}
                                </StatusBadge>
                            </div>

                            <p
                                class="line-clamp-2 text-sm text-muted-foreground"
                            >
                                {{ event.description }}
                            </p>

                            <div
                                class="grid gap-2 text-sm text-muted-foreground xl:grid-cols-3"
                            >
                                <span class="flex items-center gap-2">
                                    <CalendarDays
                                        class="size-4 text-muted-foreground"
                                    />
                                    {{ formatDateTime(event.starts_at) }}
                                </span>
                                <span class="flex min-w-0 items-center gap-2">
                                    <component
                                        :is="
                                            event.mode === 'offline'
                                                ? MapPin
                                                : Monitor
                                        "
                                        class="size-4 shrink-0 text-muted-foreground"
                                    />
                                    <span class="truncate">
                                        {{ eventPlaceLabel(event) }}
                                    </span>
                                </span>
                                <span class="flex items-center gap-2">
                                    <Users class="size-4 text-muted-foreground" />
                                    {{ capacityLabel(event) }}
                                </span>
                            </div>
                        </div>

                        <Dialog
                            :open="openEditEventId === event.id"
                            @update:open="(open) => (openEditEventId = open ? event.id : null)"
                        >
                            <DialogTrigger as-child>
                                <Button type="button" variant="secondary">
                                    <Edit3 class="size-4" />
                                    Edit
                                </Button>
                            </DialogTrigger>
                            <DialogContent
                                class="max-h-[88vh] overflow-y-auto sm:max-w-4xl"
                            >
                                <DialogHeader>
                                    <DialogTitle>Edit event</DialogTitle>
                                    <DialogDescription>
                                        Update schedule, visibility, location,
                                        and poster details.
                                    </DialogDescription>
                                </DialogHeader>

                                <Form
                                    :action="event.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                    class="space-y-5"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />

                                    <div class="grid gap-4 md:grid-cols-2">
                                        <div class="grid gap-2 md:col-span-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Title
                                            </label>
                                            <Input
                                                name="title"
                                                :default-value="event.title"
                                                required
                                            />
                                            <InputError
                                                :message="errors.title"
                                            />
                                        </div>

                                        <div class="grid gap-2 md:col-span-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Description
                                            </label>
                                            <textarea
                                                name="description"
                                                rows="3"
                                                required
                                                :value="event.description"
                                                class="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                            ></textarea>
                                            <InputError
                                                :message="errors.description"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Mode
                                            </label>
                                            <select
                                                name="mode"
                                                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                :value="event.mode"
                                            >
                                                <option value="online">
                                                    Online
                                                </option>
                                                <option value="offline">
                                                    Offline
                                                </option>
                                            </select>
                                            <InputError
                                                :message="errors.mode"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Status
                                            </label>
                                            <select
                                                name="status"
                                                class="h-9 rounded-md border border-input bg-transparent px-3 text-sm"
                                                :value="event.status"
                                            >
                                                <option value="draft">
                                                    Draft
                                                </option>
                                                <option value="published">
                                                    Published
                                                </option>
                                                <option value="cancelled">
                                                    Cancelled
                                                </option>
                                            </select>
                                            <InputError
                                                :message="errors.status"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Starts at
                                            </label>
                                            <Input
                                                name="starts_at"
                                                type="datetime-local"
                                                :default-value="
                                                    event.starts_at ?? ''
                                                "
                                                required
                                            />
                                            <InputError
                                                :message="errors.starts_at"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Ends at
                                            </label>
                                            <Input
                                                name="ends_at"
                                                type="datetime-local"
                                                :default-value="
                                                    event.ends_at ?? ''
                                                "
                                            />
                                            <InputError
                                                :message="errors.ends_at"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Capacity
                                            </label>
                                            <Input
                                                name="capacity"
                                                type="number"
                                                min="1"
                                                :default-value="
                                                    event.capacity?.toString() ??
                                                    ''
                                                "
                                            />
                                            <InputError
                                                :message="errors.capacity"
                                            />
                                        </div>

                                        <div class="grid gap-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Meeting URL
                                            </label>
                                            <Input
                                                name="meeting_url"
                                                :default-value="
                                                    event.meeting_url ?? ''
                                                "
                                            />
                                            <InputError
                                                :message="errors.meeting_url"
                                            />
                                        </div>

                                        <div class="grid gap-2 md:col-span-2">
                                            <label
                                                :for="`edit-location-search-${event.id}`"
                                                class="text-sm font-medium"
                                            >
                                                Offline location
                                            </label>
                                            <input
                                                type="hidden"
                                                name="location"
                                                :value="
                                                    editLocationQuery[
                                                        event.id
                                                    ] ??
                                                    event.location ??
                                                    ''
                                                "
                                            />
                                            <input
                                                :id="`latitude-${event.id}`"
                                                type="hidden"
                                                name="latitude"
                                                :value="event.latitude ?? ''"
                                            />
                                            <input
                                                :id="`longitude-${event.id}`"
                                                type="hidden"
                                                name="longitude"
                                                :value="event.longitude ?? ''"
                                            />
                                            <div class="flex gap-2">
                                                <Input
                                                    :id="`edit-location-search-${event.id}`"
                                                    v-model="
                                                        editLocationQuery[
                                                            event.id
                                                        ]
                                                    "
                                                    :placeholder="
                                                        event.location ||
                                                        'Search venue, building, or address'
                                                    "
                                                />
                                                <Button
                                                    type="button"
                                                    variant="secondary"
                                                    :disabled="
                                                        editLocationSearching[
                                                            event.id
                                                        ]
                                                    "
                                                    @click="
                                                        searchEditLocation(
                                                            event.id,
                                                        )
                                                    "
                                                >
                                                    <Search class="size-4" />
                                                    Search
                                                </Button>
                                            </div>
                                            <InputError
                                                :message="errors.location"
                                            />
                                            <p
                                                v-if="
                                                    editLocationError[event.id]
                                                "
                                                class="text-xs text-destructive"
                                            >
                                                {{
                                                    editLocationError[event.id]
                                                }}
                                            </p>
                                            <ul
                                                v-if="
                                                    (
                                                        editLocationResults[
                                                            event.id
                                                        ] ?? []
                                                    ).length > 0
                                                "
                                                class="max-h-40 space-y-1 overflow-auto rounded-md border p-2"
                                            >
                                                <li
                                                    v-for="result in editLocationResults[
                                                        event.id
                                                    ]"
                                                    :key="`${event.id}-${result.display_name}`"
                                                >
                                                    <button
                                                        type="button"
                                                        class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                                        @click="
                                                            pickEditLocation(
                                                                event.id,
                                                                result,
                                                            )
                                                        "
                                                    >
                                                        {{
                                                            result.display_name
                                                        }}
                                                    </button>
                                                </li>
                                            </ul>
                                        </div>

                                        <div class="grid gap-2 md:col-span-2">
                                            <label
                                                class="text-sm font-medium"
                                            >
                                                Replace poster image
                                            </label>
                                            <Input
                                                name="poster"
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                            />
                                            <InputError
                                                :message="errors.poster"
                                            />
                                        </div>
                                    </div>

                                    <div
                                        v-if="event.poster_url"
                                        class="rounded-md border bg-muted/20 p-3"
                                    >
                                        <p class="mb-2 text-sm font-medium">
                                            Current poster
                                        </p>
                                        <img
                                            :src="event.poster_url"
                                            alt="Event poster"
                                            class="max-h-48 rounded-md border object-cover"
                                        />
                                    </div>

                                    <div class="flex flex-wrap gap-2">
                                        <Button
                                            type="submit"
                                            :disabled="processing"
                                        >
                                            Save changes
                                        </Button>
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            @click="
                                                deleteEvent(event.delete_url)
                                            "
                                        >
                                            <Trash2 class="size-4" />
                                            Delete event
                                        </Button>
                                    </div>
                                </Form>
                            </DialogContent>
                        </Dialog>
                    </div>
                </div>
            </div>

            <EmptyState
                v-else
                message="No events match this filter."
                class="mt-4"
            />
        </SectionCard>
    </div>
</template>
