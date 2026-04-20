<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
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
}>();

const form = useForm({
    message: '',
});

const submit = () => {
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
    <section class="overflow-hidden rounded-2xl border bg-card">
        <header class="border-b bg-card px-4 py-3">
            <h2 class="text-base font-medium">Conversation</h2>
        </header>

        <div class="max-h-[60vh] space-y-3 overflow-y-auto bg-muted/20 p-4">
            <div
                v-if="!hasMessages"
                class="rounded-full bg-muted px-3 py-1 text-center text-xs text-muted-foreground"
            >
                No messages yet
            </div>
            <div v-else class="space-y-3">
                <article
                    v-for="item in items"
                    :key="item.id"
                    :class="{
                        'flex justify-end': item.sender.id === currentUserId,
                        'flex justify-start': item.sender.id !== currentUserId,
                    }"
                >
                    <div class="max-w-[85%] space-y-1">
                        <div
                            class="text-[11px] text-muted-foreground"
                            :class="{
                                'text-right': item.sender.id === currentUserId,
                            }"
                        >
                            <span>{{
                                item.sender.id === currentUserId
                                    ? 'You'
                                    : item.sender.name || 'Unknown'
                            }}</span>
                            <span v-if="item.created_at">
                                · {{ formatDateTime(item.created_at) }}</span
                            >
                        </div>
                        <div
                            class="rounded-2xl px-3 py-2 text-sm shadow-sm"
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
                </article>
            </div>
        </div>

        <form class="border-t bg-card p-3" @submit.prevent="submit">
            <div class="flex items-end gap-2">
                <textarea
                    v-model="form.message"
                    rows="2"
                    class="min-h-[42px] w-full resize-y rounded-2xl border border-input bg-background px-3 py-2 text-sm"
                    placeholder="Type a message..."
                />
                <Button
                    type="submit"
                    :disabled="form.processing"
                    class="rounded-full px-5"
                    >Send</Button
                >
            </div>
            <InputError :message="form.errors.message" class="mt-2" />
        </form>
    </section>
</template>
