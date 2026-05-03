<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { ArrowLeft, UserRound, UsersRound } from 'lucide-vue-next';
import MessageThread from '@/components/mentorship/MessageThread.vue';
import { Badge } from '@/components/ui/badge';

type UserRef = {
    id: number | null;
    name: string | null;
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
    created_at: string | null;
    sender: UserRef;
};

const props = defineProps<{
    request: MentorshipRequest;
    messages: MentorshipMessage[];
    current_user_id: number;
    store_message_url: string;
}>();

const participantName = (name: string | null) => name || '-';

const currentUserRole = () => {
    if (props.request.student.id === props.current_user_id) {
        return 'Student';
    }

    if (props.request.alumni.id === props.current_user_id) {
        return 'Alumni mentor';
    }

    return 'Participant';
};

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
        <Link
            href="/mentorship"
            class="inline-flex items-center gap-2 text-sm font-medium text-muted-foreground"
        >
            <ArrowLeft class="size-4" />
            Back to mentorship
        </Link>

        <section class="rounded-lg border bg-card p-5">
            <div
                class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between"
            >
                <div class="space-y-2">
                    <p class="text-sm font-medium text-muted-foreground">
                        Mentorship conversation
                    </p>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ participantName(request.student.name) }} and
                        {{ participantName(request.alumni.name) }}
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        You are viewing this conversation as
                        {{ currentUserRole() }}.
                    </p>
                </div>

                <Badge class="w-fit capitalize">
                    {{ request.status }}
                </Badge>
            </div>
        </section>

        <section
            class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]"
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

            <aside class="space-y-4 rounded-lg border bg-card p-5">
                <div>
                    <h2 class="text-base font-semibold">Mentorship info</h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Participants in this mentorship request.
                    </p>
                </div>

                <div class="space-y-4 text-sm">
                    <div class="flex items-start gap-3">
                        <UserRound class="mt-0.5 size-4 text-primary" />
                        <div>
                            <p class="font-medium">Student</p>
                            <p class="text-muted-foreground">
                                {{ participantName(request.student.name) }}
                            </p>
                        </div>
                    </div>
                    <div class="flex items-start gap-3">
                        <UsersRound class="mt-0.5 size-4 text-primary" />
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
