<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ArrowRight, Building2, GraduationCap, Mail } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome back',
        description: 'Continue to your MMU Connect workspace.',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();
</script>

<template>
    <Head title="Log in" />

    <div class="space-y-6">
        <div
            v-if="status"
            class="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-700"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="flex flex-col gap-6"
        >
            <div class="grid gap-5">
                <div class="grid gap-2">
                    <Label for="email">Email address</Label>
                    <div class="relative">
                        <Mail
                            class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            id="email"
                            type="email"
                            name="email"
                            required
                            autofocus
                            :tabindex="1"
                            autocomplete="email"
                            placeholder="email@example.com"
                            class="pl-9"
                        />
                    </div>
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <div class="flex items-center justify-between">
                        <Label for="password">Password</Label>
                        <TextLink
                            v-if="canResetPassword"
                            :href="request()"
                            class="text-sm"
                            :tabindex="5"
                        >
                            Forgot password?
                        </TextLink>
                    </div>
                    <PasswordInput
                        id="password"
                        name="password"
                        required
                        :tabindex="2"
                        autocomplete="current-password"
                        placeholder="Password"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between">
                    <Label for="remember" class="flex items-center space-x-3">
                        <Checkbox id="remember" name="remember" :tabindex="3" />
                        <span>Remember me</span>
                    </Label>
                </div>

                <Button
                    type="submit"
                    class="w-full"
                    :tabindex="4"
                    :disabled="processing"
                    data-test="login-button"
                >
                    <Spinner v-if="processing" />
                    Log in
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>

            <div v-if="canRegister" class="grid gap-3">
                <p class="text-sm font-medium">Create a new account</p>
                <div class="grid gap-2 sm:grid-cols-2">
                    <TextLink
                        :href="register()"
                        :tabindex="5"
                        class="rounded-md border border-border p-3 text-sm no-underline transition hover:border-primary hover:bg-primary/5"
                    >
                        <span class="flex items-start gap-3">
                            <GraduationCap class="mt-0.5 size-4" />
                            <span>
                                <span class="block font-medium">
                                    Student or alumni
                                </span>
                                <span
                                    class="mt-1 block text-xs text-muted-foreground"
                                >
                                    Join with academic details
                                </span>
                            </span>
                        </span>
                    </TextLink>
                    <TextLink
                        href="/register/employer"
                        :tabindex="6"
                        class="rounded-md border border-border p-3 text-sm no-underline transition hover:border-primary hover:bg-primary/5"
                    >
                        <span class="flex items-start gap-3">
                            <Building2 class="mt-0.5 size-4" />
                            <span>
                                <span class="block font-medium">
                                    Employer
                                </span>
                                <span
                                    class="mt-1 block text-xs text-muted-foreground"
                                >
                                    Verify your company
                                </span>
                            </span>
                        </span>
                    </TextLink>
                </div>
            </div>
        </Form>
    </div>
</template>
