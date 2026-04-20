<?php

use App\Enums\EventStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('non-admin users cannot access admin events page', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get(route('admin.events.index'));

    $response->assertForbidden();
});

test('admin can create event with poster', function () {
    Storage::fake('public');

    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.events.store'), [
        'title' => 'Career Fair 2026',
        'description' => 'Meet alumni and employers.',
        'mode' => 'offline',
        'starts_at' => now()->addDays(5)->toDateTimeString(),
        'ends_at' => now()->addDays(5)->addHours(3)->toDateTimeString(),
        'capacity' => 200,
        'location' => 'MMU Hall A',
        'poster' => UploadedFile::fake()->image('career-fair.png'),
        'status' => EventStatus::Published->value,
    ]);

    $response->assertRedirect();

    $event = Event::query()->where('title', 'Career Fair 2026')->first();
    expect($event)->not->toBeNull();
    expect($event?->status)->toBe(EventStatus::Published);
    expect($event?->poster_path)->not->toBeNull();
    Storage::disk('public')->assertExists($event?->poster_path);
});

test('admin can update event mode and status', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Online Talk',
        'description' => 'Initial description.',
        'mode' => 'online',
        'starts_at' => now()->addDays(2),
        'status' => EventStatus::Draft->value,
        'meeting_url' => 'https://example.com/talk',
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.events.update', $event), [
        'title' => 'Updated Offline Talk',
        'description' => 'Updated description.',
        'mode' => 'offline',
        'starts_at' => now()->addDays(3)->toDateTimeString(),
        'status' => EventStatus::Published->value,
        'location' => 'MMU Auditorium',
    ]);

    $response->assertRedirect();
    $event->refresh();

    expect($event->title)->toBe('Updated Offline Talk');
    expect($event->mode?->value ?? $event->mode)->toBe('offline');
    expect($event->status)->toBe(EventStatus::Published);
    expect($event->location)->toBe('MMU Auditorium');
    expect($event->meeting_url)->toBeNull();
});

test('admin events page returns inertia payload', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Admin Managed Event',
        'description' => 'Managed through admin panel.',
        'mode' => 'offline',
        'starts_at' => now()->addDay(),
        'location' => 'Main Campus',
        'status' => EventStatus::Draft->value,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.events.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Events')
        ->where('events.0.id', $event->getKey())
        ->where('events.0.title', 'Admin Managed Event'));
});

test('admin can delete event', function () {
    Storage::fake('public');
    Storage::disk('public')->put('event-posters/delete-me.png', 'poster');

    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Delete Target',
        'description' => 'Should be deleted.',
        'mode' => 'offline',
        'starts_at' => now()->addDay(),
        'location' => 'Campus',
        'status' => EventStatus::Published->value,
        'poster_path' => 'event-posters/delete-me.png',
    ]);

    $response = $this->actingAs($admin)->delete(route('admin.events.destroy', $event));

    $response->assertRedirect();
    expect(Event::query()->whereKey($event->getKey())->exists())->toBeFalse();
    Storage::disk('public')->assertMissing('event-posters/delete-me.png');
});
