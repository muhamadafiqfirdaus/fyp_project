<?php

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\EmployerProfile;
use App\Models\PointsLog;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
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

    EmployerProfile::query()->create([
        'user_id' => $employer->id,
        'company_description' => 'Acme Co hires graduates into product teams.',
        'profile_photo_path' => 'profile-photos/acme-user.png',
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
        ->where('postings.0.company_name', 'Acme Co')
        ->where('postings.0.company_description', 'Acme Co hires graduates into product teams.')
        ->where('postings.0.submitter_avatar_url', Storage::disk('public')->url('profile-photos/acme-user.png')));
});

test('admin can see alumni current company on posting approvals page', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'company_name' => null,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'Nexus Digital',
        'company' => 'Legacy Nexus',
    ]);

    $posting = Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'job',
        'title' => 'Alumni Posted Role',
        'description' => 'Awaiting admin review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.posting-approvals.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/PostingApprovals')
        ->where('postings.0.id', $posting->id)
        ->where('postings.0.company_name', 'Nexus Digital'));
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
    expect(PointsLog::query()->where('user_id', $employer->id)->count())->toBe(0);
});

test('admin approval awards alumni points for approved alumni posting', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $posting = Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'job',
        'title' => 'Alumni Role',
        'description' => 'Pending review.',
        'status' => PostingStatus::Pending->value,
    ]);

    $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Approved->value,
    ])->assertRedirect();

    $this->assertDatabaseHas('points_logs', [
        'user_id' => $alumni->id,
        'points' => 15,
        'action' => 'posting_approved',
        'context_key' => 'posting-'.$posting->id,
        'description' => 'Approved job or internship posting',
    ]);

    $this->actingAs($admin)->patch(route('admin.posting-approvals.update', $posting), [
        'status' => PostingStatus::Approved->value,
    ])->assertRedirect();

    expect(
        PointsLog::query()
            ->where('user_id', $alumni->id)
            ->where('action', 'posting_approved')
            ->count()
    )->toBe(1);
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
