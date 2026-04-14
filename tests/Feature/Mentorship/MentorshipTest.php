<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Events\MentorshipMessageSent;
use App\Models\AlumniProfile;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Inertia\Testing\AssertableInertia as Assert;

test('student and alumni can open mentorship dashboard', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'is_open_to_mentorship' => true,
    ]);

    $this->actingAs($student)
        ->get(route('mentorship.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Index')
            ->where('role', UserRole::Student->value)
            ->has('available_alumni', 1));

    $this->actingAs($alumni)
        ->get(route('mentorship.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Index')
            ->where('role', UserRole::Alumni->value));
});

test('employer cannot access mentorship dashboard', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($employer)
        ->get(route('mentorship.index'))
        ->assertForbidden();
});

test('student can create mentorship request but cannot duplicate pending request', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.requests.store'), [
            'alumni_id' => $alumni->id,
            'title' => 'Backend Mentorship',
            'request_message' => 'I need guidance for backend interviews.',
        ])
        ->assertRedirect();

    expect(MentorshipRequest::query()->count())->toBe(1);

    $this->actingAs($student)
        ->from(route('mentorship.index'))
        ->post(route('mentorship.requests.store'), [
            'alumni_id' => $alumni->id,
            'title' => 'Backend Mentorship Duplicate',
            'request_message' => 'duplicate',
        ])
        ->assertRedirect(route('mentorship.index'))
        ->assertSessionHasErrors('alumni_id');

    expect(MentorshipRequest::query()->count())->toBe(1);
});

test('alumni can accept own request and cannot update others request', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $otherAlumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'status' => 'pending',
    ]);

    $this->actingAs($otherAlumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'accepted'])
        ->assertForbidden();

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'accepted'])
        ->assertRedirect();

    expect($request->fresh()?->status)->toBe('accepted');
});

test('participants can only message accepted mentorship requests', function () {
    Event::fake([MentorshipMessageSent::class]);

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $outsider = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $pending = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'status' => 'pending',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $pending), ['message' => 'hello'])
        ->assertStatus(422);

    $accepted = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'status' => 'accepted',
    ]);

    $this->actingAs($outsider)
        ->get(route('mentorship.messages.show', $accepted))
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $accepted), ['message' => 'Thanks for accepting!'])
        ->assertRedirect();

    expect(MentorshipMessage::query()
        ->where('mentorship_request_id', $accepted->getKey())
        ->count())->toBe(1);

    Event::assertDispatched(MentorshipMessageSent::class);
});
