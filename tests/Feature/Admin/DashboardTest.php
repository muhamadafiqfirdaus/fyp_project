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

test('admin dashboard exposes monthly growth deltas', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
        'created_at' => now()->subMonths(3),
    ]);

    // Previous month: 1 user. Current month: 2 users -> +100%.
    User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'created_at' => now()->subMonthNoOverflow()->startOfMonth()->addDay(),
    ]);
    User::factory()->count(2)->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
        'created_at' => now()->startOfMonth()->addDay(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('growth.new_users.value', 2)
        ->where('growth.new_users.change_pct', 100)
        ->where('growth.new_postings.value', 0)
        ->where('growth.new_postings.change_pct', null)
        ->where('growth.new_events.value', 0)
        ->where('growth.new_events.change_pct', null)
        ->where('growth.new_mentorship_requests.value', 0)
        ->where('growth.new_mentorship_requests.change_pct', null));
});

test('admin dashboard exposes monthly activity trend', function () {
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
        'title' => 'Trend Analyst',
        'description' => 'Created this month.',
        'status' => PostingStatus::Approved->value,
    ]);
    $posting->created_at = now()->startOfMonth()->addDay();
    $posting->save();

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->has('charts.monthly_activity', 6)
        ->where('charts.monthly_activity.5.postings', 1)
        ->where('charts.monthly_activity.5.events', 0)
        ->where('charts.monthly_activity.5.mentorship_requests', 0)
        ->where('charts.monthly_activity.0.postings', 0));
});

test('admin dashboard exposes engagement analytics', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 20,
        'action' => 'directory_viewed',
        'context_key' => 'alumni-directory',
        'awarded_on' => now()->toDateString(),
        'description' => 'Today.',
    ]);
    PointsLog::query()->create([
        'user_id' => $alumni->id,
        'points' => 10,
        'action' => 'event_attended',
        'context_key' => 'event-1',
        'awarded_on' => now()->subDays(5)->toDateString(),
        'description' => 'Five days ago.',
    ]);
    PointsLog::query()->create([
        'user_id' => $student->id,
        'points' => 99,
        'action' => 'student_activity',
        'context_key' => 'student',
        'awarded_on' => now()->toDateString(),
        'description' => 'Student points must be excluded.',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->has('charts.engagement_daily', 30)
        ->where('charts.engagement_daily.29.points', 20)
        ->where('charts.engagement_daily.24.points', 10)
        ->has('engagement.points_by_action', 2)
        ->where('engagement.points_by_action.0.action', 'directory_viewed')
        ->where('engagement.points_by_action.0.points', 20)
        ->where('engagement.points_by_action.1.action', 'event_attended')
        ->where('engagement.active_alumni_30d', 1));
});

test('admin dashboard exposes rate metrics', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => now(),
    ]);
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => now(),
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => null,
    ]);
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => now(),
    ]);

    // Postings: 1 approved, 1 rejected, 1 pending -> approval 50%.
    foreach ([PostingStatus::Approved, PostingStatus::Rejected, PostingStatus::Pending] as $index => $status) {
        Posting::query()->create([
            'user_id' => $employer->id,
            'type' => 'job',
            'title' => 'Posting '.$index,
            'description' => 'Rate test.',
            'status' => $status->value,
        ]);
    }

    // Mentorship: accepted + rejected + pending -> acceptance 50% (1 of 2 decided).
    foreach (['accepted', 'rejected', 'pending'] as $index => $status) {
        MentorshipRequest::query()->create([
            'student_id' => $student->id,
            'alumni_id' => $alumni->id,
            'title' => 'Request '.$index,
            'request_message' => 'Rate test.',
            'status' => $status,
        ]);
    }

    // Event: capacity 4, 1 registration -> fill 25%.
    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Fill Rate Event',
        'description' => 'Rate test.',
        'mode' => 'offline',
        'starts_at' => now()->addDay(),
        'ends_at' => now()->addDay()->addHour(),
        'capacity' => 4,
        'location' => 'Cyberjaya',
        'status' => EventStatus::Published->value,
    ]);
    EventRegistration::query()->create([
        'event_id' => $event->event_id,
        'user_id' => $student->id,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('rates.posting_approval', 50)
        ->where('rates.mentorship_acceptance', 50)
        ->where('rates.event_fill', 25)
        ->where('rates.email_verification', 75));
});

test('admin dashboard rates are null with no data', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => now(),
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('rates.posting_approval', null)
        ->where('rates.mentorship_acceptance', null)
        ->where('rates.event_fill', null)
        ->where('rates.email_verification', 100));
});
