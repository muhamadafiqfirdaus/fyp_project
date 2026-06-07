<script setup lang="ts">
import { Form, Head, Link, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Building2, FileCheck2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

const currentStep = ref<1 | 2>(1);

const page = usePage();
const errorKeys = computed(() =>
    Object.keys((page.props.errors ?? {}) as Record<string, string>),
);

const stepOneErrorFields = ['first_name', 'last_name', 'company_name'];
const stepOneFieldIds = ['first_name', 'last_name', 'company_name'];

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
        title: 'Employer registration',
        description:
            'Create a verified company account for posting opportunities.',
        variant: 'split-image',
        contentWidth: 'lg',
    },
});
</script>

<template>
    <Head title="Employer registration" />

    <Form
        v-bind="store.form()"
        :reset-on-success="[
            'password',
            'password_confirmation',
            'support_document',
        ]"
        v-slot="{ errors, processing }"
        class="space-y-6"
    >
        <input type="hidden" name="role" value="employer" />

        <div class="rounded-lg border border-[#c5c5d3] bg-white p-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span
                    class="inline-flex items-center gap-2 font-semibold text-[#1a1b21]"
                >
                    <Building2 class="size-4 text-[#0051d5]" />
                    Employer setup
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
                    for="company_name"
                    class="text-sm font-semibold text-[#1a1b21]"
                >
                    Company name
                </Label>
                <Input
                    id="company_name"
                    type="text"
                    required
                    name="company_name"
                    placeholder="Your company name"
                    class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                />
                <InputError :message="errors.company_name" />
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
            <div class="rounded-lg border border-[#c5c5d3] bg-white p-4">
                <div class="flex items-start gap-3 text-sm">
                    <FileCheck2 class="mt-0.5 size-5 text-[#0051d5]" />
                    <div>
                        <p class="font-semibold text-[#1a1b21]">
                            Company verification
                        </p>
                        <p class="mt-1 leading-5 text-[#444651]">
                            Upload a business document so admin can approve the
                            account.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid gap-2">
                <Label
                    for="support_document"
                    class="text-sm font-semibold text-[#1a1b21]"
                >
                    Support document
                </Label>
                <Input
                    id="support_document"
                    type="file"
                    required
                    name="support_document"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="h-13 rounded-lg border-[#757682] bg-white px-3 py-3 text-base text-[#1a1b21] file:mr-4 file:rounded-md file:border-0 file:bg-[#dce1ff] file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-[#00164e] focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                />
                <p class="text-xs font-medium text-[#444651]">
                    Upload a company verification document (PDF/JPG/PNG, max
                    5MB).
                </p>
                <InputError :message="errors.support_document" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2 sm:col-span-2">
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
                        placeholder="email@example.com"
                        class="h-13 rounded-lg border-[#757682] bg-white text-base text-[#1a1b21] placeholder:text-[#444651]/50 focus-visible:border-[#00236f] focus-visible:ring-2 focus-visible:ring-[#00236f]"
                    />
                    <InputError :message="errors.email" />
                </div>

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
                >
                    <Spinner v-if="processing" />
                    Create employer account
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>
        </div>

        <div class="rounded-lg border border-[#c5c5d3] bg-white p-4 text-sm">
            <p class="font-semibold text-[#1a1b21]">
                Are you a student or alumni?
            </p>
            <Link
                href="/register"
                class="mt-2 inline-block font-semibold text-[#00164e] underline-offset-4 transition hover:text-[#00236f] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#00236f]"
            >
                Use student/alumni registration
            </Link>
        </div>

        <div class="text-center text-sm text-[#444651]">
            Already have an account?
            <Link
                :href="login()"
                class="font-semibold text-[#00164e] underline-offset-4 transition hover:text-[#00236f] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#00236f]"
                >Log in</Link
            >
        </div>
    </Form>
</template>
