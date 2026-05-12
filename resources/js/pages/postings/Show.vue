<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BookmarkCheck,
    BriefcaseBusiness,
    MapPin,
    Wallet,
} from 'lucide-vue-next';

type Posting = {
    id: number;
    type: 'job' | 'internship';
    title: string;
    description: string;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    salary_min: number | null;
    salary_max: number | null;
    application_url: string | null;
    company_name: string | null;
    company_logo_url: string | null;
    created_at: string | null;
    expires_at: string | null;
    tracking_status: TrackingStatus | null;
    tracking_url: string;
    tracking_delete_url: string;
};

type TrackingStatus =
    | 'saved'
    | 'applied'
    | 'interview'
    | 'accepted'
    | 'rejected';
type TrackingFilter = '' | TrackingStatus;

const props = defineProps<{
    posting: Posting;
}>();

const trackingOptions: { label: string; value: TrackingStatus }[] = [
    { label: 'Saved', value: 'saved' },
    { label: 'Applied', value: 'applied' },
    { label: 'Interview', value: 'interview' },
    { label: 'Accepted', value: 'accepted' },
    { label: 'Rejected', value: 'rejected' },
];

const formatPostingType = (type: Posting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

const companyInitials = (name: string | null) => {
    const value = (name || 'Company').trim();

    return value
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');
};

const formatSalaryRange = (
    salaryMin: Posting['salary_min'],
    salaryMax: Posting['salary_max'],
) => {
    if (salaryMin === null || salaryMax === null) {
        return '-';
    }

    return `RM ${salaryMin.toLocaleString()} - RM ${salaryMax.toLocaleString()} / month`;
};

const mapUrl = () => {
    if (props.posting.latitude !== null && props.posting.longitude !== null) {
        return `https://www.google.com/maps/search/?api=1&query=${props.posting.latitude},${props.posting.longitude}`;
    }

    if (props.posting.location) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(props.posting.location)}`;
    }

    return null;
};

const formatExpiresAt = (value: Posting['expires_at']) => {
    if (!value) {
        return 'Active listing';
    }

    return `Expires on ${new Date(value).toLocaleDateString()}`;
};

const updateTracking = (status: TrackingFilter) => {
    if (status === '') {
        router.delete(props.posting.tracking_delete_url, {
            preserveScroll: true,
        });

        return;
    }

    router.post(
        props.posting.tracking_url,
        {
            status,
        },
        {
            preserveScroll: true,
        },
    );
};

const updateTrackingFromSelect = (event: Event) => {
    const status = (event.target as HTMLSelectElement).value as TrackingFilter;

    updateTracking(status);
};

const openApplication = () => {
    if (!props.posting.application_url) {
        return;
    }

    if (
        props.posting.tracking_status === null ||
        props.posting.tracking_status === 'saved'
    ) {
        updateTracking('applied');
    }

    window.open(props.posting.application_url, '_blank', 'noopener,noreferrer');
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Jobs & internships',
                href: '/postings',
            },
            {
                title: 'Details',
                href: '',
            },
        ],
    },
});
</script>

<template>
    <Head :title="posting.title" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6">
        <Link
            href="/postings"
            class="inline-flex items-center gap-2 text-sm text-muted-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to listings
        </Link>

        <section
            class="rounded-lg border border-border bg-card px-5 py-5 shadow-sm md:px-6"
        >
            <div
                class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex min-w-0 items-start gap-4">
                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-secondary"
                    >
                        <img
                            v-if="posting.company_logo_url"
                            :src="posting.company_logo_url"
                            alt="Company logo"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="text-base font-semibold tracking-wide text-secondary-foreground"
                        >
                            {{ companyInitials(posting.company_name) }}
                        </span>
                    </div>

                    <div class="min-w-0 space-y-2">
                        <div class="space-y-1">
                            <h1
                                class="text-xl leading-tight font-semibold md:text-2xl"
                            >
                                {{ posting.title }}
                            </h1>
                            <p
                                class="text-sm font-medium text-muted-foreground"
                            >
                                {{
                                    posting.company_name ||
                                    'Company not specified'
                                }}
                            </p>
                        </div>

                        <div
                            class="grid gap-4 pt-1 text-sm text-muted-foreground sm:grid-cols-2 xl:grid-cols-4"
                        >
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    <Wallet class="size-3.5 text-primary" />
                                    Salary range
                                </p>
                                <p class="font-medium text-foreground">
                                    {{
                                        formatSalaryRange(
                                            posting.salary_min,
                                            posting.salary_max,
                                        )
                                    }}
                                </p>
                            </div>
                            <a
                                v-if="mapUrl()"
                                :href="mapUrl() || ''"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="space-y-1.5"
                            >
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    <MapPin class="size-3.5 text-primary" />
                                    Location
                                </p>
                                <p class="font-medium text-foreground">
                                    {{
                                        posting.location ||
                                        'Location not specified'
                                    }}
                                </p>
                            </a>
                            <div v-else class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    <MapPin class="size-3.5 text-primary" />
                                    Location
                                </p>
                                <p class="font-medium text-foreground">
                                    {{
                                        posting.location ||
                                        'Location not specified'
                                    }}
                                </p>
                            </div>
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    <BriefcaseBusiness
                                        class="size-3.5 text-primary"
                                    />
                                    Job type
                                </p>
                                <p class="font-medium text-foreground">
                                    {{ formatPostingType(posting.type) }}
                                </p>
                            </div>
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-muted-foreground uppercase"
                                >
                                    Posting validity
                                </p>
                                <p class="font-medium text-foreground">
                                    {{ formatExpiresAt(posting.expires_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid shrink-0 gap-3 sm:grid-cols-[220px_auto]">
                    <div
                        class="flex h-10 items-center gap-2 rounded-md border border-border bg-background px-3"
                    >
                        <BookmarkCheck class="size-4 text-primary" />
                        <label for="posting-tracking" class="sr-only">
                            Application status
                        </label>
                        <select
                            id="posting-tracking"
                            :value="posting.tracking_status ?? ''"
                            class="h-full min-w-0 flex-1 bg-transparent text-sm font-medium text-foreground outline-none"
                            @change="updateTrackingFromSelect"
                        >
                            <option value="">Not saved</option>
                            <option
                                v-for="option in trackingOptions"
                                :key="option.value"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                    <a
                        v-if="posting.application_url"
                        :href="posting.application_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-medium text-primary-foreground"
                        @click.prevent="openApplication"
                    >
                        Apply now
                    </a>
                    <Link
                        v-else
                        href="/postings"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-medium text-primary-foreground"
                    >
                        Back to listings
                    </Link>
                </div>
            </div>
        </section>

        <section class="rounded-lg border border-border bg-card p-6 shadow-sm">
            <div class="space-y-4">
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-muted-foreground">
                        Job Description
                    </p>
                    <h2 class="text-lg font-semibold">About this role</h2>
                </div>

                <p
                    class="text-sm leading-7 whitespace-pre-wrap text-muted-foreground"
                >
                    {{ posting.description }}
                </p>
            </div>
        </section>
    </div>
</template>
