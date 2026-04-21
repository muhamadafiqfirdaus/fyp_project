<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

type Posting = {
    id: number;
    type: 'job' | 'internship';
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    title: string;
    description: string;
    location: string | null;
    application_url: string | null;
    created_at: string | null;
    update_url: string;
    delete_url: string;
};

type Props = {
    postings: Posting[];
    store_url: string;
    status?: string | null;
};

const props = defineProps<Props>();
const pendingPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'pending'),
);
const approvedPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'approved'),
);
const rejectedPostings = computed(() =>
    props.postings.filter((posting) => posting.status === 'rejected'),
);

const editingId = ref<number | null>(null);

const createForm = useForm({
    type: 'job',
    title: '',
    description: '',
    location: '',
    application_url: '',
});

const editForm = useForm({
    type: 'job',
    title: '',
    description: '',
    location: '',
    application_url: '',
});

const submitCreate = () => {
    createForm.post(props.store_url, {
        preserveScroll: true,
        onSuccess: () => {
            createForm.reset();
            createForm.type = 'job';
        },
    });
};

const startEdit = (posting: Posting) => {
    editingId.value = posting.id;
    editForm.type = posting.type;
    editForm.title = posting.title;
    editForm.description = posting.description;
    editForm.location = posting.location ?? '';
    editForm.application_url = posting.application_url ?? '';
    editForm.clearErrors();
};

const cancelEdit = () => {
    editingId.value = null;
    editForm.reset();
    editForm.clearErrors();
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
    <Head title="My postings" />

    <div class="space-y-6 p-4">
        <Heading
            title="Job & internship postings"
            description="Create and manage your job and internship postings."
        />

        <div
            v-if="status"
            class="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700"
        >
            {{ status }}
        </div>

        <section class="rounded-lg border bg-card p-4 md:p-6">
            <h2 class="text-base font-medium">Create posting</h2>
            <form class="mt-4 grid gap-4" @submit.prevent="submitCreate">
                <div class="grid gap-2">
                    <Label for="type">Type</Label>
                    <select
                        id="type"
                        v-model="createForm.type"
                        class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                    >
                        <option value="job">Full time</option>
                        <option value="internship">Internship</option>
                    </select>
                    <InputError :message="createForm.errors.type" />
                </div>

                <div class="grid gap-2">
                    <Label for="title">Title</Label>
                    <Input id="title" v-model="createForm.title" />
                    <InputError :message="createForm.errors.title" />
                </div>

                <div class="grid gap-2">
                    <Label for="description">Description</Label>
                    <textarea
                        id="description"
                        v-model="createForm.description"
                        rows="5"
                        class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                    />
                    <InputError :message="createForm.errors.description" />
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="grid gap-2">
                        <Label for="location">Location</Label>
                        <Input id="location" v-model="createForm.location" />
                        <InputError :message="createForm.errors.location" />
                    </div>

                    <div class="grid gap-2">
                        <Label for="application_url">Application URL</Label>
                        <Input
                            id="application_url"
                            v-model="createForm.application_url"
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
                    Publish posting
                </Button>
            </form>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Under review</h2>
            <article
                v-for="posting in pendingPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.type }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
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

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label>Location</Label>
                            <Input v-model="editForm.location" />
                            <InputError :message="editForm.errors.location" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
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
            <div
                v-if="pendingPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No postings under review.
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Approved</h2>
            <article
                v-for="posting in approvedPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.type }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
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

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label>Location</Label>
                            <Input v-model="editForm.location" />
                            <InputError :message="editForm.errors.location" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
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
            <div
                v-if="approvedPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No approved postings yet.
            </div>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Rejected</h2>

            <article
                v-for="posting in rejectedPostings"
                :key="posting.id"
                class="rounded-lg border bg-card p-4 md:p-5"
            >
                <div v-if="editingId !== posting.id" class="space-y-3">
                    <div
                        class="flex flex-wrap items-center justify-between gap-2"
                    >
                        <h3 class="text-base font-medium">
                            {{ posting.title }}
                        </h3>
                        <div class="flex items-center gap-2">
                            <span
                                class="rounded-md bg-secondary px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.type }}
                            </span>
                            <span
                                class="rounded-md border px-2 py-1 text-xs capitalize"
                            >
                                {{ posting.status }}
                            </span>
                        </div>
                    </div>
                    <p
                        class="text-sm whitespace-pre-wrap text-muted-foreground"
                    >
                        {{ posting.description }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Location:</span>
                        {{ posting.location || '-' }}
                    </p>
                    <p class="text-sm">
                        <span class="font-medium">Application URL:</span>
                        <a
                            v-if="posting.application_url"
                            :href="posting.application_url"
                            target="_blank"
                            class="text-primary underline underline-offset-4"
                        >
                            {{ posting.application_url }}
                        </a>
                        <span v-else>-</span>
                    </p>
                    <p
                        class="rounded-md border border-destructive/30 bg-destructive/5 px-3 py-2 text-sm text-destructive"
                    >
                        <span class="font-medium">Admin rejection reason:</span>
                        {{ posting.rejection_reason || 'No reason provided.' }}
                    </p>
                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="button"
                            size="sm"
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

                <form
                    v-else
                    class="grid gap-4"
                    @submit.prevent="submitEdit(posting)"
                >
                    <div class="grid gap-2">
                        <Label>Type</Label>
                        <select
                            v-model="editForm.type"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm"
                        >
                            <option value="job">Full time</option>
                            <option value="internship">Internship</option>
                        </select>
                        <InputError :message="editForm.errors.type" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Title</Label>
                        <Input v-model="editForm.title" />
                        <InputError :message="editForm.errors.title" />
                    </div>

                    <div class="grid gap-2">
                        <Label>Description</Label>
                        <textarea
                            v-model="editForm.description"
                            rows="5"
                            class="min-h-24 rounded-md border border-input bg-background px-3 py-2 text-sm"
                        />
                        <InputError :message="editForm.errors.description" />
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div class="grid gap-2">
                            <Label>Location</Label>
                            <Input v-model="editForm.location" />
                            <InputError :message="editForm.errors.location" />
                        </div>
                        <div class="grid gap-2">
                            <Label>Application URL</Label>
                            <Input v-model="editForm.application_url" />
                            <InputError
                                :message="editForm.errors.application_url"
                            />
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Button
                            type="submit"
                            size="sm"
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

            <div
                v-if="rejectedPostings.length === 0"
                class="rounded-lg border border-dashed p-6 text-center text-sm text-muted-foreground"
            >
                No rejected postings.
            </div>
        </section>
    </div>
</template>
