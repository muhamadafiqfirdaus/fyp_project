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
import { PageHeader, SectionCard } from '@/components/patterns';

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

    <div class="flex h-full flex-1 flex-col gap-6 overflow-x-auto p-6">
        <Link
            href="/postings"
            class="inline-flex items-center gap-2 text-sm text-muted-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to listings
        </Link>

        <PageHeader
            :eyebrow="formatPostingType(posting.type)"
            :title="posting.title"
            :subtitle="posting.company_name || 'Company not specified'"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex h-9 items-center justify-center gap-2 rounded-md border border-border bg-background px-4 text-sm font-medium text-foreground transition-colors hover:bg-secondary"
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
                    class="inline-flex h-9 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    Apply now
                </a>
            </template>
        </PageHeader>

        <SectionCard title="Details">
            <div class="flex items-start gap-4">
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

                <div
                    class="grid gap-4 pt-1 text-sm text-muted-foreground sm:grid-cols-2 xl:grid-cols-4"
                >
                    <div class="space-y-1.5">
                        <p
                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground"
                        >
                            <Wallet class="size-3.5 text-muted-foreground" />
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
                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground"
                        >
                            <MapPin class="size-3.5 text-muted-foreground" />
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
                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground"
                        >
                            <MapPin class="size-3.5 text-muted-foreground" />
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
                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground"
                        >
                            <BriefcaseBusiness
                                class="size-3.5 text-muted-foreground"
                            />
                            Job type
                        </p>
                        <p class="font-medium text-foreground">
                            {{ formatPostingType(posting.type) }}
                        </p>
                    </div>
                    <div class="space-y-1.5">
                        <p
                            class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide text-muted-foreground"
                        >
                            <CalendarDays
                                class="size-3.5 text-muted-foreground"
                            />
                            Posted
                        </p>
                        <p class="font-medium text-foreground">
                            {{ formatPostedAt(posting.created_at) }}
                        </p>
                    </div>
                </div>
            </div>
        </SectionCard>

        <SectionCard
            v-if="posting.shared_by"
            title="Shared by alumni"
        >
            <div class="space-y-2 text-sm">
                <p class="font-semibold text-foreground">
                    {{ posting.shared_by.name }}
                </p>
                <p
                    v-if="formatSharerRole(posting)"
                    class="text-muted-foreground"
                >
                    {{ formatSharerRole(posting) }}
                </p>
                <p
                    v-if="posting.shared_by.graduation_year"
                    class="text-muted-foreground"
                >
                    MMU Alumni, Class of
                    {{ posting.shared_by.graduation_year }}
                </p>
            </div>
        </SectionCard>

        <SectionCard title="About this role">
            <div
                class="rich-content text-sm text-foreground"
                v-html="posting.description"
            />
        </SectionCard>

        <SectionCard
            v-if="posting.company_description"
            title="About the company"
        >
            <p
                class="text-sm leading-7 whitespace-pre-wrap text-foreground"
            >
                {{ posting.company_description }}
            </p>
        </SectionCard>
    </div>
</template>
