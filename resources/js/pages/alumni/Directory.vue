<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Building2,
    Factory,
    GraduationCap,
    MapPin,
    Trophy,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import AlumniCard from '@/components/alumni/AlumniCard.vue';
import SearchFilters from '@/components/alumni/SearchFilters.vue';
import Heading from '@/components/Heading.vue';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetHeader,
    SheetTitle,
} from '@/components/ui/sheet';

type AlumniItem = {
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

type TopEngagedAlumni = {
    id: number | null;
    name: string;
    company: string | null;
    job_title: string | null;
    profile_photo_url: string | null;
    total_points: number;
    rank: number;
    show_url: string | null;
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
    topEngagedAlumni: TopEngagedAlumni[];
}>();

const selectedAlumni = ref<AlumniItem | null>(null);
const previewOpen = ref(false);

const selectedInitials = computed(() =>
    (selectedAlumni.value?.name ?? 'Alumni')
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join(''),
);

const initialsFor = (name: string) =>
    name
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part.charAt(0).toUpperCase())
        .join('');

const openPreview = (alumni: AlumniItem) => {
    selectedAlumni.value = alumni;
    previewOpen.value = true;
};

const startMessage = (alumni: AlumniItem) => {
    router.post('/messages/start', {
        context_type: 'alumni',
        alumni_id: alumni.id,
    });
};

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

        <section
            v-if="topEngagedAlumni.length"
            class="rounded-lg border border-border bg-card p-4 shadow-sm"
        >
            <div
                class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between"
            >
                <div>
                    <div class="flex items-center gap-2">
                        <Trophy class="size-5 text-primary" />
                        <h2 class="text-base font-semibold">
                            Most engaged alumni
                        </h2>
                    </div>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Alumni who actively mentor, share opportunities, and
                        contribute to the platform.
                    </p>
                </div>
            </div>

            <div class="mt-4 grid gap-3 lg:grid-cols-5">
                <article
                    v-for="item in topEngagedAlumni"
                    :key="item.id ?? item.name"
                    class="flex min-w-0 flex-col gap-3 rounded-lg border border-border/80 p-3"
                >
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-md bg-primary text-sm font-semibold text-primary-foreground"
                        >
                            #{{ item.rank }}
                        </div>
                        <div
                            class="h-12 w-12 shrink-0 overflow-hidden rounded-md border bg-secondary"
                        >
                            <img
                                v-if="item.profile_photo_url"
                                :src="item.profile_photo_url"
                                alt="Alumni profile photo"
                                class="h-full w-full object-cover"
                            />
                            <div
                                v-else
                                class="flex h-full w-full items-center justify-center text-sm font-semibold text-secondary-foreground"
                            >
                                {{ initialsFor(item.name) || 'A' }}
                            </div>
                        </div>
                    </div>

                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-semibold">
                            {{ item.name }}
                        </p>
                        <p class="mt-1 truncate text-xs text-muted-foreground">
                            {{ item.job_title || 'Job title not set' }}
                        </p>
                        <p class="mt-1 truncate text-xs text-muted-foreground">
                            {{ item.company || 'Company not set' }}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-semibold text-primary">
                            {{ item.total_points }} pts
                        </p>
                        <Link
                            v-if="item.show_url"
                            :href="item.show_url"
                            class="inline-flex h-8 items-center justify-center rounded-md border border-border px-2.5 text-xs font-medium"
                        >
                            View
                        </Link>
                    </div>
                </article>
            </div>
        </section>

        <SearchFilters :initial-filters="filters" @apply="applyFilters" />

        <section class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <AlumniCard
                v-for="item in alumni.data"
                :key="item.id"
                :alumni="item"
                @preview="openPreview"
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

        <Sheet v-model:open="previewOpen">
            <SheetContent class="w-full overflow-y-auto p-0 sm:max-w-lg">
                <div v-if="selectedAlumni" class="p-6">
                    <SheetHeader class="space-y-4 text-left">
                        <div class="flex items-start gap-4">
                            <div
                                class="h-20 w-20 shrink-0 overflow-hidden rounded-md border bg-secondary"
                            >
                                <img
                                    v-if="selectedAlumni.profile_photo_url"
                                    :src="selectedAlumni.profile_photo_url"
                                    alt="Alumni profile photo"
                                    class="h-full w-full object-cover"
                                />
                                <div
                                    v-else
                                    class="flex h-full w-full items-center justify-center text-lg font-semibold text-secondary-foreground"
                                >
                                    {{ selectedInitials || 'A' }}
                                </div>
                            </div>
                            <div class="min-w-0">
                                <SheetTitle class="text-2xl">
                                    {{ selectedAlumni.name }}
                                </SheetTitle>
                                <SheetDescription class="mt-2">
                                    {{
                                        selectedAlumni.job_title ||
                                        'Job title not set'
                                    }}
                                    <span v-if="selectedAlumni.company">
                                        at {{ selectedAlumni.company }}
                                    </span>
                                </SheetDescription>
                            </div>
                        </div>
                    </SheetHeader>

                    <div class="mt-6 grid gap-4 text-sm">
                        <div
                            class="grid gap-4 rounded-lg border border-border bg-card p-4 sm:grid-cols-2"
                        >
                            <div class="space-y-1">
                                <p
                                    class="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                                >
                                    <Building2 class="size-4 text-primary" />
                                    Company
                                </p>
                                <p class="font-medium">
                                    {{ selectedAlumni.company || '-' }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p
                                    class="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                                >
                                    <Factory class="size-4 text-primary" />
                                    Industry
                                </p>
                                <p class="font-medium">
                                    {{ selectedAlumni.industry || '-' }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p
                                    class="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                                >
                                    <GraduationCap
                                        class="size-4 text-primary"
                                    />
                                    Faculty / Year
                                </p>
                                <p class="font-medium">
                                    {{ selectedAlumni.faculty || '-' }}
                                    <span class="text-muted-foreground">/</span>
                                    {{ selectedAlumni.graduation_year || '-' }}
                                </p>
                            </div>
                            <div class="space-y-1">
                                <p
                                    class="inline-flex items-center gap-2 text-xs font-medium text-muted-foreground"
                                >
                                    <MapPin class="size-4 text-primary" />
                                    Location
                                </p>
                                <p class="font-medium">
                                    {{ selectedAlumni.location || '-' }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="selectedAlumni.skills.length"
                            class="space-y-2"
                        >
                            <p class="text-sm font-semibold">Skills</p>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="skill in selectedAlumni.skills"
                                    :key="skill"
                                    class="rounded-md bg-secondary px-2.5 py-1 text-xs font-medium text-secondary-foreground"
                                >
                                    {{ skill }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <p class="text-sm font-semibold">Bio</p>
                            <p
                                class="text-sm leading-7 whitespace-pre-wrap text-muted-foreground"
                            >
                                {{ selectedAlumni.bio || '-' }}
                            </p>
                        </div>
                    </div>

                    <div class="mt-6 flex items-center gap-3">
                        <Link
                            :href="selectedAlumni.show_url"
                            class="inline-flex h-10 flex-1 items-center justify-center rounded-md bg-primary px-4 text-sm font-medium text-primary-foreground"
                        >
                            Open full profile
                        </Link>
                        <Button
                            type="button"
                            variant="secondary"
                            class="h-10 flex-1"
                            @click="startMessage(selectedAlumni)"
                        >
                            Message
                        </Button>
                    </div>
                </div>
            </SheetContent>
        </Sheet>
    </div>
</template>
