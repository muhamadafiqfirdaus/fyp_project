<script setup lang="ts">
import { router } from '@inertiajs/vue3';
import {
    Building2,
    Factory,
    GraduationCap,
    MapPin,
    MessageCircle,
} from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    alumni: {
        id: number;
        name: string;
        faculty: string | null;
        industry: string | null;
        skills: string[];
        location: string | null;
        job_title: string | null;
        company: string | null;
        graduation_year: number | null;
        bio: string | null;
        profile_photo_url: string | null;
        show_url: string;
    };
}>();

const emit = defineEmits<{
    preview: [typeof props.alumni];
}>();

const initials = computed(() =>
    props.alumni.name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

const previewSkills = computed(() => props.alumni.skills.slice(0, 3));

const startMessage = () => {
    router.post('/messages/start', {
        context_type: 'alumni',
        alumni_id: props.alumni.id,
    });
};
</script>

<template>
    <article
        class="interactive-card group flex h-full flex-col rounded-lg border p-5 shadow-sm"
    >
        <button
            type="button"
            class="flex flex-1 flex-col text-left"
            @click="emit('preview', alumni)"
        >
            <div class="flex items-start gap-3 border-b border-border pb-4">
                <div
                    class="h-14 w-14 shrink-0 overflow-hidden rounded-md border bg-secondary"
                >
                    <img
                        v-if="alumni.profile_photo_url"
                        :src="alumni.profile_photo_url"
                        alt="Alumni profile photo"
                        class="h-full w-full object-cover"
                    />
                    <div
                        v-else
                        class="flex h-full w-full items-center justify-center text-sm font-semibold text-secondary-foreground"
                    >
                        {{ initials || 'A' }}
                    </div>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="truncate text-base leading-tight font-semibold">
                        {{ alumni.name }}
                    </h2>
                    <p class="mt-1 truncate text-sm text-muted-foreground">
                        {{ alumni.job_title || 'Job title not set' }}
                    </p>
                    <p class="mt-1 truncate text-sm text-muted-foreground">
                        {{ alumni.company || 'Company not set' }}
                    </p>
                </div>
            </div>

            <div class="grid gap-3 py-4 text-sm">
                <div class="grid gap-3 sm:grid-cols-2">
                    <p class="flex items-start gap-2">
                        <Building2
                            class="interactive-icon mt-0.5 size-4 shrink-0 text-muted-foreground transition-colors"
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
                            class="interactive-icon mt-0.5 size-4 shrink-0 text-muted-foreground transition-colors"
                        />
                        <span class="min-w-0">
                            <span class="block text-xs text-muted-foreground"
                                >Faculty / Year</span
                            >
                            <span class="block truncate font-medium">
                                {{ alumni.faculty || '-' }}
                                <span class="text-muted-foreground">/</span>
                                {{ alumni.graduation_year || '-' }}
                            </span>
                        </span>
                    </p>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <p class="flex items-start gap-2">
                        <Factory
                            class="interactive-icon mt-0.5 size-4 shrink-0 text-muted-foreground transition-colors"
                        />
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
                        <MapPin
                            class="interactive-icon mt-0.5 size-4 shrink-0 text-muted-foreground transition-colors"
                        />
                        <span class="min-w-0">
                            <span class="block text-xs text-muted-foreground"
                                >Location</span
                            >
                            <span class="block truncate font-medium">{{
                                alumni.location || '-'
                            }}</span>
                        </span>
                    </p>
                </div>
            </div>

            <div v-if="previewSkills.length" class="space-y-2 pb-4">
                <p class="text-xs font-medium text-muted-foreground">Skills</p>
                <div class="flex flex-wrap gap-2">
                    <span
                        v-for="skill in previewSkills"
                        :key="skill"
                        class="rounded-md bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                    >
                        {{ skill }}
                    </span>
                </div>
            </div>
        </button>

        <div class="mt-auto flex items-center gap-3 pt-1">
            <Button
                type="button"
                class="inline-flex h-10 flex-1 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                @click="emit('preview', alumni)"
            >
                View profile
            </Button>
            <Button
                type="button"
                variant="secondary"
                class="h-10 flex-1 gap-2"
                @click="startMessage"
            >
                <MessageCircle class="size-4" />
                Message
            </Button>
        </div>
    </article>
</template>
