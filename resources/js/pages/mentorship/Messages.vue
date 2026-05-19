<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft } from 'lucide-vue-next';
import MessageThread from '@/components/mentorship/MessageThread.vue';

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
        | 'completed';
    student: UserRef;
    alumni: UserRef;
};

type MentorshipMessage = {
    id: number;
    message: string;
    attachment: {
        name: string;
        mime_type: string | null;
        size: number | null;
        is_image: boolean;
        is_pdf: boolean;
        download_url: string;
    } | null;
    created_at: string | null;
    sender: UserRef;
};

defineProps<{
    request: MentorshipRequest;
    messages: MentorshipMessage[];
    current_user_id: number;
    store_message_url: string;
}>();

const participantName = (name: string | null) => name || '-';

const participantInitials = (name: string | null) =>
    (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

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

    <div
        class="flex h-[calc(100dvh-4rem)] flex-col gap-5 overflow-hidden px-4 py-6 md:px-6"
    >
        <Link
            href="/mentorship"
            class="inline-flex w-fit shrink-0 items-center gap-2 text-sm font-medium text-muted-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to mentorship
        </Link>

        <section
            class="grid min-h-0 flex-1 items-stretch gap-5 lg:grid-cols-[minmax(0,1fr)_320px]"
        >
            <MessageThread
                :items="messages"
                :current-user-id="current_user_id"
                :store-url="store_message_url"
                :can-reply="
                    request.status === 'accepted' ||
                    request.status === 'completion_pending'
                "
            />

            <aside
                class="min-h-0 space-y-4 overflow-y-auto rounded-lg border bg-card p-5 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden"
            >
                <div>
                    <h2 class="text-base font-semibold">Mentorship info</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Participants in this mentorship request.
                    </p>
                </div>

                <div class="space-y-4 text-sm">
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        >
                            <img
                                v-if="request.student.avatar"
                                :src="request.student.avatar"
                                :alt="request.student.name || 'Student profile'"
                                class="size-full object-cover"
                            />
                            <span v-else>
                                {{ participantInitials(request.student.name) }}
                            </span>
                        </div>
                        <div>
                            <p class="font-medium">Student</p>
                            <p class="text-muted-foreground">
                                {{ participantName(request.student.name) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <div
                            class="flex size-9 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        >
                            <img
                                v-if="request.alumni.avatar"
                                :src="request.alumni.avatar"
                                :alt="
                                    request.alumni.name ||
                                    'Alumni mentor profile'
                                "
                                class="size-full object-cover"
                            />
                            <span v-else>
                                {{ participantInitials(request.alumni.name) }}
                            </span>
                        </div>
                        <div>
                            <p class="font-medium">Alumni mentor</p>
                            <p class="text-muted-foreground">
                                {{ participantName(request.alumni.name) }}
                            </p>
                        </div>
                    </div>
                </div>
            </aside>
        </section>
    </div>
</template>
