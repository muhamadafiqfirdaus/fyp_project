<script setup lang="ts">
import { Link, router, usePage } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import Heading from '@/components/Heading.vue';
import AvailableMentorCard from '@/components/mentorship/AvailableMentorCard.vue';
import RequestCard from '@/components/mentorship/RequestCard.vue';
import RequestForm from '@/components/mentorship/RequestForm.vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type UserRef = {
    id: number | null;
    name: string | null;
    avatar: string | null;
};

type MentorshipRequest = {
    id: number;
    status:
        | 'pending'
        | 'accepted'
        | 'rejected'
        | 'completion_pending'
        | 'completed'
        | 'cancelled';
    title: string | null;
    request_message: string | null;
    created_at: string | null;
    student: UserRef;
    alumni: UserRef;
    update_url?: string | null;
    messages_url: string;
    cancelled_by_name?: string | null;
    cancelled_at?: string | null;
    cancellation_reason?: string | null;
};

type AlumniOption = {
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

const props = defineProps<{
    role: 'student' | 'alumni';
    requests: {
        incoming: MentorshipRequest[];
        outgoing: MentorshipRequest[];
    };
    available_alumni: AlumniOption[];
    store_request_url: string;
    status?: string | null;
}>();

type StudentSection = 'available' | 'request' | 'accepted' | 'completed';

const page = usePage();
const selectedAlumniId = ref<number | null>(null);
const requestDialogOpen = ref(false);
const activeStudentSection = ref<StudentSection>('available');
const selectedAlumni = computed(
    () =>
        props.available_alumni.find(
            (item) => item.id === selectedAlumniId.value,
        ) ?? null,
);
const requestedItems = computed(() =>
    props.requests.outgoing.filter(
        (item) =>
            ![
                'accepted',
                'completion_pending',
                'completed',
                'cancelled',
            ].includes(item.status),
    ),
);
const acceptedItems = computed(() =>
    props.requests.outgoing.filter((item) =>
        ['accepted', 'completion_pending'].includes(item.status),
    ),
);
const completedItems = computed(() =>
    props.requests.outgoing.filter((item) => item.status === 'completed'),
);
const incomingItems = computed(() =>
    props.requests.incoming.filter((item) => item.status === 'pending'),
);
const acceptedIncomingItems = computed(() =>
    props.requests.incoming.filter((item) =>
        ['accepted', 'completion_pending'].includes(item.status),
    ),
);
const completedIncomingItems = computed(() =>
    props.requests.incoming.filter((item) => item.status === 'completed'),
);
const cancelledItems = computed(() => {
    const source =
        props.role === 'alumni'
            ? props.requests.incoming
            : props.requests.outgoing;

    return source.filter((item) => item.status === 'cancelled');
});

const cancelDialogOpen = ref(false);
const cancelTarget = ref<MentorshipRequest | null>(null);
const cancelReason = ref('');
const cancelSubmitting = ref(false);

function openCancelDialog(request: MentorshipRequest): void {
    cancelTarget.value = request;
    cancelReason.value = '';
    cancelDialogOpen.value = true;
}

function submitCancel(): void {
    const target = cancelTarget.value;

    if (!target?.update_url) {
        return;
    }

    cancelSubmitting.value = true;
    router.patch(
        target.update_url,
        {
            status: 'cancelled',
            cancellation_reason: cancelReason.value.trim() || null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                cancelSubmitting.value = false;
                cancelDialogOpen.value = false;
                cancelTarget.value = null;
            },
        },
    );
}

const openRequestDialog = (id: number) => {
    selectedAlumniId.value = id;
    requestDialogOpen.value = true;
};

onMounted(() => {
    if (props.role !== 'student') {
        return;
    }

    const currentUrl = new URL(page.url, window.location.origin);
    const mentorId = Number.parseInt(
        currentUrl.searchParams.get('mentor') ?? '',
        10,
    );

    if (Number.isNaN(mentorId)) {
        return;
    }

    const found = props.available_alumni.some((item) => item.id === mentorId);

    if (!found) {
        return;
    }

    activeStudentSection.value = 'available';
    openRequestDialog(mentorId);
});

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mentorship',
                href: '/mentorship',
            },
        ],
    },
});
</script>

<template>
    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship"
            description="Connect students with alumni mentors."
            variant="small"
        />

        <p
            v-if="status"
            class="rounded-md border border-primary/30 bg-primary/5 px-3 py-2 text-sm text-primary"
        >
            {{ status }}
        </p>

        <div
            v-if="role === 'student'"
            class="inline-flex rounded-lg border bg-card p-1"
        >
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeStudentSection === 'available'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeStudentSection = 'available'"
            >
                Available alumni mentors
            </button>
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeStudentSection === 'request'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeStudentSection = 'request'"
            >
                Request
            </button>
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeStudentSection === 'accepted'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeStudentSection = 'accepted'"
            >
                Accepted
            </button>
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeStudentSection === 'completed'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeStudentSection = 'completed'"
            >
                Completed
            </button>
        </div>

        <section v-if="role === 'alumni'" class="rounded-lg border bg-card p-5">
            <div
                class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between"
            >
                <div class="space-y-1">
                    <p class="text-sm font-medium text-muted-foreground">
                        Mentor workspace
                    </p>
                    <h2 class="text-xl font-semibold">
                        Review requests and continue accepted mentorships.
                    </h2>
                </div>
                <Link
                    href="/settings/profile"
                    class="inline-flex items-center justify-center rounded-md border px-3 py-2 text-sm font-medium"
                >
                    Edit availability
                </Link>
            </div>
        </section>

        <section
            v-if="role === 'student' && activeStudentSection === 'available'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Available alumni mentors</h2>
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <AvailableMentorCard
                    v-for="item in available_alumni"
                    :key="item.id"
                    :alumni="item"
                    :selected="item.id === selectedAlumniId"
                    @select="openRequestDialog"
                />
            </div>
            <p
                v-if="available_alumni.length === 0"
                class="text-sm text-muted-foreground"
            >
                No alumni are currently marked as available for mentorship.
            </p>
        </section>

        <Dialog v-if="role === 'student'" v-model:open="requestDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Request mentorship</DialogTitle>
                    <DialogDescription>
                        Send your request to
                        {{ selectedAlumni?.name || 'selected alumni' }}.
                    </DialogDescription>
                </DialogHeader>
                <RequestForm
                    :selected-alumni="selectedAlumni"
                    :store-url="store_request_url"
                    @cancel="requestDialogOpen = false"
                />
            </DialogContent>
        </Dialog>

        <section
            v-if="role === 'student' && activeStudentSection === 'request'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Request</h2>
            <RequestCard
                v-for="item in requestedItems"
                :key="item.id"
                :item="item"
                :role="role"
            />
            <p
                v-if="requestedItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You have no pending or rejected requests.
            </p>
        </section>

        <section
            v-if="role === 'student' && activeStudentSection === 'accepted'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Accepted</h2>
            <RequestCard
                v-for="item in acceptedItems"
                :key="item.id"
                :item="item"
                :role="role"
                @cancel="openCancelDialog"
            />
            <p
                v-if="acceptedItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You do not have accepted mentors yet.
            </p>
        </section>

        <section
            v-if="role === 'student' && activeStudentSection === 'completed'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Completed</h2>
            <RequestCard
                v-for="item in completedItems"
                :key="item.id"
                :item="item"
                :role="role"
            />
            <p
                v-if="completedItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You do not have completed mentorships yet.
            </p>
        </section>

        <section
            v-if="role === 'student' && cancelledItems.length > 0"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Cancelled mentorships</h2>
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="item in cancelledItems"
                    :key="item.id"
                    class="rounded-lg border border-border bg-card p-4 text-sm"
                >
                    <p class="font-medium">{{ item.title ?? 'Mentorship' }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Cancelled by {{ item.cancelled_by_name ?? 'Unknown' }}
                        <span v-if="item.cancelled_at">
                            on
                            {{
                                new Date(item.cancelled_at).toLocaleDateString()
                            }}
                        </span>
                    </p>
                    <p
                        v-if="item.cancellation_reason"
                        class="mt-2 text-xs text-foreground"
                    >
                        {{ item.cancellation_reason }}
                    </p>
                    <Link
                        :href="item.messages_url"
                        class="mt-3 inline-block text-xs font-medium text-primary hover:underline"
                    >
                        View messages
                    </Link>
                </article>
            </div>
        </section>

        <section
            v-if="role === 'alumni'"
            class="grid items-start gap-5 xl:grid-cols-3"
        >
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-medium">Incoming requests</h2>
                    <span class="rounded-full border px-2 py-0.5 text-xs">
                        {{ incomingItems.length }}
                    </span>
                </div>
                <RequestCard
                    v-for="item in incomingItems"
                    :key="item.id"
                    :item="item"
                    :role="role"
                />
                <p
                    v-if="incomingItems.length === 0"
                    class="rounded-lg border border-dashed p-5 text-sm text-muted-foreground"
                >
                    You have no incoming requests.
                </p>
            </div>

            <aside class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-medium">Active mentorships</h2>
                    <span class="rounded-full border px-2 py-0.5 text-xs">
                        {{ acceptedIncomingItems.length }}
                    </span>
                </div>
                <RequestCard
                    v-for="item in acceptedIncomingItems"
                    :key="item.id"
                    :item="item"
                    :role="role"
                    @cancel="openCancelDialog"
                />
                <p
                    v-if="acceptedIncomingItems.length === 0"
                    class="rounded-lg border border-dashed p-5 text-sm text-muted-foreground"
                >
                    You do not have active mentorships yet.
                </p>
            </aside>

            <aside class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                    <h2 class="text-base font-medium">Completed mentorships</h2>
                    <span class="rounded-full border px-2 py-0.5 text-xs">
                        {{ completedIncomingItems.length }}
                    </span>
                </div>
                <RequestCard
                    v-for="item in completedIncomingItems"
                    :key="item.id"
                    :item="item"
                    :role="role"
                />
                <p
                    v-if="completedIncomingItems.length === 0"
                    class="rounded-lg border border-dashed p-5 text-sm text-muted-foreground"
                >
                    You do not have completed mentorships yet.
                </p>
            </aside>
        </section>

        <section
            v-if="role === 'alumni' && cancelledItems.length > 0"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Cancelled mentorships</h2>
            <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
                <article
                    v-for="item in cancelledItems"
                    :key="item.id"
                    class="rounded-lg border border-border bg-card p-4 text-sm"
                >
                    <p class="font-medium">{{ item.title ?? 'Mentorship' }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">
                        Cancelled by {{ item.cancelled_by_name ?? 'Unknown' }}
                        <span v-if="item.cancelled_at">
                            on
                            {{
                                new Date(item.cancelled_at).toLocaleDateString()
                            }}
                        </span>
                    </p>
                    <p
                        v-if="item.cancellation_reason"
                        class="mt-2 text-xs text-foreground"
                    >
                        {{ item.cancellation_reason }}
                    </p>
                    <Link
                        :href="item.messages_url"
                        class="mt-3 inline-block text-xs font-medium text-primary hover:underline"
                    >
                        View messages
                    </Link>
                </article>
            </div>
        </section>

        <Dialog v-model:open="cancelDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>End mentorship</DialogTitle>
                    <DialogDescription>
                        This will close the mentorship for both sides. You can
                        both still read past messages.
                    </DialogDescription>
                </DialogHeader>

                <form class="space-y-4" @submit.prevent="submitCancel">
                    <div>
                        <label
                            for="cancel-reason"
                            class="text-sm font-medium text-foreground"
                        >
                            Reason (optional)
                        </label>
                        <textarea
                            id="cancel-reason"
                            v-model="cancelReason"
                            maxlength="500"
                            rows="4"
                            class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            placeholder="Schedule changed, goals achieved, etc."
                        />
                    </div>

                    <div class="flex justify-end gap-2">
                        <button
                            type="button"
                            class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                            @click="cancelDialogOpen = false"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="cancelSubmitting"
                            class="rounded-md bg-[#dc2626] px-3 py-2 text-sm font-medium text-white disabled:opacity-60"
                        >
                            {{
                                cancelSubmitting
                                    ? 'Ending...'
                                    : 'End mentorship'
                            }}
                        </button>
                    </div>
                </form>
            </DialogContent>
        </Dialog>
    </div>
</template>
