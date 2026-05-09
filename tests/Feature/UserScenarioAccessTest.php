<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;

test('guests are redirected from protected pages', function (string $routeName) {
    $this->get(route($routeName))->assertRedirect(route('login'));
})->with([
    'dashboard' => 'dashboard',
    'profile settings' => 'profile.edit',
    'security settings' => 'security.edit',
    'appearance settings' => 'appearance.edit',
    'public postings' => 'postings.index',
    'alumni directory' => 'alumni-directory.index',
    'mentorship' => 'mentorship.index',
    'events' => 'events.index',
    'admin dashboard' => 'admin.dashboard',
    'employer postings' => 'employer.postings.index',
    'alumni engagement' => 'alumni.engagement',
    'alumni postings' => 'alumni.postings.index',
]);

test('pending users are logged out from active account pages', function (UserRole $role, string $routeName) {
    $user = User::factory()->createOne([
        'role' => $role->value,
        'status' => UserStatus::Pending->value,
    ]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('email');

    $this->assertGuest();
})->with([
    'student dashboard' => [UserRole::Student, 'dashboard'],
    'alumni dashboard' => [UserRole::Alumni, 'dashboard'],
    'employer dashboard' => [UserRole::Employer, 'dashboard'],
    'admin dashboard' => [UserRole::Admin, 'dashboard'],
    'student events' => [UserRole::Student, 'events.index'],
    'alumni engagement' => [UserRole::Alumni, 'alumni.engagement'],
    'employer postings' => [UserRole::Employer, 'employer.postings.index'],
    'admin approvals' => [UserRole::Admin, 'admin.user-approvals.index'],
]);

test('active users can only access pages allowed for their role', function (
    UserRole $role,
    string $routeName,
    int $expectedStatus
) {
    $user = User::factory()->createOne([
        'role' => $role->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertStatus($expectedStatus);
})->with([
    'student can view public postings' => [UserRole::Student, 'postings.index', 200],
    'alumni can view public postings' => [UserRole::Alumni, 'postings.index', 200],
    'employer cannot view public postings' => [UserRole::Employer, 'postings.index', 403],
    'admin cannot view public postings' => [UserRole::Admin, 'postings.index', 403],

    'student can view alumni directory' => [UserRole::Student, 'alumni-directory.index', 200],
    'alumni can view alumni directory' => [UserRole::Alumni, 'alumni-directory.index', 200],
    'employer cannot view alumni directory' => [UserRole::Employer, 'alumni-directory.index', 403],
    'admin cannot view alumni directory' => [UserRole::Admin, 'alumni-directory.index', 403],

    'student can view mentorship' => [UserRole::Student, 'mentorship.index', 200],
    'alumni can view mentorship' => [UserRole::Alumni, 'mentorship.index', 200],
    'employer cannot view mentorship' => [UserRole::Employer, 'mentorship.index', 403],
    'admin cannot view mentorship' => [UserRole::Admin, 'mentorship.index', 403],

    'student can view events' => [UserRole::Student, 'events.index', 200],
    'alumni can view events' => [UserRole::Alumni, 'events.index', 200],
    'employer cannot view events' => [UserRole::Employer, 'events.index', 403],
    'admin cannot view events' => [UserRole::Admin, 'events.index', 403],

    'only alumni can view engagement' => [UserRole::Alumni, 'alumni.engagement', 200],
    'student cannot view engagement' => [UserRole::Student, 'alumni.engagement', 403],
    'employer cannot view engagement' => [UserRole::Employer, 'alumni.engagement', 403],
    'admin cannot view engagement' => [UserRole::Admin, 'alumni.engagement', 403],

    'only employer can view employer postings' => [UserRole::Employer, 'employer.postings.index', 200],
    'student cannot view employer postings' => [UserRole::Student, 'employer.postings.index', 403],
    'alumni cannot view employer postings' => [UserRole::Alumni, 'employer.postings.index', 403],
    'admin cannot view employer postings' => [UserRole::Admin, 'employer.postings.index', 403],

    'only alumni can view alumni postings' => [UserRole::Alumni, 'alumni.postings.index', 200],
    'student cannot view alumni postings' => [UserRole::Student, 'alumni.postings.index', 403],
    'employer cannot view alumni postings' => [UserRole::Employer, 'alumni.postings.index', 403],
    'admin cannot view alumni postings' => [UserRole::Admin, 'alumni.postings.index', 403],

    'only admin can view admin dashboard' => [UserRole::Admin, 'admin.dashboard', 200],
    'student cannot view admin dashboard' => [UserRole::Student, 'admin.dashboard', 403],
    'alumni cannot view admin dashboard' => [UserRole::Alumni, 'admin.dashboard', 403],
    'employer cannot view admin dashboard' => [UserRole::Employer, 'admin.dashboard', 403],
]);

test('all active roles can access shared settings pages', function (UserRole $role, string $routeName) {
    $user = User::factory()->createOne([
        'role' => $role->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user)
        ->get(route($routeName))
        ->assertOk();
})->with([
    'student profile settings' => [UserRole::Student, 'profile.edit'],
    'alumni profile settings' => [UserRole::Alumni, 'profile.edit'],
    'employer profile settings' => [UserRole::Employer, 'profile.edit'],
    'admin profile settings' => [UserRole::Admin, 'profile.edit'],
    'student appearance settings' => [UserRole::Student, 'appearance.edit'],
    'alumni appearance settings' => [UserRole::Alumni, 'appearance.edit'],
    'employer appearance settings' => [UserRole::Employer, 'appearance.edit'],
    'admin appearance settings' => [UserRole::Admin, 'appearance.edit'],
]);

test('active users are sent to password confirmation before security settings', function (UserRole $role) {
    $user = User::factory()->createOne([
        'role' => $role->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($user)
        ->get(route('security.edit'))
        ->assertRedirect(route('password.confirm'));
})->with([
    'student' => UserRole::Student,
    'alumni' => UserRole::Alumni,
    'employer' => UserRole::Employer,
    'admin' => UserRole::Admin,
]);
