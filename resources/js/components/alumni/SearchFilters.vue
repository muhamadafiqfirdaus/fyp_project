<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Search } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

const props = defineProps<{
    initialFilters: {
        search: string;
        faculty: string;
        year: string;
    };
}>();

const emit = defineEmits<{
    apply: [
        {
            search?: string;
            faculty?: string;
            year?: string;
        },
    ];
}>();

const form = useForm({
    search: props.initialFilters.search ?? '',
    faculty: props.initialFilters.faculty ?? '',
    year: props.initialFilters.year ?? '',
});

const applyFilters = () => {
    emit('apply', {
        search: form.search || undefined,
        faculty: form.faculty || undefined,
        year: form.year || undefined,
    });
};

const clearFilters = () => {
    form.search = '';
    form.faculty = '';
    form.year = '';
    applyFilters();
};
</script>

<template>
    <section>
        <form class="flex flex-col gap-4" @submit.prevent="applyFilters">
            <div class="flex flex-col gap-3 xl:flex-row xl:items-end">
                <div class="grid w-full max-w-sm gap-2">
                    <label for="search" class="text-sm font-medium"
                        >Search</label
                    >
                    <Input
                        id="search"
                        v-model="form.search"
                        placeholder="Name, company, industry, or skill"
                    />
                </div>

                <div class="grid w-full max-w-xs gap-2">
                    <label for="faculty" class="text-sm font-medium"
                        >Faculty</label
                    >
                    <Input
                        id="faculty"
                        v-model="form.faculty"
                        placeholder="e.g. FCI"
                    />
                </div>

                <div class="grid w-full max-w-xs gap-2">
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

                <div class="flex gap-2">
                    <Button type="submit" class="gap-2">
                        <Search class="size-4" />
                        Search
                    </Button>
                    <Button
                        type="button"
                        variant="secondary"
                        @click="clearFilters"
                        >Clear</Button
                    >
                </div>
            </div>
        </form>
    </section>
</template>
