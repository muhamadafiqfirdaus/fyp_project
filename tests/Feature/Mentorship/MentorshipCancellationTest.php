<?php

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\MentorshipRequest;
use App\Models\PointsLog;
use App\Models\User;
use App\Notifications\MentorshipCancelled;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;

test('mentorship cancelled notification serializes the canceller and reason', function () {
    $alumni = User::factory()->make(['name' => 'Alice Tan']);
    $alumni->id = 999;

    $request = new MentorshipRequest([
        'title' => 'Career growth chat',
        'cancellation_reason' => 'Schedule changed.',
    ]);
    $request->id = 42;

    $notification = new MentorshipCancelled($request, $alumni);

    $payload = $notification->toArray((object) []);

    expect($payload['type'])->toBe('mentorship_cancelled');
    expect($payload['title'])->toBe('Mentorship cancelled');
    expect($payload['message'])->toContain('Alice Tan');
    expect($payload['message'])->toContain('Career growth chat');
    expect($payload['message'])->toContain('Schedule changed.');
    expect($payload['mentorship_request_id'])->toBe(42);
    expect($payload['cancelled_by_id'])->toBe(999);
    expect($payload['cancelled_by_name'])->toBe('Alice Tan');
    expect($payload['url'])->toBe(route('mentorship.index'));
});

test('mentorship cancelled notification omits reason when none was given', function () {
    $student = User::factory()->make(['name' => 'Faiz Hassan']);
    $student->id = 7;

    $request = new MentorshipRequest([
        'title' => 'Mentorship',
        'cancellation_reason' => null,
    ]);
    $request->id = 1;

    $notification = new MentorshipCancelled($request, $student);

    $payload = $notification->toArray((object) []);

    expect($payload['message'])->toContain('Faiz Hassan');
    expect($payload['message'])->not->toContain('Reason:');
});

function makeMentorshipPair(string $status = 'accepted'): array
{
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
        'title' => 'Career growth',
        'request_message' => 'Mentor me please.',
        'status' => $status,
    ]);

    return [$student, $alumni, $request];
}

test('alumni can cancel an accepted mentorship with a reason', function () {
    Notification::fake();

    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Schedule changed.',
        ])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('cancelled');
    expect($request->cancelled_by)->toBe($alumni->id);
    expect($request->cancelled_at)->not->toBeNull();
    expect($request->cancellation_reason)->toBe('Schedule changed.');

    Notification::assertSentTo($student, MentorshipCancelled::class);
    Notification::assertNothingSentTo($alumni);
});

test('student can cancel an accepted mentorship without a reason', function () {
    Notification::fake();

    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $this->actingAs($student)
        ->patch(route('mentorship.requests.update', $request), [
            'status' => 'cancelled',
        ])
        ->assertSessionHasNoErrors();

    $request->refresh();
    expect($request->status)->toBe('cancelled');
    expect($request->cancelled_by)->toBe($student->id);
    expect($request->cancellation_reason)->toBeNull();

    Notification::assertSentTo($alumni, MentorshipCancelled::class);
});

test('either side can cancel a completion_pending mentorship', function () {
    Notification::fake();

    [$student, $alumni, $request] = makeMentorshipPair('completion_pending');

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect($request->fresh()->status)->toBe('cancelled');

    [$student2, $alumni2, $request2] = makeMentorshipPair('completion_pending');

    $this->actingAs($student2)
        ->patch(route('mentorship.requests.update', $request2), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect($request2->fresh()->status)->toBe('cancelled');
});

test('cancellation reason over 500 chars is rejected', function () {
    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $this->actingAs($student)
        ->patch(route('mentorship.requests.update', $request), [
            'status' => 'cancelled',
            'cancellation_reason' => str_repeat('a', 501),
        ])
        ->assertSessionHasErrors('cancellation_reason');

    expect($request->fresh()->status)->toBe('accepted');
});

test('cannot cancel a pending mentorship', function () {
    [$student, $alumni, $request] = makeMentorshipPair('pending');

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
        ->assertStatus(422);

    $this->actingAs($student)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
        ->assertStatus(422);
});

test('cannot cancel a terminal status request', function () {
    foreach (['rejected', 'completed', 'cancelled'] as $terminal) {
        [$student, $alumni, $request] = makeMentorshipPair($terminal);

        $this->actingAs($alumni)
            ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
            ->assertStatus(422);
    }
});

test('non-participant cannot cancel a mentorship', function () {
    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $outsider = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($outsider)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
        ->assertForbidden();
});

test('cancellation does not award or reverse points', function () {
    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), ['status' => 'cancelled'])
        ->assertSessionHasNoErrors();

    expect(PointsLog::query()->where('user_id', $alumni->id)->count())->toBe(0);
});

test('cancelled mentorship has read-only chat access', function () {
    [$student, $alumni, $request] = makeMentorshipPair('cancelled');

    $this->actingAs($student)
        ->get(route('mentorship.messages.show', $request))
        ->assertOk();

    $this->actingAs($alumni)
        ->get(route('mentorship.messages.show', $request))
        ->assertOk();

    $this->actingAs($student)
        ->post(route('mentorship.messages.store', $request), ['message' => 'after cancel'])
        ->assertForbidden();

    $this->actingAs($alumni)
        ->post(route('mentorship.messages.store', $request), ['message' => 'after cancel'])
        ->assertForbidden();
});

test('cancelled request appears in the mentorship index payload with cancellation fields', function () {
    [$student, $alumni, $request] = makeMentorshipPair('accepted');

    $this->actingAs($alumni)
        ->patch(route('mentorship.requests.update', $request), [
            'status' => 'cancelled',
            'cancellation_reason' => 'Capacity issue.',
        ])
        ->assertSessionHasNoErrors();

    $this->actingAs($student)
        ->get(route('mentorship.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('mentorship/Index')
            ->where('requests.outgoing.0.status', 'cancelled')
            ->where('requests.outgoing.0.cancelled_by_name', $alumni->name)
            ->where('requests.outgoing.0.cancellation_reason', 'Capacity issue.')
            ->where('requests.outgoing.0.update_url', null)
            ->etc());
});
