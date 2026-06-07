<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { email } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Forgot password',
        description:
            'Enter your email and we will send a password reset link.',
        variant: 'split-image',
    },
});

defineProps<{
    status?: string;
}>();
</script>

<template>
    <Head title="Forgot password" />

    <div
        v-if="status"
        class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-semibold text-green-700"
    >
        {{ status }}
    </div>

    <div class="space-y-6">
        <Form
            v-bind="email.form()"
            v-slot="{ errors, processing }"
            class="space-y-6"
        >
            <div class="grid gap-2">
                <Label
                    for="email"
                    class="text-sm font-semibold text-[#1a1b21]"
                >
                    Email address
                </Label>
                <Input
                    id="email"
                    type="email"
                    name="email"
                    autocomplete="off"
                    autofocus
                    placeholder="email@example.com"
                    class="h-14 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                />
                <InputError :message="errors.email" />
            </div>

            <Button
                class="h-14 w-full rounded-lg bg-[#00236f] text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e3a8a]"
                :disabled="processing"
                data-test="email-password-reset-link-button"
            >
                <Spinner v-if="processing" />
                Email password reset link
            </Button>
        </Form>

        <div class="space-x-1 text-center text-sm text-[#444651]">
            <span>Or, return to</span>
            <Link
                :href="login()"
                class="font-semibold text-[#00164e] underline-offset-4 transition hover:text-[#00236f] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#00236f]"
            >
                log in
            </Link>
        </div>
    </div>
</template>
