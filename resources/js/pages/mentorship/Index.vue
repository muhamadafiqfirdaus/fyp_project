<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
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
};

type MentorshipRequest = {
    id: number;
    status: 'pending' | 'accepted' | 'rejected';
    title: string | null;
    request_message: string | null;
    created_at: string | null;
    student: UserRef;
    alumni: UserRef;
    update_url?: string | null;
    messages_url: string;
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

type StudentSection = 'available' | 'request' | 'accepted';
type AlumniSection = 'incoming' | 'accepted';

const page = usePage();
const selectedAlumniId = ref<number | null>(null);
const requestDialogOpen = ref(false);
const activeStudentSection = ref<StudentSection>('available');
const activeAlumniSection = ref<AlumniSection>('incoming');
const selectedAlumni = computed(
    () =>
        props.available_alumni.find(
            (item) => item.id === selectedAlumniId.value,
        ) ?? null,
);
const requestedItems = computed(() =>
    props.requests.outgoing.filter((item) => item.status !== 'accepted'),
);
const acceptedItems = computed(() =>
    props.requests.outgoing.filter((item) => item.status === 'accepted'),
);
const incomingItems = computed(() =>
    props.requests.incoming.filter((item) => item.status === 'pending'),
);
const acceptedIncomingItems = computed(() =>
    props.requests.incoming.filter((item) => item.status === 'accepted'),
);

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
        </div>

        <div
            v-if="role === 'alumni'"
            class="inline-flex rounded-lg border bg-card p-1"
        >
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeAlumniSection === 'incoming'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeAlumniSection = 'incoming'"
            >
                Incoming requests
            </button>
            <button
                type="button"
                class="rounded-md px-3 py-1.5 text-sm transition"
                :class="
                    activeAlumniSection === 'accepted'
                        ? 'bg-primary text-primary-foreground'
                        : 'text-muted-foreground hover:text-foreground'
                "
                @click="activeAlumniSection = 'accepted'"
            >
                Accepted
            </button>
        </div>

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
            />
            <p
                v-if="acceptedItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You do not have accepted mentors yet.
            </p>
        </section>

        <section
            v-if="role === 'alumni' && activeAlumniSection === 'incoming'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Incoming requests</h2>
            <RequestCard
                v-for="item in incomingItems"
                :key="item.id"
                :item="item"
                :role="role"
            />
            <p
                v-if="incomingItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You have no incoming requests.
            </p>
        </section>

        <section
            v-if="role === 'alumni' && activeAlumniSection === 'accepted'"
            class="space-y-3"
        >
            <h2 class="text-base font-medium">Accepted</h2>
            <RequestCard
                v-for="item in acceptedIncomingItems"
                :key="item.id"
                :item="item"
                :role="role"
            />
            <p
                v-if="acceptedIncomingItems.length === 0"
                class="text-sm text-muted-foreground"
            >
                You do not have accepted mentorships yet.
            </p>
        </section>
    </div>
</template>
