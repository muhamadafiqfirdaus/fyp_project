<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    initialFilters: {
        search: string;
        faculty: string;
        year: string;
        mentorship: string;
    };
}>();

const emit = defineEmits<{
    apply: [
        {
            search?: string;
            faculty?: string;
            year?: string;
            mentorship?: string;
        },
    ];
}>();

const form = useForm({
    search: props.initialFilters.search ?? '',
    faculty: props.initialFilters.faculty ?? '',
    year: props.initialFilters.year ?? '',
    mentorship: props.initialFilters.mentorship ?? '',
});

const applyFilters = () => {
    emit('apply', {
        search: form.search || undefined,
        faculty: form.faculty || undefined,
        year: form.year || undefined,
        mentorship: form.mentorship || undefined,
    });
};

const clearFilters = () => {
    form.search = '';
    form.faculty = '';
    form.year = '';
    form.mentorship = '';
    applyFilters();
};
</script>

<template>
    <section class="rounded-lg border bg-card p-4 md:p-5">
        <form
            class="grid gap-3 md:grid-cols-2 lg:grid-cols-4"
            @submit.prevent="applyFilters"
        >
            <div class="grid gap-2">
                <label for="search" class="text-sm font-medium">Search</label>
                <Input
                    id="search"
                    v-model="form.search"
                    placeholder="Name, company, industry"
                />
            </div>

            <div class="grid gap-2">
                <label for="faculty" class="text-sm font-medium">Faculty</label>
                <Input
                    id="faculty"
                    v-model="form.faculty"
                    placeholder="e.g. FCI"
                />
            </div>

            <div class="grid gap-2">
                <label for="year" class="text-sm font-medium"
                    >Graduation year</label
                >
                <Input
                    id="year"
                    v-model="form.year"
                    type="number"
                    placeholder="e.g. 2023"
                />
            </div>

            <div class="grid gap-2">
                <label for="mentorship" class="text-sm font-medium"
                    >Mentorship</label
                >
                <select
                    id="mentorship"
                    v-model="form.mentorship"
                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                >
                    <option value="">All</option>
                    <option value="1">Open to mentorship</option>
                </select>
            </div>

            <div class="flex gap-2 md:col-span-2 lg:col-span-4">
                <Button type="submit">Apply filters</Button>
                <Button type="button" variant="secondary" @click="clearFilters"
                    >Clear</Button
                >
            </div>
        </form>
    </section>
</template>
