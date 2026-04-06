<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\UploadedFile;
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
    $response = $this->post(route('register.store'), [
        'first_name' => 'Test',
        'last_name' => 'User',
        'email' => 'test@example.com',
        'role' => UserRole::Alumni->value,
        'graduation_year' => '2024',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'test@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user?->role)->toBe(UserRole::Alumni);
    expect($user?->status)->toBe(UserStatus::Pending);
    expect($user?->first_name)->toBe('Test');
    expect($user?->last_name)->toBe('User');
    expect($user?->graduation_year)->toBe(2024);
    expect($user?->name)->toBe('Test User');
});

test('alumni registration requires graduation year', function () {
    $response = $this->from(route('register'))->post(route('register.store'), [
        'first_name' => 'Alumni',
        'last_name' => 'WithoutYear',
        'email' => 'alumni@example.com',
        'role' => UserRole::Alumni->value,
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('register'));
    $response->assertSessionHasErrors('graduation_year');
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

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('email', 'employer@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user?->role)->toBe(UserRole::Employer);
    expect($user?->company_name)->toBe('Acme Sdn Bhd');
    expect($user?->support_document_path)->not->toBeNull();
    Storage::disk('local')->assertExists($user?->support_document_path);
});
