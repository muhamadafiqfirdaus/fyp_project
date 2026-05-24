<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\MentorshipRequest;
use App\Models\User;
use App\Notifications\MentorshipCompleted;
use App\Notifications\MentorshipCompletionRequested;
use App\Notifications\MentorshipRequestAccepted;
use App\Notifications\MentorshipRequestReceived;
use App\Notifications\MentorshipRequestRejected;
use Illuminate\Support\Facades\Notification;

test('alumni receives notification when student creates mentorship request', function () {
    Notification::fake();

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
        ->post(route('mentorship.requests.store'), [
            'alumni_id' => $alumni->id,
            'title' => 'Career growth chat',
            'request_message' => 'Looking for guidance on backend roles.',
        ])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($alumni, MentorshipRequestReceived::class);
    Notification::assertNothingSentTo($student);
});

test('student receives notification when alumni accepts request', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Mentor me',
        'request_message' => 'Please mentor me.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($student, MentorshipRequestAccepted::class);
    Notification::assertNothingSentTo($alumni);
});

test('student receives notification when alumni rejects request', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Mentor me',
        'request_message' => 'Please mentor me.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'rejected'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($student, MentorshipRequestRejected::class);
});

test('student receives notification when alumni flags completion pending', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Mentor me',
        'request_message' => 'Please mentor me.',
        'status' => 'accepted',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completion_pending'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($student, MentorshipCompletionRequested::class);
});

test('alumni receives notification when student confirms completion', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Mentor me',
        'request_message' => 'Please mentor me.',
        'status' => 'completion_pending',
    ]);

    $this->actingAs($student)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completed'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($alumni, MentorshipCompleted::class);
});
