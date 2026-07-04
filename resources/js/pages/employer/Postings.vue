<script setup lang="ts">
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    ExternalLink,
    GraduationCap,
    MapPin,
    Plus,
    Search,
    Wallet,
} from 'lucide-vue-next';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import {
    EmptyState,
    PageHeader,
    StatusBadge,
    statusTone,
} from '@/components/patterns';
import RichTextEditor from '@/components/RichTextEditor.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Posting = {
    id: number;
    type: 'job' | 'internship';
    status: 'pending' | 'approved' | 'rejected' | 'expired';
    rejection_reason: string | null;
    title: string;
    description: string;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    salary_min: number | null;
    salary_max: number | null;
    application_url: string | null;
    created_at: string | null;
    expires_at: string | null;
    renewed_at: string | null;
    update_url: string;
    renew_url: string;
    delete_url: string;
};

type StatusFilter = 'all' | Posting['status'];

type Props = {
    postings: Posting[];
    create_url: string;
    posting_context: {
        role: string;
        is_alumni: boolean;
    };
    status?: string | null;
};

const props = defineProps<Props>();

const selectedStatus = ref<StatusFilter>('all');
const searchQuery = ref('');
const editingId = ref<number | null>(null);

const editForm = useForm({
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

const statusTabs: Array<{ label: string; value: StatusFilter }> = [
    { label: 'All', value: 'all' },
    { label: 'Under review', value: 'pending' },
    { label: 'Approved', value: 'approved' },
    { label: 'Rejected', value: 'rejected' },
    { label: 'Expired', value: 'expired' },
];

const plainTextFromHtml = (value: string) => {
    const element = document.createElement('div');
    element.innerHTML = value;

    return element.textContent?.trim() ?? '';
};

const filteredPostings = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.postings.filter((posting) => {
        const matchesStatus =
            selectedStatus.value === 'all' ||
            posting.status === selectedStatus.value;
        const plainDescription = plainTextFromHtml(posting.description);
        const matchesSearch =
            query === '' ||
            posting.title.toLowerCase().includes(query) ||
            plainDescription.toLowerCase().includes(query) ||
            (posting.location ?? '').toLowerCase().includes(query);

        return matchesStatus && matchesSearch;
    });
});

const countByStatus = (status: StatusFilter) =>
    status === 'all'
        ? props.postings.length
        : props.postings.filter((posting) => posting.status === status).length;
const pageTitle = computed(() =>
    props.posting_context.is_alumni
        ? 'Shared opportunities'
        : 'Job & internship postings',
);
const pageDescription = computed(() =>
    props.posting_context.is_alumni
        ? 'Manage job and internship opportunities you shared with the MMU community.'
        : 'Manage submitted opportunities without mixing creation and review states.',
);
const createButtonLabel = computed(() =>
    props.posting_context.is_alumni ? 'Share opportunity' : 'Create posting',
);

const formatPostingType = (type: Posting['type']) =>
    type === 'job' ? 'Full time' : 'Internship';

const formatSalaryRange = (
    salaryMin: Posting['salary_min'],
    salaryMax: Posting['salary_max'],
) => {
    if (salaryMin === null || salaryMax === null) {
        return 'Salary not set';
    }

    return `RM ${salaryMin.toLocaleString()} - RM ${salaryMax.toLocaleString()} / month`;
};

const formatDate = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString();
};

const expiryLabel = (posting: Posting) => {
    if (posting.status === 'expired') {
        return 'Expired';
    }

    if (posting.expires_at) {
        return `Expires on ${formatDate(posting.expires_at)}`;
    }

    return 'Expiry starts after admin approval';
};

const mapUrlForPosting = (posting: Posting) => {
    if (posting.latitude !== null && posting.longitude !== null) {
        return `https://www.google.com/maps/search/?api=1&query=${posting.latitude},${posting.longitude}`;
    }

    if (posting.location) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(posting.location)}`;
    }

    return null;
};

const startEdit = (posting: Posting) => {
    editingId.value = posting.id;
    editForm.type = posting.type;
    editForm.title = posting.title;
    editForm.description = posting.description;
    editForm.location = posting.location ?? '';
    editForm.latitude = posting.latitude?.toString() ?? '';
    editForm.longitude = posting.longitude?.toString() ?? '';
    editForm.salary_min = posting.salary_min?.toString() ?? '';
    editForm.salary_max = posting.salary_max?.toString() ?? '';
    editForm.application_url = posting.application_url ?? '';
    editForm.clearErrors();
};

const cancelEdit = () => {
    editingId.value = null;
    editForm.reset();
    editForm.clearErrors();
};

const setStatusFilter = (status: StatusFilter) => {
    selectedStatus.value = status;
    cancelEdit();
};

const submitEdit = (posting: Posting) => {
    editForm.patch(posting.update_url, {
        preserveScroll: true,
        onSuccess: () => {
            cancelEdit();
        },
    });
};

const deletePosting = (posting: Posting) => {
    router.delete(posting.delete_url, {
        preserveScroll: true,
    });
};

const renewPosting = (posting: Posting) => {
    router.patch(
        posting.renew_url,
        {},
        {
            preserveScroll: true,
        },
    );
};

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'My postings',
                href: '/dashboard',
            },
        ],
    },
});
</script>

<template>
    <Head :title="pageTitle" />

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <PageHeader :title="pageTitle" :subtitle="pageDescription">
            <template #actions>
                <Link
                    :href="create_url"
                    class="inline-flex h-9 items-center gap-2 rounded-md bg-primary px-3 text-sm font-medium text-primary-foreground transition-colors hover:bg-primary/90"
                >
                    <Plus class="size-4" />
                    {{ createButtonLabel }}
                </Link>
            </template>
        </PageHeader>

        <div
            v-if="status"
            class="rounded-md border border-success/30 bg-success/10 px-3 py-2 text-sm text-success"
        >
            {{ status }}
        </div>

        <section class="rounded-lg border bg-card p-4 md:p-5">
            <div class="flex flex-col gap-4 lg:flex-row lg:items-center">
                <div
                    class="grid gap-2 rounded-md bg-muted p-1 sm:grid-cols-5 lg:w-auto"
                >
                    <button
                        v-for="tab in statusTabs"
                        :key="tab.value"
                        type="button"
                        class="rounded-sm px-3 py-2 text-sm font-medium transition"
                        :class="
                            selectedStatus === tab.value
                                ? 'bg-background text-foreground shadow-sm'
                                : 'text-muted-foreground hover:text-foreground'
                        "
                        @click="setStatusFilter(tab.value)"
                    >
                        {{ tab.label }}
                        <span class="ml-1 text-xs">
                            {{ countByStatus(tab.value) }}
                        </span>
                    </button>
                </div>

                <div class="relative lg:ml-auto lg:w-80">
                    <Search
                        class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                    />
                    <Input
                        v-model="searchQuery"
                        class="pl-9"
                        placeholder="Search title, description, or location"
                    />
                </div>
            </div>
        </section>

        <section class="space-y-3">
            <article
                v-for="posting in filteredPostings"
                :key="posting.id"
                class="interactive-card group rounded-lg border p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-4">
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div class="space-y-1">
                            <h2 class="text-base font-medium">
                                {{ posting.title }}
                            </h2>
                            <div
                                class="flex flex-wrap items-center gap-2 text-xs"
                            >
                                <span
                                    class="rounded-md bg-secondary px-2 py-1 capitalize"
                                >
                                    {{ formatPostingType(posting.type) }}
                                </span>
                                <StatusBadge :tone="statusTone(posting.status)">
                                    {{ posting.status }}
                                </StatusBadge>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <Button
                                v-if="posting.status === 'expired'"
                                type="button"
                                size="sm"
                                @click="renewPosting(posting)"
                            >
                                Renew
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="secondary"
                                @click="startEdit(posting)"
                            >
                                Edit
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                variant="destructive"
                                @click="deletePosting(posting)"
                            >
                                Delete
                            </Button>
                        </div>
                    </div>

                    <div
                        class="rich-content rich-content-compact line-clamp-3 text-sm text-muted-foreground"
                        v-html="posting.description"
                    />

                    <div class="grid gap-3 text-sm md:grid-cols-3">
                        <div class="flex items-start gap-2">
                            <MapPin
                                class="interactive-icon mt-0.5 size-4 text-muted-foreground transition-colors"
                            />
                            <span>{{
                                posting.location || 'Location not set'
                            }}</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <Wallet
                                class="interactive-icon mt-0.5 size-4 text-muted-foreground transition-colors"
                            />
                            <span>
                                {{
                                    formatSalaryRange(
                                        posting.salary_min,
                                        posting.salary_max,
                                    )
                                }}
                            </span>
                        </div>
                        <a
                            v-if="mapUrlForPosting(posting)"
                            :href="mapUrlForPosting(posting) || ''"
                            target="_blank"
                            class="inline-flex items-start gap-2 font-medium text-primary underline-offset-4 hover:underline"
                        >
                            <ExternalLink class="mt-0.5 size-4" />
                            Open map
                        </a>
                    </div>

                    <p
                        class="rounded-md border bg-muted/30 px-3 py-2 text-sm text-muted-foreground"
                    >
                        {{ expiryLabel(posting) }}
                        <span v-if="posting.renewed_at">
                            · Renewed on {{ formatDate(posting.renewed_at) }}
                        </span>
                    </p>

                    <p
                        v-if="posting.status === 'rejected'"
                        class="rounded-md border border-destructive/30 bg-destructive/10 px-3 py-2 text-sm text-destructive"
                    >
                        <span class="font-medium">Admin rejection reason:</span>
                        {{ posting.rejection_reason || 'No reason provided.' }}
                    </p>

                    <p
                        v-if="posting.status === 'expired'"
                        class="rounded-md border border-warning/30 bg-warning/10 px-3 py-2 text-sm text-warning"
                    >
                        This posting has passed the three-month vacancy window.
                        Renew it if the role is still available.
                    </p>
                </div>

                <form
                    v-else
                    class="grid gap-5 rounded-md border border-primary/20 bg-primary/5 p-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div
                        class="flex flex-wrap items-start justify-between gap-3"
                    >
                        <div>
                            <h3 class="text-base font-medium">Edit posting</h3>
                            <p class="mt-1 text-sm text-muted-foreground">
                                Changes will be resubmitted for admin review.
                            </p>
                        </div>
                    </div>

                    <div class="grid gap-4">
                        <div class="grid gap-2">
                            <Label>Posting type</Label>
                            <div class="grid grid-cols-2 gap-2">
                                <button
                                    type="button"
                                    class="flex min-h-20 items-start gap-3 rounded-md border bg-background p-3 text-left text-sm transition hover:border-primary/60"
                                    :class="
                                        editForm.type === 'job'
                                            ? 'border-primary bg-primary/10 text-primary'
                                            : 'border-border'
                                    "
                                    @click="editForm.type = 'job'"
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
                                    class="flex min-h-20 items-start gap-3 rounded-md border bg-background p-3 text-left text-sm transition hover:border-primary/60"
                                    :class="
                                        editForm.type === 'internship'
                                            ? 'border-primary bg-primary/10 text-primary'
                                            : 'border-border'
                                    "
                                    @click="editForm.type = 'internship'"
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
                            <InputError :message="editForm.errors.type" />
                        </div>

                        <div class="grid gap-2">
                            <Label>Title</Label>
                            <Input
                                v-model="editForm.title"
                                placeholder="Software Engineer Intern"
                            />
                            <InputError :message="editForm.errors.title" />
                        </div>

                        <div class="grid gap-2">
                            <Label>Description</Label>
                            <RichTextEditor
                                v-model="editForm.description"
                                placeholder="Responsibilities, requirements, and who should apply"
                            />
                            <InputError
                                :message="editForm.errors.description"
                            />
                        </div>
                    </div>

                    <div class="grid gap-4 lg:grid-cols-2">
                        <div class="grid gap-2 sm:col-span-2">
                            <Label>Location</Label>
                            <Input
                                v-model="editForm.location"
                                placeholder="Office, building, city, or remote"
                            />
                            <InputError :message="editForm.errors.location" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary min (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_min"
                                type="number"
                                min="0"
                                placeholder="1800"
                            />
                            <InputError :message="editForm.errors.salary_min" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Salary max (RM/month)</Label>
                            <Input
                                v-model="editForm.salary_max"
                                type="number"
                                min="0"
                                placeholder="2800"
                            />
                            <InputError :message="editForm.errors.salary_max" />
                        </div>
                        <div class="grid gap-2 sm:col-span-2">
                            <Label>Application URL</Label>
                            <Input
                                v-model="editForm.application_url"
                                placeholder="https://company.com/careers"
                            />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
                            class="px-4"
                            :disabled="editForm.processing"
                        >
                            Save changes
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="secondary"
                            @click="cancelEdit"
                        >
                            Cancel
                        </Button>
                    </div>
                </form>
            </article>

            <EmptyState
                v-if="filteredPostings.length === 0"
                message="No postings match this view."
            />
        </section>
    </div>
</template>
