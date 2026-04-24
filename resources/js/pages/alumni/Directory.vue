<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import AlumniCard from '@/components/alumni/AlumniCard.vue';
import SearchFilters from '@/components/alumni/SearchFilters.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';

type AlumniItem = {
    id: number;
    name: string;
    faculty: string | null;
    industry: string | null;
    job_title: string | null;
    company: string | null;
    graduation_year: number | null;
    is_open_to_mentorship: boolean;
    profile_photo_url: string | null;
    show_url: string;
};

defineProps<{
    alumni: {
        data: AlumniItem[];
        current_page: number;
        last_page: number;
        per_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: {
        search: string;
        faculty: string;
        year: string;
    };
}>();

const applyFilters = (query: {
    search?: string;
    faculty?: string;
    year?: string;
}) => {
    router.get('/alumni-directory', query, {
        preserveState: true,
        replace: true,
    });
};

const changePage = (url: string | null) => {
    if (!url) {
        return;
    }

    router.get(
        url,
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Alumni directory',
                href: '/alumni-directory',
            },
        ],
    },
});
</script>

<template>
    <Head title="Alumni directory" />

    <div class="space-y-5 p-4 md:p-6">
        <div
            class="flex flex-col gap-3 md:flex-row md:items-end md:justify-between"
        >
            <Heading
                title="Alumni directory"
                description="Find alumni by name, company, field, and graduation year."
            />
            <p class="text-sm text-muted-foreground">
                {{ alumni.total }} alumni found
            </p>
        </div>

        <SearchFilters :initial-filters="filters" @apply="applyFilters" />

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <AlumniCard
                v-for="item in alumni.data"
                :key="item.id"
                :alumni="item"
            />

            <div
                v-if="alumni.data.length === 0"
                class="col-span-full rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No alumni found for the current filters.
            </div>
        </section>

        <section
            class="flex items-center justify-between rounded-lg border border-border/80 bg-card p-4"
        >
            <p class="text-sm text-muted-foreground">
                Showing page {{ alumni.current_page }} of
                {{ alumni.last_page }} ({{ alumni.total }} records)
            </p>
            <div v-if="alumni.last_page > 1" class="flex gap-2">
                <Button
                    type="button"
                    variant="secondary"
                    :disabled="!alumni.prev_page_url"
                    @click="changePage(alumni.prev_page_url)"
                >
                    Previous
                </Button>
                <Button
                    type="button"
                    variant="secondary"
                    :disabled="!alumni.next_page_url"
                    @click="changePage(alumni.next_page_url)"
                >
                    Next
                </Button>
            </div>
        </section>
    </div>
</template>
