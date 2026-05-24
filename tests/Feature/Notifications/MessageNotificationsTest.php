<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Conversation;
use App\Models\MentorshipRequest;
use App\Models\User;
use App\Notifications\DirectMessageReceived;
use App\Notifications\MentorshipCompletionRequested;
use App\Notifications\MentorshipMessageReceived;
use Illuminate\Support\Facades\Notification;

test('alumni receives notification when student sends a direct message', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $conversation = Conversation::query()->create(['type' => 'direct']);
    $conversation->participants()->createMany([
        ['user_id' => $student->id, 'last_read_at' => now()],
        ['user_id' => $alumni->id],
    ]);

    $this->actingAs($student)
        ->post(route('messages.store', $conversation), ['body' => 'Hello, looking forward to chatting.'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($alumni, DirectMessageReceived::class);
    Notification::assertNothingSentTo($student);
});

test('mentorship participant receives notification when partner sends a message', function () {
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
        'title' => 'Career chat',
        'request_message' => 'Please mentor me.',
        'status' => 'accepted',
    ]);

    $this->actingAs($alumni)
        ->post(route('mentorship.messages.store', $request), ['message' => 'Glad to help.'])
        ->assertSessionHasNoErrors();

    Notification::assertSentTo($student, MentorshipMessageReceived::class);
    Notification::assertNothingSentTo($alumni);
});

test('opening a conversation marks its unread direct-message notifications as read', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $conversation = Conversation::query()->create(['type' => 'direct']);
    $conversation->participants()->createMany([
        ['user_id' => $student->id],
        ['user_id' => $alumni->id, 'last_read_at' => now()],
    ]);

    // Alumni sends first; student should receive a notification.
    $this->actingAs($alumni)
        ->post(route('messages.store', $conversation), ['body' => 'Hi there.'])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('messages.show', $conversation))
        ->assertOk();

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);
});

test('opening a mentorship thread clears its unread message notifications', function () {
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
        'title' => 'Career chat',
        'request_message' => 'Please mentor me.',
        'status' => 'accepted',
    ]);

    $this->actingAs($alumni)
        ->post(route('mentorship.messages.store', $request), ['message' => 'Hello there.'])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->unreadNotifications()->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('mentorship.messages.show', $request))
        ->assertOk();

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);
});

test('opening mentorship dashboard clears state-change notifications', function () {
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
        'title' => 'Career chat',
        'request_message' => 'Please mentor me.',
        'status' => 'accepted',
    ]);

    // Trigger a state-change notification: alumni flags completion_pending.
    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completion_pending'])
        ->assertSessionHasNoErrors();

    expect($student->fresh()->unreadNotifications()->where('type', MentorshipCompletionRequested::class)->count())->toBe(1);

    $this->actingAs($student)
        ->get(route('mentorship.index'))
        ->assertOk();

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);
});
