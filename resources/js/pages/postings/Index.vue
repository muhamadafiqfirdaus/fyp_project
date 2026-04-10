<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

type Posting = {
    id: number;
    type: 'job' | 'internship';
    title: string;
    description: string;
    location: string | null;
    application_url: string | null;
    company_name: string | null;
    created_at: string | null;
};

defineProps<{
    postings: Posting[];
}>();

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

        <section class="space-y-3">
            <article
                v-for="posting in postings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-base font-medium">{{ posting.title }}</h2>
                    <span class="rounded-md bg-secondary px-2 py-1 text-xs capitalize">
                        {{ posting.type }}
                    </span>
                </div>
                <p class="mt-2 whitespace-pre-wrap text-sm text-muted-foreground">
                    {{ posting.description }}
                </p>
                <p class="mt-3 text-sm">
                    <span class="font-medium">Company:</span>
                    {{ posting.company_name || '-' }}
                </p>
                <p class="text-sm">
                    <span class="font-medium">Location:</span>
                    {{ posting.location || '-' }}
                </p>
                <p class="text-sm">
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
            </article>

            <div
                v-if="postings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No postings available yet.
            </div>
        </section>
    </div>
</template>
