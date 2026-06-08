<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    BookOpen,
    BriefcaseBusiness,
    Factory,
    GraduationCap,
    Linkedin,
    MapPin,
    MessageCircle,
    UserRound,
} from 'lucide-vue-next';
import { computed } from 'vue';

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

const roleSummary = computed(() =>
    [props.alumni.job_title, props.alumni.company].filter(Boolean).join(' at '),
);

const canRequestMentorship = computed(
    () => props.alumni.is_open_to_mentorship && props.alumni.mentorship_url,
);
</script>

<template>
    <Head :title="alumni.name" />

    <div class="space-y-5">
        <Link
            href="/alumni-directory"
            class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to directory
        </Link>

        <section class="surface-card overflow-hidden">
            <div class="border-b border-border bg-muted/60 px-5 py-4 md:px-6">
                <p
                    class="text-xs font-semibold tracking-[0.16em] text-primary uppercase"
                >
                    Alumni profile
                </p>
            </div>

            <div
                class="flex flex-col gap-5 p-5 md:flex-row md:items-center md:justify-between md:p-6"
            >
                <div class="flex min-w-0 flex-col gap-4 sm:flex-row">
                    <div
                        class="h-28 w-28 shrink-0 overflow-hidden rounded-lg border border-border bg-background"
                    >
                        <img
                            v-if="alumni.profile_photo_url"
                            :src="alumni.profile_photo_url"
                            alt="Alumni profile photo"
                            class="h-full w-full object-cover"
                        />
                        <div
                            v-else
                            class="flex h-full w-full items-center justify-center bg-secondary text-secondary-foreground"
                        >
                            <UserRound class="size-8" />
                        </div>
                    </div>

                    <div class="min-w-0 self-center">
                        <h1
                            class="text-2xl leading-tight font-semibold tracking-tight md:text-3xl"
                        >
                            {{ alumni.name }}
                        </h1>
                        <p class="mt-2 text-base font-medium">
                            {{
                                roleSummary || 'Professional details not added'
                            }}
                        </p>
                        <p
                            class="mt-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <MapPin class="size-4 text-primary" />
                            {{ alumni.location || 'Location not added' }}
                        </p>
                    </div>
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2">
                    <button
                        type="button"
                        class="inline-flex h-10 items-center justify-center gap-2 rounded-md bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-primary/90"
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
                        v-if="canRequestMentorship"
                        :href="alumni.mentorship_url!"
                        class="inline-flex h-10 items-center justify-center rounded-md border border-border bg-background px-4 text-sm font-medium transition hover:border-primary/40 hover:text-primary"
                    >
                        Request mentorship
                    </Link>
                </div>
            </div>
        </section>

        <div class="space-y-5">
            <section class="surface-card p-5 md:p-6">
                <div
                    class="flex items-center gap-2 border-b border-border pb-3"
                >
                    <UserRound class="size-4 text-primary" />
                    <h2 class="text-base font-semibold">Overview</h2>
                </div>
                <p
                    class="mt-4 max-w-3xl text-sm leading-7 whitespace-pre-wrap text-muted-foreground"
                >
                    {{ alumni.bio || 'No bio added yet.' }}
                </p>
            </section>

            <section class="surface-card p-5 md:p-6">
                <div
                    class="flex items-center gap-2 border-b border-border pb-3"
                >
                    <BriefcaseBusiness class="size-4 text-primary" />
                    <h2 class="text-base font-semibold">Professional info</h2>
                </div>
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Current role
                        </p>
                        <p class="mt-1 text-sm font-semibold">
                            {{ alumni.job_title || 'Role not added' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Company
                        </p>
                        <p class="mt-1 text-sm font-semibold">
                            {{ alumni.company || 'Company not added' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Industry
                        </p>
                        <p class="mt-1 text-sm font-semibold">
                            {{ alumni.industry || 'Industry not added' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs font-medium text-muted-foreground">
                            Location
                        </p>
                        <p class="mt-1 text-sm font-semibold">
                            {{ alumni.location || 'Location not added' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="surface-card p-5 md:p-6">
                <div
                    class="flex items-center gap-2 border-b border-border pb-3"
                >
                    <GraduationCap class="size-4 text-primary" />
                    <h2 class="text-base font-semibold">Education</h2>
                </div>
                <div class="mt-4 flex gap-3">
                    <div
                        class="flex size-10 shrink-0 items-center justify-center rounded-md border border-border bg-background"
                    >
                        <BookOpen class="size-4 text-primary" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-semibold">
                            Multimedia University (MMU)
                        </p>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ alumni.faculty || 'Faculty not added' }}
                        </p>
                        <p class="mt-1 text-xs text-muted-foreground">
                            Class of {{ alumni.graduation_year || '-' }}
                        </p>
                    </div>
                </div>
            </section>

            <section class="surface-card p-5 md:p-6">
                <div
                    class="flex items-center gap-2 border-b border-border pb-3"
                >
                    <Factory class="size-4 text-primary" />
                    <h2 class="text-base font-semibold">Skills</h2>
                </div>
                <div
                    v-if="alumni.skills.length"
                    class="mt-4 flex flex-wrap gap-2"
                >
                    <span
                        v-for="skill in alumni.skills"
                        :key="skill"
                        class="rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-muted-foreground"
                    >
                        {{ skill }}
                    </span>
                </div>
                <p v-else class="mt-4 text-sm text-muted-foreground">
                    No skills added yet.
                </p>
            </section>
        </div>
    </div>
</template>
