<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('student and alumni can open mentorship dashboard', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'is_open_to_mentorship' => true,
    ]);

    $this->actingAs($student)
        ->get(route('mentorship.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Index')
            ->where('role', UserRole::Student->value));

    $this->actingAs($alumni)
        ->get(route('mentorship.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Index')
            ->where('role', UserRole::Alumni->value));
});

test('employer cannot access mentorship dashboard', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($employer)
        ->get(route('mentorship.index'))
        ->assertForbidden();
});

test('student can create mentorship request but cannot duplicate pending request', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'is_open_to_mentorship' => true,
    ]);

    $payload = [
        'alumni_id' => $alumni->id,
        'title' => 'Need career guidance',
        'request_message' => 'Can you mentor me for software engineering growth?',
    ];

    $this->actingAs($student)
        ->post(route('mentorship.requests.store'), $payload)
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mentorship_requests', [
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'status' => 'pending',
        'title' => $payload['title'],
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.requests.store'), $payload)
        ->assertSessionHasErrors('alumni_id');
});

test('alumni can accept own request and cannot update others request', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Mentor request',
        'request_message' => 'Please accept my mentorship request.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('accepted');
    expect($request->responded_at)->not->toBeNull();

    $otherRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $otherAlumni->id,
        'title' => 'Other mentor request',
        'request_message' => 'Please help me with my career.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $otherRequest), ['status' => 'accepted'])
        ->assertForbidden();
});

test('participants can only message accepted mentorship requests', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $outsider = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $acceptedRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Accepted request',
        'request_message' => 'Thanks for mentoring me.',
        'status' => 'accepted',
    ]);

    $pendingRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Pending request',
        'request_message' => 'Still waiting for response.',
        'status' => 'pending',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $acceptedRequest), [
            'message' => 'Thank you for accepting my request.',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mentorship_messages', [
        'mentorship_request_id' => $acceptedRequest->id,
        'sender_id' => $student->id,
    ]);

    $this->actingAs($outsider)
        ->get(route('mentorship.messages.show', $acceptedRequest))
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $pendingRequest), [
            'message' => 'Can we start now?',
        ])
        ->assertForbidden();

    expect(MentorshipMessage::query()->count())->toBe(1);
});

