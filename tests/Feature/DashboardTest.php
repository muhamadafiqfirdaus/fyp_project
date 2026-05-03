<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\PointsLog;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('alumni dashboard shows engagement points and earning rules', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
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

    $response = $this->actingAs($alumni)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('engagement.total_points', 20)
        ->where('engagement.points_today', 20)
        ->has('engagement.rules', 4)
        ->where('engagement.rules.0.label', 'Complete alumni profile')
        ->where('engagement.rules.1.label', 'Accept mentorship request')
        ->where('engagement.rules.2.label', 'Complete mentorship')
        ->where('engagement.rules.3.label', 'Approved job or internship')
    );
});

test('pending users are redirected to login from dashboard', function () {
    $user = User::factory()->create([
        'status' => UserStatus::Pending->value,
    ]);

    $this->actingAs($user);

    $response = $this->get(route('dashboard'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
});
