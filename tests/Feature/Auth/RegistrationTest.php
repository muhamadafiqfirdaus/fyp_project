<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use App\Notifications\EmailVerificationOtp;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    Notification::fake();
    Storage::fake('local');

    $response = $this->post(route('register.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'role' => UserRole::Alumni->value,
        'graduation_year' => '2024',
        'national_id' => '901231-10-1234',
        'support_document' => UploadedFile::fake()->create('alumni-proof.pdf', 200, 'application/pdf'),
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('verification.otp.show', absolute: false));
    $response->assertSessionHas('status', 'We sent a verification code to your email.');

    $user = User::where('email', 'test@example.com')->first();

    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
    expect($user?->role)->toBe(UserRole::Alumni);
    expect($user?->status)->toBe(UserStatus::Pending);
    expect($user?->email_verified_at)->toBeNull();
    expect($user?->email_verification_otp)->not->toBeNull();
    expect($user?->first_name)->toBe('Test');
    expect($user?->last_name)->toBe('User');
    expect($user?->graduation_year)->toBe(2024);
    expect($user?->national_id)->toBe('901231-10-1234');
    expect($user?->passport_number)->toBeNull();
    expect($user?->name)->toBe('Test User');
    expect($user?->support_document_path)->not->toBeNull();
    Storage::disk('local')->assertExists($user?->support_document_path);

    Notification::assertSentTo($user, EmailVerificationOtp::class);
});

test('alumni registration requires a support document', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'first_name' => 'Alumni',
        'last_name' => 'NoDocument',
        'email' => 'alumni-no-doc@example.com',
        'role' => UserRole::Alumni->value,
        'graduation_year' => '2022',
        'national_id' => '901231-10-4321',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors('support_document');
});

test('alumni registration requires graduation year', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'first_name' => 'Alumni',
        'last_name' => 'WithoutYear',
        'email' => 'alumni@example.com',
        'role' => UserRole::Alumni->value,
        'national_id' => '901231-10-9999',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors('graduation_year');
});

test('alumni registration requires national id or passport number', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'first_name' => 'Alumni',
        'last_name' => 'NoIdentity',
        'email' => 'alumni-no-id@example.com',
        'role' => UserRole::Alumni->value,
        'graduation_year' => '2022',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors(['national_id', 'passport_number']);
});

test('student registration requires MMU student email', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'first_name' => 'Student',
        'last_name' => 'User',
        'email' => 'student@gmail.com',
        'role' => UserRole::Student->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors('email');
});

test('student can register without support document and admin approval', function () {
    Notification::fake();

    $response = $this->post(route('register.store'), [
        'first_name' => 'Student',
        'last_name' => 'Verified',
        'email' => '123456@student.mmu.edu.my',
        'role' => UserRole::Student->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('verification.otp.show', absolute: false));

    $user = User::where('email', '123456@student.mmu.edu.my')->first();
    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
    expect($user?->role)->toBe(UserRole::Student);
    expect($user?->status)->toBe(UserStatus::Active);
    expect($user?->email_verified_at)->toBeNull();
    expect($user?->support_document_path)->toBeNull();
    Notification::assertSentTo($user, EmailVerificationOtp::class);
});

test('employer registration page can be rendered', function () {
    $response = $this->get(route('register.employer'));

    $response->assertOk();
});

test('employer registration requires company information and support document', function () {
    $response = $this->from(route('register.employer'))->post(route('register.store'), [
        'first_name' => 'Emp',
        'last_name' => 'Loyer',
        'email' => 'employer-invalid@example.com',
        'role' => UserRole::Employer->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register.employer'));
    $response->assertSessionHasErrors(['company_name', 'support_document']);
});

test('employers can register with a support document', function () {
    Notification::fake();
    Storage::fake('local');

    $response = $this->post(route('register.store'), [
        'first_name' => 'Emp',
        'last_name' => 'Loyer',
        'email' => 'employer@example.com',
        'role' => UserRole::Employer->value,
        'company_name' => 'Acme Sdn Bhd',
        'support_document' => UploadedFile::fake()->create('company-proof.pdf', 200, 'application/pdf'),
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('verification.otp.show', absolute: false));
    $response->assertSessionHas('status', 'We sent a verification code to your email.');

    $user = User::where('email', 'employer@example.com')->first();

    expect($user)->not->toBeNull();
    $this->assertAuthenticatedAs($user);
    expect($user?->role)->toBe(UserRole::Employer);
    expect($user?->company_name)->toBe('Acme Sdn Bhd');
    expect($user?->email_verified_at)->toBeNull();
    expect($user?->support_document_path)->not->toBeNull();
    Storage::disk('local')->assertExists($user?->support_document_path);
    Notification::assertSentTo($user, EmailVerificationOtp::class);
});
