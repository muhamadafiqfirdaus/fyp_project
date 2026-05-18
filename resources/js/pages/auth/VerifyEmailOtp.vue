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

defineOptions({
    layout: {
        title: 'Verify your email',
        description: 'Enter the verification code sent to your inbox.',
    },
});
</script>

<template>
    <Head title="Verify email" />

    <div class="space-y-6">
        <div
            v-if="status"
            class="rounded-md border border-green-200 bg-green-50 px-3 py-2 text-sm font-medium text-green-700"
        >
            {{ status }}
        </div>

        <div class="rounded-md border border-border bg-muted/40 p-4">
            <div class="flex items-start gap-3 text-sm">
                <MailCheck class="mt-0.5 size-4 text-primary" />
                <div>
                    <p class="font-medium">Check your email</p>
                    <p class="mt-1 text-muted-foreground">
                        We sent a 6-digit verification code to
                        <span class="font-medium text-foreground">{{
                            email
                        }}</span
                        >.
                    </p>
                </div>
            </div>
        </div>

        <form class="grid gap-4" @submit.prevent="submit">
            <div class="grid gap-2">
                <Label for="otp">Verification code</Label>
                <Input
                    id="otp"
                    v-model="form.otp"
                    inputmode="numeric"
                    autocomplete="one-time-code"
                    maxlength="6"
                    pattern="[0-9]{6}"
                    placeholder="Enter 6-digit code"
                    required
                />
                <InputError :message="form.errors.otp" />
            </div>

            <Button type="submit" class="w-full" :disabled="form.processing">
                <Spinner v-if="form.processing" />
                Verify email
                <ArrowRight v-if="!form.processing" class="size-4" />
            </Button>
        </form>

        <div class="grid gap-2 text-sm">
            <Button
                type="button"
                variant="secondary"
                class="w-full"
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
        </div>
    </div>
</template>
