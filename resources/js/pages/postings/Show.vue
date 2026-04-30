<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, BriefcaseBusiness, MapPin, Wallet } from 'lucide-vue-next';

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
};

const props = defineProps<{
    posting: Posting;
}>();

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
            class="rounded-lg border border-white/10 bg-[#181d34] px-5 py-5 text-white shadow-[0_22px_60px_-35px_rgba(8,12,30,0.95)] md:px-6"
        >
            <div
                class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between"
            >
                <div class="flex min-w-0 items-start gap-4">
                    <div
                        class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-white/8 ring-1 ring-white/10"
                    >
                        <img
                            v-if="posting.company_logo_url"
                            :src="posting.company_logo_url"
                            alt="Company logo"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="text-base font-semibold tracking-wide text-white"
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
                            <p class="text-sm font-medium text-slate-300">
                                {{
                                    posting.company_name ||
                                    'Company not specified'
                                }}
                            </p>
                        </div>

                        <div
                            class="grid gap-4 pt-1 text-sm text-slate-300 sm:grid-cols-2 xl:grid-cols-4"
                        >
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase"
                                >
                                    <Wallet class="size-3.5 text-primary/80" />
                                    Salary range
                                </p>
                                <p class="font-medium text-white">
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
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase"
                                >
                                    <MapPin class="size-3.5 text-primary/80" />
                                    Location
                                </p>
                                <p class="font-medium text-white">
                                    {{
                                        posting.location ||
                                        'Location not specified'
                                    }}
                                </p>
                            </a>
                            <div v-else class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase"
                                >
                                    <MapPin class="size-3.5 text-primary/80" />
                                    Location
                                </p>
                                <p class="font-medium text-white">
                                    {{
                                        posting.location ||
                                        'Location not specified'
                                    }}
                                </p>
                            </div>
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase"
                                >
                                    <BriefcaseBusiness
                                        class="size-3.5 text-primary/80"
                                    />
                                    Job type
                                </p>
                                <p class="font-medium text-white">
                                    {{ formatPostingType(posting.type) }}
                                </p>
                            </div>
                            <div class="space-y-1.5">
                                <p
                                    class="inline-flex items-center gap-1.5 text-[11px] font-semibold tracking-wide text-slate-400 uppercase"
                                >
                                    Posting validity
                                </p>
                                <p class="font-medium text-white">
                                    {{ formatExpiresAt(posting.expires_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-3">
                    <a
                        v-if="posting.application_url"
                        :href="posting.application_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-12 items-center justify-center rounded-xl bg-primary px-6 text-sm font-semibold text-primary-foreground"
                    >
                        Apply now
                    </a>
                    <Link
                        v-else
                        href="/postings"
                        class="inline-flex h-12 items-center justify-center rounded-xl bg-primary px-6 text-sm font-semibold text-primary-foreground"
                    >
                        Back to listings
                    </Link>
                </div>
            </div>
        </section>

        <section
            class="rounded-lg border border-white/10 bg-[#181d34] p-6 text-white shadow-[0_22px_60px_-35px_rgba(8,12,30,0.95)]"
        >
            <div class="space-y-4">
                <div class="space-y-1">
                    <p class="text-sm font-semibold text-slate-400">
                        Job Description
                    </p>
                    <h2 class="text-lg font-semibold">About this role</h2>
                </div>

                <p class="text-sm leading-7 whitespace-pre-wrap text-slate-300">
                    {{ posting.description }}
                </p>
            </div>
        </section>
    </div>
</template>
