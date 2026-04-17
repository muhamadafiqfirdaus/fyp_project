<script setup lang="ts">
import Heading from '@/components/Heading.vue';
import MessageThread from '@/components/mentorship/MessageThread.vue';
import { Head } from '@inertiajs/vue3';

type UserRef = {
    id: number | null;
    name: string | null;
};

type MentorshipRequest = {
    id: number;
    status: 'pending' | 'accepted' | 'rejected';
    student: UserRef;
    alumni: UserRef;
};

type MentorshipMessage = {
    id: number;
    message: string;
    created_at: string | null;
    sender: UserRef;
};

defineProps<{
    request: MentorshipRequest;
    messages: MentorshipMessage[];
    current_user_id: number;
    store_message_url: string;
}>();

defineOptions({
    layout: {
        breadcrumbs: [
            {
                title: 'Mentorship',
                href: '/mentorship',
            },
            {
                title: 'Messages',
                href: '',
            },
        ],
    },
});
</script>

<template>
    <Head title="Mentorship messages" />

    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship messages"
            :description="`Student: ${request.student.name || '-'} | Alumni: ${request.alumni.name || '-'}`"
            variant="small"
        />

        <MessageThread
            :items="messages"
            :current-user-id="current_user_id"
            :store-url="store_message_url"
        />
    </div>
</template>

