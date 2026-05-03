<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { CalendarDays, MessageCircle, UserRound } from 'lucide-vue-next';
import { computed } from 'vue';
import { Button } from '@/components/ui/button';

type RequestUser = {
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
    title: string | null;
    request_message: string | null;
    created_at: string | null;
    student: RequestUser;
    alumni: RequestUser;
    update_url?: string | null;
    messages_url: string;
};

const props = defineProps<{
    item: MentorshipRequest;
    role: 'student' | 'alumni';
}>();

const displayName = computed(() =>
    props.role === 'student'
        ? props.item.alumni.name || '-'
        : props.item.student.name || '-',
);

const displayLabel = computed(() =>
    props.role === 'student' ? 'Mentor' : 'Student',
);

const initials = computed(() =>
    displayName.value
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase(),
);

const statusClass = computed(() => {
    if (props.item.status === 'accepted') {
        return 'border-primary/30 bg-primary/10 text-primary';
    }

    if (props.item.status === 'rejected') {
        return 'border-destructive/30 bg-destructive/10 text-destructive';
    }

    if (props.item.status === 'completion_pending') {
        return 'border-sky-500/30 bg-sky-500/10 text-sky-700 dark:text-sky-300';
    }

    if (props.item.status === 'completed') {
        return 'border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-300';
    }

    return 'border-amber-500/30 bg-amber-500/10 text-amber-700 dark:text-amber-300';
});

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

const statusLabel = computed(() => props.item.status.replace('_', ' '));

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
    <article class="rounded-lg border bg-card p-4 shadow-sm md:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="flex min-w-0 items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-sm font-semibold text-primary"
                >
                    {{ initials }}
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
            <span
                class="shrink-0 rounded-full border px-2.5 py-1 text-xs font-medium capitalize"
                :class="statusClass"
            >
                {{ statusLabel }}
            </span>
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
            <span class="inline-flex items-center gap-1.5">
                <UserRound class="size-3.5" />
                {{ role === 'alumni' ? 'Incoming request' : 'Your request' }}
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
        </div>
    </article>
</template>
