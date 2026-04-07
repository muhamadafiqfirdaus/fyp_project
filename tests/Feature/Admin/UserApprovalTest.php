<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-admin users cannot access user approvals page', function () {
    $user = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($user)->get(route('admin.user-approvals.index'));

    $response->assertForbidden();
});

test('admin can view user approvals page', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $pendingUser = User::factory()->create([
        'name' => 'Pending User',
        'email' => 'pending@example.com',
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Pending->value,
        'first_name' => 'Pending',
        'last_name' => 'User',
        'company_name' => 'Pending Co',
        'support_document_path' => 'support-documents/pending.pdf',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.user-approvals.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/UserApprovals')
        ->where('users.0.id', $pendingUser->id)
        ->where('users.0.company_name', 'Pending Co')
        ->where('users.0.first_name', 'Pending')
        ->where('users.0.last_name', 'User')
        ->where('users.0.support_document_path', 'support-documents/pending.pdf')
        ->where('users.0.support_document_url', route('admin.user-approvals.document', $pendingUser)));
});

test('admin can approve pending users', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $pendingUser = User::factory()->create([
        'status' => UserStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.user-approvals.update', $pendingUser), [
        'status' => UserStatus::Active->value,
    ]);

    $response->assertRedirect();
    expect($pendingUser->refresh()->status)->toBe(UserStatus::Active);
});

test('admin cannot change their own status', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->from(route('admin.user-approvals.index'))
        ->patch(route('admin.user-approvals.update', $admin), [
            'status' => UserStatus::Suspended->value,
        ]);

    $response->assertRedirect(route('admin.user-approvals.index'));
    $response->assertSessionHasErrors('status');
    expect($admin->refresh()->status)->toBe(UserStatus::Active);
});
