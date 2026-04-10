<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Posting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-employer users cannot access employer postings page', function () {
    $user = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($user)->get(route('employer.postings.index'));

    $response->assertForbidden();
});

test('employer can view their postings page', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build and maintain APIs.',
        'location' => 'Cyberjaya',
        'application_url' => 'https://example.com/jobs/backend-engineer',
    ]);

    $response = $this->actingAs($employer)->get(route('employer.postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('employer/Postings')
        ->where('postings.0.id', $posting->id));
});

test('student can view jobs and internship postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Software Engineering Intern',
        'description' => 'Build features with the team.',
        'location' => 'Cyberjaya',
        'application_url' => 'https://example.com/intern',
    ]);

    $response = $this->actingAs($student)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.company_name', 'Acme Corp'));
});

test('alumni can view jobs and internship postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Bright Labs',
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Graduate Engineer',
        'description' => 'Work on backend systems.',
    ]);

    $response = $this->actingAs($alumni)->get(route('postings.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('postings/Index')
        ->where('postings.0.company_name', 'Bright Labs'));
});

test('employer can create job or internship posting', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->post(route('employer.postings.store'), [
        'type' => 'internship',
        'title' => 'Software Engineering Intern',
        'description' => 'Support product and engineering teams.',
        'location' => 'Kuala Lumpur',
        'application_url' => 'https://example.com/internship',
    ]);

    $response->assertRedirect();

    $posting = Posting::query()->where('user_id', $employer->id)->first();

    expect($posting)->not->toBeNull();
    expect($posting?->type)->toBe('internship');
    expect($posting?->title)->toBe('Software Engineering Intern');
});

test('employer can edit their own posting', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Original Title',
        'description' => 'Original description.',
    ]);

    $response = $this->actingAs($employer)->patch(route('employer.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Updated Title',
        'description' => 'Updated description.',
        'location' => 'Remote',
        'application_url' => 'https://example.com/updated-role',
    ]);

    $response->assertRedirect();
    $posting->refresh();

    expect($posting->title)->toBe('Updated Title');
    expect($posting->location)->toBe('Remote');
});

test('employer cannot edit another employer posting', function () {
    $owner = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherEmployer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $owner->id,
        'type' => 'job',
        'title' => 'Owner Post',
        'description' => 'Owner description.',
    ]);

    $response = $this->actingAs($otherEmployer)->patch(route('employer.postings.update', $posting), [
        'type' => 'job',
        'title' => 'Malicious Update',
        'description' => 'Attempted update.',
    ]);

    $response->assertForbidden();
    expect($posting->refresh()->title)->toBe('Owner Post');
});
