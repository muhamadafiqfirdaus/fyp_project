<?php

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Posting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-admin users cannot access posting approvals page', function () {
    $user = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($user)->get(route('admin.posting-approvals.index'));

    $response->assertForbidden();
});

test('admin can view posting approvals page', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Co',
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Pending Job',
        'description' => 'Awaiting review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.posting-approvals.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/PostingApprovals')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.status', PostingStatus::Pending->value)
        ->where('postings.0.company_name', 'Acme Co'));
});

test('admin can approve pending posting', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Intern Role',
        'description' => 'Pending review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Approved->value,
    ]);

    $response->assertRedirect();
    expect($posting->refresh()->status)->toBe(PostingStatus::Approved);
});

test('admin rejection requires reason', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Needs revision',
        'description' => 'Pending review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Rejected->value,
    ]);

    $response->assertSessionHasErrors('rejection_reason');
});

test('admin can reject posting with reason', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Needs revision',
        'description' => 'Pending review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Rejected->value,
        'rejection_reason' => 'Please provide clearer responsibilities and requirements.',
    ]);

    $response->assertRedirect();
    $posting->refresh();

    expect($posting->status)->toBe(PostingStatus::Rejected);
    expect($posting->rejection_reason)->toBe('Please provide clearer responsibilities and requirements.');
});
