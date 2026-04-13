<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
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
</script>

<template>
    <section class="space-y-4">
        <div class="space-y-3 rounded-lg border bg-card p-4 md:p-5">
            <h2 class="text-base font-medium">Conversation</h2>
            <div v-if="items.length === 0" class="text-sm text-muted-foreground">
                No messages yet.
            </div>
            <div v-else class="space-y-3">
                <article
                    v-for="item in items"
                    :key="item.id"
                    class="rounded-md border p-3"
                    :class="{
                        'border-primary/30 bg-primary/5': item.sender.id === currentUserId,
                    }"
                >
                    <div class="mb-1 text-xs text-muted-foreground">
                        {{ item.sender.name || 'Unknown' }}
                    </div>
                    <p class="whitespace-pre-wrap text-sm">{{ item.message }}</p>
                </article>
            </div>
        </div>

        <form class="space-y-2 rounded-lg border bg-card p-4 md:p-5" @submit.prevent="submit">
            <textarea
                v-model="form.message"
                rows="4"
                class="border-input bg-background min-h-24 w-full rounded-md border px-3 py-2 text-sm"
                placeholder="Write your message..."
            />
            <InputError :message="form.errors.message" />
            <Button type="submit" :disabled="form.processing">Send</Button>
        </form>
    </section>
</template>
