<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BriefcaseBusiness,
    Building2,
    GraduationCap,
    MapPin,
    Search,
} from 'lucide-vue-next';
import Heading from '@/components/Heading.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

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
    show_url: string;
};

const props = defineProps<{
    postings: Posting[];
    filters: {
        search: string;
    };
}>();

const searchForm = useForm({
    search: props.filters.search ?? '',
});

const submitSearch = () => {
    router.get(
        '/postings',
        { search: searchForm.search || undefined },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const clearSearch = () => {
    searchForm.search = '';
    submitSearch();
};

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

const mapUrlForPosting = (posting: Posting) => {
    if (posting.latitude !== null && posting.longitude !== null) {
        return `https://www.google.com/maps/search/?api=1&query=${posting.latitude},${posting.longitude}`;
    }

    if (posting.location) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(posting.location)}`;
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
        ],
    },
});
</script>

<template>
    <Head title="Jobs & internships" />

    <div class="fade-in-up flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6">
        <section class="surface-card relative overflow-hidden p-6 md:p-7">
            <div class="pointer-events-none absolute -top-10 right-0 h-44 w-44 rounded-full bg-primary/15 blur-3xl"></div>
            <Heading
                title="Jobs & internships"
                description="Explore opportunities shared by employers and alumni partners."
            />
        </section>

        <section class="surface-card p-4 md:p-5">
            <form
                class="flex flex-col gap-3 sm:flex-row sm:items-end"
                @submit.prevent="submitSearch"
            >
                <div class="grid flex-1 gap-2">
                    <label for="search" class="text-sm font-medium">Search jobs & internships</label>
                    <Input
                        id="search"
                        v-model="searchForm.search"
                        placeholder="Search title, company, location, or keyword"
                    />
                </div>
                <div class="flex gap-2">
                    <Button type="submit" class="gap-2">
                        <Search class="size-4" />
                        Search
                    </Button>
                    <Button type="button" variant="secondary" @click="clearSearch">Clear</Button>
                </div>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="posting in postings"
                :key="posting.id"
                class="surface-card flex flex-col gap-4 p-5 transition hover:border-primary/40"
            >
                <div class="flex items-start justify-between gap-3">
                    <div
                        v-if="posting.company_logo_url"
                        class="h-11 w-11 shrink-0 overflow-hidden rounded-lg border bg-background"
                    >
                        <img
                            :src="posting.company_logo_url"
                            alt="Company logo"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <div class="min-w-0 flex-1">
                        <h2 class="line-clamp-2 text-base font-semibold leading-snug">
                            {{ posting.title }}
                        </h2>
                        <p class="mt-1 text-xs text-muted-foreground">
                            {{ formatPostedAt(posting.created_at) }}
                        </p>
                    </div>
                    <Badge :variant="postingTypeVariant(posting.type)" class="capitalize">
                        {{ formatPostingType(posting.type) }}
                    </Badge>
                </div>

                <p class="text-sm text-muted-foreground">
                        {{ posting.description }}
                </p>

                <div class="grid gap-2 rounded-lg border border-border/70 bg-secondary/30 p-3 text-sm">
                    <p class="flex items-center gap-2">
                        <Building2 class="size-4 text-primary" />
                        <span>{{ posting.company_name || 'Company not specified' }}</span>
                    </p>
                    <p class="flex items-center gap-2">
                        <MapPin class="size-4 text-primary" />
                        <span>{{ posting.location || 'Location not specified' }}</span>
                    </p>
                    <p class="flex items-center gap-2">
                        <component :is="posting.type === 'job' ? BriefcaseBusiness : GraduationCap" class="size-4 text-primary" />
                        <span>{{ formatSalaryRange(posting.salary_min, posting.salary_max) }}</span>
                    </p>
                </div>

                <div class="mt-auto flex items-center justify-between gap-3">
                    <a
                        v-if="mapUrlForPosting(posting)"
                        :href="mapUrlForPosting(posting) || ''"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center text-sm font-medium text-muted-foreground transition hover:text-foreground"
                    >
                        Open map
                    </a>
                    <Link
                        :href="posting.show_url"
                        class="inline-flex items-center gap-1 text-sm font-semibold text-primary"
                    >
                        View details
                        <ArrowUpRight class="size-4" />
                    </Link>
                </div>
            </article>

            <div
                v-if="postings.length === 0"
                class="surface-card col-span-full border-dashed p-10 text-center"
            >
                <p class="text-base font-semibold">No postings found</p>
                <p class="mt-1 text-sm text-muted-foreground">
                    Try a broader keyword or clear your search filter.
                </p>
            </div>
        </section>
    </div>
</template>
