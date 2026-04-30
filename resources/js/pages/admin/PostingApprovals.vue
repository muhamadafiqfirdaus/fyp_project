<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import Heading from '@/components/Heading.vue';
import InputError from '@/components/InputError.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type PostingApproval = {
    id: number;
    type: 'job' | 'internship';
    title: string;
    description: string;
    location: string | null;
    latitude: number | null;
    longitude: number | null;
    salary_min: number | null;
    salary_max: number | null;
    application_url: string | null;
    status: 'pending' | 'approved' | 'rejected' | 'expired';
    rejection_reason: string | null;
    created_at: string | null;
    expires_at: string | null;
    renewed_at: string | null;
    employer_name: string | null;
    company_name: string | null;
    employer_email: string | null;
    update_url: string;
};

defineProps<{
    postings: PostingApproval[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Posting approvals',
                href: '/admin/posting-approvals',
            },
        ],
    },
});

const badgeVariantByStatus = {
    pending: 'secondary',
    approved: 'default',
    rejected: 'destructive',
    expired: 'secondary',
} as const;

const formatSalaryRange = (
    salaryMin: PostingApproval['salary_min'],
    salaryMax: PostingApproval['salary_max'],
) => {
    if (salaryMin === null || salaryMax === null) {
        return '-';
    }

    return `RM ${salaryMin.toLocaleString()} - RM ${salaryMax.toLocaleString()} / month`;
};

const mapUrlForPosting = (posting: PostingApproval) => {
    if (posting.latitude !== null && posting.longitude !== null) {
        return `https://www.google.com/maps/search/?api=1&query=${posting.latitude},${posting.longitude}`;
    }

    if (posting.location) {
        return `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(posting.location)}`;
    }

    return null;
};

const formatDate = (value: string | null) => {
    if (!value) {
        return '-';
    }

    return new Date(value).toLocaleDateString();
};
</script>

<template>
    <Head title="Posting approvals" />

    <div class="space-y-6 p-4">
        <Heading
            title="Posting approvals"
            description="Review employer job and internship submissions."
        />

        <div class="overflow-hidden rounded-lg border">
            <table class="w-full text-sm">
                <thead class="bg-muted/50 text-left">
                    <tr>
                        <th class="px-4 py-3 font-medium">Posting</th>
                        <th class="px-4 py-3 font-medium">Employer</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr
                        v-for="posting in postings"
                        :key="posting.id"
                        class="border-t align-top"
                    >
                        <td class="space-y-1 px-4 py-3">
                            <p class="font-medium">{{ posting.title }}</p>
                            <p class="text-xs text-muted-foreground capitalize">
                                {{ posting.type }}
                            </p>
                            <p class="text-sm text-muted-foreground">
                                {{ posting.description }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Location: {{ posting.location || '-' }}
                            </p>
                            <a
                                v-if="mapUrlForPosting(posting)"
                                :href="mapUrlForPosting(posting) || ''"
                                target="_blank"
                                class="inline-flex text-xs font-medium text-primary underline underline-offset-4"
                            >
                                Open in map
                            </a>
                            <p class="text-xs text-muted-foreground">
                                Salary:
                                {{
                                    formatSalaryRange(
                                        posting.salary_min,
                                        posting.salary_max,
                                    )
                                }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                Expires: {{ formatDate(posting.expires_at) }}
                            </p>
                            <p
                                v-if="posting.renewed_at"
                                class="text-xs text-muted-foreground"
                            >
                                Renewed:
                                {{ formatDate(posting.renewed_at) }}
                            </p>
                            <p
                                v-if="posting.status === 'rejected'"
                                class="rounded-md border border-destructive/30 bg-destructive/5 px-2 py-1 text-xs text-destructive"
                            >
                                Reason: {{ posting.rejection_reason || '-' }}
                            </p>
                        </td>
                        <td class="space-y-1 px-4 py-3">
                            <p class="font-medium">
                                {{ posting.employer_name || '-' }}
                            </p>
                            <p class="text-muted-foreground">
                                {{ posting.company_name || '-' }}
                            </p>
                            <p class="text-xs text-muted-foreground">
                                {{ posting.employer_email || '-' }}
                            </p>
                        </td>
                        <td class="px-4 py-3">
                            <Badge
                                :variant="badgeVariantByStatus[posting.status]"
                            >
                                {{ posting.status }}
                            </Badge>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap gap-2">
                                <Form
                                    :action="posting.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="approved"
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        :disabled="
                                            processing ||
                                            posting.status === 'approved'
                                        "
                                    >
                                        Approve
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>
                                <Form
                                    :action="posting.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="rejected"
                                    />
                                    <textarea
                                        name="rejection_reason"
                                        rows="2"
                                        class="mb-2 min-h-14 w-full rounded-md border border-input bg-background px-2 py-1 text-xs"
                                        placeholder="Required rejection reason"
                                        :required="
                                            posting.status !== 'rejected'
                                        "
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="destructive"
                                        :disabled="
                                            processing ||
                                            posting.status === 'rejected'
                                        "
                                    >
                                        Reject
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>
                                <Form
                                    :action="posting.update_url"
                                    method="post"
                                    v-slot="{ processing, errors }"
                                >
                                    <input
                                        type="hidden"
                                        name="_method"
                                        value="PATCH"
                                    />
                                    <input
                                        type="hidden"
                                        name="status"
                                        value="pending"
                                    />
                                    <Button
                                        type="submit"
                                        size="sm"
                                        variant="secondary"
                                        :disabled="
                                            processing ||
                                            posting.status === 'pending'
                                        "
                                    >
                                        Set pending
                                    </Button>
                                    <InputError
                                        :message="errors.status"
                                        class="mt-1"
                                    />
                                </Form>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="postings.length === 0" class="border-t">
                        <td
                            colspan="4"
                            class="px-4 py-6 text-center text-muted-foreground"
                        >
                            No postings available for moderation.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
