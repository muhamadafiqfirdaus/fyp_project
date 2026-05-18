<?php

use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use App\Services\EmailOtpService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('email otp verification page can be rendered for unverified users', function () {
    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
    ]);

    $response = $this->actingAs($user)->get(route('verification.otp.show'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('auth/VerifyEmailOtp')
        ->where('email', $user->email)
        ->has('resendCooldownSeconds')
    );
});

test('valid email otp verifies email and sends pending users to login', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
    ]);

    app(EmailOtpService::class)->send($user, force: true);

    $otp = null;
    Notification::assertSentTo($user, EmailVerificationOtp::class, function (EmailVerificationOtp $notification) use (&$otp): bool {
        $otp = $notification->otp;

        return true;
    });

    $response = $this->actingAs($user)->post(route('verification.otp.store'), [
        'otp' => $otp,
    ]);

    $response
        ->assertRedirect(route('login', absolute: false))
        ->assertSessionHas('status', 'Email verified. The admin will review your registration.');

    $this->assertGuest();

    $user->refresh();
    expect($user->email_verified_at)->not->toBeNull();
    expect($user->email_verification_otp)->toBeNull();
});

test('valid email otp lets active users continue to dashboard', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Active->value,
    ]);

    app(EmailOtpService::class)->send($user, force: true);

    $otp = null;
    Notification::assertSentTo($user, EmailVerificationOtp::class, function (EmailVerificationOtp $notification) use (&$otp): bool {
        $otp = $notification->otp;

        return true;
    });

    $response = $this->actingAs($user)->post(route('verification.otp.store'), [
        'otp' => $otp,
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('wrong email otp is rejected and increments attempts', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
    ]);

    app(EmailOtpService::class)->send($user, force: true);

    $response = $this->actingAs($user)->from(route('verification.otp.show'))->post(route('verification.otp.store'), [
        'otp' => '000000',
    ]);

    $response
        ->assertRedirect(route('verification.otp.show'))
        ->assertSessionHasErrors('otp');

    expect($user->refresh()->email_verification_otp_attempts)->toBe(1);
    expect($user->email_verified_at)->toBeNull();
});

test('expired email otp is rejected', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
    ]);

    app(EmailOtpService::class)->send($user, force: true);
    $user->forceFill([
        'email_verification_otp_expires_at' => now()->subMinute(),
    ])->save();

    $otp = null;
    Notification::assertSentTo($user, EmailVerificationOtp::class, function (EmailVerificationOtp $notification) use (&$otp): bool {
        $otp = $notification->otp;

        return true;
    });

    $response = $this->actingAs($user)->from(route('verification.otp.show'))->post(route('verification.otp.store'), [
        'otp' => $otp,
    ]);

    $response
        ->assertRedirect(route('verification.otp.show'))
        ->assertSessionHasErrors('otp');

    expect($user->refresh()->email_verified_at)->toBeNull();
});

test('email otp can be resent after cooldown', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
        'email_verification_otp_sent_at' => now()->subMinutes(2),
    ]);

    $response = $this->actingAs($user)->post(route('verification.otp.resend'));

    $response
        ->assertRedirect()
        ->assertSessionHas('status', 'A new verification code has been sent.');

    Notification::assertSentTo($user, EmailVerificationOtp::class);
    expect($user->refresh()->email_verification_otp)->not->toBeNull();
});

test('email otp resend is blocked during cooldown', function () {
    Notification::fake();

    $user = User::factory()->unverified()->create([
        'status' => UserStatus::Pending->value,
    ]);

    app(EmailOtpService::class)->send($user, force: true);

    $response = $this->actingAs($user)->from(route('verification.otp.show'))->post(route('verification.otp.resend'));

    $response
        ->assertRedirect(route('verification.otp.show'))
        ->assertSessionHasErrors('otp');
});
