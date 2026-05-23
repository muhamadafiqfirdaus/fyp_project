<?php

use App\Enums\EventStatus;
use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\Posting;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('non-admin users cannot access admin analytics dashboard', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($student)->get(route('admin.dashboard'));

    $response->assertForbidden();
});

test('admin can view analytics dashboard metrics', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Pending->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Pending Analyst',
        'description' => 'Pending approval.',
        'status' => PostingStatus::Pending->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Approved Intern',
        'description' => 'Approved vacancy.',
        'status' => PostingStatus::Approved->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Career Talk',
        'description' => 'Upcoming career event.',
        'mode' => 'offline',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHours(2),
        'capacity' => 1,
        'location' => 'Cyberjaya',
        'status' => EventStatus::Published->value,
    ]);

    EventRegistration::query()->create([
        'event_id' => $event->event_id,
        'user_id' => $alumni->id,
    ]);

    $mentorshipRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Data career guidance',
        'request_message' => 'I need guidance for data roles.',
        'status' => 'pending',
    ]);

    MentorshipMessage::query()->create([
        'mentorship_request_id' => $mentorshipRequest->id,
        'sender_id' => $student->id,
        'message' => 'Hello mentor.',
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 20,
        'action' => 'directory_viewed',
        'context_key' => 'alumni-directory',
        'awarded_on' => now()->toDateString(),
        'description' => 'Directory engagement.',
    ]);

    PointsLog::query()->create([
        'user_id' => $student->id,
        'points' => 50,
        'action' => 'student_activity',
        'context_key' => 'student-dashboard',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student engagement should not count on admin engagement analytics.',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('summary.pending_users', 1)
        ->where('summary.pending_postings', 1)
        ->where('summary.upcoming_events', 1)
        ->where('summary.open_mentorship_requests', 1)
        ->where('users.total', 4)
        ->where('users.by_role.student', 1)
        ->where('users.by_role.alumni', 1)
        ->where('users.by_role.employer', 1)
        ->where('users.by_role.admin', 1)
        ->where('postings.total', 2)
        ->where('postings.by_status.pending', 1)
        ->where('postings.by_status.approved', 1)
        ->where('events.registrations', 1)
        ->where('events.full_events', 1)
        ->where('mentorship.total', 1)
        ->where('mentorship.messages', 1)
        ->where('engagement.total_points', 20)
        ->where('engagement.points_today', 20)
        ->has('engagement.top_contributors', 1)
        ->where('engagement.top_contributors.0.name', $alumni->name)
        ->has('charts.user_registrations', 6)
        ->where('charts.user_registrations.5.total', 4)
        ->where('charts.user_registrations.5.student', 1)
        ->where('charts.user_registrations.5.alumni', 1)
        ->where('charts.user_registrations.5.employer', 1)
        ->where('charts.user_registrations.5.admin', 1)
        ->has('recent.users')
        ->has('recent.postings')
        ->has('recent.mentorship_requests'));
});
