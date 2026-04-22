<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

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

    <div class="space-y-6 p-4">
        <Heading
            :title="posting.title"
            description="Job & internship details"
        />

        <section class="rounded-lg border bg-card p-4 md:p-6">
            <div class="mb-4 flex flex-wrap items-center gap-2">
                <div
                    v-if="posting.company_logo_url"
                    class="h-12 w-12 overflow-hidden rounded-md border bg-background"
                >
                    <img
                        :src="posting.company_logo_url"
                        alt="Company logo"
                        class="h-full w-full object-cover"
                    />
                </div>
                <span
                    class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                >
                    {{ formatPostingType(posting.type) }}
                </span>
                <span class="text-sm text-muted-foreground">
                    {{ posting.company_name || 'Company not specified' }}
                </span>
            </div>

            <div class="space-y-3 text-sm">
                <p>
                    <span class="font-medium">Location:</span>
                    {{ posting.location || '-' }}
                </p>
                <p>
                    <span class="font-medium">Salary:</span>
                    {{
                        formatSalaryRange(
                            posting.salary_min,
                            posting.salary_max,
                        )
                    }}
                </p>
                <div class="space-y-1">
                    <p class="font-medium">Description</p>
                    <p class="whitespace-pre-wrap text-muted-foreground">
                        {{ posting.description }}
                    </p>
                </div>
                <p>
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
            </div>

            <div v-if="mapUrl()" class="mt-4">
                <a
                    :href="mapUrl() || ''"
                    target="_blank"
                    class="inline-flex text-sm font-medium text-primary underline underline-offset-4"
                >
                    Open in map
                </a>
            </div>

            <div class="mt-6">
                <Link
                    href="/postings"
                    class="text-sm font-medium text-primary underline underline-offset-4"
                >
                    Back to listings
                </Link>
            </div>
        </section>
    </div>
</template>
