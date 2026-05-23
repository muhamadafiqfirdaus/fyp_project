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
        'status' => 'pending',
    ]);

    MentorshipMessage::query()->create([
        'mentorship_request_id' => $mentorshipRequest->id,
        'sender_id' => $student->id,
        'message' => 'Hello.',
    ]);

    $response = $this->actingAs($admin)->get(route('admin.mentorship.index'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Mentorship')
        ->where('summary.total', 1)
        ->where('summary.messages', 1)
        ->where('summary.by_status.pending', 1)
        ->has('requests', 1)
        ->where('requests.0.title', 'Career guidance')
        ->where('requests.0.student.name', $student->name)
        ->where('requests.0.alumni.name', $alumni->name)
        ->where('requests.0.messages_count', 1));
});
