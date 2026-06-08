<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import {
    BriefcaseBusiness,
    CalendarClock,
    ExternalLink,
    Mail,
    MapPin,
    Wallet,
} from 'lucide-vue-next';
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
    company_description: string | null;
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

const formatPostingType = (type: PostingApproval['type']) =>
    type === 'job' ? 'Job' : 'Internship';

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

const statusLabel = (status: PostingApproval['status']) =>
    status.charAt(0).toUpperCase() + status.slice(1);
</script>

<template>
    <Head title="Posting approvals" />

    <div class="space-y-6 p-4">
        <Heading
            title="Posting approvals"
            description="Review employer job and internship submissions."
        />

        <div v-if="postings.length > 0" class="space-y-4">
            <article
                v-for="posting in postings"
                :key="posting.id"
                class="surface-card interactive-card overflow-hidden"
            >
                <div
                    class="grid gap-0 divide-y divide-border lg:grid-cols-[minmax(0,1fr)_320px] lg:divide-x lg:divide-y-0"
                >
                    <div class="space-y-5 p-5">
                        <div
                            class="flex flex-col gap-3 md:flex-row md:items-start md:justify-between"
                        >
                            <div class="min-w-0">
                                <p
                                    class="text-xs font-medium tracking-wide text-muted-foreground uppercase"
                                >
                                    {{ formatPostingType(posting.type) }}
                                    posting
                                </p>
                                <h2
                                    class="mt-2 text-lg leading-tight font-semibold"
                                >
                                    {{ posting.title }}
                                </h2>
                                <p
                                    class="mt-2 line-clamp-3 text-sm text-muted-foreground"
                                >
                                    {{ posting.description }}
                                </p>
                            </div>
                            <Badge
                                class="w-fit shrink-0"
                                :variant="badgeVariantByStatus[posting.status]"
                            >
                                {{ statusLabel(posting.status) }}
                            </Badge>
                        </div>

                        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                            <div
                                class="rounded-md border border-border bg-muted/20 p-3"
                            >
                                <div
                                    class="flex items-center gap-2 text-xs font-medium text-muted-foreground uppercase"
                                >
                                    <MapPin class="size-3.5 text-primary" />
                                    Location
                                </div>
                                <p class="mt-2 text-sm">
                                    {{ posting.location || '-' }}
                                </p>
                                <a
                                    v-if="mapUrlForPosting(posting)"
                                    :href="mapUrlForPosting(posting) || ''"
                                    target="_blank"
                                    rel="noreferrer"
                                    class="mt-2 inline-flex items-center gap-1 text-xs font-medium text-primary"
                                >
                                    Open map
                                    <ExternalLink class="size-3" />
                                </a>
                            </div>

                            <div
                                class="rounded-md border border-border bg-muted/20 p-3"
                            >
                                <div
                                    class="flex items-center gap-2 text-xs font-medium text-muted-foreground uppercase"
                                >
                                    <Wallet class="size-3.5 text-primary" />
                                    Salary
                                </div>
                                <p class="mt-2 text-sm">
                                    {{
                                        formatSalaryRange(
                                            posting.salary_min,
                                            posting.salary_max,
                                        )
                                    }}
                                </p>
                            </div>

                            <div
                                class="rounded-md border border-border bg-muted/20 p-3"
                            >
                                <div
                                    class="flex items-center gap-2 text-xs font-medium text-muted-foreground uppercase"
                                >
                                    <CalendarClock
                                        class="size-3.5 text-primary"
                                    />
                                    Validity
                                </div>
                                <p class="mt-2 text-sm">
                                    Expires {{ formatDate(posting.expires_at) }}
                                </p>
                                <p
                                    v-if="posting.renewed_at"
                                    class="mt-1 text-xs text-muted-foreground"
                                >
                                    Renewed
                                    {{ formatDate(posting.renewed_at) }}
                                </p>
                            </div>
                        </div>

                        <div
                            v-if="posting.status === 'rejected'"
                            class="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm text-destructive"
                        >
                            <p class="font-medium">Rejection reason</p>
                            <p class="mt-1">
                                {{ posting.rejection_reason || '-' }}
                            </p>
                        </div>
                    </div>

                    <aside class="space-y-5 bg-muted/20 p-5">
                        <section>
                            <p
                                class="text-xs font-medium text-muted-foreground uppercase"
                            >
                                Submitted by
                            </p>
                            <div class="mt-3 flex items-start gap-3">
                                <span
                                    class="inline-flex size-10 shrink-0 items-center justify-center rounded-md bg-primary/10 text-sm font-semibold text-primary"
                                >
                                    {{
                                        (
                                            posting.company_name ||
                                            posting.employer_name ||
                                            'U'
                                        )
                                            .charAt(0)
                                            .toUpperCase()
                                    }}
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium">
                                        {{ posting.company_name || '-' }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-muted-foreground"
                                    >
                                        {{ posting.employer_name || '-' }}
                                    </p>
                                    <p
                                        class="mt-1 flex items-center gap-1 text-xs text-muted-foreground"
                                    >
                                        <Mail class="size-3" />
                                        {{ posting.employer_email || '-' }}
                                    </p>
                                    <p
                                        v-if="posting.company_description"
                                        class="mt-3 line-clamp-4 text-xs leading-5 text-muted-foreground"
                                    >
                                        {{ posting.company_description }}
                                    </p>
                                </div>
                            </div>
                        </section>

                        <section class="space-y-3 border-t pt-5">
                            <p
                                class="text-xs font-medium text-muted-foreground uppercase"
                            >
                                Moderation decision
                            </p>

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
                                    class="w-full"
                                    :disabled="
                                        processing ||
                                        posting.status === 'approved'
                                    "
                                >
                                    Approve posting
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
                                class="space-y-2"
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
                                    rows="3"
                                    class="min-h-20 w-full resize-y rounded-md border border-input bg-background px-3 py-2 text-sm"
                                    placeholder="Write rejection reason"
                                    :required="posting.status !== 'rejected'"
                                />
                                <Button
                                    type="submit"
                                    class="w-full"
                                    variant="destructive"
                                    :disabled="
                                        processing ||
                                        posting.status === 'rejected'
                                    "
                                >
                                    Reject posting
                                </Button>
                                <InputError
                                    :message="
                                        errors.rejection_reason || errors.status
                                    "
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
                                    class="w-full"
                                    variant="secondary"
                                    :disabled="
                                        processing ||
                                        posting.status === 'pending'
                                    "
                                >
                                    Return to pending
                                </Button>
                                <InputError
                                    :message="errors.status"
                                    class="mt-1"
                                />
                            </Form>
                        </section>
                    </aside>
                </div>
            </article>
        </div>

        <div
            v-else
            class="surface-card flex min-h-56 flex-col items-center justify-center p-8 text-center"
        >
            <BriefcaseBusiness class="size-8 text-primary" />
            <h2 class="mt-4 text-lg font-semibold">No postings to review</h2>
            <p class="mt-2 max-w-md text-sm text-muted-foreground">
                New employer and alumni submissions will appear here for admin
                moderation.
            </p>
        </div>
    </div>
</template>
