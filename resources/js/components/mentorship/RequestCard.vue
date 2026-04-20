<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';

type RequestUser = {
    id: number | null;
    name: string | null;
};

type MentorshipRequest = {
    id: number;
    status: 'pending' | 'accepted' | 'rejected';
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

const updateStatus = (status: 'accepted' | 'rejected') => {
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
    <article class="rounded-lg border bg-card p-4 md:p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-base font-medium">
                <template v-if="role === 'student'">
                    Mentor: {{ item.alumni.name || '-' }}
                </template>
                <template v-else>
                    Student: {{ item.student.name || '-' }}
                </template>
            </h3>
            <span class="rounded-md border px-2 py-1 text-xs capitalize">
                {{ item.status }}
            </span>
        </div>

        <p class="mt-3 text-sm font-medium">
            {{ item.title || 'No title provided.' }}
        </p>
        <p class="mt-2 text-sm whitespace-pre-wrap text-muted-foreground">
            {{ item.request_message || 'No message provided.' }}
        </p>

        <div class="mt-4 flex flex-wrap gap-2">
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

            <Link
                v-if="item.status === 'accepted'"
                :href="item.messages_url"
                class="inline-flex items-center text-sm font-medium text-primary underline underline-offset-4"
            >
                Open messages
            </Link>
        </div>
    </article>
</template>
