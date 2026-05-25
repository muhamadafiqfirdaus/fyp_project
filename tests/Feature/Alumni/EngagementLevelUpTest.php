<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\PointsLog;
use App\Models\User;
use App\Notifications\EngagementLevelUp;
use App\Services\PointsLogService;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('engagement level up notification serializes the level info', function () {
    $level = [
        'key' => 'silver_contributor',
        'name' => 'Silver Contributor',
        'min_points' => 50,
    ];

    $notification = new EngagementLevelUp($level);

    $payload = $notification->toArray((object) []);

    expect($payload['type'])->toBe('engagement_level_up');
    expect($payload['title'])->toBe('New engagement level reached');
    expect($payload['message'])->toContain('Silver Contributor');
    expect($payload['level_key'])->toBe('silver_contributor');
    expect($payload['level_min'])->toBe(50);
    expect($payload['url'])->toBe(route('alumni.engagement'));
});

test('crossing into silver fires the level-up notification and updates the column', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'bronze_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 40,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $alumni,
        points: 25,
        action: 'mentorship_completed',
        contextKey: 'mentorship-1',
        description: 'completion'
    );

    Notification::assertSentTo($alumni, EngagementLevelUp::class);
    expect($alumni->alumniProfile()->first()->highest_level_key)->toBe('silver_contributor');
});

test('crossing into gold fires the level-up notification', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'silver_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 140,
        'action' => 'mentorship_completed',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $alumni,
        points: 15,
        action: 'posting_approved',
        contextKey: 'posting-1',
        description: 'approval'
    );

    Notification::assertSentTo($alumni, EngagementLevelUp::class);
    expect($alumni->alumniProfile()->first()->highest_level_key)->toBe('gold_contributor');
});

test('awarding within the current level does not re-fire the notification', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'silver_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 60,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $alumni,
        points: 10,
        action: 'mentorship_accepted',
        contextKey: 'mentorship-2',
        description: 'second'
    );

    Notification::assertNothingSentTo($alumni);
    expect($alumni->alumniProfile()->first()->highest_level_key)->toBe('silver_contributor');
});

test('first-ever award bootstraps the column silently', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => null,
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $alumni,
        points: 20,
        action: 'profile_completed',
        contextKey: 'profile',
        description: 'first award'
    );

    Notification::assertNothingSentTo($alumni);
    expect($alumni->alumniProfile()->first()->highest_level_key)->toBe('bronze_contributor');
});

test('non-alumni roles are not notified and do not write the column', function () {
    Notification::fake();

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $student,
        points: 50,
        action: 'mentorship_accepted',
        contextKey: 'mentorship-99',
        description: 'should not award'
    );

    Notification::assertNothingSentTo($student);
});

test('idempotent re-award (same context_key) does not re-fire the notification', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'bronze_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 40,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    $service = app(PointsLogService::class);

    $service->awardOnce(
        user: $alumni,
        points: 25,
        action: 'mentorship_completed',
        contextKey: 'mentorship-1',
        description: 'first'
    );

    $service->awardOnce(
        user: $alumni,
        points: 25,
        action: 'mentorship_completed',
        contextKey: 'mentorship-1',
        description: 'duplicate'
    );

    Notification::assertSentToTimes($alumni, EngagementLevelUp::class, 1);
});

test('awardOncePerDay also dispatches the level-up notification on first crossing', function () {
    Notification::fake();

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'bronze_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 40,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->subDay()->toDateString(),
        'description' => 'seed',
    ]);

    app(PointsLogService::class)->awardOncePerDay(
        user: $alumni,
        points: 25,
        action: 'daily_login_bonus',
        contextKey: 'login',
        description: 'daily login'
    );

    Notification::assertSentTo($alumni, EngagementLevelUp::class);
    expect($alumni->alumniProfile()->first()->highest_level_key)->toBe('silver_contributor');
});

test('the bell payload exposes the level-up notification on the next inertia render', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'highest_level_key' => 'bronze_contributor',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 40,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-seed',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    app(PointsLogService::class)->awardOnce(
        user: $alumni,
        points: 25,
        action: 'mentorship_completed',
        contextKey: 'mentorship-bell',
        description: 'completion'
    );

    $this->actingAs($alumni)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('notifications.unread_count', 1)
            ->where('notifications.recent.0.type', EngagementLevelUp::class)
            ->where('notifications.recent.0.data.level_key', 'silver_contributor'));
});
