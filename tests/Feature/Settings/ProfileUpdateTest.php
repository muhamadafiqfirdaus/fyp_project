<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\PointsLog;
use App\Models\StudentProfile;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('profile page is displayed', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('settings/Profile')
        ->where('profileCompletion.required', 7)
        ->where('profileCompletion.filled', 1)
        ->has('profileCompletion.items', 7)
        ->where('profileCompletion.items.0.label', 'First name')
        ->where('profileCompletion.items.0.complete', false)
        ->where('profileCompletion.items.2.label', 'Email address')
        ->where('profileCompletion.items.2.complete', true)
        ->where('profileCompletion.items.3.label', 'Student ID')
        ->where('profileCompletion.items.3.complete', false)
    );
});

test('profile completion checklist uses role specific required fields', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'first_name' => 'Emp',
        'last_name' => 'Loyer',
        'company_name' => 'Acme Sdn Bhd',
        'company_logo_path' => 'company-logos/acme.png',
    ]);

    EmployerProfile::query()->create([
        'user_id' => $employer->id,
        'company_website' => 'https://acme.test',
        'industry' => 'Technology',
    ]);

    $response = $this
        ->actingAs($employer)
        ->get(route('profile.edit'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('settings/Profile')
        ->where('profileCompletion.required', 8)
        ->where('profileCompletion.filled', 7)
        ->where('profileCompletion.complete', false)
        ->where('profileCompletion.items.3.label', 'Company name')
        ->where('profileCompletion.items.3.complete', true)
        ->where('profileCompletion.items.7.label', 'Verification document')
        ->where('profileCompletion.items.7.complete', false)
    );
});

test('pending users cannot access profile settings', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Pending->value,
    ]);

    $response = $this
        ->actingAs($user)
        ->get(route('profile.edit'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});

test('profile information can be updated without resetting email verification state', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'test@example.com',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->name)->toBe('Test User');
    expect($user->first_name)->toBe('Test');
    expect($user->last_name)->toBe('User');
    expect($user->email)->toBe('test@example.com');
    expect($user->email_verified_at)->not->toBeNull();
});

test('email verification status is unchanged when the email address is unchanged', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $user->email,
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

test('user can delete their account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->delete(route('profile.destroy'), [
            'password' => 'password',
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertGuest();
    expect($user->fresh())->toBeNull();
});

test('correct password must be provided to delete account', function () {
    $user = User::factory()->create();

    $response = $this
        ->actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), [
            'password' => 'wrong-password',
        ]);

    $response
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

test('employer can upload company logo from profile settings', function () {
    Storage::fake('public');

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'first_name' => 'Emp',
        'last_name' => 'Loyer',
        'company_name' => 'Acme Sdn Bhd',
    ]);

    $response = $this
        ->actingAs($employer)
        ->patch(route('profile.update'), [
            'first_name' => $employer->first_name,
            'last_name' => $employer->last_name,
            'email' => $employer->email,
            'company_name' => $employer->company_name,
            'company_logo' => UploadedFile::fake()->image('company-logo.png', 120, 120),
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $employer->refresh();
    expect($employer->company_logo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($employer->company_logo_path);
});

test('student can update role-specific profile and photo', function () {
    Storage::fake('public');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'first_name' => 'Stu',
        'last_name' => 'Dent',
    ]);

    $response = $this
        ->actingAs($student)
        ->patch(route('profile.update'), [
            'first_name' => 'Stu',
            'last_name' => 'Dent',
            'email' => $student->email,
            'student_id' => '123456',
            'student_faculty' => 'Computing',
            'student_program' => 'Software Engineering',
            'profile_photo' => UploadedFile::fake()->image('profile.png', 200, 200),
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $profile = StudentProfile::query()->where('user_id', $student->id)->first();

    expect($profile)->not->toBeNull();
    expect($profile?->student_id)->toBe('123456');
    expect($profile?->faculty)->toBe('Computing');
    expect($profile?->program)->toBe('Software Engineering');
    expect($profile?->profile_photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($profile?->profile_photo_path);
});

test('alumni profile update stores role-specific details', function () {
    Storage::fake('public');

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'first_name' => 'Al',
        'last_name' => 'Umni',
        'graduation_year' => 2020,
    ]);

    $response = $this
        ->actingAs($alumni)
        ->patch(route('profile.update'), [
            'first_name' => 'Al',
            'last_name' => 'Umni',
            'email' => $alumni->email,
            'graduation_year' => 2020,
            'alumni_current_company' => 'Globex',
            'alumni_job_title' => 'Engineer',
            'alumni_faculty' => 'FCI',
            'alumni_industry' => 'Technology',
            'alumni_location' => 'Cyberjaya',
            'alumni_linkedin_url' => 'linkedin.com/in/alumni-user',
            'alumni_skills' => ['Laravel', 'Vue', 'Laravel', 'Data Analysis'],
            'alumni_open_to_mentorship' => '1',
            'profile_photo' => UploadedFile::fake()->image('alumni.png', 120, 120),
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $profile = AlumniProfile::query()->where('user_id', $alumni->id)->first();

    expect($profile)->not->toBeNull();
    expect($profile?->current_company)->toBe('Globex');
    expect($profile?->company)->toBe('Globex');
    expect($profile?->job_title)->toBe('Engineer');
    expect($profile?->faculty)->toBe('FCI');
    expect((int) $profile?->grad_year)->toBe(2020);
    expect($profile?->industry)->toBe('Technology');
    expect($profile?->location)->toBe('Cyberjaya');
    expect($profile?->linkedin_url)->toBe('https://linkedin.com/in/alumni-user');
    expect($profile?->skills)->toBe(['Laravel', 'Vue', 'Data Analysis']);
    expect((bool) $profile?->is_open_to_mentorship)->toBeTrue();
    expect($profile?->profile_photo_path)->not->toBeNull();
    Storage::disk('public')->assertExists($profile?->profile_photo_path);

    $this->assertDatabaseHas('points_logs', [
        'user_id' => $alumni->id,
        'points' => 20,
        'action' => 'profile_completed',
        'context_key' => 'profile',
        'description' => 'Completed alumni profile',
    ]);

    $this
        ->actingAs($alumni)
        ->patch(route('profile.update'), [
            'first_name' => 'Al',
            'last_name' => 'Umni',
            'email' => $alumni->email,
            'graduation_year' => 2020,
            'alumni_current_company' => 'Globex',
            'alumni_job_title' => 'Engineer',
            'alumni_faculty' => 'FCI',
        ])
        ->assertSessionHasNoErrors();

    expect(
        PointsLog::query()
            ->where('user_id', $alumni->id)
            ->where('action', 'profile_completed')
            ->count()
    )->toBe(1);
});

test('alumni profile skills are limited to 10 items', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'first_name' => 'Skill',
        'last_name' => 'Limit',
        'graduation_year' => 2020,
    ]);

    $response = $this
        ->actingAs($alumni)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'first_name' => 'Skill',
            'last_name' => 'Limit',
            'email' => $alumni->email,
            'graduation_year' => 2020,
            'alumni_skills' => [
                'Skill 1',
                'Skill 2',
                'Skill 3',
                'Skill 4',
                'Skill 5',
                'Skill 6',
                'Skill 7',
                'Skill 8',
                'Skill 9',
                'Skill 10',
                'Skill 11',
            ],
        ]);

    $response
        ->assertRedirect(route('profile.edit'))
        ->assertSessionHasErrors('alumni_skills');
});

test('employer can upload verification document from profile settings', function () {
    Storage::fake('local');

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'first_name' => 'Emp',
        'last_name' => 'Loyer',
        'company_name' => 'Acme Sdn Bhd',
    ]);

    $response = $this
        ->actingAs($employer)
        ->patch(route('profile.update'), [
            'first_name' => $employer->first_name,
            'last_name' => $employer->last_name,
            'email' => $employer->email,
            'company_name' => $employer->company_name,
            'employer_website' => 'https://acme.test',
            'employer_industry' => 'Technology',
            'employer_company_description' => 'Acme builds tools for students and graduates.',
            'employer_verification_document' => UploadedFile::fake()->create('company-proof.pdf', 200, 'application/pdf'),
        ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $profile = EmployerProfile::query()->where('user_id', $employer->id)->first();

    expect($profile)->not->toBeNull();
    expect($profile?->company_website)->toBe('https://acme.test');
    expect($profile?->industry)->toBe('Technology');
    expect($profile?->company_description)->toBe('Acme builds tools for students and graduates.');
    expect($profile?->verification_document_path)->not->toBeNull();
    Storage::disk('local')->assertExists($profile?->verification_document_path);
});
