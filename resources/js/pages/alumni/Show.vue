<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';

defineProps<{
    alumni: {
        id: number;
        name: string;
        graduation_year: number | null;
        faculty: string | null;
        industry: string | null;
        location: string | null;
        job_title: string | null;
        company: string | null;
        bio: string | null;
        linkedin_url: string | null;
        is_open_to_mentorship: boolean;
        profile_photo_url: string | null;
        mentorship_url: string | null;
    };
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Alumni directory',
                href: '/alumni-directory',
            },
            {
                title: 'Profile',
                href: '',
            },
        ],
    },
});
</script>

<template>
    <Head :title="alumni.name" />

    <div class="space-y-6 p-4">
        <Heading :title="alumni.name" description="Public alumni profile" />

        <section class="rounded-lg border bg-card p-4 md:p-6">
            <div class="mb-4 flex items-start gap-4">
                <div
                    class="h-20 w-20 overflow-hidden rounded-md border bg-background"
                >
                    <img
                        v-if="alumni.profile_photo_url"
                        :src="alumni.profile_photo_url"
                        alt="Alumni profile photo"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-xs text-muted-foreground"
                    >
                        N/A
                    </div>
                </div>
                <div>
                    <p class="text-base font-medium">
                        {{ alumni.job_title || 'Job title not set' }}
                    </p>
                    <p class="text-sm text-muted-foreground">
                        {{ alumni.company || '-' }}
                    </p>
                    <p
                        v-if="alumni.is_open_to_mentorship"
                        class="mt-2 text-xs text-primary"
                    >
                        Open to mentorship
                    </p>
                </div>
            </div>

            <div class="space-y-2 text-sm">
                <p>
                    <span class="font-medium">Faculty:</span>
                    {{ alumni.faculty || '-' }}
                </p>
                <p>
                    <span class="font-medium">Graduation year:</span>
                    {{ alumni.graduation_year || '-' }}
                </p>
                <p>
                    <span class="font-medium">Industry:</span>
                    {{ alumni.industry || '-' }}
                </p>
                <p>
                    <span class="font-medium">Location:</span>
                    {{ alumni.location || '-' }}
                </p>
                <p>
                    <span class="font-medium">LinkedIn:</span>
                    <a
                        v-if="alumni.linkedin_url"
                        :href="alumni.linkedin_url"
                        target="_blank"
                        class="text-primary underline underline-offset-4"
                    >
                        {{ alumni.linkedin_url }}
                    </a>
                    <span v-else>-</span>
                </p>
                <div class="space-y-1">
                    <p class="font-medium">Bio</p>
                    <p class="whitespace-pre-wrap text-muted-foreground">
                        {{ alumni.bio || '-' }}
                    </p>
                </div>
            </div>

            <div class="mt-6">
                <Link
                    v-if="alumni.mentorship_url"
                    :href="alumni.mentorship_url"
                    class="mr-4 text-sm font-medium text-primary underline underline-offset-4"
                >
                    Request mentorship
                </Link>
                <Link
                    href="/alumni-directory"
                    class="text-sm font-medium text-primary underline underline-offset-4"
                >
                    Back to directory
                </Link>
            </div>
        </section>
    </div>
</template>
