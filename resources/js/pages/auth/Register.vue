<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

type RegisterRole = 'student' | 'alumni';

const selectedRole = ref<RegisterRole>('student');

defineOptions({
    layout: {
        title: 'Create an account',
        description: 'Create a student or alumni account',
    },
});
</script>

<template>
    <Head title="Register" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-6">
            <div class="grid gap-2">
                <Label>I am registering as</Label>
                <div class="grid grid-cols-2 gap-2">
                    <Button
                        type="button"
                        :variant="
                            selectedRole === 'student' ? 'default' : 'secondary'
                        "
                        @click="selectedRole = 'student'"
                    >
                        Student
                    </Button>
                    <Button
                        type="button"
                        :variant="
                            selectedRole === 'alumni' ? 'default' : 'secondary'
                        "
                        @click="selectedRole = 'alumni'"
                    >
                        Alumni
                    </Button>
                </div>
                <input type="hidden" name="role" :value="selectedRole" />
                <InputError :message="errors.role" />
            </div>

            <div class="grid gap-2 sm:grid-cols-2 sm:gap-4">
                <div class="grid gap-2">
                    <Label for="first_name">First name</Label>
                    <Input
                        id="first_name"
                        type="text"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="given-name"
                        name="first_name"
                        placeholder="First name"
                    />
                    <InputError :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label for="last_name">Last name</Label>
                    <Input
                        id="last_name"
                        type="text"
                        required
                        :tabindex="2"
                        autocomplete="family-name"
                        name="last_name"
                        placeholder="Last name"
                    />
                    <InputError :message="errors.last_name" />
                </div>
            </div>

            <div v-if="selectedRole === 'alumni'" class="grid gap-2">
                <Label for="graduation_year">Graduation year</Label>
                <Input
                    id="graduation_year"
                    type="number"
                    required
                    :tabindex="3"
                    min="1950"
                    :max="new Date().getFullYear() + 1"
                    name="graduation_year"
                    placeholder="e.g. 2024"
                />
                <InputError :message="errors.graduation_year" />
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    :tabindex="4"
                    autocomplete="email"
                    name="email"
                    placeholder="email@example.com"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">Password</Label>
                <PasswordInput
                    id="password"
                    required
                    :tabindex="5"
                    autocomplete="new-password"
                    name="password"
                    placeholder="Password"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">Confirm password</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    :tabindex="6"
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="Confirm password"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 w-full"
                tabindex="7"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                Create account
            </Button>
        </div>

        <div class="rounded-md border p-4 text-sm">
            <p class="font-medium">Registering as an employer?</p>
            <p class="mt-1 text-muted-foreground">
                Employers use a separate registration form with company
                verification.
            </p>
            <TextLink href="/register/employer" class="mt-2 inline-block"
                >Go to employer registration</TextLink
            >
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink
                :href="login()"
                class="underline underline-offset-4"
                :tabindex="8"
                >Log in</TextLink
            >
        </div>
    </Form>
</template>
