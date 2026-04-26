<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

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
    selected?: boolean;
}>();

const emit = defineEmits<{
    select: [id: number];
}>();
</script>

<template>
    <article
        class="rounded-lg border bg-card p-4 transition"
        :class="
            selected
                ? 'border-primary/60 shadow-sm'
                : 'hover:border-primary/40 hover:shadow-sm'
        "
    >
        <div class="flex items-start gap-3">
            <div
                class="h-12 w-12 overflow-hidden rounded-md border bg-background"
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
            <div class="min-w-0 flex-1">
                <h2 class="truncate text-base font-medium">
                    {{ alumni.name }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ alumni.job_title || 'Job title not set' }}
                </p>
            </div>
        </div>

        <div class="mt-3 space-y-1 text-sm">
            <p>
                <span class="font-medium">Company:</span>
                {{ alumni.company || '-' }}
            </p>
            <p>
                <span class="font-medium">Industry:</span>
                {{ alumni.industry || '-' }}
            </p>
            <p>
                <span class="font-medium">Faculty:</span>
                {{ alumni.faculty || '-' }}
            </p>
            <p>
                <span class="font-medium">Graduation year:</span>
                {{ alumni.graduation_year || '-' }}
            </p>
        </div>

        <div class="mt-4 flex items-center justify-between gap-2">
            <Link
                :href="alumni.show_url"
                class="inline-flex h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-semibold text-primary-foreground transition hover:bg-primary/90"
            >
                View profile
            </Link>

            <Button type="button" size="sm" @click="emit('select', alumni.id)">
                Choose mentor
            </Button>
        </div>
    </article>
</template>
