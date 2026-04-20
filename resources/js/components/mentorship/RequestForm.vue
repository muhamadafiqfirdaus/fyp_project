<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    selectedAlumni: {
        id: number;
        name: string;
    } | null;
    storeUrl: string;
}>();

const emit = defineEmits<{
    cancel: [];
}>();

const form = useForm({
    alumni_id: null as number | null,
    title: '',
    request_message: '',
});

watch(
    () => props.selectedAlumni,
    (next) => {
        form.alumni_id = next?.id ?? null;
    },
    { immediate: true },
);

const submit = () => {
    if (form.alumni_id === null) {
        return;
    }

    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset('title', 'request_message');
            emit('cancel');
        },
    });
};
</script>

<template>
    <form class="space-y-3" @submit.prevent="submit">
        <div class="space-y-1">
            <label class="text-sm font-medium">Title</label>
            <input
                v-model="form.title"
                type="text"
                maxlength="255"
                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                placeholder="e.g., Career guidance for software engineering"
            />
            <InputError :message="form.errors.title" />
        </div>

        <div class="space-y-1">
            <label class="text-sm font-medium">Message</label>
            <textarea
                v-model="form.request_message"
                rows="4"
                class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                placeholder="Share your goals and what you want to learn."
            />
            <InputError :message="form.errors.request_message" />
            <InputError :message="form.errors.alumni_id" />
        </div>

        <div class="flex items-center justify-end gap-2">
            <Button
                type="button"
                variant="secondary"
                :disabled="form.processing"
                @click="emit('cancel')"
            >
                Cancel
            </Button>
            <Button
                type="submit"
                :disabled="form.processing || form.alumni_id === null"
            >
                Send request
            </Button>
        </div>
    </form>
</template>
