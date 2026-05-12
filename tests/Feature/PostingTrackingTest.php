<?php

use App\Enums\PostingStatus;
use App\Enums\PostingTrackingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Posting;
use App\Models\PostingTracking;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function createApprovedPostingForTracking(?User $owner = null): Posting
{
    $owner ??= User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'Acme Corp',
    ]);

    return Posting::query()->create([
        'user_id' => $owner->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build and maintain APIs.',
        'location' => 'Cyberjaya',
        'application_url' => 'https://example.com/jobs/backend-engineer',
        'status' => PostingStatus::Approved->value,
        'expires_at' => now()->addMonth(),
    ]);
}

test('student can save and update application tracking for an approved posting', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $posting = createApprovedPostingForTracking();

    $this->actingAs($student)
        ->post(route('postings.tracking.store', $posting), [
            'status' => PostingTrackingStatus::Saved->value,
        ])
        ->assertRedirect();

    $this->assertDatabaseHas('posting_trackings', [
        'user_id' => $student->id,
        'posting_id' => $posting->id,
        'status' => PostingTrackingStatus::Saved->value,
    ]);

    $this->actingAs($student)
        ->post(route('postings.tracking.store', $posting), [
            'status' => PostingTrackingStatus::Applied->value,
        ])
        ->assertRedirect();

    expect(PostingTracking::query()
        ->where('user_id', $student->id)
        ->where('posting_id', $posting->id)
        ->count())->toBe(1);

    $this->assertDatabaseHas('posting_trackings', [
        'user_id' => $student->id,
        'posting_id' => $posting->id,
        'status' => PostingTrackingStatus::Applied->value,
    ]);
});

test('student can remove a posting from tracking', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $posting = createApprovedPostingForTracking();

    PostingTracking::query()->create([
        'user_id' => $student->id,
        'posting_id' => $posting->id,
        'status' => PostingTrackingStatus::Saved->value,
    ]);

    $this->actingAs($student)
        ->delete(route('postings.tracking.destroy', $posting))
        ->assertRedirect();

    $this->assertDatabaseMissing('posting_trackings', [
        'user_id' => $student->id,
        'posting_id' => $posting->id,
    ]);
});

test('tracking status is included on public posting listings and details', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $posting = createApprovedPostingForTracking();

    PostingTracking::query()->create([
        'user_id' => $student->id,
        'posting_id' => $posting->id,
        'status' => PostingTrackingStatus::Interview->value,
    ]);

    $this->actingAs($student)
        ->get(route('postings.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('postings/Index')
            ->where('postings.0.id', $posting->id)
            ->where('postings.0.tracking_status', PostingTrackingStatus::Interview->value)
            ->where('postings.0.tracking_url', route('postings.tracking.store', $posting))
            ->where('postings.0.tracking_delete_url', route('postings.tracking.destroy', $posting)));

    $this->actingAs($student)
        ->get(route('postings.show', $posting))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('postings/Show')
            ->where('posting.id', $posting->id)
            ->where('posting.tracking_status', PostingTrackingStatus::Interview->value));
});

test('public postings can be filtered by tracking status', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $savedPosting = createApprovedPostingForTracking();
    $appliedPosting = createApprovedPostingForTracking();

    PostingTracking::query()->create([
        'user_id' => $student->id,
        'posting_id' => $savedPosting->id,
        'status' => PostingTrackingStatus::Saved->value,
    ]);
    PostingTracking::query()->create([
        'user_id' => $student->id,
        'posting_id' => $appliedPosting->id,
        'status' => PostingTrackingStatus::Applied->value,
    ]);

    $this->actingAs($student)
        ->get(route('postings.index', [
            'tracking' => PostingTrackingStatus::Saved->value,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('postings/Index')
            ->has('postings', 1)
            ->where('postings.0.id', $savedPosting->id)
            ->where('filters.tracking', PostingTrackingStatus::Saved->value));
});

test('employers cannot track public postings', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);
    $posting = createApprovedPostingForTracking($employer);

    $this->actingAs($employer)
        ->post(route('postings.tracking.store', $posting), [
            'status' => PostingTrackingStatus::Saved->value,
        ])
        ->assertForbidden();
});

test('expired postings cannot be added to tracking', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $posting = createApprovedPostingForTracking();
    $posting->update(['expires_at' => now()->subDay()]);

    $this->actingAs($student)
        ->post(route('postings.tracking.store', $posting), [
            'status' => PostingTrackingStatus::Saved->value,
        ])
        ->assertNotFound();
});
