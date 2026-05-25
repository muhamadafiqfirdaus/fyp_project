# Mentorship Cancellation Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Let either side cancel an accepted or completion_pending mentorship with an optional reason. Cancelled is terminal. Counterpart receives a database notification. Chat history becomes read-only.

**Architecture:** Add three nullable columns to `mentorship_requests` (`cancelled_by`, `cancelled_at`, `cancellation_reason`). Extend `MentorshipController::update` to handle the new transitions and dispatch a new `MentorshipCancelled` notification. Extend `serializeRequest` so the frontend can render a Cancelled section. Frontend gains an "End mentorship" dialog on active mentorship cards plus a new Cancelled section on `mentorship/Index.vue`.

**Tech Stack:** Laravel 13, PHP 8.3, Pest 4, Inertia, Vue 3.

---

## File Structure

**New files:**
- `database/migrations/2026_05_25_010000_add_cancellation_columns_to_mentorship_requests_table.php`
- `app/Notifications/MentorshipCancelled.php`
- `tests/Feature/Mentorship/MentorshipCancellationTest.php`

**Modified files:**
- `app/Models/MentorshipRequest.php` — add three columns to `#[Fillable]`, cast `cancelled_at`, add `cancelledBy()` relation.
- `app/Http/Controllers/MentorshipController.php` — extend `update()` validator and transitions, extend `messages()` allow-list, extend `serializeRequest()`, tweak `updateUrlFor()`.
- `resources/js/pages/mentorship/Index.vue` — extend the `MentorshipRequest` TS type, add cancel dialog, add Cancelled section.

---

## Task 1: Schema migration + model changes

**Files:**
- Create: `database/migrations/2026_05_25_010000_add_cancellation_columns_to_mentorship_requests_table.php`
- Modify: `app/Models/MentorshipRequest.php`

- [ ] **Step 1: Write the migration**

```php
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mentorship_requests', function (Blueprint $table): void {
            if (! Schema::hasColumn('mentorship_requests', 'cancelled_by')) {
                $table->foreignId('cancelled_by')
                    ->nullable()
                    ->after('responded_at')
                    ->constrained('users')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('mentorship_requests', 'cancelled_at')) {
                $table->timestamp('cancelled_at')->nullable()->after('cancelled_by');
            }

            if (! Schema::hasColumn('mentorship_requests', 'cancellation_reason')) {
                $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('mentorship_requests', function (Blueprint $table): void {
            if (Schema::hasColumn('mentorship_requests', 'cancellation_reason')) {
                $table->dropColumn('cancellation_reason');
            }

            if (Schema::hasColumn('mentorship_requests', 'cancelled_at')) {
                $table->dropColumn('cancelled_at');
            }

            if (Schema::hasColumn('mentorship_requests', 'cancelled_by')) {
                $table->dropForeign(['cancelled_by']);
                $table->dropColumn('cancelled_by');
            }
        });
    }
};
```

- [ ] **Step 2: Update `app/Models/MentorshipRequest.php`**

Add the three columns to `#[Fillable]` (append at the end of the existing list), cast `cancelled_at` to datetime, and add a `cancelledBy()` relation.

The new `#[Fillable]` block:

```php
#[Fillable([
    'student_id',
    'alumni_id',
    'title',
    'topic',
    'request_message',
    'reason',
    'status',
    'requested_at',
    'responded_at',
    'cancelled_by',
    'cancelled_at',
    'cancellation_reason',
])]
```

Update `casts()`:

```php
protected function casts(): array
{
    return [
        'requested_at' => 'datetime',
        'responded_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];
}
```

Add the relation method (place it after the existing `alumni()` method):

```php
/**
 * Get the user who cancelled the request, if any.
 */
public function cancelledBy(): BelongsTo
{
    return $this->belongsTo(User::class, 'cancelled_by');
}
```

- [ ] **Step 3: Verify against the test DB**

Run: `php artisan migrate:fresh --env=testing`

Expected: All migrations run, including the new one. No errors. **Do not run migrate against MySQL.**

- [ ] **Step 4: Do not commit**

Leave changes uncommitted for the user to review.

---

## Task 2: `MentorshipCancelled` notification class

**Files:**
- Create: `app/Notifications/MentorshipCancelled.php`

- [ ] **Step 1: Write a unit test for the payload**

Append to `tests/Feature/Mentorship/MentorshipCancellationTest.php` (creating the file):

```php
<?php

use App\Models\MentorshipRequest;
use App\Models\User;
use App\Notifications\MentorshipCancelled;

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
```

- [ ] **Step 2: Run, verify it fails**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: FAIL — class does not exist.

- [ ] **Step 3: Create the notification class**

Create `app/Notifications/MentorshipCancelled.php`:

```php
<?php

namespace App\Notifications;

use App\Models\MentorshipRequest;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class MentorshipCancelled extends Notification
{
    use Queueable;

    public function __construct(
        private readonly MentorshipRequest $mentorshipRequest,
        private readonly User $cancelledBy
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $title = $this->mentorshipRequest->title
            ?? $this->mentorshipRequest->topic
            ?? 'Mentorship';

        $message = $this->cancelledBy->name.' cancelled "'.$title.'".';

        $reason = $this->mentorshipRequest->cancellation_reason;
        if (is_string($reason) && trim($reason) !== '') {
            $message .= ' Reason: '.$reason;
        }

        return [
            'type' => 'mentorship_cancelled',
            'title' => 'Mentorship cancelled',
            'message' => $message,
            'mentorship_request_id' => (int) $this->mentorshipRequest->getKey(),
            'cancelled_by_id' => (int) $this->cancelledBy->id,
            'cancelled_by_name' => $this->cancelledBy->name,
            'url' => route('mentorship.index'),
        ];
    }
}
```

- [ ] **Step 4: Run, verify pass**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: PASS — both payload tests.

- [ ] **Step 5: Do not commit**

---

## Task 3: Controller — `MentorshipController::update` cancel logic

**Files:**
- Modify: `app/Http/Controllers/MentorshipController.php`

- [ ] **Step 1: Write integration tests**

Append to `tests/Feature/Mentorship/MentorshipCancellationTest.php`:

```php
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Notifications\MentorshipCancelled as MentorshipCancelledNotification;
use Illuminate\Support\Facades\Notification;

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

    Notification::assertSentTo($student, MentorshipCancelledNotification::class);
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

    Notification::assertSentTo($alumni, MentorshipCancelledNotification::class);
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

    expect(\App\Models\PointsLog::query()->where('user_id', $alumni->id)->count())->toBe(0);
});
```

- [ ] **Step 2: Run, verify they fail**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: FAIL — controller does not yet handle `cancelled`.

- [ ] **Step 3: Update the validator and transitions in `update()`**

In `app/Http/Controllers/MentorshipController.php`, edit the `update()` method (around lines 208-302):

Replace the validator block:

```php
$validated = $request->validate([
    'status' => ['required', 'in:accepted,rejected,completion_pending,completed'],
]);
```

with:

```php
$validated = $request->validate([
    'status' => ['required', 'in:accepted,rejected,completion_pending,completed,cancelled'],
    'cancellation_reason' => ['nullable', 'string', 'max:500'],
]);
```

Replace the alumni branch:

```php
if ($role === UserRole::Alumni->value) {
    abort_unless($mentorshipRequest->alumni_id === $user->id, 403);

    $validTransition = match ($mentorshipRequest->status) {
        'pending' => in_array($targetStatus, ['accepted', 'rejected'], true),
        'accepted' => $targetStatus === 'completion_pending',
        default => false,
    };
}
```

with:

```php
if ($role === UserRole::Alumni->value) {
    abort_unless($mentorshipRequest->alumni_id === $user->id, 403);

    $validTransition = match ($mentorshipRequest->status) {
        'pending' => in_array($targetStatus, ['accepted', 'rejected'], true),
        'accepted' => in_array($targetStatus, ['completion_pending', 'cancelled'], true),
        'completion_pending' => $targetStatus === 'cancelled',
        default => false,
    };
}
```

Replace the student branch:

```php
if ($role === UserRole::Student->value) {
    abort_unless($mentorshipRequest->student_id === $user->id, 403);

    $validTransition = $mentorshipRequest->status === 'completion_pending'
        && $targetStatus === 'completed';
}
```

with:

```php
if ($role === UserRole::Student->value) {
    abort_unless($mentorshipRequest->student_id === $user->id, 403);

    $validTransition = match ($mentorshipRequest->status) {
        'completion_pending' => in_array($targetStatus, ['completed', 'cancelled'], true),
        'accepted' => $targetStatus === 'cancelled',
        default => false,
    };
}
```

Replace the `$updates = ['status' => $targetStatus];` block + the `responded_at` block (around lines 242-249) with:

```php
$updates = ['status' => $targetStatus];

if (
    in_array($targetStatus, ['accepted', 'rejected'], true)
    && Schema::hasColumn('mentorship_requests', 'responded_at')
) {
    $updates['responded_at'] = now();
}

if ($targetStatus === 'cancelled') {
    $updates['cancelled_by'] = $user->id;
    $updates['cancelled_at'] = now();
    $updates['cancellation_reason'] = $validated['cancellation_reason'] ?? null;
}
```

Add a new branch after the existing `if ($targetStatus === 'completed')` block (around line 299) and before `return back()`:

```php
if ($targetStatus === 'cancelled') {
    $mentorshipRequest->loadMissing(['student', 'alumni']);

    $counterpart = $mentorshipRequest->student_id === $user->id
        ? $mentorshipRequest->alumni
        : $mentorshipRequest->student;

    if ($counterpart !== null) {
        $counterpart->notify(new MentorshipCancelled($mentorshipRequest, $user));
    }
}
```

Add the import at the top of the file (alphabetized with the other notification imports):

```php
use App\Notifications\MentorshipCancelled;
```

- [ ] **Step 4: Run cancellation tests, verify pass**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: PASS for the new tests added in Step 1.

- [ ] **Step 5: Run regression suite for mentorship + notifications**

Run: `php artisan test tests/Feature/Mentorship/ tests/Feature/Notifications/`
Expected: ALL PASS. Existing transitions and notifications must continue to work.

- [ ] **Step 6: Do not commit**

---

## Task 4: Read-only access after cancellation

**Files:**
- Modify: `app/Http/Controllers/MentorshipController.php`

- [ ] **Step 1: Append tests**

Append to `tests/Feature/Mentorship/MentorshipCancellationTest.php`:

```php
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
```

- [ ] **Step 2: Run, verify GET fails (storeMessage is already 403 by default)**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php --filter="read-only chat"`
Expected: FAIL on the GET — the existing `messages()` allow-list does not include `cancelled`.

- [ ] **Step 3: Extend the `messages()` allow-list**

In `app/Http/Controllers/MentorshipController.php`, find the `messages()` method (around line 307). Replace:

```php
abort_unless(
    in_array($mentorshipRequest->status, ['accepted', 'completion_pending', 'completed'], true),
    403
);
```

with:

```php
abort_unless(
    in_array($mentorshipRequest->status, ['accepted', 'completion_pending', 'completed', 'cancelled'], true),
    403
);
```

`storeMessage()`'s allow-list (`['accepted', 'completion_pending']` around line 380) stays unchanged — that's what makes cancelled threads read-only.

- [ ] **Step 4: Run, verify all tests pass**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: ALL PASS.

- [ ] **Step 5: Do not commit**

---

## Task 5: Serializer + `updateUrlFor` for cancelled requests

**Files:**
- Modify: `app/Http/Controllers/MentorshipController.php`

- [ ] **Step 1: Append tests**

Append to `tests/Feature/Mentorship/MentorshipCancellationTest.php`:

```php
use Inertia\Testing\AssertableInertia as Assert;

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
```

- [ ] **Step 2: Run, verify it fails**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php --filter="cancelled request appears"`
Expected: FAIL — serializer does not include cancellation fields.

- [ ] **Step 3: Extend `serializeRequest()`**

In `app/Http/Controllers/MentorshipController.php`, find `serializeRequest()` (around line 467). The current return array ends with:

```php
'update_url' => $this->updateUrlFor($request, $viewerRole),
'messages_url' => route('mentorship.messages.show', $request),
];
```

Insert three fields just before `'update_url'`:

```php
'cancelled_by_name' => $request->status === 'cancelled'
    ? ($request->cancelledBy?->name ?? 'Deleted user')
    : null,
'cancelled_at' => $request->cancelled_at?->toDateTimeString(),
'cancellation_reason' => $request->cancellation_reason,
'update_url' => $this->updateUrlFor($request, $viewerRole),
```

The `cancelledBy?->name` reference requires the `cancelledBy` relation be eager-loaded. Update the `with([...])` calls in both `index()` (around lines 41-49 and 91-94) to include `'cancelledBy:id,name'`. If you prefer a single edit point, eager-load it in `serializeRequest` itself via `loadMissing` — but `with()` at the query level avoids N+1 when serializing many rows.

For both eager-load arrays in `index()`, append `'cancelledBy:id,name'`:

```php
->with([
    'student:id,name',
    'student.studentProfile:profile_id,user_id,profile_photo_path',
    'alumni:id,name',
    'alumni.alumniProfile:profile_id,user_id,profile_photo_path',
    'cancelledBy:id,name',
])
```

- [ ] **Step 4: Tweak `updateUrlFor()` so cancelled returns null**

Find `updateUrlFor()` (around line 536). The current logic returns null for any status not matching the explicit allow-lists, which already covers `cancelled`. **No change needed**, but verify by reading the method — both branches require specific statuses (`pending`, `accepted` for alumni; `completion_pending` for student). `cancelled` falls through and returns null. Confirm with the assertion in Step 1.

- [ ] **Step 5: Run, verify pass**

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php --filter="cancelled request appears"`
Expected: PASS.

Then run the full file:

Run: `php artisan test tests/Feature/Mentorship/MentorshipCancellationTest.php`
Expected: ALL PASS.

- [ ] **Step 6: Do not commit**

---

## Task 6: Frontend — cancel dialog + Cancelled section

**Files:**
- Modify: `resources/js/pages/mentorship/Index.vue`

- [ ] **Step 1: Read the file end-to-end**

Read `resources/js/pages/mentorship/Index.vue` so you understand the existing layout. Two columns each for student and alumni: pending/active/completed groupings, plus the available-mentor catalog for students.

- [ ] **Step 2: Extend the TS type**

Change the `MentorshipRequest` type to include `'cancelled'` in the status union and the three new optional fields:

```ts
type MentorshipRequest = {
    id: number;
    status:
        | 'pending'
        | 'accepted'
        | 'rejected'
        | 'completion_pending'
        | 'completed'
        | 'cancelled';
    title: string | null;
    request_message: string | null;
    created_at: string | null;
    student: UserRef;
    alumni: UserRef;
    update_url?: string | null;
    messages_url: string;
    cancelled_by_name?: string | null;
    cancelled_at?: string | null;
    cancellation_reason?: string | null;
};
```

- [ ] **Step 3: Add cancel state + submit logic in `<script setup>`**

Add near the existing `requestDialogOpen` ref:

```ts
import { router } from '@inertiajs/vue3';

const cancelDialogOpen = ref(false);
const cancelTarget = ref<MentorshipRequest | null>(null);
const cancelReason = ref('');
const cancelSubmitting = ref(false);

function openCancelDialog(request: MentorshipRequest): void {
    cancelTarget.value = request;
    cancelReason.value = '';
    cancelDialogOpen.value = true;
}

function submitCancel(): void {
    const target = cancelTarget.value;

    if (!target?.update_url) {
        return;
    }

    cancelSubmitting.value = true;
    router.patch(
        target.update_url,
        {
            status: 'cancelled',
            cancellation_reason: cancelReason.value.trim() || null,
        },
        {
            preserveScroll: true,
            onFinish: () => {
                cancelSubmitting.value = false;
                cancelDialogOpen.value = false;
                cancelTarget.value = null;
            },
        },
    );
}
```

Note: `update_url` is null for cancelled requests, so an "End mentorship" button should only appear on cards whose status is `accepted` or `completion_pending` *and* whose `update_url` is set. Use both checks for safety.

- [ ] **Step 4: Wire the End-mentorship button into active mentorship cards**

The `RequestCard` component is at `resources/js/components/mentorship/RequestCard.vue`. Read it to understand its current props. Add a `@cancel` event the parent can listen to, OR if the existing API uses Inertia link buttons inline, add a "End mentorship" button next to the existing primary action that calls `openCancelDialog(item)`.

Since I can't predict the exact RequestCard API without reading it, prefer the second approach: render the cancel button at the parent level where the cards are emitted, so we don't change `RequestCard.vue`. Iterate over the active items twice if needed: once for the primary card, once for an inline cancel button row beneath it. Cleaner: emit a `cancel` event from `RequestCard` and pass `@cancel="openCancelDialog"`.

If editing `RequestCard.vue` is required, keep the change minimal: add an optional `secondary-action` slot or a `@cancel` emit. Document the choice you made in your DONE report.

- [ ] **Step 5: Add the cancel dialog**

Add at the bottom of the template, alongside the existing `requestDialogOpen` Dialog:

```vue
<Dialog v-model:open="cancelDialogOpen">
    <DialogContent class="sm:max-w-md">
        <DialogHeader>
            <DialogTitle>End mentorship</DialogTitle>
            <DialogDescription>
                This will close the mentorship for both sides. You can both
                still read past messages.
            </DialogDescription>
        </DialogHeader>

        <form class="space-y-4" @submit.prevent="submitCancel">
            <div>
                <label
                    for="cancel-reason"
                    class="text-sm font-medium text-foreground"
                >Reason (optional)</label>
                <textarea
                    id="cancel-reason"
                    v-model="cancelReason"
                    maxlength="500"
                    rows="4"
                    class="mt-1 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                    placeholder="Schedule changed, goals achieved, etc."
                />
            </div>

            <div class="flex justify-end gap-2">
                <button
                    type="button"
                    class="rounded-md border border-input bg-background px-3 py-2 text-sm"
                    @click="cancelDialogOpen = false"
                >
                    Cancel
                </button>
                <button
                    type="submit"
                    :disabled="cancelSubmitting"
                    class="rounded-md bg-[#dc2626] px-3 py-2 text-sm font-medium text-white disabled:opacity-60"
                >
                    {{ cancelSubmitting ? 'Ending...' : 'End mentorship' }}
                </button>
            </div>
        </form>
    </DialogContent>
</Dialog>
```

- [ ] **Step 6: Add a Cancelled section**

Below the existing Completed mentorships section in both role views (student and alumni), add:

```vue
<section v-if="cancelledItems.length > 0" class="space-y-3">
    <Heading title="Cancelled mentorships" />
    <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
        <article
            v-for="item in cancelledItems"
            :key="item.id"
            class="rounded-lg border border-border bg-card p-4 text-sm"
        >
            <p class="font-medium">{{ item.title ?? 'Mentorship' }}</p>
            <p class="mt-1 text-xs text-muted-foreground">
                Cancelled by {{ item.cancelled_by_name ?? 'Unknown' }}
                <span v-if="item.cancelled_at">
                    on {{ new Date(item.cancelled_at).toLocaleDateString() }}
                </span>
            </p>
            <p
                v-if="item.cancellation_reason"
                class="mt-2 text-xs text-foreground"
            >
                {{ item.cancellation_reason }}
            </p>
            <Link
                :href="item.messages_url"
                class="mt-3 inline-block text-xs font-medium text-primary hover:underline"
            >
                View messages
            </Link>
        </article>
    </div>
</section>
```

Compute `cancelledItems` in `<script setup>`:

```ts
const cancelledItems = computed(() => {
    const source = props.role === 'alumni'
        ? props.requests.incoming
        : props.requests.outgoing;

    return source.filter((item) => item.status === 'cancelled');
});
```

Also ensure existing `requestedItems` / `acceptedItems` / `completedItems` filters do not accidentally include `cancelled` — read them and verify the filter conditions. If `requestedItems` filters by `!['accepted', 'completion_pending', 'completed'].includes(...)`, it currently includes `cancelled`. Add `'cancelled'` to that exclusion.

- [ ] **Step 7: Run frontend lint, types, and build**

Run: `npm run lint:check`
Expected: PASS.

Run: `npm run types:check`
Expected: PASS.

Run: `npm run build`
Expected: PASS.

If Prettier complains, run `npm run format` and re-check.

- [ ] **Step 8: Do not commit**

---

## Task 7: Full verification

- [ ] **Step 1: Run the full backend test suite**

Run: `php artisan test`
Expected: ALL PASS. The new cancellation file adds ~13 tests.

- [ ] **Step 2: Run full local CI**

Run: `composer run ci:check`
Expected: PASS (Pint + Prettier + ESLint + vue-tsc + Pest).

- [ ] **Step 3: If Pint flags style issues, auto-fix and re-run**

Run: `composer run lint; composer run ci:check`
Expected: PASS.

- [ ] **Step 4: Production build**

Run: `npm run build`
Expected: PASS.

- [ ] **Step 5: Confirm dev MySQL is untouched**

Run: `php artisan tinker --execute="echo App\Models\User::count();"`
Expected: 13 (the dev seed count). Any other number means a destructive command leaked through; investigate before continuing.

- [ ] **Step 6: Do not commit**

Leave the entire feature uncommitted for the user to review.

---

## Self-Review Notes

- **Spec coverage.** Schema (Task 1), notification (Task 2), controller transitions + write logic (Task 3), read-only access (Task 4), serializer (Task 5), frontend (Task 6), CI (Task 7). All 13 spec test scenarios are covered: alumni cancel (Task 3 test 1), student cancel (Task 3 test 2), completion_pending cancel (Task 3 test 3), no-reason path (Task 3 test 2), reason validation (Task 3 test 4), cannot-cancel-pending (Task 3 test 5), cannot-cancel-terminal (Task 3 test 6), non-participant 403 (Task 3 test 7), notification dispatch + payload (Task 2 + Task 3), read-only chat (Task 4), Inertia serialization (Task 5), no points awarded (Task 3 test 8).
- **No placeholders.** Every step shows the literal code, command, or commit message.
- **Type consistency.** `cancelled_by`, `cancelled_at`, `cancellation_reason` used identically in migration, model, controller, serializer, and frontend type. `MentorshipCancelled` notification class name consistent across import, dispatch, and test reference.
- **DRY.** Cancellation write logic is one branch in `update()`. Notification dispatch is one branch. Read access is one item in an array.
- **YAGNI.** No re-open path, no email channel, no points reversal, no admin override. All deferred per spec.
- **DB safety.** Task 1 verifies against `--env=testing` only. Task 7 step 5 confirms dev MySQL is untouched. No `migrate` against MySQL anywhere in the plan.
