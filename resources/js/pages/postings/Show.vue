<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, ArrowUpRight, Building2, MapPin, Wallet } from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';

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
};

const props = defineProps<{
    posting: Posting;
}>();

const formatPostingType = (type: Posting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

const postingTypeVariant = (type: Posting['type']) =>
    type === 'job' ? 'default' : 'secondary';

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

    <div class="fade-in-up flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6">
        <section class="surface-card p-6 md:p-7">
            <Link
                href="/postings"
                class="inline-flex items-center gap-2 text-sm text-muted-foreground transition hover:text-foreground"
            >
                <ArrowLeft class="size-4" />
                Back to listings
            </Link>
            <Heading :title="posting.title" description="Job & internship details" />

            <div class="mt-4 flex flex-wrap items-center gap-2">
                <Badge :variant="postingTypeVariant(posting.type)" class="capitalize">
                    {{ formatPostingType(posting.type) }}
                </Badge>
                <span class="rounded-full border border-border/80 bg-card/80 px-3 py-1 text-xs">
                    {{ posting.company_name || 'Company not specified' }}
                </span>
            </div>
        </section>

        <section class="grid gap-4 lg:grid-cols-3">
            <article class="surface-card space-y-5 p-5 lg:col-span-2">
                <div class="grid gap-3 rounded-lg border border-border/70 bg-secondary/30 p-4 text-sm md:grid-cols-2">
                    <p class="flex items-center gap-2">
                        <Building2 class="size-4 text-primary" />
                        <span>{{ posting.company_name || 'Company not specified' }}</span>
                    </p>
                    <p class="flex items-center gap-2">
                        <MapPin class="size-4 text-primary" />
                        <span>{{ posting.location || 'Location not specified' }}</span>
                    </p>
                    <p class="flex items-center gap-2 md:col-span-2">
                        <Wallet class="size-4 text-primary" />
                        <span>{{ formatSalaryRange(posting.salary_min, posting.salary_max) }}</span>
                    </p>
                </div>

                <div class="space-y-2">
                    <h2 class="text-base font-semibold">Description</h2>
                    <p class="whitespace-pre-wrap text-sm leading-relaxed text-muted-foreground">
                        {{ posting.description }}
                    </p>
                </div>
            </article>

            <aside class="surface-card h-fit p-5 lg:sticky lg:top-20">
                <div
                    v-if="posting.company_logo_url"
                    class="mb-4 h-14 w-14 overflow-hidden rounded-lg border bg-background"
                >
                    <img
                        :src="posting.company_logo_url"
                        alt="Company logo"
                        class="h-full w-full object-cover"
                    />
                </div>

                <h2 class="text-base font-semibold">Apply & access</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Use the links below to continue your application.
                </p>

                <div class="mt-4 space-y-2">
                    <a
                        v-if="posting.application_url"
                        :href="posting.application_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-primary-foreground transition hover:opacity-95"
                    >
                        Apply now
                        <ArrowUpRight class="size-4" />
                    </a>
                    <p v-else class="text-sm text-muted-foreground">
                        Application URL is not provided.
                    </p>

                    <a
                        v-if="mapUrl()"
                        :href="mapUrl() || ''"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-border bg-card px-4 py-2 text-sm font-medium transition hover:bg-secondary/60"
                    >
                        Open in map
                    </a>
                </div>
            </aside>
        </section>
    </div>
</template>
