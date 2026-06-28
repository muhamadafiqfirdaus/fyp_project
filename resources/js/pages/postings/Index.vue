<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { MapPin, Search, Wallet } from 'lucide-vue-next';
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
    shared_by: {
        name: string;
        job_title: string | null;
        company: string | null;
        graduation_year: number | null;
    } | null;
    created_at: string | null;
    expires_at: string | null;
    show_url: string;
};

type PostingTypeFilter = '' | 'job' | 'internship';

const props = defineProps<{
    postings: Posting[];
    pagination: {
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        from: number | null;
        to: number | null;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search: string;
        location: string;
        type: PostingTypeFilter;
    };
}>();

const searchForm = useForm({
    search: props.filters.search ?? '',
    location: props.filters.location ?? '',
    type: props.filters.type ?? '',
});

const submitSearch = () => {
    router.get(
        '/postings',
        {
            search: searchForm.search || undefined,
            location: searchForm.location || undefined,
            type: searchForm.type || undefined,
        },
        {
            preserveState: true,
            replace: true,
        },
    );
};

const clearSearch = () => {
    searchForm.search = '';
    searchForm.location = '';
    searchForm.type = '';
    submitSearch();
};

const setPostingType = (type: PostingTypeFilter) => {
    searchForm.type = type;
    submitSearch();
};

const formatPostingType = (type: Posting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

const postingTypeVariant = (type: Posting['type']) =>
    type === 'job' ? 'default' : 'secondary';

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
        ],
    },
});
</script>

<template>
    <Head title="Jobs & internships" />

    <div class="flex h-full flex-1 flex-col gap-5 overflow-x-auto p-5 md:p-6">
        <div
            class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
            <Heading
                title="Jobs & internships"
                description="Find active jobs and internships by title, company, location, and type."
            />
            <p class="text-sm text-muted-foreground">
                {{ pagination.total }} postings found
            </p>
        </div>

        <section>
            <form class="flex flex-col gap-4" @submit.prevent="submitSearch">
                <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
                    <div class="grid w-full max-w-sm gap-2">
                        <label for="search" class="text-sm font-medium"
                            >Search jobs & internships</label
                        >
                        <Input
                            id="search"
                            v-model="searchForm.search"
                            placeholder="Search title or company"
                        />
                    </div>

                    <div class="grid w-full max-w-xs gap-2">
                        <label for="location" class="text-sm font-medium"
                            >Location</label
                        >
                        <Input
                            id="location"
                            v-model="searchForm.location"
                            placeholder="Search location"
                        />
                    </div>
                    <div class="flex gap-2">
                        <Button type="submit" class="gap-2">
                            <Search class="size-4" />
                            Search
                        </Button>
                        <Button
                            type="button"
                            variant="secondary"
                            @click="clearSearch"
                            >Clear</Button
                        >
                    </div>

                    <div
                        class="grid w-full max-w-lg gap-2 xl:ml-auto xl:max-w-md"
                    >
                        <p class="text-sm font-medium">Type</p>
                        <div
                            class="grid gap-2 rounded-md bg-muted p-1 sm:grid-cols-3"
                        >
                            <button
                                type="button"
                                class="rounded-sm px-3 py-2 text-sm font-medium"
                                :class="
                                    searchForm.type === ''
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground'
                                "
                                @click="setPostingType('')"
                            >
                                All
                            </button>
                            <button
                                type="button"
                                class="rounded-sm px-3 py-2 text-sm font-medium"
                                :class="
                                    searchForm.type === 'job'
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground'
                                "
                                @click="setPostingType('job')"
                            >
                                Full time
                            </button>
                            <button
                                type="button"
                                class="rounded-sm px-3 py-2 text-sm font-medium"
                                :class="
                                    searchForm.type === 'internship'
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground'
                                "
                                @click="setPostingType('internship')"
                            >
                                Internship
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="posting in postings"
                :key="posting.id"
                class="interactive-card group flex h-full flex-col gap-5 rounded-lg border p-5 shadow-sm md:p-6"
            >
                <div class="flex items-start justify-between gap-4">
                    <div
                        class="flex h-12 w-12 shrink-0 items-center justify-center overflow-hidden rounded-md border border-border bg-secondary"
                    >
                        <img
                            v-if="posting.company_logo_url"
                            :src="posting.company_logo_url"
                            alt="Company logo"
                            class="h-full w-full object-cover"
                        />
                        <span
                            v-else
                            class="text-sm font-semibold tracking-wide text-secondary-foreground"
                        >
                            {{ companyInitials(posting.company_name) }}
                        </span>
                    </div>
                    <Badge
                        :variant="postingTypeVariant(posting.type)"
                        class="rounded-md border border-border bg-secondary px-2.5 py-1 text-[11px] font-medium tracking-normal text-secondary-foreground capitalize"
                    >
                        {{ formatPostingType(posting.type) }}
                    </Badge>
                </div>

                <div class="space-y-1.5">
                    <div class="space-y-1">
                        <p
                            class="line-clamp-1 text-sm font-medium text-muted-foreground"
                        >
                            {{
                                posting.company_name || 'Company not specified'
                            }}
                        </p>
                        <h2
                            class="line-clamp-2 text-xl leading-tight font-semibold text-foreground"
                        >
                            {{ posting.title }}
                        </h2>
                    </div>
                    <p class="text-xs text-muted-foreground">
                        {{ formatPostedAt(posting.created_at) }}
                    </p>
                    <p class="text-xs text-muted-foreground">
                        {{ formatExpiresAt(posting.expires_at) }}
                    </p>
                    <p
                        v-if="posting.shared_by"
                        class="text-xs font-medium text-primary"
                    >
                        Shared by alumni: {{ posting.shared_by.name }}
                    </p>
                </div>

                <div
                    class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm text-muted-foreground"
                >
                    <p class="inline-flex items-center gap-1.5">
                        <MapPin
                            class="interactive-icon size-4 text-muted-foreground transition-colors"
                        />
                        <span>{{
                            posting.location || 'Location not specified'
                        }}</span>
                    </p>
                    <p class="inline-flex items-center gap-1.5">
                        <Wallet
                            class="interactive-icon size-4 text-muted-foreground transition-colors"
                        />
                        <span>{{
                            formatSalaryRange(
                                posting.salary_min,
                                posting.salary_max,
                            )
                        }}</span>
                    </p>
                </div>

                <div
                    class="rich-content rich-content-compact line-clamp-3 text-sm text-muted-foreground"
                    v-html="posting.description"
                />

                <div class="mt-auto flex items-center gap-3 pt-1">
                    <a
                        v-if="posting.application_url"
                        :href="posting.application_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 flex-1 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                    >
                        Apply now
                    </a>
                    <Link
                        v-else
                        :href="posting.show_url"
                        class="inline-flex h-10 flex-1 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                    >
                        View details
                    </Link>
                    <Link
                        v-if="posting.application_url"
                        :href="posting.show_url"
                        class="inline-flex h-10 items-center justify-center rounded-md border border-border bg-background px-4 text-sm font-medium text-foreground"
                    >
                        See details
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

        <nav
            v-if="pagination.last_page > 1"
            class="flex flex-col gap-3 border-t border-border pt-2 text-sm text-muted-foreground sm:flex-row sm:items-center sm:justify-between"
            aria-label="Postings pagination"
        >
            <p>
                Showing {{ pagination.from }} to {{ pagination.to }} of
                {{ pagination.total }} postings
            </p>
            <div class="flex items-center gap-2">
                <Link
                    v-if="pagination.prev_page_url"
                    :href="pagination.prev_page_url"
                    preserve-scroll
                    class="inline-flex h-10 items-center justify-center rounded-md border border-border px-4 font-medium text-foreground"
                >
                    Previous
                </Link>
                <span
                    v-else
                    class="inline-flex h-10 items-center justify-center rounded-md border border-border px-4 font-medium opacity-45"
                >
                    Previous
                </span>
                <Link
                    v-if="pagination.next_page_url"
                    :href="pagination.next_page_url"
                    preserve-scroll
                    class="inline-flex h-10 items-center justify-center rounded-md border border-border px-4 font-medium text-foreground"
                >
                    Next
                </Link>
                <span
                    v-else
                    class="inline-flex h-10 items-center justify-center rounded-md border border-border px-4 font-medium opacity-45"
                >
                    Next
                </span>
            </div>
        </nav>
    </div>
</template>
