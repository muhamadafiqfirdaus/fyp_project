<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import * as L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import 'leaflet/dist/leaflet.css';
import { computed, nextTick, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Posting = {
    id: number;
    type: 'job' | 'internship';
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    title: string;
    description: string;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    salary_min: number | null;
    salary_max: number | null;
    application_url: string | null;
    created_at: string | null;
    update_url: string;
    delete_url: string;
};

type Props = {
    postings: Posting[];
    store_url: string;
    status?: string | null;
};

type LocationSearchResult = {
    display_name: string;
    lat: string;
    lon: string;
};

const props = defineProps<Props>();
const pendingPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'pending'),
);
const approvedPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'approved'),
);
const rejectedPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'rejected'),
);

const editingId = ref<number | null>(null);

const createForm = useForm({
    type: 'job',
    title: '',
    description: '',
    location: '',
    latitude: '',
    longitude: '',
    salary_min: '',
    salary_max: '',
    application_url: '',
});

const editForm = useForm({
    type: 'job',
    title: '',
    description: '',
    location: '',
    latitude: '',
    longitude: '',
    salary_min: '',
    salary_max: '',
    application_url: '',
});

const submitCreate = () => {
    createForm.post(props.store_url, {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createForm.type = 'job';
            createLocationResults.value = [];
            createLocationError.value = null;
            createLocationQuery.value = '';

            if (createMarker) {
                createMap?.removeLayer(createMarker);
                createMarker = null;
            }
        },
    });
};

const startEdit = (posting: Posting) => {
    editingId.value = posting.id;
    editForm.type = posting.type;
    editForm.title = posting.title;
    editForm.description = posting.description;
    editForm.location = posting.location ?? '';
    editForm.latitude = posting.latitude?.toString() ?? '';
    editForm.longitude = posting.longitude?.toString() ?? '';
    editForm.salary_min = posting.salary_min?.toString() ?? '';
    editForm.salary_max = posting.salary_max?.toString() ?? '';
    editForm.application_url = posting.application_url ?? '';
    editForm.clearErrors();

    editLocationQuery.value = posting.location ?? '';
    editLocationResults.value = [];
    editLocationError.value = null;

    void nextTick(() => {
        initializeEditMap();

        if (posting.latitude !== null && posting.longitude !== null) {
            setEditPin(posting.latitude, posting.longitude);
        } else if (editMap && editMarker) {
            editMap.removeLayer(editMarker);
            editMarker = null;
            editMap.setView([3.139, 101.6869], 12);
        }
    });
};

const cancelEdit = () => {
    editingId.value = null;
    editForm.reset();
    editForm.clearErrors();
    editLocationResults.value = [];
    editLocationError.value = null;

    if (editMap && editMarker) {
        editMap.removeLayer(editMarker);
        editMarker = null;
        editMap.setView([3.139, 101.6869], 12);
    }
};

const submitEdit = (posting: Posting) => {
    editForm.patch(posting.update_url, {
        preserveScroll: true,
        onSuccess: () => {
            cancelEdit();
        },
    });
};

const deletePosting = (posting: Posting) => {
    router.delete(posting.delete_url, {
        preserveScroll: true,
    });
};

const formatPostingType = (type: Posting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

const formatSalaryRange = (
    salaryMin: Posting['salary_min'],
    salaryMax: Posting['salary_max'],
) => {
    if (salaryMin === null || salaryMax === null) {
        return '-';
    }

    return `RM ${salaryMin.toLocaleString()} - RM ${salaryMax.toLocaleString()} / month`;
};

const mapUrlForPosting = (posting: Posting) => {
    if (posting.latitude !== null && posting.longitude !== null) {
        return `https://www.google.com/maps/search/?api=1&query=${posting.latitude},${posting.longitude}`;
    }

    if (posting.location) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(posting.location)}`;
    }

    return null;
};

const normalizeLocationName = (value: string) => value.trim().slice(0, 255);

const createLocationQuery = ref('');
const createLocationResults = ref<LocationSearchResult[]>([]);
const createLocationSearching = ref(false);
const createLocationError = ref<string | null>(null);

const editLocationQuery = ref('');
const editLocationResults = ref<LocationSearchResult[]>([]);
const editLocationSearching = ref(false);
const editLocationError = ref<string | null>(null);

let createMap: L.Map | null = null;
let createMarker: L.Marker | null = null;
let editMap: L.Map | null = null;
let editMarker: L.Marker | null = null;

const setLeafletDefaultIcon = () => {
    L.Icon.Default.mergeOptions({
        iconRetinaUrl: markerIcon2x,
        iconUrl: markerIcon,
        shadowUrl: markerShadow,
    });
};

const setCreatePin = async (
    lat: number,
    lng: number,
    withReverseLookup = false,
) => {
    createForm.latitude = lat.toFixed(7);
    createForm.longitude = lng.toFixed(7);

    if (createMap) {
        if (createMarker) {
            createMarker.setLatLng([lat, lng]);
        } else {
            createMarker = L.marker([lat, lng]).addTo(createMap);
        }

        createMap.setView([lat, lng], 15);
    }

    if (withReverseLookup) {
        const resolvedAddress = await reverseLookupLocation(lat, lng);

        if (resolvedAddress) {
            const normalizedAddress = normalizeLocationName(resolvedAddress);
            createForm.location = normalizedAddress;
            createLocationQuery.value = normalizedAddress;
            createLocationError.value = null;
        }
    }
};

const setEditPin = async (
    lat: number,
    lng: number,
    withReverseLookup = false,
) => {
    editForm.latitude = lat.toFixed(7);
    editForm.longitude = lng.toFixed(7);

    if (editMap) {
        if (editMarker) {
            editMarker.setLatLng([lat, lng]);
        } else {
            editMarker = L.marker([lat, lng]).addTo(editMap);
        }

        editMap.setView([lat, lng], 15);
    }

    if (withReverseLookup) {
        const resolvedAddress = await reverseLookupLocation(lat, lng);

        if (resolvedAddress) {
            const normalizedAddress = normalizeLocationName(resolvedAddress);
            editForm.location = normalizedAddress;
            editLocationQuery.value = normalizedAddress;
            editLocationError.value = null;
        }
    }
};

const initializeCreateMap = () => {
    if (createMap) {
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
        void setCreatePin(event.latlng.lat, event.latlng.lng, true);
    });
};

const initializeEditMap = () => {
    const mapContainer = document.getElementById('edit-location-map');

    if (!mapContainer) {
        return;
    }

    if (editMap) {
        editMap.invalidateSize();

        return;
    }

    editMap = L.map(mapContainer).setView([3.139, 101.6869], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
    }).addTo(editMap);
    editMap.on('click', (event: L.LeafletMouseEvent) => {
        void setEditPin(event.latlng.lat, event.latlng.lng, true);
    });
};

const fetchLocations = async (query: string) => {
    const response = await fetch(
        `https://nominatim.openstreetmap.org/search?format=json&limit=5&q=${encodeURIComponent(query)}`,
        { headers: { Accept: 'application/json' } },
    );

    if (!response.ok) {
        throw new Error('Failed to search location.');
    }

    return (await response.json()) as LocationSearchResult[];
};

const reverseLookupLocation = async (lat: number, lng: number) => {
    const response = await fetch(
        `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}`,
        { headers: { Accept: 'application/json' } },
    );

    if (!response.ok) {
        return null;
    }

    const payload = (await response.json()) as { display_name?: string };

    return payload.display_name ?? null;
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
        createLocationResults.value = [];
        createLocationError.value =
            'Unable to search location right now. Please try again.';
    } finally {
        createLocationSearching.value = false;
    }
};

const pickCreateLocation = (result: LocationSearchResult) => {
    const lat = Number(result.lat);
    const lng = Number(result.lon);

    const normalizedAddress = normalizeLocationName(result.display_name);
    createForm.location = normalizedAddress;
    createLocationQuery.value = normalizedAddress;
    createLocationResults.value = [];
    createLocationError.value = null;

    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        void setCreatePin(lat, lng);
    }
};

const searchEditLocation = async () => {
    const query = editLocationQuery.value.trim();

    if (!query) {
        editLocationError.value = 'Please enter a location keyword first.';
        editLocationResults.value = [];

        return;
    }

    editLocationSearching.value = true;
    editLocationError.value = null;

    try {
        editLocationResults.value = await fetchLocations(query);

        if (editLocationResults.value.length === 0) {
            editLocationError.value = 'No matching location found.';
        }
    } catch {
        editLocationResults.value = [];
        editLocationError.value =
            'Unable to search location right now. Please try again.';
    } finally {
        editLocationSearching.value = false;
    }
};

const pickEditLocation = (result: LocationSearchResult) => {
    const lat = Number(result.lat);
    const lng = Number(result.lon);

    const normalizedAddress = normalizeLocationName(result.display_name);
    editForm.location = normalizedAddress;
    editLocationQuery.value = normalizedAddress;
    editLocationResults.value = [];
    editLocationError.value = null;

    if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
        void setEditPin(lat, lng);
    }
};

onMounted(async () => {
    setLeafletDefaultIcon();
    await nextTick();
    initializeCreateMap();
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My postings',
                href: '/dashboard',
            },
        ],
    },
});
</script>

<template>
    <Head title="My postings" />

    <div class="space-y-6 p-4">
        <Heading
            title="Job & internship postings"
            description="Create and manage your job and internship postings."
        />

        <div
            v-if="status"
            class="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700"
        >
            {{ status }}
        </div>

        <section class="rounded-lg border bg-card p-4 md:p-6">
            <h2 class="text-base font-medium">Create posting</h2>
            <form class="mt-4 grid gap-4" @submit.prevent="submitCreate">
                <div class="grid gap-2">
                    <Label for="type">Type</Label>
                    <select
                        id="type"
                        v-model="createForm.type"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="job">Full time</option>
                        <option value="internship">Internship</option>
                    </select>
                    <InputError :message="createForm.errors.type" />
                </div>

                <div class="grid gap-2">
                    <Label for="title">Title</Label>
                    <Input id="title" v-model="createForm.title" />
                    <InputError :message="createForm.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Description</Label>
                    <textarea
                        id="description"
                        v-model="createForm.description"
                        rows="5"
                        class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                    <InputError :message="createForm.errors.description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="grid gap-2 sm:col-span-2 lg:col-span-4">
                        <Label for="create_location_search"
                            >Search and pin location</Label
                        >
                        <Input
                            id="create_location_search"
                            v-model="createLocationQuery"
                            placeholder="Search office, building, or address"
                        />
                        <div class="flex gap-2">
                            <Button
                                type="button"
                                variant="secondary"
                                :disabled="createLocationSearching"
                                @click="searchCreateLocation"
                            >
                                Search
                            </Button>
                        </div>
                        <p
                            v-if="createLocationError"
                            class="text-xs text-destructive"
                        >
                            {{ createLocationError }}
                        </p>
                        <ul
                            v-if="createLocationResults.length > 0"
                            class="max-h-48 space-y-1 overflow-auto rounded-md border p-2"
                        >
                            <li
                                v-for="result in createLocationResults"
                                :key="result.display_name"
                            >
                                <button
                                    type="button"
                                    class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                    @click="pickCreateLocation(result)"
                                >
                                    {{ result.display_name }}
                                </button>
                            </li>
                        </ul>
                        <div
                            id="create-location-map"
                            class="h-72 rounded-md border"
                        />
                        <Input
                            id="location"
                            v-model="createForm.location"
                            placeholder="Selected address"
                        />
                        <InputError :message="createForm.errors.location" />
                        <InputError :message="createForm.errors.latitude" />
                        <InputError :message="createForm.errors.longitude" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="salary_min">Salary min (RM/month)</Label>
                        <Input
                            id="salary_min"
                            v-model="createForm.salary_min"
                            type="number"
                            min="0"
                        />
                        <InputError :message="createForm.errors.salary_min" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="salary_max">Salary max (RM/month)</Label>
                        <Input
                            id="salary_max"
                            v-model="createForm.salary_max"
                            type="number"
                            min="0"
                        />
                        <InputError :message="createForm.errors.salary_max" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="application_url">Application URL</Label>
                        <Input
                            id="application_url"
                            v-model="createForm.application_url"
                        />
                        <InputError
                            :message="createForm.errors.application_url"
                        />
                    </div>
                </div>

                <Button
                    type="submit"
                    class="w-full sm:w-auto"
                    :disabled="createForm.processing"
                >
                    Publish posting
                </Button>
            </form>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Under review</h2>
            <article
                v-for="posting in pendingPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ formatPostingType(posting.type) }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <a
                        v-if="mapUrlForPosting(posting)"
                        :href="mapUrlForPosting(posting) || ''"
                        target="_blank"
                        class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Open in map
                    </a>
                    <p class="text-sm">
                        <span class="font-medium">Salary:</span>
                        {{
                            formatSalaryRange(
                                posting.salary_min,
                                posting.salary_max,
                            )
                        }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            @click="startEdit(posting)"
                        >
                            Edit
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            @click="deletePosting(posting)"
                        >
                            Delete
                        </Button>
                    </div>
                </div>

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="grid gap-2 sm:col-span-2 lg:col-span-4">
                            <Label>Search and pin location</Label>
                            <Input
                                v-model="editLocationQuery"
                                placeholder="Search office, building, or address"
                            />
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    :disabled="editLocationSearching"
                                    @click="searchEditLocation"
                                >
                                    Search
                                </Button>
                            </div>
                            <p
                                v-if="editLocationError"
                                class="text-xs text-destructive"
                            >
                                {{ editLocationError }}
                            </p>
                            <ul
                                v-if="editLocationResults.length > 0"
                                class="max-h-48 space-y-1 overflow-auto rounded-md border p-2"
                            >
                                <li
                                    v-for="result in editLocationResults"
                                    :key="result.display_name"
                                >
                                    <button
                                        type="button"
                                        class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                        @click="pickEditLocation(result)"
                                    >
                                        {{ result.display_name }}
                                    </button>
                                </li>
                            </ul>
                            <div
                                id="edit-location-map"
                                class="h-72 rounded-md border"
                            />
                            <Input
                                v-model="editForm.location"
                                placeholder="Selected address"
                            />
                            <InputError :message="editForm.errors.location" />
                            <InputError :message="editForm.errors.latitude" />
                            <InputError :message="editForm.errors.longitude" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary min (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_min"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_min" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary max (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_max"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_max" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="editForm.processing"
                        >
                            Save changes
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="cancelEdit"
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </article>
            <div
                v-if="pendingPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No postings under review.
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Approved</h2>
            <article
                v-for="posting in approvedPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ formatPostingType(posting.type) }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <a
                        v-if="mapUrlForPosting(posting)"
                        :href="mapUrlForPosting(posting) || ''"
                        target="_blank"
                        class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Open in map
                    </a>
                    <p class="text-sm">
                        <span class="font-medium">Salary:</span>
                        {{
                            formatSalaryRange(
                                posting.salary_min,
                                posting.salary_max,
                            )
                        }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            @click="startEdit(posting)"
                        >
                            Edit
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            @click="deletePosting(posting)"
                        >
                            Delete
                        </Button>
                    </div>
                </div>

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="grid gap-2 sm:col-span-2 lg:col-span-4">
                            <Label>Search and pin location</Label>
                            <Input
                                v-model="editLocationQuery"
                                placeholder="Search office, building, or address"
                            />
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    :disabled="editLocationSearching"
                                    @click="searchEditLocation"
                                >
                                    Search
                                </Button>
                            </div>
                            <p
                                v-if="editLocationError"
                                class="text-xs text-destructive"
                            >
                                {{ editLocationError }}
                            </p>
                            <ul
                                v-if="editLocationResults.length > 0"
                                class="max-h-48 space-y-1 overflow-auto rounded-md border p-2"
                            >
                                <li
                                    v-for="result in editLocationResults"
                                    :key="result.display_name"
                                >
                                    <button
                                        type="button"
                                        class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                        @click="pickEditLocation(result)"
                                    >
                                        {{ result.display_name }}
                                    </button>
                                </li>
                            </ul>
                            <div
                                id="edit-location-map"
                                class="h-72 rounded-md border"
                            />
                            <Input
                                v-model="editForm.location"
                                placeholder="Selected address"
                            />
                            <InputError :message="editForm.errors.location" />
                            <InputError :message="editForm.errors.latitude" />
                            <InputError :message="editForm.errors.longitude" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary min (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_min"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_min" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary max (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_max"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_max" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="editForm.processing"
                        >
                            Save changes
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="cancelEdit"
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </article>
            <div
                v-if="approvedPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No approved postings yet.
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Rejected</h2>

            <article
                v-for="posting in rejectedPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ formatPostingType(posting.type) }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <a
                        v-if="mapUrlForPosting(posting)"
                        :href="mapUrlForPosting(posting) || ''"
                        target="_blank"
                        class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                    >
                        Open in map
                    </a>
                    <p class="text-sm">
                        <span class="font-medium">Salary:</span>
                        {{
                            formatSalaryRange(
                                posting.salary_min,
                                posting.salary_max,
                            )
                        }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <p
                        class="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive"
                    >
                        <span class="font-medium">Admin rejection reason:</span>
                        {{ posting.rejection_reason || 'No reason provided.' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
                            @click="startEdit(posting)"
                        >
                            Edit
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            @click="deletePosting(posting)"
                        >
                            Delete
                        </Button>
                    </div>
                </div>

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="grid gap-2 sm:col-span-2 lg:col-span-4">
                            <Label>Search and pin location</Label>
                            <Input
                                v-model="editLocationQuery"
                                placeholder="Search office, building, or address"
                            />
                            <div class="flex gap-2">
                                <Button
                                    type="button"
                                    variant="secondary"
                                    :disabled="editLocationSearching"
                                    @click="searchEditLocation"
                                >
                                    Search
                                </Button>
                            </div>
                            <p
                                v-if="editLocationError"
                                class="text-xs text-destructive"
                            >
                                {{ editLocationError }}
                            </p>
                            <ul
                                v-if="editLocationResults.length > 0"
                                class="max-h-48 space-y-1 overflow-auto rounded-md border p-2"
                            >
                                <li
                                    v-for="result in editLocationResults"
                                    :key="result.display_name"
                                >
                                    <button
                                        type="button"
                                        class="w-full rounded-sm px-2 py-1 text-left text-sm hover:bg-muted"
                                        @click="pickEditLocation(result)"
                                    >
                                        {{ result.display_name }}
                                    </button>
                                </li>
                            </ul>
                            <div
                                id="edit-location-map"
                                class="h-72 rounded-md border"
                            />
                            <Input
                                v-model="editForm.location"
                                placeholder="Selected address"
                            />
                            <InputError :message="editForm.errors.location" />
                            <InputError :message="editForm.errors.latitude" />
                            <InputError :message="editForm.errors.longitude" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary min (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_min"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_min" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary max (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_max"
                                type="number"
                                min="0"
                            />
                            <InputError :message="editForm.errors.salary_max" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
                            :disabled="editForm.processing"
                        >
                            Save changes
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="cancelEdit"
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </article>

            <div
                v-if="rejectedPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No rejected postings.
            </div>
        </section>
    </div>
</template>
