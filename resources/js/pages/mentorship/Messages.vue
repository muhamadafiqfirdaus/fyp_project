<script setup lang="ts">
import { onMounted, onUnmounted, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
import MessageThread from '@/components/mentorship/MessageThread.vue';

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

type RealtimeMessageEvent = {
    message: MentorshipMessage;
};

type EchoChannel = {
    listen: (event: string, callback: (payload: RealtimeMessageEvent) => void) => EchoChannel;
};

type EchoClient = {
    private: (channel: string) => EchoChannel;
    leave?: (channel: string) => void;
};

const props = defineProps<{
    request: MentorshipRequest;
    messages: MentorshipMessage[];
    current_user_id: number;
    store_message_url: string;
}>();

const liveMessages = ref<MentorshipMessage[]>([...props.messages]);

watch(
    () => props.messages,
    (nextMessages) => {
        liveMessages.value = [...nextMessages];
    },
);

const channelName = `mentorship.request.${props.request.id}`;

onMounted(() => {
    const echo = window.Echo as EchoClient | undefined;

    if (! echo?.private) {
        return;
    }

    echo.private(channelName).listen('.mentorship.message.sent', (payload) => {
        if (liveMessages.value.some((item) => item.id === payload.message.id)) {
            return;
        }

        liveMessages.value.push(payload.message);
    });
});

onUnmounted(() => {
    const echo = window.Echo as EchoClient | undefined;
    echo?.leave?.(channelName);
});
</script>

<template>
    <div class="space-y-6 px-4 py-6 md:px-6">
        <Heading
            title="Mentorship messages"
            :description="`Student: ${request.student.name || '-'} | Alumni: ${request.alumni.name || '-'}`"
            variant="small"
        />

        <MessageThread
            :items="liveMessages"
            :current-user-id="current_user_id"
            :store-url="store_message_url"
        />
    </div>
</template>
