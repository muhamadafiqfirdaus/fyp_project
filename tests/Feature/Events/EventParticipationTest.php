<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('employer cannot access student and alumni events page', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($employer)->get(route('events.index'));

    $response->assertForbidden();
});

test('student can browse published events and view poster', function () {
    Storage::fake('public');
    $posterPath = 'event-posters/poster.png';
    Storage::disk('public')->put($posterPath, 'poster-bytes');

    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $published = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Published Event',
        'description' => 'Visible event.',
        'mode' => 'offline',
        'starts_at' => now()->addDay(),
        'location' => 'Campus Hall',
        'poster_path' => $posterPath,
        'status' => EventStatus::Published->value,
    ]);

    Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Draft Event',
        'description' => 'Not visible.',
        'mode' => 'online',
        'starts_at' => now()->addDay(),
        'meeting_url' => 'https://example.com/draft',
        'status' => EventStatus::Draft->value,
    ]);

    $response = $this->actingAs($student)->get(route('events.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('events/Index')
        ->has('events', 1)
        ->where('events.0.id', $published->getKey())
        ->where('events.0.poster_url', Storage::disk('public')->url($posterPath)));
});

test('alumni can register and unregister from event', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Joinable Event',
        'description' => 'Open for RSVP.',
        'mode' => 'online',
        'starts_at' => now()->addDays(2),
        'meeting_url' => 'https://example.com/live',
        'status' => EventStatus::Published->value,
    ]);

    $joinResponse = $this->actingAs($alumni)->post(route('events.registrations.store', $event));
    $joinResponse->assertRedirect();

    expect(EventRegistration::query()
        ->where('event_id', $event->getKey())
        ->where('user_id', $alumni->id)
        ->exists())->toBeTrue();

    $leaveResponse = $this->actingAs($alumni)->delete(route('events.registrations.destroy', $event));
    $leaveResponse->assertRedirect();

    expect(EventRegistration::query()
        ->where('event_id', $event->getKey())
        ->where('user_id', $alumni->id)
        ->exists())->toBeFalse();
});

test('student cannot register for event', function () {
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
        'title' => 'Alumni Only Event',
        'description' => 'Student cannot join.',
        'mode' => 'offline',
        'starts_at' => now()->addDays(2),
        'location' => 'Lab 1',
        'status' => EventStatus::Published->value,
    ]);

    $response = $this->actingAs($student)->post(route('events.registrations.store', $event));

    $response->assertForbidden();
    expect(EventRegistration::query()
        ->where('event_id', $event->getKey())
        ->where('user_id', $student->id)
        ->exists())->toBeFalse();
});

test('capacity is enforced when event is full', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $firstAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $secondAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Limited Event',
        'description' => 'One seat only.',
        'mode' => 'offline',
        'starts_at' => now()->addDays(2),
        'location' => 'Lab 1',
        'capacity' => 1,
        'status' => EventStatus::Published->value,
    ]);

    $this->actingAs($firstAlumni)->post(route('events.registrations.store', $event))->assertRedirect();

    $response = $this->actingAs($secondAlumni)
        ->from(route('events.show', $event))
        ->post(route('events.registrations.store', $event));

    $response->assertRedirect(route('events.show', $event));
    $response->assertSessionHasErrors('event');
});

test('event details includes attendee count without attendee list', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Networking Session',
        'description' => 'Connect with community.',
        'mode' => 'offline',
        'starts_at' => now()->addDays(3),
        'location' => 'Auditorium',
        'status' => EventStatus::Published->value,
    ]);

    EventRegistration::query()->create([
        'event_id' => $event->getKey(),
        'user_id' => $alumni->id,
    ]);

    $response = $this->actingAs($student)->get(route('events.show', $event));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('events/Show')
        ->where('event.id', $event->getKey())
        ->where('event.attendees_count', 1)
        ->missing('event.attendees'));
});

test('online event meeting link is hidden until alumni registers', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Private Webinar',
        'description' => 'Online link should be private.',
        'mode' => 'online',
        'starts_at' => now()->addDays(3),
        'meeting_url' => 'https://example.com/private-webinar',
        'status' => EventStatus::Published->value,
    ]);

    $this->actingAs($alumni)
        ->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/Index')
            ->where('events.0.meeting_url', null)
            ->where('events.0.is_registered', false)
        );

    $this->actingAs($alumni)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/Show')
            ->where('event.meeting_url', null)
            ->where('event.is_registered', false)
        );

    EventRegistration::query()->create([
        'event_id' => $event->getKey(),
        'user_id' => $alumni->id,
    ]);

    $this->actingAs($alumni)
        ->get(route('events.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/Index')
            ->where('events.0.meeting_url', 'https://example.com/private-webinar')
            ->where('events.0.is_registered', true)
        );

    $this->actingAs($alumni)
        ->get(route('events.show', $event))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('events/Show')
            ->where('event.meeting_url', 'https://example.com/private-webinar')
            ->where('event.is_registered', true)
        );
});
