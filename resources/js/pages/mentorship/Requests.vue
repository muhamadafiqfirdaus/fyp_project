<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import RequestCard from '@/components/mentorship/RequestCard.vue';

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

defineProps<{
    role: 'student' | 'alumni';
    requests: {
        incoming: MentorshipRequest[];
        outgoing: MentorshipRequest[];
    };
}>();
</script>

<template>
    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship requests"
            description="Track and manage all requests."
            variant="small"
        />

        <section class="space-y-3">
            <h2 class="text-base font-medium">Incoming</h2>
            <RequestCard v-for="item in requests.incoming" :key="item.id" :item="item" :role="role" />
            <p v-if="requests.incoming.length === 0" class="text-sm text-muted-foreground">
                No incoming requests.
            </p>
        </section>

        <section class="space-y-3">
            <h2 class="text-base font-medium">Outgoing</h2>
            <RequestCard v-for="item in requests.outgoing" :key="item.id" :item="item" :role="role" />
            <p v-if="requests.outgoing.length === 0" class="text-sm text-muted-foreground">
                No outgoing requests.
            </p>
        </section>
    </div>
</template>
