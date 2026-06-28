<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BriefcaseBusiness,
    CalendarDays,
    MapPin,
    MessageCircle,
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
    company_description: string | null;
    company_logo_url: string | null;
    shared_by: {
        name: string;
        job_title: string | null;
        company: string | null;
        graduation_year: number | null;
    } | null;
    created_at: string | null;
    expires_at: string | null;
};

const props = defineProps<{
    posting: Posting;
}>();

const startMessage = () => {
    router.post('/messages/start', {
        context_type: 'posting',
        posting_id: props.posting.id,
    });
};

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

const formatPostedAt = (value: Posting['created_at']) => {
    if (!value) {
        return 'Recently posted';
    }

    const date = new Date(value);
    const diffMs = Date.now() - date.getTime();
    const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

    if (diffDays <= 0) {
        return 'Posted today';
    }

    if (diffDays === 1) {
        return 'Posted 1 day ago';
    }

    if (diffDays < 30) {
        return `Posted ${diffDays} days ago`;
    }

    return `Posted on ${date.toLocaleDateString()}`;
};

const formatSharerRole = (posting: Posting) => {
    if (!posting.shared_by) {
        return null;
    }

    return [posting.shared_by.job_title, posting.shared_by.company]
        .filter(Boolean)
        .join(' at ');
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
                                    <CalendarDays
                                        class="size-3.5 text-primary"
                                    />
                                    Posted
                                </p>
                                <p class="font-medium text-foreground">
                                    {{ formatPostedAt(posting.created_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-3">
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-border bg-background px-5 text-sm font-medium text-foreground"
                        @click="startMessage"
                    >
                        <MessageCircle class="size-4" />
                        {{
                            posting.shared_by
                                ? 'Message alumni'
                                : 'Message employer'
                        }}
                    </button>
                    <a
                        v-if="posting.application_url"
                        :href="posting.application_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-5 text-sm font-medium text-primary-foreground"
                    >
                        Apply now
                    </a>
                </div>
            </div>
        </section>

        <section
            v-if="posting.shared_by"
            class="rounded-lg border border-border bg-card p-6 shadow-sm"
        >
            <div class="space-y-2">
                <p class="text-sm font-semibold text-muted-foreground">
                    Alumni shared opportunity
                </p>
                <h2 class="text-lg font-semibold">
                    Shared by {{ posting.shared_by.name }}
                </h2>
                <p
                    v-if="formatSharerRole(posting)"
                    class="text-sm text-muted-foreground"
                >
                    {{ formatSharerRole(posting) }}
                </p>
                <p
                    v-if="posting.shared_by.graduation_year"
                    class="text-sm text-muted-foreground"
                >
                    MMU Alumni, Class of
                    {{ posting.shared_by.graduation_year }}
                </p>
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

                <div
                    class="rich-content text-sm text-foreground"
                    v-html="posting.description"
                />
            </div>
        </section>

        <section
            v-if="posting.company_description"
            class="rounded-lg border border-border bg-card p-6 shadow-sm"
        >
            <div class="space-y-4">
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-muted-foreground">
                        Company
                    </p>
                    <h2 class="text-lg font-semibold">About the company</h2>
                </div>

                <p
                    class="text-sm leading-7 whitespace-pre-wrap text-foreground"
                >
                    {{ posting.company_description }}
                </p>
            </div>
        </section>
    </div>
</template>
