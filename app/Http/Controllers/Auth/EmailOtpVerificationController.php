<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Services\EmailOtpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class EmailOtpVerificationController extends Controller
{
    public function __construct(
        private readonly EmailOtpService $emailOtpService,
    ) {}

    /**
     * Show the email OTP verification form.
     */
    public function show(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->email_verified_at !== null) {
            return $this->redirectAfterVerified($request);
        }

        return Inertia::render('auth/VerifyEmailOtp', [
            'email' => $user->email,
            'status' => $request->session()->get('status'),
            'resendCooldownSeconds' => $this->emailOtpService->secondsUntilResendAvailable($user),
        ]);
    }

    /**
     * Verify the submitted OTP.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'otp.regex' => 'Enter the 6-digit verification code.',
        ]);

        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $this->emailOtpService->verify($user, $validated['otp']);

        return $this->redirectAfterVerified($request);
    }

    /**
     * Send a new OTP to the authenticated user's email address.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        $this->emailOtpService->send($user);

        return back()->with('status', 'A new verification code has been sent.');
    }

    /**
     * Send verified users to the correct next step.
     */
    private function redirectAfterVerified(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user === null) {
            return redirect()->route('login');
        }

        if ($user->statusValue() === UserStatus::Active->value) {
            return redirect()->intended(route('dashboard', absolute: false));
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Email verified. The admin will review your registration.');
    }
}
