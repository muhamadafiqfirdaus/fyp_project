<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';

type AlumniOption = {
    id: number;
    name: string;
};

const props = defineProps<{
    alumni: AlumniOption[];
    storeUrl: string;
}>();

const form = useForm({
    alumni_id: '',
    request_message: '',
});

const submit = () => {
    form.post(props.storeUrl, {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
        },
    });
};
</script>

<template>
    <section class="rounded-lg border bg-card p-4 md:p-5">
        <h2 class="text-base font-medium">Request mentorship</h2>
        <form class="mt-4 grid gap-4" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="alumni_id">Choose alumni mentor</Label>
                <select
                    id="alumni_id"
                    v-model="form.alumni_id"
                    class="border-input bg-background h-10 rounded-md border px-3 text-sm"
                >
                    <option value="">Select alumni</option>
                    <option v-for="item in alumni" :key="item.id" :value="String(item.id)">
                        {{ item.name }}
                    </option>
                </select>
                <InputError :message="form.errors.alumni_id" />
            </div>

            <div class="grid gap-2">
                <Label for="request_message">Message (optional)</Label>
                <textarea
                    id="request_message"
                    v-model="form.request_message"
                    rows="4"
                    class="border-input bg-background min-h-24 rounded-md border px-3 py-2 text-sm"
                    placeholder="Tell your mentor what guidance you need."
                />
                <InputError :message="form.errors.request_message" />
            </div>

            <Button type="submit" :disabled="form.processing" class="w-full sm:w-auto">
                Send request
            </Button>
        </form>
    </section>
</template>
