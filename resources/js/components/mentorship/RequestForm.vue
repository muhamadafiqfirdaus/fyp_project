<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type SelectedAlumni = {
    id: number;
    name: string;
};

const props = defineProps<{
    selectedAlumni: SelectedAlumni | null;
    storeUrl: string;
}>();

const emit = defineEmits<{
    cancel: [];
}>();

const form = useForm({
    alumni_id: props.selectedAlumni ? String(props.selectedAlumni.id) : '',
    title: '',
    request_message: '',
});

watch(
    () => props.selectedAlumni?.id,
    (id) => {
        form.alumni_id = id ? String(id) : '';
    },
);

const submit = () => {
    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            emit('cancel');
        },
    });
};
</script>

<template>
    <section class="rounded-lg border bg-card p-4 md:p-5">
        <h2 class="text-base font-medium">Request mentorship</h2>
        <form class="mt-4 grid gap-4" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label>Selected mentor</Label>
                <p class="rounded-md border px-3 py-2 text-sm">
                    {{ props.selectedAlumni?.name || 'Choose an alumni card first.' }}
                </p>
                <InputError :message="form.errors.alumni_id" />
            </div>

            <div class="grid gap-2">
                <Label for="title">Title</Label>
                <input
                    id="title"
                    v-model="form.title"
                    class="border-input bg-background h-10 rounded-md border px-3 text-sm"
                    placeholder="e.g. Need guidance for backend internship"
                />
                <InputError :message="form.errors.title" />
            </div>

            <div class="grid gap-2">
                <Label for="request_message">Message</Label>
                <textarea
                    id="request_message"
                    v-model="form.request_message"
                    rows="4"
                    class="border-input bg-background min-h-24 rounded-md border px-3 py-2 text-sm"
                    placeholder="Tell your mentor what guidance you need."
                />
                <InputError :message="form.errors.request_message" />
            </div>

            <div class="flex gap-2">
                <Button
                    type="submit"
                    :disabled="form.processing || !props.selectedAlumni"
                    class="w-full sm:w-auto"
                >
                    Send request
                </Button>
                <Button type="button" variant="secondary" @click="emit('cancel')">Cancel</Button>
            </div>
        </form>
    </section>
</template>
