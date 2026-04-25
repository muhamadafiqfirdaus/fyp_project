<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import {
    ArrowLeft,
    ArrowRight,
    Building2,
    GraduationCap,
    UserRound,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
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
const currentStep = ref<1 | 2>(1);

const page = usePage();
const errorKeys = computed(() =>
    Object.keys((page.props.errors ?? {}) as Record<string, string>),
);

const stepOneErrorFields = ['role', 'first_name', 'last_name', 'email'];
const stepOneFieldIds = ['first_name', 'last_name', 'email'];

const validateFieldIds = (ids: string[]) => {
    for (const id of ids) {
        const field = document.getElementById(id) as HTMLInputElement | null;

        if (!field) {
            continue;
        }

        if (!field.checkValidity()) {
            field.reportValidity();
            field.focus();

            return false;
        }
    }

    return true;
};

const goToStepTwo = () => {
    if (validateFieldIds(stepOneFieldIds)) {
        currentStep.value = 2;
    }
};

const goToStepOne = () => {
    currentStep.value = 1;
};

watch(
    errorKeys,
    (keys) => {
        if (!keys.length) {
            return;
        }

        currentStep.value = keys.some((key) => stepOneErrorFields.includes(key))
            ? 1
            : 2;
    },
    { immediate: true },
);

defineOptions({
    layout: {
        title: 'Create your account',
        description:
            'Choose your MMU Connect profile and complete verification.',
    },
});
</script>

<template>
    <Head title="Register" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-4"
    >
        <div class="rounded-md border border-border bg-muted/40 p-3">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="font-medium">Account setup</span>
                <span class="text-muted-foreground">
                    Step {{ currentStep }} of 2
                </span>
            </div>
            <div class="mt-2 grid grid-cols-2 gap-2">
                <div
                    class="h-1.5 rounded-full"
                    :class="currentStep >= 1 ? 'bg-primary' : 'bg-muted'"
                />
                <div
                    class="h-1.5 rounded-full"
                    :class="currentStep >= 2 ? 'bg-primary' : 'bg-muted'"
                />
            </div>
        </div>

        <div v-show="currentStep === 1" class="grid gap-4">
            <div class="grid gap-2">
                <Label>I am registering as</Label>
                <div class="grid grid-cols-2 gap-2">
                    <button
                        type="button"
                        class="flex min-h-18 items-start gap-3 rounded-md border p-3 text-left text-sm transition hover:border-primary/60"
                        :class="
                            selectedRole === 'student'
                                ? 'border-primary bg-primary/5 text-primary'
                                : 'bg-background'
                        "
                        @click="selectedRole = 'student'"
                    >
                        <UserRound class="mt-0.5 size-4" />
                        <span>
                            <span class="block font-medium">Student</span>
                            <span
                                class="mt-1 block text-xs text-muted-foreground"
                            >
                                Register with student proof
                            </span>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="flex min-h-18 items-start gap-3 rounded-md border p-3 text-left text-sm transition hover:border-primary/60"
                        :class="
                            selectedRole === 'alumni'
                                ? 'border-primary bg-primary/5 text-primary'
                                : 'bg-background'
                        "
                        @click="selectedRole = 'alumni'"
                    >
                        <GraduationCap class="mt-0.5 size-4" />
                        <span>
                            <span class="block font-medium">Alumni</span>
                            <span
                                class="mt-1 block text-xs text-muted-foreground"
                            >
                                Register with graduate details
                            </span>
                        </span>
                    </button>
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
                        autocomplete="family-name"
                        name="last_name"
                        placeholder="Last name"
                    />
                    <InputError :message="errors.last_name" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="email">Email address</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    name="email"
                    :placeholder="
                        selectedRole === 'student'
                            ? 'studentid@student.mmu.edu.my'
                            : 'email@example.com'
                    "
                />
                <InputError :message="errors.email" />
            </div>

            <Button type="button" class="w-full" @click="goToStepTwo">
                Continue
                <ArrowRight class="size-4" />
            </Button>
        </div>

        <div v-show="currentStep === 2" class="grid gap-4">
            <div
                v-if="selectedRole === 'alumni'"
                class="grid gap-3 sm:grid-cols-3"
            >
                <div class="grid gap-2">
                    <Label for="graduation_year">Graduation year</Label>
                    <Input
                        id="graduation_year"
                        type="number"
                        :required="selectedRole === 'alumni'"
                        min="1950"
                        :max="new Date().getFullYear() + 1"
                        name="graduation_year"
                        placeholder="e.g. 2024"
                    />
                    <InputError :message="errors.graduation_year" />
                </div>

                <div class="grid gap-2">
                    <Label for="national_id">National ID</Label>
                    <Input
                        id="national_id"
                        type="text"
                        name="national_id"
                        maxlength="64"
                        placeholder="Enter National ID"
                    />
                    <InputError :message="errors.national_id" />
                </div>

                <div class="grid gap-2">
                    <Label for="passport_number">Passport number</Label>
                    <Input
                        id="passport_number"
                        type="text"
                        name="passport_number"
                        maxlength="64"
                        placeholder="Enter passport number"
                    />
                    <InputError :message="errors.passport_number" />
                </div>
            </div>
            <p
                v-if="selectedRole === 'alumni'"
                class="-mt-2 text-xs text-muted-foreground"
            >
                Alumni must provide either National ID or Passport number.
            </p>

            <div v-if="selectedRole === 'student'" class="grid gap-2">
                <Label for="support_document"
                    >Student card / support document</Label
                >
                <Input
                    id="support_document"
                    type="file"
                    :required="selectedRole === 'student'"
                    name="support_document"
                    accept=".pdf,.jpg,.jpeg,.png"
                />
                <p class="text-xs text-muted-foreground">
                    Upload your student card or official student proof
                    (PDF/JPG/PNG, max 5MB).
                </p>
                <InputError :message="errors.support_document" />
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label for="password">Password</Label>
                    <PasswordInput
                        id="password"
                        required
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
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Confirm password"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2">
                <Button type="button" variant="secondary" @click="goToStepOne">
                    <ArrowLeft class="size-4" />
                    Back
                </Button>
                <Button
                    type="submit"
                    :disabled="processing"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    Create account
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>
        </div>

        <div class="rounded-md border border-border bg-muted/40 p-3 text-sm">
            <div class="flex items-start gap-3">
                <Building2 class="mt-0.5 size-4 text-muted-foreground" />
                <div>
                    <p class="font-medium">Registering as an employer?</p>
                    <p class="mt-1 text-muted-foreground">
                        Use the company verification form for employer access.
                    </p>
                    <TextLink
                        href="/register/employer"
                        class="mt-2 inline-block"
                    >
                        Go to employer registration
                    </TextLink>
                </div>
            </div>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink :href="login()" class="underline underline-offset-4"
                >Log in</TextLink
            >
        </div>
    </Form>
</template>
