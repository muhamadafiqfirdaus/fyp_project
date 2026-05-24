<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Conversation;
use App\Models\User;
use App\Notifications\DirectMessageReceived;
use Inertia\Testing\AssertableInertia as Assert;

test('notifications endpoint returns unread count and recent list', function () {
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

    $this->actingAs($alumni)
        ->post(route('messages.store', $conversation), ['body' => 'Hello there.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($student)
        ->getJson(route('notifications.index'))
        ->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('recent.0.type', DirectMessageReceived::class);
});

test('user can mark a single notification as read', function () {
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

    $this->actingAs($alumni)
        ->post(route('messages.store', $conversation), ['body' => 'Hello.'])
        ->assertSessionHasNoErrors();

    $notification = $student->fresh()->notifications()->first();
    expect($notification)->not->toBeNull();
    expect($notification->read_at)->toBeNull();

    $this->actingAs($student)
        ->patch(route('notifications.read', $notification->id))
        ->assertRedirect();

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);
});

test('user can mark all notifications as read', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    // Create three conversations + messages to land three notifications.
    foreach (range(1, 3) as $index) {
        $conversation = Conversation::query()->create(['type' => 'direct']);
        $conversation->participants()->createMany([
            ['user_id' => $student->id],
            ['user_id' => $alumni->id, 'last_read_at' => now()],
        ]);

        $this->actingAs($alumni)
            ->post(route('messages.store', $conversation), ['body' => 'Message '.$index])
            ->assertSessionHasNoErrors();
    }

    expect($student->fresh()->unreadNotifications()->count())->toBe(3);

    $this->actingAs($student)
        ->patch(route('notifications.read-all'))
        ->assertRedirect();

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);
});

test('a user cannot mark another user\'s notification as read', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $other = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $conversation = Conversation::query()->create(['type' => 'direct']);
    $conversation->participants()->createMany([
        ['user_id' => $student->id],
        ['user_id' => $alumni->id, 'last_read_at' => now()],
    ]);

    $this->actingAs($alumni)
        ->post(route('messages.store', $conversation), ['body' => 'Hi.'])
        ->assertSessionHasNoErrors();

    $notification = $student->fresh()->notifications()->first();

    $this->actingAs($other)
        ->patch(route('notifications.read', $notification->id))
        ->assertNotFound();
});

test('notifications payload is shared on every authenticated inertia response', function () {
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

    $this->actingAs($alumni)
        ->post(route('messages.store', $conversation), ['body' => 'Hello.'])
        ->assertSessionHasNoErrors();

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unread_count', 1)
            ->where('notifications.recent.0.type', DirectMessageReceived::class));
});
