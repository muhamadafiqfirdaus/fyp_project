<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { MessageCircle, SendHorizontal } from 'lucide-vue-next';
import { computed } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

type Sender = {
    id: number | null;
    name: string | null;
};

type MentorshipMessage = {
    id: number;
    message: string;
    created_at: string | null;
    sender: Sender;
};

const props = defineProps<{
    items: MentorshipMessage[];
    currentUserId: number;
    storeUrl: string;
    canReply?: boolean;
}>();

const form = useForm({
    message: '',
});

const canSubmit = computed(() => form.message.trim().length > 0);

const submit = () => {
    if (!canSubmit.value) {
        return;
    }

    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => form.reset('message'),
    });
};

const timeFormatter = new Intl.DateTimeFormat(undefined, {
    hour: 'numeric',
    minute: '2-digit',
});

const dateTimeFormatter = new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    hour: 'numeric',
    minute: '2-digit',
});

const hasMessages = computed(() => props.items.length > 0);

const senderInitials = (name: string | null) =>
    (name ?? '?')
        .split(' ')
        .map((part) => part[0])
        .join('')
        .slice(0, 2)
        .toUpperCase();

const formatTime = (value: string | null) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : timeFormatter.format(date);
};

const formatDateTime = (value: string | null) => {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    return Number.isNaN(date.getTime()) ? '' : dateTimeFormatter.format(date);
};
</script>

<template>
    <section
        class="flex min-h-[70vh] flex-col overflow-hidden rounded-lg border bg-card"
    >
        <header
            class="flex items-center justify-between gap-3 border-b bg-card px-4 py-3"
        >
            <div>
                <h2 class="text-base font-semibold">Conversation</h2>
                <p class="text-sm text-muted-foreground">
                    Keep mentorship updates and follow-ups in one thread.
                </p>
            </div>
        </header>

        <div class="min-h-0 flex-1 space-y-3 overflow-y-auto bg-muted/20 p-4">
            <div
                v-if="!hasMessages"
                class="flex min-h-72 flex-col items-center justify-center rounded-lg border border-dashed bg-card/60 p-6 text-center"
            >
                <div
                    class="mb-3 flex size-10 items-center justify-center rounded-full bg-primary/10 text-primary"
                >
                    <MessageCircle class="size-5" />
                </div>
                <p class="text-sm font-medium">No messages yet</p>
                <p class="mt-1 max-w-sm text-sm text-muted-foreground">
                    Start the conversation with a mentorship update, question,
                    or next step.
                </p>
            </div>
            <div v-else class="space-y-4">
                <article
                    v-for="item in items"
                    :key="item.id"
                    :class="{
                        'flex justify-end': item.sender.id === currentUserId,
                        'flex justify-start': item.sender.id !== currentUserId,
                    }"
                >
                    <div
                        class="flex max-w-[88%] items-end gap-2"
                        :class="{
                            'flex-row-reverse':
                                item.sender.id === currentUserId,
                        }"
                    >
                        <div
                            class="flex size-8 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-semibold text-primary"
                        >
                            {{
                                item.sender.id === currentUserId
                                    ? 'You'.slice(0, 1)
                                    : senderInitials(item.sender.name)
                            }}
                        </div>

                        <div class="min-w-0 space-y-1">
                            <div
                                class="text-[11px] text-muted-foreground"
                                :class="{
                                    'text-right':
                                        item.sender.id === currentUserId,
                                }"
                            >
                                <span>{{
                                    item.sender.id === currentUserId
                                        ? 'You'
                                        : item.sender.name || 'Unknown'
                                }}</span>
                                <span v-if="item.created_at">
                                    ·
                                    {{ formatDateTime(item.created_at) }}</span
                                >
                            </div>
                            <div
                                class="rounded-2xl px-3.5 py-2.5 text-sm shadow-sm"
                                :class="{
                                    'rounded-br-md bg-primary text-primary-foreground':
                                        item.sender.id === currentUserId,
                                    'rounded-bl-md border bg-card text-foreground':
                                        item.sender.id !== currentUserId,
                                }"
                            >
                                <p class="whitespace-pre-wrap">
                                    {{ item.message }}
                                </p>
                                <p
                                    v-if="item.created_at"
                                    class="mt-1 text-[10px] opacity-80"
                                    :class="{
                                        'text-right':
                                            item.sender.id === currentUserId,
                                    }"
                                >
                                    {{ formatTime(item.created_at) }}
                                </p>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>

        <form
            v-if="canReply !== false"
            class="border-t bg-card p-3"
            @submit.prevent="submit"
        >
            <div class="flex items-end gap-2">
                <textarea
                    v-model="form.message"
                    rows="3"
                    class="min-h-20 w-full resize-none rounded-lg border border-input bg-background px-3 py-2 text-sm outline-none focus:border-ring focus:ring-[3px] focus:ring-ring/50"
                    placeholder="Write a mentorship message..."
                />
                <Button
                    type="submit"
                    :disabled="form.processing || !canSubmit"
                    class="h-10 px-4"
                >
                    <SendHorizontal class="size-4" />
                    Send
                </Button>
            </div>
            <InputError :message="form.errors.message" class="mt-2" />
        </form>
        <div v-else class="border-t bg-card p-3 text-sm text-muted-foreground">
            This mentorship has been completed, so the conversation is
            read-only.
        </div>
    </section>
</template>
