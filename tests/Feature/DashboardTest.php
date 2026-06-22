<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\EmployerProfile;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\Posting;
use App\Models\StudentProfile;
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

test('admin users are redirected to the admin analytics dashboard', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $response = $this->actingAs($admin)->get(route('dashboard'));

    $response->assertRedirect(route('admin.dashboard'));
});

test('unverified users are redirected to email otp verification from dashboard', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertRedirect(route('verification.otp.show'));
});

test('shared auth user does not expose sensitive verification fields', function () {
    $user = User::factory()->create([
        'national_id' => '901231-10-1234',
        'passport_number' => 'A12345678',
        'support_document_path' => 'support-documents/private.pdf',
    ]);

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->missing('auth.user.national_id')
        ->missing('auth.user.passport_number')
        ->missing('auth.user.support_document_path')
    );
});

test('shared auth user uses default avatar when profile photo is missing', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('auth.user.avatar', asset('images/default-profile.svg'))
    );
});

test('alumni dashboard shows engagement points and ranking', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $otherAlumni = User::factory()->create([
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

    PointsLog::query()->create([
        'user_id' => $otherAlumni->id,
        'points' => 10,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship:accepted',
        'awarded_on' => now()->toDateString(),
        'description' => 'Accepted mentorship request',
    ]);

    $response = $this->actingAs($alumni)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('engagement.total_points', 20)
        ->where('engagement.points_today', 20)
        ->where('engagement.current_user_rank', 1)
        ->has('engagement.leaderboard', 2)
        ->where('engagement.leaderboard.0.id', $alumni->id)
        ->where('engagement.leaderboard.0.rank', 1)
        ->where('engagement.leaderboard.0.total_points', 20)
    );
});

test('alumni dashboard shows operational alumni summary', function () {
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'first_name' => 'Aina',
        'last_name' => 'Rahman',
        'graduation_year' => 2021,
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'Nexus Digital',
        'job_title' => 'Product Engineer',
        'industry' => 'Technology',
        'is_open_to_mentorship' => true,
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Career guidance',
        'request_message' => 'Can we discuss software roles?',
        'status' => 'pending',
    ]);

    Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'job',
        'title' => 'Junior Developer',
        'description' => 'Build internal tools.',
        'status' => 'approved',
        'expires_at' => now()->addDays(7),
    ]);

    Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'internship',
        'title' => 'Engineering Intern',
        'description' => 'Assist the product team.',
        'status' => 'expired',
        'expires_at' => now()->subDay(),
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Public Backend Engineer',
        'description' => 'Build platform services.',
        'status' => 'approved',
        'expires_at' => now()->addMonth(),
    ]);

    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    $event = Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Alumni Networking Night',
        'description' => 'Meet other MMU alumni.',
        'mode' => 'offline',
        'starts_at' => now()->addWeek(),
        'location' => 'Cyberjaya',
        'status' => 'published',
    ]);

    EventRegistration::query()->create([
        'event_id' => $event->getKey(),
        'user_id' => $alumni->id,
    ]);

    Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Open Career Talk',
        'description' => 'Career session for alumni.',
        'mode' => 'online',
        'starts_at' => now()->addWeeks(2),
        'status' => 'published',
    ]);

    $response = $this->actingAs($alumni)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('alumniDashboard.profile.company', 'Nexus Digital')
        ->where('alumniDashboard.profile.job_title', 'Product Engineer')
        ->where('alumniDashboard.profile.open_to_mentorship', true)
        ->where('alumniDashboard.mentorship.pending_requests', 1)
        ->where('alumniDashboard.postings.approved', 2)
        ->where('alumniDashboard.postings.expired', 1)
        ->where('alumniDashboard.postings.expiring_soon', 1)
        ->where('alumniDashboard.events.available_upcoming', 2)
        ->has('alumniDashboard.action_items')
        ->has('alumniDashboard.postings.latest', 2)
        ->has('alumniDashboard.events.next', 2)
    );
});

test('student dashboard shows mentorship opportunities and next steps', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
        'first_name' => 'Danish',
        'last_name' => 'Azman',
    ]);

    StudentProfile::query()->create([
        'user_id' => $student->id,
        'student_id' => '1211100011',
        'faculty' => 'Computing',
        'program' => 'Software Engineering',
        'profile_photo_path' => 'profile-photos/student.jpg',
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Aina Rahman',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'current_company' => 'Nexus Digital',
        'job_title' => 'Product Engineer',
        'industry' => 'Technology',
        'is_open_to_mentorship' => true,
    ]);

    MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Portfolio review',
        'request_message' => 'Can you review my portfolio?',
        'status' => 'accepted',
    ]);

    Posting::query()->create([
        'user_id' => $alumni->id,
        'type' => 'internship',
        'title' => 'Software Engineering Intern',
        'description' => 'Assist the product team.',
        'location' => 'Cyberjaya',
        'status' => 'approved',
        'expires_at' => now()->addMonth(),
    ]);

    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
    ]);

    Event::query()->create([
        'created_by' => $admin->id,
        'title' => 'Career Readiness Workshop',
        'description' => 'Prepare for internship interviews.',
        'mode' => 'online',
        'starts_at' => now()->addWeek(),
        'status' => 'published',
    ]);

    $response = $this->actingAs($student)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('studentDashboard.profile.student_id', '1211100011')
        ->where('studentDashboard.profile.faculty', 'Computing')
        ->where('studentDashboard.profile.program', 'Software Engineering')
        ->where('studentDashboard.mentorship.active', 1)
        ->where('studentDashboard.mentors.available', 1)
        ->where('studentDashboard.postings.available', 1)
        ->where('studentDashboard.events.available_upcoming', 1)
        ->has('studentDashboard.action_items')
        ->has('studentDashboard.mentors.featured', 1)
        ->has('studentDashboard.postings.latest', 1)
        ->has('studentDashboard.events.next', 1)
    );
});

test('employer dashboard shows posting actions and company profile summary', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'first_name' => 'Yuno',
        'last_name' => 'Sengoku',
        'company_name' => 'TalentWorks',
        'company_logo_path' => 'company-logos/talentworks.png',
    ]);

    EmployerProfile::query()->create([
        'user_id' => $employer->id,
        'company_website' => 'https://talentworks.example',
        'industry' => 'Technology',
        'company_description' => 'TalentWorks builds hiring tools for graduates.',
        'verification_document_path' => 'verification/talentworks.pdf',
    ]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $approvedPosting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Backend Engineer',
        'description' => 'Build internal services.',
        'status' => 'approved',
        'expires_at' => now()->addDays(7),
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'internship',
        'title' => 'Product Intern',
        'description' => 'Assist the product team.',
        'status' => 'pending',
    ]);

    Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Expired Role',
        'description' => 'Renew this role.',
        'status' => 'expired',
        'expires_at' => now()->subDay(),
    ]);

    $conversation = Conversation::query()->create([
        'type' => 'posting',
        'subject_type' => $approvedPosting->getMorphClass(),
        'subject_id' => $approvedPosting->id,
    ]);

    $conversation->participants()->createMany([
        ['user_id' => $student->id],
        ['user_id' => $employer->id],
    ]);

    DirectMessage::query()->create([
        'conversation_id' => $conversation->id,
        'sender_id' => $student->id,
        'body' => 'I am interested in this role.',
    ]);

    $response = $this->actingAs($employer)->get(route('dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Dashboard')
        ->where('employerDashboard.profile.company_name', 'TalentWorks')
        ->where('employerDashboard.profile.industry', 'Technology')
        ->where('employerDashboard.profile.company_description', 'TalentWorks builds hiring tools for graduates.')
        ->where('employerDashboard.profile.completion.complete', true)
        ->where('employerDashboard.postings.active', 1)
        ->where('employerDashboard.postings.pending', 1)
        ->where('employerDashboard.postings.expired', 1)
        ->where('employerDashboard.postings.expiring_soon', 1)
        ->has('employerDashboard.postings.latest', 3)
        ->where('employerDashboard.messages.conversations', 1)
        ->where('employerDashboard.messages.posting_conversations', 1)
        ->where('employerDashboard.messages.latest_count', 1)
        ->has('employerDashboard.action_items')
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
