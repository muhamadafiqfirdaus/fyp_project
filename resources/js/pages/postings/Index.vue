<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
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

    <div class="space-y-6 p-4">
        <Heading
            title="Jobs & internships"
            description="Browse opportunities shared by employers."
        />

        <section class="rounded-lg border bg-card p-4 md:p-5">
            <form
                class="flex flex-col gap-3 sm:flex-row sm:items-end"
                @submit.prevent="submitSearch"
            >
                <div class="grid flex-1 gap-2">
                    <label for="search" class="text-sm font-medium"
                        >Search jobs & internships</label
                    >
                    <Input
                        id="search"
                        v-model="searchForm.search"
                        placeholder="Search title, company, location, or keyword"
                    />
                </div>
                <div class="flex gap-2">
                    <Button type="submit">Search</Button>
                    <Button
                        type="button"
                        variant="secondary"
                        @click="clearSearch"
                        >Clear</Button
                    >
                </div>
            </form>
        </section>

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article
                v-for="posting in postings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 transition hover:border-primary/40 hover:shadow-sm"
            >
                <div class="flex items-start justify-between gap-2">
                    <div
                        v-if="posting.company_logo_url"
                        class="h-10 w-10 shrink-0 overflow-hidden rounded-md border bg-background"
                    >
                        <img
                            :src="posting.company_logo_url"
                            alt="Company logo"
                            class="h-full w-full object-cover"
                        />
                    </div>
                    <h2 class="text-base font-medium">{{ posting.title }}</h2>
                    <span
                        class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                    >
                        {{ formatPostingType(posting.type) }}
                    </span>
                </div>
                <div class="mt-2 space-y-1">
                    <p class="text-sm font-medium">Description</p>
                    <p class="text-sm text-muted-foreground">
                        {{ posting.description }}
                    </p>
                </div>
                <p class="mt-3 text-sm">
                    <span class="font-medium">Company:</span>
                    {{ posting.company_name || '-' }}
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
                <div class="mt-4">
                    <Link
                        :href="posting.show_url"
                        class="inline-flex items-center text-sm font-medium text-primary underline underline-offset-4"
                    >
                        View details
                    </Link>
                </div>
            </article>

            <div
                v-if="postings.length === 0"
                class="col-span-full rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No postings available yet.
            </div>
        </section>
    </div>
</template>
