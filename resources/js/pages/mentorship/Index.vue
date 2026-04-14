<script setup lang="ts">
import { computed, ref } from 'vue';
import AvailableMentorCard from '@/components/mentorship/AvailableMentorCard.vue';
import Heading from '@/components/Heading.vue';
import RequestCard from '@/components/mentorship/RequestCard.vue';
import RequestForm from '@/components/mentorship/RequestForm.vue';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';

type UserRef = {
    id: number | null;
    name: string | null;
};

type MentorshipRequest = {
    id: number;
    status: 'pending' | 'accepted' | 'rejected';
    request_message: string | null;
    created_at: string | null;
    student: UserRef;
    alumni: UserRef;
    update_url?: string;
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
}>();

const selectedAlumniId = ref<number | null>(null);
const requestDialogOpen = ref(false);
const selectedAlumni = computed(() =>
    props.available_alumni.find((item) => item.id === selectedAlumniId.value) ?? null,
);

const openRequestDialog = (id: number) => {
    selectedAlumniId.value = id;
    requestDialogOpen.value = true;
};
</script>

<template>
    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship"
            description="Connect students with alumni mentors."
            variant="small"
        />

        <section v-if="role === 'student'" class="space-y-3">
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
            <p v-if="available_alumni.length === 0" class="text-sm text-muted-foreground">
                No alumni are currently marked as available for mentorship.
            </p>
        </section>

        <Dialog v-if="role === 'student'" v-model:open="requestDialogOpen">
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>Request mentorship</DialogTitle>
                    <DialogDescription>
                        Send your request to {{ selectedAlumni?.name || 'selected alumni' }}.
                    </DialogDescription>
                </DialogHeader>
                <RequestForm
                    :selected-alumni="selectedAlumni"
                    :store-url="store_request_url"
                    @cancel="requestDialogOpen = false"
                />
            </DialogContent>
        </Dialog>

        <section v-if="role === 'student'" class="space-y-3">
            <h2 class="text-base font-medium">My requests</h2>
            <RequestCard v-for="item in requests.outgoing" :key="item.id" :item="item" :role="role" />
            <p v-if="requests.outgoing.length === 0" class="text-sm text-muted-foreground">
                You have not sent any requests yet.
            </p>
        </section>

        <section v-else class="space-y-3">
            <h2 class="text-base font-medium">Incoming requests</h2>
            <RequestCard v-for="item in requests.incoming" :key="item.id" :item="item" :role="role" />
            <p v-if="requests.incoming.length === 0" class="text-sm text-muted-foreground">
                You have no incoming requests.
            </p>
        </section>
    </div>
</template>
