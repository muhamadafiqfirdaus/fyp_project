<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import RequestCard from '@/components/mentorship/RequestCard.vue';
import RequestForm from '@/components/mentorship/RequestForm.vue';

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
};

defineProps<{
    role: 'student' | 'alumni';
    requests: {
        incoming: MentorshipRequest[];
        outgoing: MentorshipRequest[];
    };
    available_alumni: AlumniOption[];
    store_request_url: string;
}>();
</script>

<template>
    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship"
            description="Connect students with alumni mentors."
            variant="small"
        />

        <RequestForm
            v-if="role === 'student'"
            :alumni="available_alumni"
            :store-url="store_request_url"
        />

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
