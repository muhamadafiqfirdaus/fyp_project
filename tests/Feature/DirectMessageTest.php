<?php

use App\Enums\PostingStatus;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\AlumniProfile;
use App\Models\Conversation;
use App\Models\DirectMessage;
use App\Models\Posting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

test('student can start a direct conversation with alumni from directory', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
        'name' => 'Anon Chihaya',
    ]);

    AlumniProfile::query()->create([
        'user_id' => $alumni->id,
        'faculty' => 'FCI',
    ]);

    $response = $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();

    $response->assertRedirect(route('messages.show', $conversation));

    expect($conversation->type)->toBe('direct')
        ->and($conversation->participants()->pluck('user_id')->all())
        ->toEqualCanonicalizing([$student->id, $alumni->id]);
});

test('student can message posting owner and employer can reply', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
        'company_name' => 'TM',
    ]);

    $posting = Posting::query()->create([
        'user_id' => $employer->id,
        'type' => 'job',
        'title' => 'Application Support Engineer',
        'description' => 'Support enterprise applications.',
        'location' => 'Kuala Lumpur',
        'status' => PostingStatus::Approved->value,
        'expires_at' => now()->addMonth(),
    ]);

    $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'posting',
        'posting_id' => $posting->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();

    $this->actingAs($student)
        ->post(route('messages.store', $conversation), [
            'body' => 'May I ask about the role?',
        ])
        ->assertRedirect(route('messages.show', $conversation));

    $this->actingAs($employer)
        ->get(route('messages.show', $conversation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('messages/Index')
            ->where('selected_conversation.context_title', 'Application Support Engineer')
            ->where('messages.0.body', 'May I ask about the role?'));

    $this->actingAs($employer)
        ->post(route('messages.store', $conversation), [
            'body' => 'Yes, what would you like to know?',
        ])
        ->assertRedirect(route('messages.show', $conversation));

    expect(DirectMessage::query()->count())->toBe(2);
});

test('direct conversations are only visible to participants', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $otherStudent = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();

    $this->actingAs($otherStudent)
        ->get(route('messages.show', $conversation))
        ->assertForbidden();

    $this->actingAs($otherStudent)
        ->post(route('messages.store', $conversation), [
            'body' => 'This should not be allowed.',
        ])
        ->assertForbidden();
});

test('employer cannot start direct messages but can access inbox', function () {
    $employer = User::factory()->create([
        'role' => UserRole::Employer->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($employer)
        ->get(route('messages.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('messages/Index')
            ->where('conversations', []));

    $this->actingAs($employer)
        ->post(route('messages.start'), [
            'context_type' => 'alumni',
            'alumni_id' => $alumni->id,
        ])
        ->assertForbidden();
});

test('starting the same direct context reuses existing conversation', function () {
    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $payload = [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ];

    $this->actingAs($student)->post(route('messages.start'), $payload);
    $this->actingAs($student)->post(route('messages.start'), $payload);

    expect(Conversation::query()->count())->toBe(1);
});

test('participants can send and open direct message attachments', function () {
    Storage::fake('local');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();
    $file = UploadedFile::fake()->create('resume.pdf', 120, 'application/pdf');

    $this->actingAs($student)
        ->post(route('messages.store', $conversation), [
            'body' => '',
            'attachment' => $file,
        ])
        ->assertRedirect(route('messages.show', $conversation));

    $message = DirectMessage::query()->firstOrFail();

    expect($message->body)->toBe('')
        ->and($message->attachment_original_name)->toBe('resume.pdf')
        ->and($message->attachment_mime_type)->toBe('application/pdf')
        ->and($message->attachment_path)->not->toBeNull();

    Storage::disk('local')->assertExists($message->attachment_path);

    $this->actingAs($alumni)
        ->get(route('messages.attachments.show', [$conversation, $message]))
        ->assertOk();
});

test('image direct message attachments are serialized for inline chat display', function () {
    Storage::fake('local');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();

    $this->actingAs($student)->post(route('messages.store', $conversation), [
        'attachment' => UploadedFile::fake()->image('photo.png'),
    ]);

    $this->actingAs($alumni)
        ->get(route('messages.show', $conversation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('messages/Index')
            ->where('messages.0.attachment.name', 'photo.png')
            ->where('messages.0.attachment.is_image', true));
});

test('non participants cannot open direct message attachments', function () {
    Storage::fake('local');

    $student = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);
    $alumni = User::factory()->create([
        'role' => UserRole::Alumni->value,
        'status' => UserStatus::Active->value,
    ]);
    $otherStudent = User::factory()->create([
        'role' => UserRole::Student->value,
        'status' => UserStatus::Active->value,
    ]);

    $this->actingAs($student)->post(route('messages.start'), [
        'context_type' => 'alumni',
        'alumni_id' => $alumni->id,
    ]);

    $conversation = Conversation::query()->firstOrFail();

    $this->actingAs($student)->post(route('messages.store', $conversation), [
        'attachment' => UploadedFile::fake()->image('photo.png'),
    ]);

    $message = DirectMessage::query()->firstOrFail();

    $this->actingAs($otherStudent)
        ->get(route('messages.attachments.show', [$conversation, $message]))
        ->assertForbidden();
});
