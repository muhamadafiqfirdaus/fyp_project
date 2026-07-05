<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { ArrowRight, MailCheck, RotateCcw } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

defineProps<{
    email: string;
    status?: string;
    resendCooldownSeconds: number;
}>();

const form = useForm({
    otp: '',
});

const submit = () => {
    form.post('/verify-email-otp', {
        preserveScroll: true,
    });
};

const resend = () => {
    router.post(
        '/verify-email-otp/resend',
        {},
        {
            preserveScroll: true,
        },
    );
};

const logout = () => {
    router.post('/logout');
};

defineOptions({
    layout: {
        title: 'Verify your email',
        description: 'Enter the verification code sent to your inbox.',
        variant: 'split-image',
    },
});
</script>

<template>
    <Head title="Verify email" />

    <div class="space-y-6">
        <div
            v-if="status"
            class="rounded-lg border border-success/30 bg-success/10 px-4 py-3 text-sm font-semibold text-success"
        >
            {{ status }}
        </div>

        <div class="rounded-lg border border-border bg-card p-4">
            <div class="flex items-start gap-3 text-sm">
                <MailCheck class="mt-0.5 size-5 text-primary" />
                <div>
                    <p class="font-semibold text-foreground">
                        Check your email
                    </p>
                    <p class="mt-1 leading-6 text-muted-foreground">
                        We sent a 6-digit verification code to
                        <span class="font-semibold text-foreground">{{
                            email
                        }}</span
                        >.
                    </p>
                </div>
            </div>
        </div>

        <form class="grid gap-5" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="otp" class="text-sm font-semibold text-foreground">
                    Verification code
                </Label>
                <Input
                    id="otp"
                    v-model="form.otp"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="Enter 6-digit code"
                    class="h-14 rounded-lg border-input bg-background text-center text-xl font-semibold tracking-[0.35em] text-foreground placeholder:text-base placeholder:font-normal placeholder:tracking-normal placeholder:text-muted-foreground/50 focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                    required
                />
                <InputError :message="form.errors.otp" />
            </div>

            <Button
                type="submit"
                class="h-14 w-full rounded-lg bg-primary text-sm font-semibold text-primary-foreground shadow-sm transition hover:bg-primary/90"
                :disabled="form.processing"
            >
                <Spinner v-if="form.processing" />
                Verify email
                <ArrowRight v-if="!form.processing" class="size-4" />
            </Button>
        </form>

        <div class="grid gap-2 text-sm">
            <Button
                type="button"
                variant="secondary"
                class="h-12 w-full rounded-lg border border-border bg-card text-sm font-semibold text-primary transition hover:border-primary hover:bg-secondary"
                :disabled="resendCooldownSeconds > 0"
                @click="resend"
            >
                <RotateCcw class="size-4" />
                {{
                    resendCooldownSeconds > 0
                        ? `Resend available in ${resendCooldownSeconds}s`
                        : 'Resend code'
                }}
            </Button>
            <p class="text-center text-xs text-muted-foreground">
                The code expires after 10 minutes.
            </p>
            <div class="text-center">
                <button
                    type="button"
                    class="text-xs text-muted-foreground underline-offset-4 transition hover:text-foreground hover:underline"
                    @click="logout"
                >
                    Use a different account
                </button>
            </div>
        </div>
    </div>
</template>
