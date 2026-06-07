<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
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
            'Choose your MMU Connect profile and complete the account setup.',
        variant: 'split-image',
        contentWidth: 'lg',
    },
});
</script>

<template>
    <Head title="Register" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="space-y-6"
    >
        <div class="rounded-lg border border-[#c5c5d3] bg-white p-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="font-semibold text-[#1a1b21]">
                    Account setup
                </span>
                <span class="font-medium text-[#444651]">
                    Step {{ currentStep }} of 2
                </span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <div
                    class="h-2 rounded-full transition"
                    :class="
                        currentStep >= 1 ? 'bg-[#00236f]' : 'bg-[#e3e1e9]'
                    "
                />
                <div
                    class="h-2 rounded-full transition"
                    :class="
                        currentStep >= 2 ? 'bg-[#00236f]' : 'bg-[#e3e1e9]'
                    "
                />
            </div>
        </div>

        <div v-show="currentStep === 1" class="grid gap-5">
            <div class="grid gap-3">
                <Label class="text-sm font-semibold text-[#1a1b21]">
                    I am registering as
                </Label>
                <div class="grid grid-cols-2 gap-3">
                    <button
                        type="button"
                        class="flex min-h-24 items-start gap-3 rounded-lg border p-4 text-left text-sm transition hover:border-[#00236f]"
                        :class="
                            selectedRole === 'student'
                                ? 'border-[#00236f] bg-[#dce1ff] text-[#00164e]'
                                : 'border-[#c5c5d3] bg-white text-[#444651]'
                        "
                        @click="selectedRole = 'student'"
                    >
                        <UserRound class="mt-0.5 size-5" />
                        <span>
                            <span class="block font-semibold">Student</span>
                            <span
                                class="mt-1 block text-xs leading-5 text-[#444651]"
                            >
                                Register with a student email.
                            </span>
                        </span>
                    </button>
                    <button
                        type="button"
                        class="flex min-h-24 items-start gap-3 rounded-lg border p-4 text-left text-sm transition hover:border-[#00236f]"
                        :class="
                            selectedRole === 'alumni'
                                ? 'border-[#00236f] bg-[#dce1ff] text-[#00164e]'
                                : 'border-[#c5c5d3] bg-white text-[#444651]'
                        "
                        @click="selectedRole = 'alumni'"
                    >
                        <GraduationCap class="mt-0.5 size-5" />
                        <span>
                            <span class="block font-semibold">Alumni</span>
                            <span
                                class="mt-1 block text-xs leading-5 text-[#444651]"
                            >
                                Register with graduate details.
                            </span>
                        </span>
                    </button>
                </div>
                <input type="hidden" name="role" :value="selectedRole" />
                <InputError :message="errors.role" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label
                        for="first_name"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        First name
                    </Label>
                    <Input
                        id="first_name"
                        type="text"
                        required
                        autofocus
                        autocomplete="given-name"
                        name="first_name"
                        placeholder="First name"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="last_name"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        Last name
                    </Label>
                    <Input
                        id="last_name"
                        type="text"
                        required
                        autocomplete="family-name"
                        name="last_name"
                        placeholder="Last name"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.last_name" />
                </div>
            </div>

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
                    required
                    autocomplete="email"
                    name="email"
                    :placeholder="
                        selectedRole === 'student'
                            ? 'studentid@student.mmu.edu.my'
                            : 'email@example.com'
                    "
                    class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                />
                <InputError :message="errors.email" />
            </div>

            <Button
                type="button"
                class="h-13 w-full rounded-lg bg-[#00236f] text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e3a8a]"
                @click="goToStepTwo"
            >
                Continue
                <ArrowRight class="size-4" />
            </Button>
        </div>

        <div v-show="currentStep === 2" class="grid gap-5">
            <div
                v-if="selectedRole === 'alumni'"
                class="grid gap-4 sm:grid-cols-2"
            >
                <div class="grid gap-2">
                    <Label
                        for="graduation_year"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        Graduation year
                    </Label>
                    <Input
                        id="graduation_year"
                        type="number"
                        :required="selectedRole === 'alumni'"
                        min="1950"
                        :max="new Date().getFullYear() + 1"
                        name="graduation_year"
                        placeholder="e.g. 2024"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.graduation_year" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="national_id"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        National ID
                    </Label>
                    <Input
                        id="national_id"
                        type="text"
                        name="national_id"
                        maxlength="64"
                        placeholder="Enter National ID"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.national_id" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="passport_number"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        Passport number
                    </Label>
                    <Input
                        id="passport_number"
                        type="text"
                        name="passport_number"
                        maxlength="64"
                        placeholder="Enter passport number"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.passport_number" />
                </div>
            </div>
            <p
                v-if="selectedRole === 'alumni'"
                class="-mt-3 text-xs font-medium text-[#444651]"
            >
                Alumni must provide either National ID or Passport number.
            </p>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label
                        for="password"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        Password
                    </Label>
                    <PasswordInput
                        id="password"
                        required
                        autocomplete="new-password"
                        name="password"
                        placeholder="Password"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="password_confirmation"
                        class="text-sm font-semibold text-[#1a1b21]"
                    >
                        Confirm password
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        required
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Confirm password"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <Button
                    type="button"
                    variant="secondary"
                    class="h-13 rounded-lg border border-[#c5c5d3] bg-white text-sm font-semibold text-[#00164e] hover:bg-[#f4f3fa]"
                    @click="goToStepOne"
                >
                    <ArrowLeft class="size-4" />
                    Back
                </Button>
                <Button
                    type="submit"
                    :disabled="processing"
                    class="h-13 rounded-lg bg-[#00236f] text-sm font-semibold text-white shadow-sm transition hover:bg-[#1e3a8a]"
                    data-test="register-user-button"
                >
                    <Spinner v-if="processing" />
                    Create account
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>
        </div>

        <div class="rounded-lg border border-[#c5c5d3] bg-white p-4 text-sm">
            <div class="flex items-start gap-3">
                <Building2 class="mt-0.5 size-5 text-[#0051d5]" />
                <div>
                    <p class="font-semibold text-[#1a1b21]">
                        Registering as an employer?
                    </p>
                    <p class="mt-1 text-[#444651]">
                        Use the company verification form for employer access.
                    </p>
                    <Link
                        href="/register/employer"
                        class="mt-2 inline-block font-bold text-[#00236f] underline underline-offset-4 transition hover:text-[#00164e] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#00236f]"
                    >
                        Go to employer registration
                    </Link>
                </div>
            </div>
        </div>

        <div class="text-center text-sm text-[#444651]">
            Already have an account?
            <Link
                :href="login()"
                class="font-bold text-[#00236f] underline underline-offset-4 transition hover:text-[#00164e] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#00236f]"
            >
                Log in
            </Link>
        </div>
    </Form>
</template>
