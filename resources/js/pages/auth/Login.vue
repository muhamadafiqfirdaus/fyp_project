<script setup lang="ts">
import { Form, Head, Link } from '@inertiajs/vue3';
import { Eye, EyeOff } from 'lucide-vue-next';
import { ref } from 'vue';

import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { register } from '@/routes';
import { store } from '@/routes/login';
import { request } from '@/routes/password';

defineOptions({
    layout: {
        title: 'Welcome Back',
        description: 'Login to your MMU Connect account',
        variant: 'split-image',
    },
});

defineProps<{
    status?: string;
    canResetPassword: boolean;
    canRegister: boolean;
}>();

const showPassword = ref(false);
</script>

<template>
    <Head title="Log in" />

    <div class="space-y-6">
        <div
            v-if="status"
            class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm font-medium text-success"
        >
            {{ status }}
        </div>

        <Form
            v-bind="store.form()"
            :reset-on-success="['password']"
            v-slot="{ errors, processing }"
            class="mt-8 space-y-6"
        >
            <div class="space-y-6">
                <div class="space-y-1">
                    <Label
                        for="email"
                        class="block text-sm font-medium text-foreground"
                    >
                        Email address
                    </Label>
                    <Input
                        id="email"
                        type="email"
                        name="email"
                        required
                        autofocus
                        :tabindex="1"
                        autocomplete="email"
                        placeholder="name@university.edu"
                        class="h-14 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="space-y-1">
                    <Label
                        for="password"
                        class="block text-sm font-medium text-foreground"
                    >
                        Password
                    </Label>
                    <div class="relative">
                        <Input
                            id="password"
                            :type="showPassword ? 'text' : 'password'"
                            name="password"
                            required
                            :tabindex="2"
                            autocomplete="current-password"
                            placeholder="Password"
                            class="h-14 rounded-lg border-input bg-background pr-10 text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <button
                            type="button"
                            class="absolute inset-y-0 right-0 flex items-center pr-4 text-muted-foreground transition hover:text-primary"
                            :aria-label="
                                showPassword ? 'Hide password' : 'Show password'
                            "
                            @click="showPassword = !showPassword"
                        >
                            <EyeOff v-if="!showPassword" class="size-5" />
                            <Eye v-else class="size-5" />
                        </button>
                    </div>
                    <InputError :message="errors.password" />
                </div>

                <div class="flex items-center justify-between pt-2">
                    <Label
                        for="remember"
                        class="flex cursor-pointer items-center gap-2 text-sm text-muted-foreground"
                    >
                        <input
                            id="remember"
                            name="remember"
                            type="checkbox"
                            :tabindex="3"
                            class="size-4 cursor-pointer rounded border-input bg-background text-primary focus:ring-primary"
                        />
                        <span>Remember me</span>
                    </Label>

                    <Link
                        v-if="canResetPassword"
                        :href="request()"
                        class="text-sm font-bold text-primary underline underline-offset-4 transition hover:text-primary/80 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                        :tabindex="5"
                    >
                        Forgot password?
                    </Link>
                </div>
            </div>

            <Button
                type="submit"
                class="h-14 w-full rounded-lg bg-primary text-sm font-medium text-primary-foreground shadow-sm transition hover:bg-primary/90"
                :tabindex="4"
                :disabled="processing"
                data-test="login-button"
            >
                <Spinner v-if="processing" />
                Login
            </Button>

            <div
                v-if="canRegister"
                class="border-t border-border pt-4 text-center"
            >
                <p class="text-base text-muted-foreground">
                    Don't have an account?
                    <Link
                        :href="register()"
                        :tabindex="6"
                        class="font-bold text-primary underline underline-offset-4 transition hover:text-primary/80 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                    >
                        Register
                    </Link>
                </p>
            </div>
        </Form>
    </div>
</template>
