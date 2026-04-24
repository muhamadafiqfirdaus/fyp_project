<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import {
    ArrowUpRight,
    BriefcaseBusiness,
    Building2,
    Factory,
    GraduationCap,
} from 'lucide-vue-next';

defineProps<{
    alumni: {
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
}>();
</script>

<template>
    <article
        class="group flex h-full flex-col rounded-lg border border-border/80 bg-card p-4 transition hover:border-primary/35"
    >
        <div class="flex items-start gap-3 border-b border-border/70 pb-4">
            <div
                class="h-14 w-14 shrink-0 overflow-hidden rounded-md border bg-background"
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
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-semibold leading-tight">
                    {{ alumni.name }}
                </h2>
                <p class="mt-1 truncate text-sm text-muted-foreground">
                    {{ alumni.job_title || 'Job title not set' }}
                </p>
            </div>
        </div>

        <div class="grid gap-3 py-4 text-sm">
            <div class="grid gap-3 sm:grid-cols-2">
                <p class="flex items-start gap-2">
                    <Building2
                        class="mt-0.5 size-4 shrink-0 text-primary/80"
                    />
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground"
                            >Company</span
                        >
                        <span class="block truncate font-medium">{{
                            alumni.company || '-'
                        }}</span>
                    </span>
                </p>
                <p class="flex items-start gap-2">
                    <GraduationCap
                        class="mt-0.5 size-4 shrink-0 text-primary/80"
                    />
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground"
                            >Year</span
                        >
                        <span class="block truncate font-medium">
                            {{ alumni.graduation_year || '-' }}
                        </span>
                    </span>
                </p>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <p class="flex items-start gap-2">
                    <Factory class="mt-0.5 size-4 shrink-0 text-primary/80" />
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground"
                            >Industry</span
                        >
                        <span class="block truncate font-medium">{{
                            alumni.industry || '-'
                        }}</span>
                    </span>
                </p>
                <p class="flex items-start gap-2">
                    <BriefcaseBusiness
                        class="mt-0.5 size-4 shrink-0 text-primary/80"
                    />
                    <span class="min-w-0">
                        <span class="block text-xs text-muted-foreground"
                            >Faculty</span
                        >
                        <span class="block truncate font-medium">{{
                            alumni.faculty || '-'
                        }}</span>
                    </span>
                </p>
            </div>
        </div>

        <div class="mt-auto">
            <Link
                :href="alumni.show_url"
                class="inline-flex h-9 items-center justify-center gap-2 rounded-md border border-border bg-background px-3 text-sm font-medium transition hover:border-primary/40 hover:text-primary"
            >
                View profile
                <ArrowUpRight class="size-4" />
            </Link>
        </div>
    </article>
</template>
