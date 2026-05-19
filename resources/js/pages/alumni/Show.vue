<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    Building2,
    Factory,
    GraduationCap,
    Linkedin,
    MapPin,
    MessageCircle,
} from 'lucide-vue-next';

const props = defineProps<{
    alumni: {
        id: number;
        name: string;
        graduation_year: number | null;
        faculty: string | null;
        industry: string | null;
        skills: string[];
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

const startMessage = () => {
    router.post('/messages/start', {
        context_type: 'alumni',
        alumni_id: props.alumni.id,
    });
};
</script>

<template>
    <Head :title="alumni.name" />

    <div class="space-y-5 p-4 md:p-6">
        <Link
            href="/alumni-directory"
            class="inline-flex items-center gap-2 text-sm text-muted-foreground transition hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to directory
        </Link>

        <section class="rounded-lg border border-border/80 bg-card p-5 md:p-6">
            <div
                class="flex flex-col gap-5 border-b border-border/70 pb-6 lg:flex-row lg:items-end lg:justify-between"
            >
                <div
                    class="flex min-w-0 flex-col gap-4 sm:flex-row sm:items-end"
                >
                    <div
                        class="h-28 w-28 shrink-0 overflow-hidden rounded-md border bg-background"
                    >
                        <img
                            v-if="alumni.profile_photo_url"
                            :src="alumni.profile_photo_url"
                            alt="Alumni profile photo"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center text-xs font-medium text-muted-foreground"
                        >
                            N/A
                        </div>
                    </div>

                    <div class="min-w-0">
                        <h1
                            class="text-2xl leading-tight font-semibold md:text-3xl"
                        >
                            {{ alumni.name }}
                        </h1>
                        <p class="mt-2 text-base font-medium">
                            {{ alumni.job_title || 'Job title not set' }}
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ alumni.company || 'Company not set' }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition hover:bg-primary/90"
                        @click="startMessage"
                    >
                        <MessageCircle class="size-4" />
                        Message
                    </button>
                    <a
                        v-if="alumni.linkedin_url"
                        :href="alumni.linkedin_url"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-md border border-border bg-background px-4 text-sm font-medium transition hover:border-primary/40 hover:text-primary"
                    >
                        <Linkedin class="size-4" />
                        LinkedIn
                        <ArrowUpRight class="size-4" />
                    </a>
                    <Link
                        v-if="alumni.mentorship_url"
                        :href="alumni.mentorship_url"
                        class="inline-flex h-10 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground transition hover:bg-primary/90"
                    >
                        Request mentorship
                    </Link>
                </div>
            </div>

            <div
                class="grid gap-x-8 gap-y-5 border-b border-border/70 py-6 text-sm sm:grid-cols-2 lg:grid-cols-4"
            >
                <div>
                    <p
                        class="mb-1 inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                    >
                        <Building2 class="size-4 text-primary/80" />
                        Company
                    </p>
                    <p class="font-medium">{{ alumni.company || '-' }}</p>
                </div>
                <div>
                    <p
                        class="mb-1 inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                    >
                        <Factory class="size-4 text-primary/80" />
                        Industry
                    </p>
                    <p class="font-medium">{{ alumni.industry || '-' }}</p>
                </div>
                <div>
                    <p
                        class="mb-1 inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                    >
                        <GraduationCap class="size-4 text-primary/80" />
                        Faculty / Year
                    </p>
                    <p class="font-medium">
                        {{ alumni.faculty || '-' }}
                        <span class="text-muted-foreground">/</span>
                        {{ alumni.graduation_year || '-' }}
                    </p>
                </div>
                <div>
                    <p
                        class="mb-1 inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                    >
                        <MapPin class="size-4 text-primary/80" />
                        Location
                    </p>
                    <p class="font-medium">{{ alumni.location || '-' }}</p>
                </div>
            </div>

            <div class="pt-6">
                <div v-if="alumni.skills.length" class="mb-6">
                    <h2 class="text-base font-semibold">Skills</h2>
                    <div class="mt-3 flex flex-wrap gap-2">
                        <span
                            v-for="skill in alumni.skills"
                            :key="skill"
                            class="rounded-md bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                        >
                            {{ skill }}
                        </span>
                    </div>
                </div>

                <div>
                    <h2 class="text-base font-semibold">Bio</h2>
                    <p
                        class="mt-3 max-w-3xl text-sm leading-7 whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ alumni.bio || '-' }}
                    </p>
                </div>
            </div>
        </section>
    </div>
</template>
