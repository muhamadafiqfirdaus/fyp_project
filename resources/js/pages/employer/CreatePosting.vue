<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import {
    ArrowLeft,
    BriefcaseBusiness,
    Check,
    CircleDollarSign,
    ExternalLink,
    FileText,
    GraduationCap,
    MapPin,
    Send,
} from 'lucide-vue-next';
import { computed } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Props = {
    store_url: string;
    index_url: string;
    posting_context: {
        role: string;
        is_alumni: boolean;
    };
};

const props = defineProps<Props>();

const createForm = useForm({
    type: 'job',
    title: '',
    description: '',
    location: '',
    latitude: '',
    longitude: '',
    salary_min: '',
    salary_max: '',
    application_url: '',
});

const createPreviewTitle = computed(
    () => createForm.title.trim() || 'Untitled posting',
);
const plainTextFromHtml = (value: string) => {
    const element = document.createElement('div');
    element.innerHTML = value;

    return element.textContent?.trim() ?? '';
};

const createPreviewDescription = computed(
    () =>
        createForm.description.trim() ||
        'Add a clear role overview so candidates can quickly understand the opportunity.',
);
const createPreviewLocation = computed(
    () => createForm.location.trim() || 'Location not selected',
);
const createPreviewSalary = computed(() => {
    const salaryMin = Number(createForm.salary_min);
    const salaryMax = Number(createForm.salary_max);

    if (
        !createForm.salary_min ||
        !createForm.salary_max ||
        Number.isNaN(salaryMin) ||
        Number.isNaN(salaryMax)
    ) {
        return 'Salary not set';
    }

    return `RM ${salaryMin.toLocaleString()} - RM ${salaryMax.toLocaleString()} / month`;
});
const createPreviewTypeLabel = computed(() =>
    createForm.type === 'internship' ? 'Internship' : 'Full time',
);
const createReadinessItems = computed(() => [
    {
        label: 'Posting type',
        complete: createForm.type === 'job' || createForm.type === 'internship',
    },
    {
        label: 'Title',
        complete: createForm.title.trim().length > 0,
    },
    {
        label: 'Description',
        complete: plainTextFromHtml(createForm.description).length >= 20,
    },
    {
        label: 'Location',
        complete: createForm.location.trim().length > 0,
    },
    {
        label: 'Salary range',
        complete:
            createForm.salary_min.toString().trim().length > 0 &&
            createForm.salary_max.toString().trim().length > 0,
    },
    {
        label: 'Application URL',
        complete: createForm.application_url.trim().length > 0,
    },
]);
const createReadinessCount = computed(
    () => createReadinessItems.value.filter((item) => item.complete).length,
);
const pageTitle = computed(() =>
    props.posting_context.is_alumni ? 'Share opportunity' : 'Create posting',
);
const pageDescription = computed(() =>
    props.posting_context.is_alumni
        ? 'Share a job or internship from your company or professional network for admin review.'
        : 'Build a job or internship post for admin review.',
);
const submitLabel = computed(() =>
    props.posting_context.is_alumni ? 'Submit opportunity' : 'Publish posting',
);
const detailsDescription = computed(() =>
    props.posting_context.is_alumni
        ? 'Add enough context so candidates understand why the opportunity is relevant.'
        : 'Add the details candidates need before they apply.',
);

const submitCreate = () => {
    createForm.post(props.store_url, {
        preserveScroll: true,
    });
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Create posting',
                href: '/dashboard',
            },
        ],
    },
});
</script>

<template>
    <Head :title="pageTitle" />

    <div class="space-y-6 p-4">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <Heading :title="pageTitle" :description="pageDescription" />
            <Button variant="secondary" as-child>
                <Link :href="index_url">
                    <ArrowLeft class="size-4" />
                    Back to postings
                </Link>
            </Button>
        </div>

        <section class="grid gap-5 xl:grid-cols-[minmax(0,1fr)_22rem]">
            <form
                class="grid gap-5 rounded-lg border bg-card p-4 md:p-6"
                @submit.prevent="submitCreate"
            >
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-medium">Posting details</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            {{ detailsDescription }}
                        </p>
                    </div>
                    <span
                        class="rounded-md border px-2.5 py-1 text-xs font-medium text-muted-foreground"
                    >
                        {{ createReadinessCount }}/{{
                            createReadinessItems.length
                        }}
                        ready
                    </span>
                </div>

                <div class="grid gap-4">
                    <div class="grid gap-2">
                        <Label>Posting type</Label>
                        <div class="grid grid-cols-2 gap-2">
                            <button
                                type="button"
                                class="flex min-h-20 items-start gap-3 rounded-md border p-3 text-left text-sm transition hover:border-primary/60"
                                :class="
                                    createForm.type === 'job'
                                        ? 'border-primary bg-primary/5 text-primary'
                                        : 'bg-background'
                                "
                                @click="createForm.type = 'job'"
                            >
                                <BriefcaseBusiness class="mt-0.5 size-4" />
                                <span>
                                    <span class="block font-medium">
                                        Full time
                                    </span>
                                    <span
                                        class="mt-1 block text-xs text-muted-foreground"
                                    >
                                        Graduate role
                                    </span>
                                </span>
                            </button>
                            <button
                                type="button"
                                class="flex min-h-20 items-start gap-3 rounded-md border p-3 text-left text-sm transition hover:border-primary/60"
                                :class="
                                    createForm.type === 'internship'
                                        ? 'border-primary bg-primary/5 text-primary'
                                        : 'bg-background'
                                "
                                @click="createForm.type = 'internship'"
                            >
                                <GraduationCap class="mt-0.5 size-4" />
                                <span>
                                    <span class="block font-medium">
                                        Internship
                                    </span>
                                    <span
                                        class="mt-1 block text-xs text-muted-foreground"
                                    >
                                        Student placement
                                    </span>
                                </span>
                            </button>
                        </div>
                        <InputError :message="createForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="title">Title</Label>
                        <Input
                            id="title"
                            v-model="createForm.title"
                            placeholder="Software Engineer Intern"
                        />
                        <InputError :message="createForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="description">Description</Label>
                        <RichTextEditor
                            id="description"
                            v-model="createForm.description"
                            placeholder="Responsibilities, requirements, and who should apply"
                        />
                        <InputError :message="createForm.errors.description" />
                    </div>
                </div>

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="grid gap-2 lg:col-span-2">
                        <Label for="location">Location</Label>
                        <Input
                            id="location"
                            v-model="createForm.location"
                            placeholder="Office, building, city, or remote"
                        />
                        <InputError :message="createForm.errors.location" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="salary_min">Salary min (RM/month)</Label>
                        <Input
                            id="salary_min"
                            v-model="createForm.salary_min"
                            type="number"
                            min="0"
                            placeholder="1800"
                        />
                        <InputError :message="createForm.errors.salary_min" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="salary_max">Salary max (RM/month)</Label>
                        <Input
                            id="salary_max"
                            v-model="createForm.salary_max"
                            type="number"
                            min="0"
                            placeholder="2800"
                        />
                        <InputError :message="createForm.errors.salary_max" />
                    </div>

                    <div class="grid gap-2 lg:col-span-2">
                        <Label for="application_url">Application URL</Label>
                        <Input
                            id="application_url"
                            v-model="createForm.application_url"
                            placeholder="https://company.com/careers"
                        />
                        <InputError
                            :message="createForm.errors.application_url"
                        />
                    </div>
                </div>

                <Button
                    type="submit"
                    class="w-full sm:w-auto"
                    :disabled="createForm.processing"
                >
                    <Send class="size-4" />
                    {{ submitLabel }}
                </Button>
            </form>

            <aside class="space-y-4 xl:sticky xl:top-4 xl:self-start">
                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center justify-between gap-3">
                        <p class="text-sm font-medium">Live preview</p>
                        <span
                            class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                        >
                            {{ createPreviewTypeLabel }}
                        </span>
                    </div>
                    <div class="mt-4 space-y-4">
                        <div>
                            <h3 class="text-lg leading-snug font-semibold">
                                {{ createPreviewTitle }}
                            </h3>
                            <div
                                class="rich-content rich-content-compact mt-2 line-clamp-5 text-sm text-muted-foreground"
                                v-html="createPreviewDescription"
                            />
                        </div>
                        <div class="grid gap-2 text-sm">
                            <div class="flex items-start gap-2">
                                <MapPin
                                    class="mt-0.5 size-4 text-muted-foreground"
                                />
                                <span>{{ createPreviewLocation }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <CircleDollarSign
                                    class="mt-0.5 size-4 text-muted-foreground"
                                />
                                <span>{{ createPreviewSalary }}</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <ExternalLink
                                    class="mt-0.5 size-4 text-muted-foreground"
                                />
                                <span class="break-all">
                                    {{
                                        createForm.application_url ||
                                        'Application URL not set'
                                    }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border bg-card p-4">
                    <div class="flex items-center gap-2">
                        <FileText class="size-4 text-muted-foreground" />
                        <p class="text-sm font-medium">Posting checklist</p>
                    </div>
                    <div class="mt-3 grid gap-2">
                        <div
                            v-for="item in createReadinessItems"
                            :key="item.label"
                            class="flex items-center gap-2 text-sm"
                            :class="
                                item.complete
                                    ? 'text-foreground'
                                    : 'text-muted-foreground'
                            "
                        >
                            <span
                                class="flex size-5 items-center justify-center rounded-full border"
                                :class="
                                    item.complete
                                        ? 'border-primary bg-primary text-primary-foreground'
                                        : 'border-muted-foreground/30'
                                "
                            >
                                <Check v-if="item.complete" class="size-3" />
                            </span>
                            {{ item.label }}
                        </div>
                    </div>
                </div>
            </aside>
        </section>
    </div>
</template>
