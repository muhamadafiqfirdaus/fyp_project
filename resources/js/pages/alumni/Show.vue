<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowUpRight,
    BookOpen,
    Linkedin,
    MapPin,
    MessageCircle,
    UserRound,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { EmptyState, SectionCard } from '@/components/patterns';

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

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Link
            href="/alumni-directory"
            class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground transition hover:text-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to directory
        </Link>

        <SectionCard title="Alumni profile">
            <div
                class="flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between"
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
                        <p
                            class="text-2xl leading-tight font-semibold tracking-tight md:text-3xl"
                        >
                            {{ alumni.name }}
                        </p>
                        <p class="mt-2 text-base font-medium">
                            {{
                                roleSummary || 'Professional details not added'
                            }}
                        </p>
                        <p
                            class="mt-2 inline-flex items-center gap-1.5 text-sm text-muted-foreground"
                        >
                            <MapPin class="size-4 text-muted-foreground" />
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
        </SectionCard>

        <SectionCard title="Overview">
            <p class="max-w-3xl text-sm leading-7 whitespace-pre-wrap text-muted-foreground">
                {{ alumni.bio || 'No bio added yet.' }}
            </p>
        </SectionCard>

        <SectionCard title="Professional info">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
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
        </SectionCard>

        <SectionCard title="Education">
            <div class="flex gap-3">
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
        </SectionCard>

        <SectionCard title="Skills">
            <div
                v-if="alumni.skills.length"
                class="flex flex-wrap gap-2"
            >
                <span
                    v-for="skill in alumni.skills"
                    :key="skill"
                    class="rounded-full border border-border bg-background px-3 py-1 text-xs font-medium text-muted-foreground"
                >
                    {{ skill }}
                </span>
            </div>
            <EmptyState v-else message="No skills added yet." />
        </SectionCard>
    </div>
</template>
