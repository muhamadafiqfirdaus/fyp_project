<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Notifications\UpcomingEventReminder;

test('event reminder command sends in-app reminders for upcoming events', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Reminder Event',
        'description' => 'Event with reminder.',
        'mode' => 'online',
        'starts_at' => now()->addHours(6),
        'meeting_url' => 'https://example.com/reminder',
        'status' => EventStatus::Published->value,
    ]);

    $registration = EventRegistration::query()->create([
        'event_id' => $event->getKey(),
        'user_id' => $student->id,
    ]);

    $this->artisan('events:send-reminders')
        ->assertExitCode(0);

    $registration->refresh();

    expect($registration->reminder_sent_at)->not->toBeNull();

    $this->assertDatabaseHas('notifications', [
        'notifiable_type' => User::class,
        'notifiable_id' => $student->id,
        'type' => UpcomingEventReminder::class,
    ]);
});
