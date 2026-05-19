<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\MentorshipMessage;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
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
            ->where('role', UserRole::Student->value));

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

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'is_open_to_mentorship' => true,
    ]);

    $payload = [
        'alumni_id' => $alumni->id,
        'title' => 'Need career guidance',
        'request_message' => 'Can you mentor me for software engineering growth?',
    ];

    $this->actingAs($student)
        ->post(route('mentorship.requests.store'), $payload)
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mentorship_requests', [
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'status' => 'pending',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.requests.store'), $payload)
        ->assertSessionHasErrors('alumni_id');
});

test('mentorship completion requires student confirmation before alumni gets completion points', function () {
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
        'title' => 'Mentor request',
        'request_message' => 'Please accept my mentorship request.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'accepted'])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('accepted');

    $this->assertDatabaseHas('points_logs', [
        'user_id' => $alumni->id,
        'points' => 10,
        'action' => 'mentorship_accepted',
        'context_key' => 'mentorship-'.$request->id,
        'description' => 'Accepted mentorship request',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completed'])
        ->assertStatus(422);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completion_pending'])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('completion_pending');

    expect(
        PointsLog::query()
            ->where('user_id', $alumni->id)
            ->where('action', 'mentorship_completed')
            ->count()
    )->toBe(0);

    $this->actingAs($student)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'completed'])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('completed');

    $this->assertDatabaseHas('points_logs', [
        'user_id' => $alumni->id,
        'points' => 25,
        'action' => 'mentorship_completed',
        'context_key' => 'mentorship-'.$request->id,
        'description' => 'Student confirmed completed mentorship',
    ]);

    expect(
        PointsLog::query()
            ->where('user_id', $alumni->id)
            ->whereIn('action', ['mentorship_accepted', 'mentorship_completed'])
            ->count()
    )->toBe(2);

    $otherRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $otherAlumni->id,
        'title' => 'Other mentor request',
        'request_message' => 'Please help me with my career.',
        'status' => 'pending',
    ]);

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $otherRequest), ['status' => 'accepted'])
        ->assertForbidden();
});

test('participants can only message active mentorship requests', function () {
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

    $acceptedRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Accepted request',
        'request_message' => 'Thanks for mentoring me.',
        'status' => 'accepted',
    ]);

    $pendingRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Pending request',
        'request_message' => 'Still waiting for response.',
        'status' => 'pending',
    ]);

    $completionPendingRequest = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Completion pending request',
        'request_message' => 'Please confirm once everything is done.',
        'status' => 'completion_pending',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $acceptedRequest), [
            'message' => 'Thank you for accepting my request.',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mentorship_messages', [
        'sender_id' => $student->id,
        'message' => 'Thank you for accepting my request.',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $completionPendingRequest), [
            'message' => 'I will confirm after our final discussion.',
        ])
        ->assertSessionHasNoErrors();

    $this->assertDatabaseHas('mentorship_messages', [
        'sender_id' => $student->id,
        'message' => 'I will confirm after our final discussion.',
    ]);

    $this->actingAs($outsider)
        ->get(route('mentorship.messages.show', $acceptedRequest))
        ->assertForbidden();

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $pendingRequest), [
            'message' => 'Can we start now?',
        ])
        ->assertForbidden();

    expect(MentorshipMessage::query()->count())->toBe(2);
});

test('participants can attach files to mentorship messages', function () {
    Storage::fake('local');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Portfolio review',
        'request_message' => 'Please review my portfolio.',
        'status' => 'accepted',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $request), [
            'message' => 'Here is my resume.',
            'attachment' => UploadedFile::fake()->create('resume.pdf', 128, 'application/pdf'),
        ])
        ->assertSessionHasNoErrors();

    $message = MentorshipMessage::query()->firstOrFail();

    expect($message->attachment_original_name)->toBe('resume.pdf');
    Storage::disk('local')->assertExists($message->attachment_path);

    $this->actingAs($alumni)
        ->get(route('mentorship.messages.attachments.show', [$request, $message]))
        ->assertOk();
});

test('mentorship images are serialized for inline preview', function () {
    Storage::fake('local');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Diagram review',
        'request_message' => 'Please review this diagram.',
        'status' => 'accepted',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $request), [
            'attachment' => UploadedFile::fake()->create('diagram.png', 64, 'image/png'),
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($student)
        ->get(route('mentorship.messages.show', $request))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Messages')
            ->where('messages.0.message', '')
            ->where('messages.0.attachment.name', 'diagram.png')
            ->where('messages.0.attachment.is_image', true));
});

test('non participants cannot open mentorship message attachments', function () {
    Storage::fake('local');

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

    $request = MentorshipRequest::query()->create([
        'student_id' => $student->id,
        'alumni_id' => $alumni->id,
        'title' => 'Private review',
        'request_message' => 'Please review this private file.',
        'status' => 'accepted',
    ]);

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $request), [
            'attachment' => UploadedFile::fake()->create('notes.txt', 8, 'text/plain'),
        ])
        ->assertSessionHasNoErrors();

    $message = MentorshipMessage::query()->firstOrFail();

    $this->actingAs($outsider)
        ->get(route('mentorship.messages.attachments.show', [$request, $message]))
        ->assertForbidden();
});
