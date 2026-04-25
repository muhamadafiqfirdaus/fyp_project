<script setup lang="ts">
import { Form, Head, usePage } from '@inertiajs/vue3';
import { ArrowLeft, ArrowRight, Building2, FileCheck2 } from 'lucide-vue-next';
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
        class="flex flex-col gap-4"
    >
        <input type="hidden" name="role" value="employer" />

        <div class="rounded-md border border-border bg-muted/40 p-3">
            <div class="flex items-center justify-between gap-3 text-sm">
                <span class="inline-flex items-center gap-2 font-medium">
                    <Building2 class="size-4" />
                    Employer setup
                </span>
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
            <div class="grid gap-3 sm:grid-cols-2">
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
                <Label for="company_name">Company name</Label>
                <Input
                    id="company_name"
                    type="text"
                    required
                    name="company_name"
                    placeholder="Your company name"
                />
                <InputError :message="errors.company_name" />
            </div>

            <Button type="button" class="w-full" @click="goToStepTwo">
                Continue
                <ArrowRight class="size-4" />
            </Button>
        </div>

        <div v-show="currentStep === 2" class="grid gap-4">
            <div class="rounded-md border border-border bg-muted/40 p-3">
                <div class="flex items-start gap-3 text-sm">
                    <FileCheck2 class="mt-0.5 size-4 text-muted-foreground" />
                    <div>
                        <p class="font-medium">Company verification</p>
                        <p class="mt-1 text-muted-foreground">
                            Upload a business document so admin can approve the
                            account.
                        </p>
                    </div>
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="support_document">Support document</Label>
                <Input
                    id="support_document"
                    type="file"
                    required
                    name="support_document"
                    accept=".pdf,.jpg,.jpeg,.png"
                />
                <p class="text-xs text-muted-foreground">
                    Upload a company verification document (PDF/JPG/PNG, max
                    5MB).
                </p>
                <InputError :message="errors.support_document" />
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <div class="grid gap-2 sm:col-span-2">
                    <Label for="email">Email address</Label>
                    <Input
                        id="email"
                        type="email"
                        required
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
                <Button type="submit" :disabled="processing">
                    <Spinner v-if="processing" />
                    Create employer account
                    <ArrowRight v-if="!processing" class="size-4" />
                </Button>
            </div>
        </div>

        <div class="rounded-md border border-border bg-muted/40 p-3 text-sm">
            <p class="font-medium">Are you a student or alumni?</p>
            <TextLink href="/register" class="mt-2 inline-block">
                Use student/alumni registration
            </TextLink>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            Already have an account?
            <TextLink :href="login()" class="underline underline-offset-4"
                >Log in</TextLink
            >
        </div>
    </Form>
</template>
