<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-admin users cannot access admin mentorship overview', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get(route('admin.mentorship.index'));

    $response->assertForbidden();
});

test('admin can view mentorship overview', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $mentorshipRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Career guidance',
        'request_message' => 'I need help with interview preparation.',
        'status' => 'completed',
        'responded_at' => now()->subDay(),
    ]);
    $mentorshipRequest->forceFill([
        'created_at' => now()->subDays(2),
        'updated_at' => now()->subDay(),
    ])->save();

    MentorshipMessage::query()->create([
        'mentorship_request_id' => $mentorshipRequest->id,
        'sender_id' => $student->id,
        'message' => 'Hello.',
    ]);

    $staleRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Portfolio review',
        'request_message' => 'Can you review my portfolio?',
        'status' => 'pending',
    ]);
    $staleRequest->forceFill([
        'created_at' => now()->subDays(8),
        'updated_at' => now()->subDays(8),
    ])->save();

    $response = $this->actingAs($admin)->get(route('admin.mentorship.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Mentorship')
        ->where('summary.total', 2)
        ->where('summary.messages', 1)
        ->where('summary.by_status.pending', 1)
        ->where('summary.by_status.completed', 1)
        ->where('analytics.completion_rate', 50)
        ->where('analytics.stale_pending', 1)
        ->where('analytics.top_mentors.0.name', $alumni->name)
        ->where('analytics.top_mentors.0.total_requests', 2)
        ->where('analytics.top_mentors.0.completed_requests', 1)
        ->where('analytics.top_mentors.0.messages_count', 1)
        ->has('analytics.monthly_requests', 6)
        ->has('requests.data', 2)
        ->where('requests.current_page', 1)
        ->where('requests.last_page', 1)
        ->where('requests.total', 2)
        ->where('requests.data.0.student.name', $student->name)
        ->where('requests.data.0.alumni.name', $alumni->name)
        ->where('requests.data.0.messages_count', 1));
});

test('admin mentorship overview paginates requests', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    foreach (range(1, 12) as $index) {
        MentorshipRequest::query()->create([
            'student_id' => $student->id,
            'alumni_id' => $alumni->id,
            'title' => 'Request '.$index,
            'request_message' => 'Mentorship request '.$index,
            'status' => 'pending',
        ]);
    }

    $response = $this->actingAs($admin)->get(route('admin.mentorship.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Mentorship')
        ->has('requests.data', 10)
        ->where('requests.current_page', 1)
        ->where('requests.last_page', 2)
        ->where('requests.per_page', 10)
        ->where('requests.total', 12)
        ->where('requests.from', 1)
        ->where('requests.to', 10)
        ->where('requests.prev_page_url', null)
        ->whereNot('requests.next_page_url', null));
});
