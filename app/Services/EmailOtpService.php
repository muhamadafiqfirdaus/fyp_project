<?php

namespace App\Services;

use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmailOtpService
{
    private const CODE_LENGTH = 6;

    private const EXPIRES_IN_MINUTES = 10;

    private const RESEND_COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 5;

    /**
     * Generate, store, and send an email verification OTP.
     */
    public function send(User $user, bool $force = false): void
    {
        if ($user->email_verified_at !== null) {
            return;
        }

        if (! $force && $this->secondsUntilResendAvailable($user) > 0) {
            throw ValidationException::withMessages([
                'otp' => 'Please wait before requesting another verification code.',
            ]);
        }

        $code = $this->generateCode();

        $user->forceFill([
            'email_verification_otp' => Hash::make($code),
            'email_verification_otp_expires_at' => now()->addMinutes(self::EXPIRES_IN_MINUTES),
            'email_verification_otp_sent_at' => now(),
            'email_verification_otp_attempts' => 0,
        ])->save();

        $user->notify(new EmailVerificationOtp($code, self::EXPIRES_IN_MINUTES));
    }

    /**
     * Verify the submitted OTP and mark the user's email as verified.
     */
    public function verify(User $user, string $code): void
    {
        if ($user->email_verified_at !== null) {
            return;
        }

        if ($user->email_verification_otp === null || $user->email_verification_otp_expires_at === null) {
            throw ValidationException::withMessages([
                'otp' => 'Request a new verification code to continue.',
            ]);
        }

        if ($user->email_verification_otp_expires_at->isPast()) {
            throw ValidationException::withMessages([
                'otp' => 'This verification code has expired. Request a new code.',
            ]);
        }

        if ($user->email_verification_otp_attempts >= self::MAX_ATTEMPTS) {
            throw ValidationException::withMessages([
                'otp' => 'Too many incorrect attempts. Request a new code.',
            ]);
        }

        if (! Hash::check($code, $user->email_verification_otp)) {
            $user->forceFill([
                'email_verification_otp_attempts' => $user->email_verification_otp_attempts + 1,
            ])->save();

            throw ValidationException::withMessages([
                'otp' => 'The verification code is incorrect.',
            ]);
        }

        $user->forceFill([
            'email_verified_at' => now(),
            'email_verification_otp' => null,
            'email_verification_otp_expires_at' => null,
            'email_verification_otp_sent_at' => null,
            'email_verification_otp_attempts' => 0,
        ])->save();
    }

    /**
     * Return the remaining resend cooldown in seconds.
     */
    public function secondsUntilResendAvailable(User $user): int
    {
        if ($user->email_verification_otp_sent_at === null) {
            return 0;
        }

        $availableAt = $user->email_verification_otp_sent_at->copy()->addSeconds(self::RESEND_COOLDOWN_SECONDS);

        if ($availableAt->isPast()) {
            return 0;
        }

        return now()->diffInSeconds($availableAt);
    }

    /**
     * Generate a zero-padded numeric OTP.
     */
    private function generateCode(): string
    {
        return str_pad((string) random_int(0, (10 ** self::CODE_LENGTH) - 1), self::CODE_LENGTH, '0', STR_PAD_LEFT);
    }
}
