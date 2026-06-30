<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\PointsLog;
use App\Models\User;
use App\Services\AlumniEngagementService;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('alumni can view their engagement page with level and leaderboard', function () {
    $this->withoutVite();
    Storage::fake('public');

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Afiq Zahid',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'Nexus Digital',
        'job_title' => 'Software Engineer',
        'is_open_to_mentorship' => true,
    ]);

    $topAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Aina Rahman',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $topAlumni->id,
        'current_company' => 'Data Lab',
        'job_title' => 'Product Engineer',
        'profile_photo_path' => 'profile-photos/aina.jpg',
        'is_open_to_mentorship' => true,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 20,
        'action' => 'profile_completed',
        'context_key' => 'profile',
        'awarded_on' => now()->toDateString(),
        'description' => 'Completed alumni profile',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 40,
        'action' => 'demo_bonus',
        'context_key' => 'demo',
        'awarded_on' => now()->subDay()->toDateString(),
        'description' => 'Demo engagement bonus',
    ]);

    PointsLog::query()->create([
        'user_id' => $topAlumni->id,
        'points' => 100,
        'action' => 'mentorship_completed',
        'context_key' => 'mentorship-top',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student confirmed completed mentorship',
    ]);

    PointsLog::query()->create([
        'user_id' => $student->id,
        'points' => 500,
        'action' => 'student_activity',
        'context_key' => 'student',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student points should not count.',
    ]);

    $response = $this->actingAs($alumni)->get(route('alumni.engagement'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('alumni/Engagement')
        ->where('engagement.summary.total_points', 60)
        ->where('engagement.summary.points_today', 20)
        ->where('engagement.level.current.name', 'Silver Contributor')
        ->where('engagement.level.next.name', 'Gold Contributor')
        ->where('engagement.level.progress.points_to_next', 90)
        ->where('engagement.current_user_rank', 2)
        ->has('engagement.rules', 4)
        ->has('engagement.recent', 2)
        ->has('engagement.leaderboard', 2)
        ->where('engagement.leaderboard.0.name', 'Aina Rahman')
        ->where('engagement.leaderboard.0.company', 'Data Lab')
        ->where(
            'engagement.leaderboard.0.profile_photo_url',
            Storage::disk('public')->url('profile-photos/aina.jpg')
        )
        ->where('engagement.leaderboard.0.total_points', 100)
    );
});

test('engagement page is alumni only', function (UserRole $role) {
    $user = User::factory()->create([
        'role' => $role->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($user)->get(route('alumni.engagement'));

    $response->assertForbidden();
})->with([
    'student' => UserRole::Student,
    'employer' => UserRole::Employer,
    'admin' => UserRole::Admin,
]);

test('levels expose a stable key per tier', function () {
    $service = app(AlumniEngagementService::class);

    $levels = $service->levels();

    expect($levels)->toHaveCount(4);
    expect($levels[0])->toMatchArray([
        'key' => 'bronze_contributor',
        'name' => 'Bronze Contributor',
        'min_points' => 0,
    ]);
    expect($levels[1]['key'])->toBe('silver_contributor');
    expect($levels[1]['min_points'])->toBe(50);
    expect($levels[2]['key'])->toBe('gold_contributor');
    expect($levels[2]['min_points'])->toBe(150);
    expect($levels[3]['key'])->toBe('platinum_mentor');
    expect($levels[3]['min_points'])->toBe(300);
});

test('findLevel returns the matching level by key or null', function () {
    $service = app(AlumniEngagementService::class);

    expect($service->findLevel('silver_contributor'))->toMatchArray([
        'key' => 'silver_contributor',
        'min_points' => 50,
    ]);
    expect($service->findLevel('does_not_exist'))->toBeNull();
});

test('currentLevelFor returns the alumni level entry derived from points', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 60,
        'action' => 'mentorship_completed',
        'context_key' => 'manual',
        'awarded_on' => now()->toDateString(),
        'description' => 'seed',
    ]);

    $service = app(AlumniEngagementService::class);

    expect($service->currentLevelFor($alumni))->toMatchArray([
        'key' => 'silver_contributor',
        'name' => 'Silver Contributor',
        'min_points' => 50,
    ]);
});
