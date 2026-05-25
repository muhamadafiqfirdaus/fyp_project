# Mentorship Cancellation — Design

**Date:** 2026-05-25
**Status:** Approved, ready for implementation
**Topic:** Alumni improvement #4 — let either side end an accepted mentorship before completion

## Problem

The mentorship state machine has no exit path between `accepted` and `completed`. Once an alumni accepts a request, the only way out is for the alumni to flag `completion_pending` and the student to confirm `completed`. If the relationship goes silent, drifts apart, or sours, neither side can close it. The request stays `accepted` forever and the messages page keeps rendering write-enabled chat for a relationship neither side wants to continue.

## Scope

In:
- A new `cancelled` terminal status for `MentorshipRequest`.
- Cancellation initiated by either student or alumni from `accepted` or `completion_pending`.
- Optional free-text reason (max 500 chars).
- One database notification (`MentorshipCancelled`) to the non-canceller.
- Read-only chat history after cancellation (mirrors `completed`).
- Frontend cancel button + reason dialog on active mentorship cards; new "Cancelled mentorships" section.

Out (deferred):
- Points reversal on cancellation. The alumni keeps the `+10` they earned for accepting.
- Cancellation reasons drawn from a fixed dropdown.
- Re-opening a cancelled request. Terminal end state per design.
- Email channel.
- Admin-initiated forced cancellation.
- Cancellation analytics dashboard.

## Decisions captured

1. **Either side can cancel** an accepted or completion_pending mentorship. No asymmetric "only student" or "only alumni" rule.
2. **Reason is optional**, free text, capped at 500 chars. Stored on the request row.
3. **Cancellation is terminal.** No `cancelled → accepted` transition. If they want to work together again, the student sends a fresh request.
4. **Read-only history** is preserved after cancellation. The messages thread renders for both parties, but `storeMessage` denies new posts.
5. **One `MentorshipCancelled` notification class** sent to the non-canceller. Payload carries the canceller's identity and the reason.

## Schema

One migration, `2026_05_25_010000_add_cancellation_columns_to_mentorship_requests_table.php`, adds three nullable columns to `mentorship_requests`:

| Column | Type | Notes |
|---|---|---|
| `cancelled_by` | unsigned bigint nullable | FK → `users.id`, ON DELETE SET NULL |
| `cancelled_at` | timestamp nullable | Set at cancel time |
| `cancellation_reason` | text nullable | Validator caps to 500 chars; column type matches existing `request_message` |

Migration follows the existing `Schema::hasColumn`-guarded anonymous-class pattern. FK uses `nullOnDelete()` so historical mentorship rows survive a user delete. Column ordering: appended after the existing trailing columns.

## State machine

`MentorshipRequest.status` stays a plain string column. Adding `cancelled` is purely additive.

Existing transitions (unchanged):

- `pending → accepted | rejected` (alumni)
- `accepted → completion_pending` (alumni)
- `completion_pending → completed` (student)

New transitions:

- `accepted → cancelled` (student or alumni)
- `completion_pending → cancelled` (student or alumni)

`cancelled` is terminal — no transitions out. `pending`, `rejected`, `completed`, and `cancelled` all reject any further status updates.

## Controller changes — `app/Http/Controllers/MentorshipController.php`

**`update()` validator.** The `status` rule extends from `'in:accepted,rejected,completion_pending,completed'` to include `cancelled`. A new optional rule:

```
cancellation_reason => nullable|string|max:500
```

**Transition guards.** Both branches gain cancel cases:

- Alumni branch:
  - `pending → accepted | rejected` (existing)
  - `accepted → completion_pending | cancelled`
  - `completion_pending → cancelled`
- Student branch:
  - `completion_pending → completed` (existing)
  - `accepted → cancelled`
  - `completion_pending → cancelled`

**Cancel write logic.** When `targetStatus === 'cancelled'`, the controller writes a single update:

```
status:              'cancelled'
cancelled_by:        $user->id
cancelled_at:        now()
cancellation_reason: $validated['cancellation_reason'] ?? null
```

Then loads the counterpart user and dispatches `MentorshipCancelled` to them. No points are awarded; no points are reversed.

**`messages()` read-access list.** Extends from `['accepted', 'completion_pending', 'completed']` to include `'cancelled'`.

**`storeMessage()` write-access list.** Stays `['accepted', 'completion_pending']`. Cancelled is read-only.

**`serializeRequest()`.** Three optional fields added: `cancelled_by_name`, `cancelled_at`, `cancellation_reason`. Loaded from the new `cancelledBy()` relation when status is `cancelled`.

**`updateUrlFor()`.** Returns null when status is `cancelled` so the frontend hides any further actions.

No new routes. The existing `PATCH /mentorship/requests/{mentorshipRequest}` named `mentorship.requests.update` accepts the new payload.

## Model changes — `app/Models/MentorshipRequest.php`

- Add `cancelled_by`, `cancelled_at`, `cancellation_reason` to `#[Fillable]`.
- Add a `cancelledBy(): BelongsTo` relation pointing at `User`.
- Cast `cancelled_at` to `datetime`.

## Notification class

`app/Notifications/MentorshipCancelled.php`. Same shape as the seven existing mentorship/DM notifications.

- Constructor: `__construct(private readonly MentorshipRequest $mentorshipRequest, private readonly User $cancelledBy)`. Caller pre-loads relations.
- `via()` returns `['database']`.
- `toArray()`:
  ```
  type:               'mentorship_cancelled'
  title:              'Mentorship cancelled'
  message:            '{cancelledByName} cancelled "{title}".'
                      + ' Reason: {reason}' if reason given
  mentorship_request_id: {id}
  cancelled_by_id:    {id}
  cancelled_by_name:  {name}
  url:                route('mentorship.index')
  ```

`NotificationBell.vue` renders any payload with `title`, `message`, and `url` — no frontend bell change.

## Frontend — `resources/js/pages/mentorship/Index.vue`

Two edits:

**Cancel button on active cards.** In both the alumni "Active mentorships" column and the student "Active mentorships" column, every card whose status is `accepted` or `completion_pending` gains a secondary "End mentorship" button alongside the existing primary action. Clicking opens an inline dialog:

- Explanation: "This will close the mentorship for both sides. You can both still read past messages."
- Optional textarea: "Reason (optional)", 500-char limit.
- Buttons: "Cancel" (close dialog) and "End mentorship" (red, primary).

Submit posts to `mentorship.requests.update` with `status=cancelled` and the optional `cancellation_reason`. Inertia redirects back, the page re-renders, the request moves to the "Cancelled" section.

**New "Cancelled mentorships" section.** Below "Completed mentorships" in both role views. Each card shows: counterpart name + avatar, original title, "Cancelled by {name} on {date}", reason if present, and a "View messages" link to the read-only thread.

No new pages, no new routes, no new Vue files. All changes live in this one file plus the controller serializer.

## Tests — `tests/Feature/Mentorship/MentorshipCancellationTest.php`

Pest 4, RefreshDatabase auto-applied. 13 tests:

1. Alumni can cancel an accepted mentorship; row state and side-effects verified.
2. Student can cancel an accepted mentorship.
3. Either side can cancel a `completion_pending` mentorship (two cases).
4. Cancellation without a reason succeeds and stores null.
5. Cancellation reason over 500 chars returns 422.
6. Cannot cancel a `pending` request — 422.
7. Cannot cancel `rejected`, `completed`, or `cancelled` (terminal) — 422.
8. Non-participant cannot cancel — 403.
9. Cancellation dispatches `MentorshipCancelled` to the other party only.
10. Notification payload contains canceller's name and reason.
11. Read-only access after cancellation: GET messages OK, POST messages 403.
12. Cancelled request is serialized into the Inertia `mentorship.index` page with all cancellation fields and `update_url` null.
13. No `points_logs` rows are created on cancellation.

## Edge cases

- **Counterpart user deleted.** `cancelled_by` is `nullOnDelete()`. The serializer falls back to `'Deleted user'` for `cancelled_by_name` if the relation is null. Does not break the page.
- **Race: both sides click cancel near-simultaneously.** First write wins; second is rejected by the transition guard because status is already `cancelled` (terminal). Acceptable for v1 — no user-visible bug.
- **Existing `mentorship_requests` rows.** All have `cancelled_*` columns null. Migration does not backfill or alter existing data. Status semantics unchanged for any non-cancelled row.

## Files touched

- New: `database/migrations/2026_05_25_010000_add_cancellation_columns_to_mentorship_requests_table.php`
- New: `app/Notifications/MentorshipCancelled.php`
- New: `tests/Feature/Mentorship/MentorshipCancellationTest.php`
- Edit: `app/Models/MentorshipRequest.php`
- Edit: `app/Http/Controllers/MentorshipController.php`
- Edit: `resources/js/pages/mentorship/Index.vue`

## Verification

`composer run ci:check` (Pint + Prettier + ESLint + vue-tsc + Pest) must pass. `npm run build` must pass since one Vue file changed.
