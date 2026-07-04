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

        <div class="rounded-lg border border-border bg-card p-4">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span
                    class="inline-flex items-center gap-2 font-semibold text-foreground"
                >
                    <Building2 class="size-4 text-primary" />
                    Employer setup
                </span>
                <span class="font-medium text-muted-foreground">
                    Step {{ currentStep }} of 2
                </span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2">
                <div
                    class="h-2 rounded-full transition"
                    :class="currentStep >= 1 ? 'bg-primary' : 'bg-muted'"
                />
                <div
                    class="h-2 rounded-full transition"
                    :class="currentStep >= 2 ? 'bg-primary' : 'bg-muted'"
                />
            </div>
        </div>

        <div v-show="currentStep === 1" class="grid gap-5">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2">
                    <Label
                        for="first_name"
                        class="text-sm font-semibold text-foreground"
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
                        class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.first_name" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="last_name"
                        class="text-sm font-semibold text-foreground"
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
                        class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.last_name" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label
                    for="company_name"
                    class="text-sm font-semibold text-foreground"
                >
                    Company name
                </Label>
                <Input
                    id="company_name"
                    type="text"
                    required
                    name="company_name"
                    placeholder="Your company name"
                    class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <InputError :message="errors.company_name" />
            </div>

            <Button
                type="button"
                class="h-13 w-full rounded-lg bg-primary text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90"
                @click="goToStepTwo"
            >
                Continue
                <ArrowRight class="size-4" />
            </Button>
        </div>

        <div v-show="currentStep === 2" class="grid gap-5">
            <div class="rounded-lg border border-border bg-card p-4">
                <div class="flex items-start gap-3 text-sm">
                    <FileCheck2 class="mt-0.5 size-5 text-primary" />
                    <div>
                        <p class="font-semibold text-foreground">
                            Company verification
                        </p>
                        <p class="mt-1 leading-5 text-muted-foreground">
                            Upload a business document so admin can approve the
                            account.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid gap-2">
                <Label
                    for="support_document"
                    class="text-sm font-semibold text-foreground"
                >
                    Support document
                </Label>
                <Input
                    id="support_document"
                    type="file"
                    required
                    name="support_document"
                    accept=".pdf,.jpg,.jpeg,.png"
                    class="h-13 rounded-lg border-input bg-background px-3 py-3 text-base text-foreground file:mr-4 file:rounded-md file:border-0 file:bg-secondary file:px-3 file:py-1.5 file:text-sm file:font-semibold file:text-secondary-foreground focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                />
                <p class="text-xs font-medium text-muted-foreground">
                    Upload a company verification document (PDF/JPG/PNG, max
                    5MB).
                </p>
                <InputError :message="errors.support_document" />
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="grid gap-2 sm:col-span-2">
                    <Label
                        for="email"
                        class="text-sm font-semibold text-foreground"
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
                        class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.email" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="password"
                        class="text-sm font-semibold text-foreground"
                    >
                        Password
                    </Label>
                    <PasswordInput
                        id="password"
                        required
                        autocomplete="new-password"
                        name="password"
                        placeholder="Password"
                        class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.password" />
                </div>

                <div class="grid gap-2">
                    <Label
                        for="password_confirmation"
                        class="text-sm font-semibold text-foreground"
                    >
                        Confirm password
                    </Label>
                    <PasswordInput
                        id="password_confirmation"
                        required
                        autocomplete="new-password"
                        name="password_confirmation"
                        placeholder="Confirm password"
                        class="h-13 rounded-lg border-input bg-background text-base text-foreground placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    />
                    <InputError :message="errors.password_confirmation" />
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <Button
                    type="button"
                    variant="secondary"
                    class="h-13 rounded-lg border border-border bg-card text-sm font-semibold text-primary hover:bg-secondary"
                    @click="goToStepOne"
                >
                    <ArrowLeft class="size-4" />
                    Back
                </Button>
                <Button
                    type="submit"
                    :disabled="processing"
                    class="h-13 rounded-lg bg-primary text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90"
                >
                    <Spinner v-if="processing" />
                    Create employer account
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>
        </div>

        <div class="rounded-lg border border-border bg-card p-4 text-sm">
            <p class="font-semibold text-foreground">
                Are you a student or alumni?
            </p>
            <Link
                href="/register"
                class="mt-2 inline-block font-semibold text-primary underline-offset-4 transition hover:text-primary/80 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
            >
                Use student/alumni registration
            </Link>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <Link
                :href="login()"
                class="font-semibold text-primary underline-offset-4 transition hover:text-primary/80 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-ring"
                >Log in</Link
            >
        </div>
    </Form>
</template>
