<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, MessageCircle } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

type RequestUser = {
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
    student: RequestUser;
    alumni: RequestUser;
    update_url?: string | null;
    messages_url: string;
    cancelled_by_name?: string | null;
    cancelled_at?: string | null;
    cancellation_reason?: string | null;
};

const props = defineProps<{
    item: MentorshipRequest;
    role: 'student' | 'alumni';
}>();

const emit = defineEmits<{
    (event: 'cancel', request: MentorshipRequest): void;
}>();

const canCancel = computed(
    () =>
        Boolean(props.item.update_url) &&
        (props.item.status === 'accepted' ||
            props.item.status === 'completion_pending'),
);

const displayName = computed(() =>
    props.role === 'student'
        ? props.item.alumni.name || '-'
        : props.item.student.name || '-',
);

const displayLabel = computed(() =>
    props.role === 'student' ? 'Mentor' : 'Student',
);

const displayAvatar = computed(() =>
    props.role === 'student'
        ? props.item.alumni.avatar
        : props.item.student.avatar,
);

const initials = computed(() =>
    displayName.value
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

const formattedDate = computed(() => {
    if (!props.item.created_at) {
        return null;
    }

    const date = new Date(props.item.created_at);

    if (Number.isNaN(date.getTime())) {
        return null;
    }

    return new Intl.DateTimeFormat(undefined, {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(date);
});

const updateStatus = (
    status: 'accepted' | 'rejected' | 'completion_pending' | 'completed',
) => {
    if (!props.item.update_url) {
        return;
    }

    router.patch(
        props.item.update_url,
        { status },
        {
            preserveScroll: true,
        },
    );
};
</script>

<template>
    <article class="interactive-card rounded-lg border p-4 shadow-sm md:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center overflow-hidden rounded-full bg-primary/10 text-sm font-semibold text-primary"
                >
                    <img
                        v-if="displayAvatar"
                        :src="displayAvatar"
                        :alt="`${displayName} profile picture`"
                        class="size-full object-cover"
                    />
                    <span v-else>{{ initials }}</span>
                </div>
                <div class="min-w-0 space-y-1">
                    <p class="text-xs font-medium text-muted-foreground">
                        {{ displayLabel }}
                    </p>
                    <h3 class="truncate text-base font-semibold">
                        {{ displayName }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="mt-4 space-y-2">
            <p class="text-sm font-semibold">
                {{ item.title || 'No title provided.' }}
            </p>
            <p
                class="line-clamp-3 text-sm whitespace-pre-wrap text-muted-foreground"
            >
                {{ item.request_message || 'No message provided.' }}
            </p>
        </div>

        <div
            class="mt-4 flex flex-wrap items-center gap-3 text-xs text-muted-foreground"
        >
            <span v-if="formattedDate" class="inline-flex items-center gap-1.5">
                <CalendarDays class="size-3.5" />
                {{ formattedDate }}
            </span>
        </div>

        <div class="mt-5 flex flex-wrap gap-2">
            <Button
                v-if="role === 'alumni' && item.status === 'pending'"
                type="button"
                size="sm"
                @click="updateStatus('accepted')"
            >
                Accept
            </Button>
            <Button
                v-if="role === 'alumni' && item.status === 'pending'"
                type="button"
                size="sm"
                variant="destructive"
                @click="updateStatus('rejected')"
            >
                Reject
            </Button>
            <Button
                v-if="role === 'alumni' && item.status === 'accepted'"
                type="button"
                size="sm"
                @click="updateStatus('completion_pending')"
            >
                Request completion
            </Button>
            <Button
                v-if="
                    role === 'student' && item.status === 'completion_pending'
                "
                type="button"
                size="sm"
                @click="updateStatus('completed')"
            >
                Confirm completion
            </Button>

            <Link
                v-if="
                    item.status === 'accepted' ||
                    item.status === 'completion_pending' ||
                    item.status === 'completed'
                "
                :href="item.messages_url"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-2 text-sm font-medium text-primary"
            >
                <MessageCircle class="size-4" />
                Open messages
            </Link>

            <button
                v-if="canCancel"
                type="button"
                class="inline-flex items-center gap-2 rounded-md border border-destructive/40 bg-transparent px-3 py-2 text-sm font-medium text-destructive transition hover:bg-destructive/10"
                @click="emit('cancel', item)"
            >
                End mentorship
            </button>
        </div>
    </article>
</template>
