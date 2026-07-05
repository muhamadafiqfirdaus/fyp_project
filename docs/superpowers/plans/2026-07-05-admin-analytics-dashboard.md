# Admin Analytics Dashboard v2 Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Turn the count-only admin dashboard into a real analytics dashboard: growth deltas, trend/engagement charts (ApexCharts), and rate metrics.

**Architecture:** Extract data assembly from `DashboardController` into a new `AdminDashboardService` (matches existing `*DashboardService` pattern), extend the Inertia payload with growth/trends/rates data, render with a theme-aware `ApexChart.vue` wrapper on a reorganized `admin/Dashboard.vue`.

**Tech Stack:** Laravel 13 + Pest, Vue 3 + TypeScript + Inertia, ApexCharts (`apexcharts` + `vue3-apexcharts`), Tailwind CSS 4.

## Global Constraints

- **NO git commits by the implementer.** The user commits everything themselves. Where a normal TDD flow says "commit," instead stop and leave changes in the working tree.
- Spec: `docs/superpowers/specs/2026-07-05-admin-analytics-dashboard-design.md`.
- Payload refinement vs spec: keep the existing `summary` key untouched (needs-attention values) and add a NEW top-level `growth` key for the delta cards. Existing test assertions on `summary.*` must keep passing.
- Rates and `change_pct` are `float|null` — `null` whenever the denominator is 0.
- Engagement analytics count alumni points only (reuse `alumniPointsQuery()` logic).
- PHP style: Laravel Pint (`composer run lint`). TS/Vue: `npm run lint`, `npm run format`, `npm run types:check`.
- Tests run on SQLite in-memory. Run scoped test: `php artisan test tests/Feature/Admin/DashboardTest.php`.
- Use Wayfinder route helpers in Vue, never hardcoded URLs (existing page already complies; keep it that way).

---

### Task 1: Extract `AdminDashboardService` (pure refactor)

**Files:**
- Create: `app/Services/AdminDashboardService.php`
- Modify: `app/Http/Controllers/Admin/DashboardController.php`
- Test: `tests/Feature/Admin/DashboardTest.php` (existing — must pass unchanged)

**Interfaces:**
- Consumes: existing models (`User`, `Posting`, `Event`, `EventRegistration`, `MentorshipRequest`, `MentorshipMessage`, `PointsLog`) and enums.
- Produces: `AdminDashboardService::dashboardData(): array` returning the exact array currently built inline in `DashboardController::__invoke()` (keys: `summary`, `users`, `postings`, `events`, `mentorship`, `engagement`, `charts`, `recent`). Later tasks add methods/keys to this service.

- [ ] **Step 1: Run existing test to establish green baseline**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: 2 passed.

- [ ] **Step 2: Create the service**

Create `app/Services/AdminDashboardService.php`. Move EVERYTHING from `DashboardController` except the `Inertia::render` call:

- The whole body of `__invoke()` (lines 30–161 of the current controller) becomes `public function dashboardData(): array` returning the array currently passed as the second argument to `Inertia::render`.
- Move private methods verbatim: `userRegistrationTrend()`, `countsBy()`, `topContributors()`, `alumniPointsQuery()`, `enumValue()`.
- Move the `use` imports they need (all enums, models, `Builder`, `Model`, `DB`).

Class skeleton:

```php
<?php

namespace App\Services;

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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class AdminDashboardService
{
    /**
     * Assemble the full admin dashboard payload.
     *
     * @return array<string, mixed>
     */
    public function dashboardData(): array
    {
        // ... moved body, ends with `return [ 'summary' => ..., ..., 'recent' => ... ];`
    }

    // moved private helpers below, unchanged
}
```

- [ ] **Step 3: Slim the controller**

Replace `app/Http/Controllers/Admin/DashboardController.php` content with:

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardService;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Display the admin analytics dashboard.
     */
    public function __invoke(AdminDashboardService $service): Response
    {
        return Inertia::render('admin/Dashboard', $service->dashboardData());
    }
}
```

(Laravel injects the service automatically via method injection on invokable controllers.)

- [ ] **Step 4: Verify refactor is behavior-preserving**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: 2 passed, zero assertion changes.

Run: `composer run lint`
Expected: no violations (Pint may auto-fix formatting — fine).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 2: Growth deltas (`growth` payload key)

**Files:**
- Modify: `app/Services/AdminDashboardService.php`
- Test: `tests/Feature/Admin/DashboardTest.php`

**Interfaces:**
- Produces payload key `growth`:

```php
'growth' => [
    'new_users' => ['value' => int, 'change_pct' => float|null],
    'new_postings' => ['value' => int, 'change_pct' => float|null],
    'new_events' => ['value' => int, 'change_pct' => float|null],
    'new_mentorship_requests' => ['value' => int, 'change_pct' => float|null],
],
```

`value` = rows created this calendar month. `change_pct` = `round((current - previous) / previous * 100, 1)`, `null` if previous month count is 0.

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Admin/DashboardTest.php`:

```php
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
        ->where('growth.new_users.change_pct', 100.0)
        ->where('growth.new_postings.value', 0)
        ->where('growth.new_postings.change_pct', null)
        ->where('growth.new_events.value', 0)
        ->where('growth.new_events.change_pct', null)
        ->where('growth.new_mentorship_requests.value', 0)
        ->where('growth.new_mentorship_requests.change_pct', null));
});
```

Note: `Event` uses `created_by` and `MentorshipRequest` uses `student_id`/`alumni_id` — no rows needed here since both assert zero.

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php --filter="growth deltas"`
Expected: FAIL — `growth` prop missing.

- [ ] **Step 3: Implement**

In `AdminDashboardService`, add private helpers:

```php
/**
 * @param  Builder<Model>  $query
 * @return array{value:int,change_pct:float|null}
 */
private function monthlyGrowth($query): array
{
    $currentStart = now()->startOfMonth();
    $previousStart = now()->subMonthNoOverflow()->startOfMonth();

    $current = (clone $query)->where('created_at', '>=', $currentStart)->count();
    $previous = (clone $query)
        ->where('created_at', '>=', $previousStart)
        ->where('created_at', '<', $currentStart)
        ->count();

    return [
        'value' => $current,
        'change_pct' => $previous > 0
            ? round(($current - $previous) / $previous * 100, 1)
            : null,
    ];
}
```

In `dashboardData()`, add to the returned array (after `'summary'`):

```php
'growth' => [
    'new_users' => $this->monthlyGrowth(User::query()),
    'new_postings' => $this->monthlyGrowth(Posting::query()),
    'new_events' => $this->monthlyGrowth(Event::query()),
    'new_mentorship_requests' => $this->monthlyGrowth(MentorshipRequest::query()),
],
```

- [ ] **Step 4: Run tests to verify pass**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: all pass (3 tests now).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 3: Monthly activity trend (`charts.monthly_activity`)

**Files:**
- Modify: `app/Services/AdminDashboardService.php`
- Test: `tests/Feature/Admin/DashboardTest.php`

**Interfaces:**
- Produces payload key `charts.monthly_activity`: array of 6 entries, oldest→newest:

```php
['label' => 'Feb 2026', 'postings' => int, 'events' => int, 'mentorship_requests' => int]
```

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Admin/DashboardTest.php`:

```php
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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php --filter="monthly activity"`
Expected: FAIL — `charts.monthly_activity` missing.

- [ ] **Step 3: Implement**

Add to `AdminDashboardService`:

```php
/**
 * @return array<int, array{label:string,postings:int,events:int,mentorship_requests:int}>
 */
private function monthlyActivityTrend(int $months = 6): array
{
    $start = now()->startOfMonth()->subMonths(max($months - 1, 0));

    $series = collect(range(0, $months - 1))
        ->mapWithKeys(function (int $offset) use ($start): array {
            $month = $start->copy()->addMonths($offset);

            return [
                $month->format('Y-m') => [
                    'label' => $month->format('M Y'),
                    'postings' => 0,
                    'events' => 0,
                    'mentorship_requests' => 0,
                ],
            ];
        });

    $buckets = [
        'postings' => Posting::query(),
        'events' => Event::query(),
        'mentorship_requests' => MentorshipRequest::query(),
    ];

    foreach ($buckets as $key => $query) {
        $query
            ->where('created_at', '>=', $start)
            ->get(['created_at'])
            ->each(function (Model $model) use (&$series, $key): void {
                $monthKey = $model->created_at?->format('Y-m');

                if ($monthKey === null || ! $series->has($monthKey)) {
                    return;
                }

                $month = $series->get($monthKey);
                $month[$key]++;
                $series->put($monthKey, $month);
            });
    }

    return $series->values()->all();
}
```

In `dashboardData()`, extend `charts`:

```php
'charts' => [
    'user_registrations' => $this->userRegistrationTrend(),
    'monthly_activity' => $this->monthlyActivityTrend(),
],
```

- [ ] **Step 4: Run tests to verify pass**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: all pass (4 tests).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 4: Engagement analytics (daily series, by-action, active alumni)

**Files:**
- Modify: `app/Services/AdminDashboardService.php`
- Test: `tests/Feature/Admin/DashboardTest.php`

**Interfaces:**
- Produces `charts.engagement_daily`: 30 entries oldest→newest, `['label' => 'Jun 06', 'points' => int]` (label format `M d`, e.g. `Jun 06`).
- Produces `engagement.points_by_action`: `[['action' => string, 'points' => int], ...]` ordered by points desc.
- Produces `engagement.active_alumni_30d`: int (distinct alumni with points in last 30 days, `awarded_on >= today - 29 days`).

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Admin/DashboardTest.php`:

```php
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
```

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php --filter="engagement analytics"`
Expected: FAIL — `charts.engagement_daily` missing.

- [ ] **Step 3: Implement**

Add to `AdminDashboardService`:

```php
/**
 * @return array<int, array{label:string,points:int}>
 */
private function engagementDailyTrend(int $days = 30): array
{
    $start = now()->subDays(max($days - 1, 0))->startOfDay();

    $series = collect(range(0, $days - 1))
        ->mapWithKeys(function (int $offset) use ($start): array {
            $day = $start->copy()->addDays($offset);

            return [
                $day->toDateString() => [
                    'label' => $day->format('M d'),
                    'points' => 0,
                ],
            ];
        });

    $this->alumniPointsQuery()
        ->where('awarded_on', '>=', $start->toDateString())
        ->select('awarded_on')
        ->selectRaw('SUM(points) as total_points')
        ->groupBy('awarded_on')
        ->get()
        ->each(function (PointsLog $pointsLog) use (&$series): void {
            $key = $pointsLog->awarded_on instanceof \DateTimeInterface
                ? $pointsLog->awarded_on->format('Y-m-d')
                : (string) $pointsLog->awarded_on;

            if (! $series->has($key)) {
                return;
            }

            $day = $series->get($key);
            $day['points'] = (int) $pointsLog->total_points;
            $series->put($key, $day);
        });

    return $series->values()->all();
}

/**
 * @return array<int, array{action:string,points:int}>
 */
private function pointsByAction(): array
{
    return $this->alumniPointsQuery()
        ->select('action')
        ->selectRaw('SUM(points) as total_points')
        ->groupBy('action')
        ->orderByDesc(DB::raw('SUM(points)'))
        ->get()
        ->map(fn (PointsLog $pointsLog): array => [
            'action' => (string) $pointsLog->action,
            'points' => (int) $pointsLog->total_points,
        ])
        ->all();
}

private function activeAlumniLast30Days(): int
{
    return $this->alumniPointsQuery()
        ->where('awarded_on', '>=', now()->subDays(29)->toDateString())
        ->distinct('user_id')
        ->count('user_id');
}
```

Check `PointsLog` casts: if `awarded_on` is cast to `date`, the instanceof branch handles it; otherwise the string branch does.

Wire into `dashboardData()`:

```php
'engagement' => [
    'total_points' => (int) $this->alumniPointsQuery()->sum('points'),
    'points_today' => /* existing */,
    'points_this_week' => /* existing */,
    'top_contributors' => $this->topContributors(),
    'points_by_action' => $this->pointsByAction(),
    'active_alumni_30d' => $this->activeAlumniLast30Days(),
],
'charts' => [
    'user_registrations' => $this->userRegistrationTrend(),
    'monthly_activity' => $this->monthlyActivityTrend(),
    'engagement_daily' => $this->engagementDailyTrend(),
],
```

(Keep the existing `points_today` / `points_this_week` expressions exactly as they are.)

- [ ] **Step 4: Run tests to verify pass**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: all pass (5 tests).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 5: Rates (`rates` payload key)

**Files:**
- Modify: `app/Services/AdminDashboardService.php`
- Test: `tests/Feature/Admin/DashboardTest.php`

**Interfaces:**
- Produces payload key `rates`, all `float|null` (percent, 1 decimal; `null` when denominator 0):

```php
'rates' => [
    'mentorship_acceptance' => float|null, // (accepted + completion_pending + completed) / (total - pending)
    'posting_approval' => float|null,      // approved / (approved + rejected)
    'event_fill' => float|null,            // registrations on capped published events / total capacity
    'email_verification' => float|null,    // verified users / total users
],
```

- [ ] **Step 1: Write the failing test**

Append to `tests/Feature/Admin/DashboardTest.php`:

```php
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
        ->where('rates.posting_approval', 50.0)
        ->where('rates.mentorship_acceptance', 50.0)
        ->where('rates.event_fill', 25.0)
        ->where('rates.email_verification', 75.0));
});

test('admin dashboard rates are null with no data', function () {
    $admin = User::factory()->create([
        'role' => UserRole::Admin->value,
        'status' => UserStatus::Active->value,
        'email_verified_at' => null,
    ]);

    $response = $this->actingAs($admin)->get(route('admin.dashboard'));

    $response->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('admin/Dashboard')
        ->where('rates.posting_approval', null)
        ->where('rates.mentorship_acceptance', null)
        ->where('rates.event_fill', null)
        ->where('rates.email_verification', 0.0));
});
```

(Second test: one unverified admin exists, so email_verification is 0.0, not null; every other denominator is 0 → null.)

- [ ] **Step 2: Run test to verify it fails**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php --filter="rate"`
Expected: FAIL — `rates` prop missing.

- [ ] **Step 3: Implement**

Add to `AdminDashboardService`:

```php
private function percentage(int|float $numerator, int|float $denominator): ?float
{
    if ($denominator <= 0) {
        return null;
    }

    return round($numerator / $denominator * 100, 1);
}

/**
 * @param  array<string, int>  $mentorshipStatusCounts
 * @param  array<string, int>  $postingStatusCounts
 * @return array{mentorship_acceptance:float|null,posting_approval:float|null,event_fill:float|null,email_verification:float|null}
 */
private function rates(array $mentorshipStatusCounts, array $postingStatusCounts): array
{
    $mentorshipDecided = array_sum($mentorshipStatusCounts) - $mentorshipStatusCounts['pending'];
    $mentorshipAccepted = $mentorshipStatusCounts['accepted']
        + $mentorshipStatusCounts['completion_pending']
        + $mentorshipStatusCounts['completed'];

    $postingDecided = $postingStatusCounts[PostingStatus::Approved->value]
        + $postingStatusCounts[PostingStatus::Rejected->value];

    $cappedEvents = Event::query()
        ->where('status', EventStatus::Published->value)
        ->whereNotNull('capacity')
        ->where('capacity', '>', 0)
        ->withCount('registrations')
        ->get();

    return [
        'mentorship_acceptance' => $this->percentage($mentorshipAccepted, $mentorshipDecided),
        'posting_approval' => $this->percentage($postingStatusCounts[PostingStatus::Approved->value], $postingDecided),
        'event_fill' => $this->percentage(
            $cappedEvents->sum('registrations_count'),
            (int) $cappedEvents->sum('capacity'),
        ),
        'email_verification' => $this->percentage(
            User::query()->whereNotNull('email_verified_at')->count(),
            User::query()->count(),
        ),
    ];
}
```

In `dashboardData()` add `'rates' => $this->rates($mentorshipStatusCounts, $postingStatusCounts),` after `'growth'`. Both count arrays already exist as locals at the top of `dashboardData()`.

Optional dedupe (do it): the `$fullEvents` computation earlier in `dashboardData()` uses the same capped-events query — reuse a single `$cappedEvents` collection for both `full_events` and `event_fill` by computing it once in `dashboardData()` and passing it into `rates()` as a third parameter `Collection $cappedEvents`.

- [ ] **Step 4: Run tests to verify pass**

Run: `php artisan test tests/Feature/Admin/DashboardTest.php`
Expected: all pass (7 tests).

Run: `composer run lint && php artisan test`
Expected: clean lint; full suite green (backend work complete).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 6: ApexCharts dependency + `ApexChart.vue` wrapper

**Files:**
- Modify: `package.json` (via npm install)
- Create: `resources/js/components/ApexChart.vue`

**Interfaces:**
- Produces component `ApexChart` with props:

```ts
{
    type: 'area' | 'line' | 'bar' | 'radialBar';
    series: ApexAxisChartSeries | ApexNonAxisChartSeries;
    options?: ApexOptions;   // merged over theme defaults
    height?: number | string; // default 280
}
```

- [ ] **Step 1: Install**

Run: `npm install apexcharts vue3-apexcharts`
Expected: both added to `dependencies` in `package.json`.

- [ ] **Step 2: Create the wrapper**

Create `resources/js/components/ApexChart.vue`:

```vue
<script setup lang="ts">
import type { ApexOptions } from 'apexcharts';
import { computed } from 'vue';
import VueApexCharts from 'vue3-apexcharts';
import { useAppearance } from '@/composables/useAppearance';

const props = withDefaults(
    defineProps<{
        type: 'area' | 'line' | 'bar' | 'radialBar';
        series: ApexOptions['series'];
        options?: ApexOptions;
        height?: number | string;
    }>(),
    {
        options: () => ({}),
        height: 280,
    },
);

const { resolvedAppearance } = useAppearance();

const themedOptions = computed<ApexOptions>(() => {
    const dark = resolvedAppearance.value === 'dark';
    const mutedColor = dark ? '#94a3b8' : '#64748b';
    const gridColor = dark ? 'rgba(148, 163, 184, 0.15)' : 'rgba(100, 116, 139, 0.15)';

    const defaults: ApexOptions = {
        chart: {
            background: 'transparent',
            toolbar: { show: false },
            fontFamily: 'inherit',
        },
        theme: { mode: dark ? 'dark' : 'light' },
        grid: { borderColor: gridColor },
        dataLabels: { enabled: false },
        stroke: { curve: 'smooth', width: 2.5 },
        xaxis: {
            labels: { style: { colors: mutedColor } },
            axisBorder: { show: false },
            axisTicks: { show: false },
        },
        yaxis: { labels: { style: { colors: mutedColor } } },
        legend: { labels: { colors: mutedColor } },
        tooltip: { theme: dark ? 'dark' : 'light' },
    };

    return {
        ...defaults,
        ...props.options,
        chart: { ...defaults.chart, ...props.options.chart, type: props.type },
        xaxis: { ...defaults.xaxis, ...props.options.xaxis },
    };
});
</script>

<template>
    <VueApexCharts
        :key="resolvedAppearance"
        :type="type"
        :height="height"
        :series="series"
        :options="themedOptions"
    />
</template>
```

The `:key="resolvedAppearance"` forces a clean re-render on theme toggle (ApexCharts theme updates via reactive options are unreliable).

- [ ] **Step 3: Verify types**

Run: `npm run types:check`
Expected: pass. If `vue3-apexcharts` lacks bundled types causing an error, add a `resources/js/types/vue3-apexcharts.d.ts` shim:

```ts
declare module 'vue3-apexcharts' {
    import type { Component } from 'vue';
    const VueApexCharts: Component;
    export default VueApexCharts;
}
```

- [ ] **Step 4: STOP — leave uncommitted (user commits)**

---

### Task 7: Reorganize `Dashboard.vue`

**Files:**
- Modify: `resources/js/pages/admin/Dashboard.vue`

**Interfaces:**
- Consumes: `ApexChart` component (Task 6); payload keys `growth`, `rates`, `charts.monthly_activity`, `charts.engagement_daily`, `engagement.points_by_action`, `engagement.active_alumni_30d` (Tasks 2–5) plus all existing props.

- [ ] **Step 1: Extend prop types**

In the `defineProps` block add/extend:

```ts
type GrowthMetric = { value: number; change_pct: number | null };

// added to props:
growth: {
    new_users: GrowthMetric;
    new_postings: GrowthMetric;
    new_events: GrowthMetric;
    new_mentorship_requests: GrowthMetric;
};
rates: {
    mentorship_acceptance: number | null;
    posting_approval: number | null;
    event_fill: number | null;
    email_verification: number | null;
};
```

Extend existing types:

```ts
type MonthlyActivityPoint = {
    label: string;
    postings: number;
    events: number;
    mentorship_requests: number;
};

type EngagementDailyPoint = { label: string; points: number };

// charts becomes:
charts: {
    user_registrations: UserRegistrationPoint[];
    monthly_activity: MonthlyActivityPoint[];
    engagement_daily: EngagementDailyPoint[];
};

// engagement gains:
points_by_action: { action: string; points: number }[];
active_alumni_30d: number;
```

- [ ] **Step 2: Build chart series computeds**

```ts
import ApexChart from '@/components/ApexChart.vue';

const registrationSeries = computed(() => [
    {
        name: 'Registrations',
        data: props.charts.user_registrations.map((point) => point.total),
    },
]);
const registrationCategories = computed(() =>
    props.charts.user_registrations.map((point) => point.label),
);

const engagementSeries = computed(() => [
    {
        name: 'Points awarded',
        data: props.charts.engagement_daily.map((point) => point.points),
    },
]);
const engagementCategories = computed(() =>
    props.charts.engagement_daily.map((point) => point.label),
);

const activitySeries = computed(() => [
    { name: 'Postings', data: props.charts.monthly_activity.map((p) => p.postings) },
    { name: 'Events', data: props.charts.monthly_activity.map((p) => p.events) },
    { name: 'Mentorship', data: props.charts.monthly_activity.map((p) => p.mentorship_requests) },
]);
const activityCategories = computed(() =>
    props.charts.monthly_activity.map((point) => point.label),
);

const rateCards = computed(() => [
    { label: 'Mentorship acceptance', value: props.rates.mentorship_acceptance },
    { label: 'Posting approval', value: props.rates.posting_approval },
    { label: 'Event fill', value: props.rates.event_fill },
    { label: 'Email verification', value: props.rates.email_verification },
]);

const growthCards = computed(() => [
    { label: 'New users this month', metric: props.growth.new_users, icon: Users },
    { label: 'New postings', metric: props.growth.new_postings, icon: BriefcaseBusiness },
    { label: 'New events', metric: props.growth.new_events, icon: CalendarDays },
    { label: 'New mentorship requests', metric: props.growth.new_mentorship_requests, icon: MessageCircle },
]);

const formatAction = (action: string) =>
    action.replaceAll('_', ' ').replace(/^\w/, (c) => c.toUpperCase());
```

- [ ] **Step 3: Rebuild template sections**

New order (keep the page's existing card/badge styling conventions — `rounded-lg border border-border bg-card p-4/p-6`, `text-muted-foreground`, etc.):

1. **Growth cards** — 4-col grid (`grid gap-4 sm:grid-cols-2 xl:grid-cols-4`). Each card: icon, label, big value, delta badge:

```html
<div v-for="card in growthCards" :key="card.label" class="rounded-lg border border-border bg-card p-5">
    <div class="flex items-center justify-between">
        <span class="rounded-md bg-primary/10 p-2">
            <component :is="card.icon" class="size-5 text-primary" />
        </span>
        <Badge
            v-if="card.metric.change_pct !== null"
            :class="card.metric.change_pct >= 0
                ? 'bg-success/10 text-success'
                : 'bg-destructive/10 text-destructive'"
            variant="secondary"
        >
            {{ card.metric.change_pct >= 0 ? '↑' : '↓' }}
            {{ Math.abs(card.metric.change_pct) }}%
        </Badge>
        <Badge v-else-if="card.metric.value > 0" variant="secondary">New</Badge>
    </div>
    <p class="mt-4 text-3xl font-semibold text-foreground">{{ card.metric.value }}</p>
    <p class="mt-1 text-sm font-medium text-muted-foreground">{{ card.label }}</p>
</div>
```

2. **Needs-attention cards** — reuse the EXISTING summary-card markup (pending users, pending postings, upcoming events, open mentorship requests) but compact (smaller value text), keeping the existing links to approval pages if present.

3. **Chart row 1** — 2-col grid (`grid gap-4 xl:grid-cols-2`), each in a card with a heading:
   - "User registrations (6 months)": `<ApexChart type="area" :series="registrationSeries" :options="{ xaxis: { categories: registrationCategories } }" />` — DELETE the old hand-rolled div-bar chart block entirely (including its `Math.max` normalization computed).
   - "Engagement points (30 days)": `<ApexChart type="line" :series="engagementSeries" :options="{ xaxis: { categories: engagementCategories, tickAmount: 6 } }" />`

4. **Chart row 2** — 2-col grid:
   - "Platform activity (6 months)": `<ApexChart type="bar" :series="activitySeries" :options="{ xaxis: { categories: activityCategories }, plotOptions: { bar: { columnWidth: '60%', borderRadius: 3 } } }" />`
   - "Health rates" card: 2×2 grid of radial gauges:

```html
<div class="grid grid-cols-2 gap-2">
    <div v-for="rate in rateCards" :key="rate.label" class="flex flex-col items-center">
        <ApexChart
            type="radialBar"
            :height="140"
            :series="[rate.value ?? 0]"
            :options="{
                plotOptions: {
                    radialBar: {
                        hollow: { size: '55%' },
                        dataLabels: {
                            name: { show: false },
                            value: { fontSize: '14px', offsetY: 5 },
                        },
                    },
                },
                labels: [rate.label],
            }"
        />
        <p class="text-center text-xs font-medium text-muted-foreground">
            {{ rate.label }}
            <span v-if="rate.value === null" class="block">No data yet</span>
        </p>
    </div>
</div>
```

5. **Engagement breakdown row** — 2-col grid:
   - "Points by activity" card: horizontal list, one row per `points_by_action` entry with `formatAction(entry.action)`, a proportional Tailwind width bar (`:style="{ width: (entry.points / maxActionPoints) * 100 + '%' }"` where `maxActionPoints = computed(() => Math.max(...props.engagement.points_by_action.map((e) => e.points), 1))`), and the point value. Empty state: "No engagement recorded yet."
   - Stats card: `active_alumni_30d`, `points_today`, `points_this_week`, `total_points` as a 2×2 mini-grid.

6. **Keep unchanged:** top contributors card, recent users/postings/mentorship tables/lists.

- [ ] **Step 4: Verify frontend**

Run: `npm run lint && npm run format && npm run types:check`
Expected: all pass.

Run: `npm run build`
Expected: build succeeds (ApexCharts bundles in).

- [ ] **Step 5: STOP — leave uncommitted (user commits)**

---

### Task 8: Full verification

**Files:** none (verification only)

- [ ] **Step 1: Full CI check**

Run: `composer run ci:check`
Expected: Pint clean, types pass, full test suite green (259+ tests).

- [ ] **Step 2: Manual smoke test**

Start `composer run dev`, log in as admin (seeded via `DemoSeeder` if needs data: `php artisan db:seed --class=DemoSeeder`), open `/admin/dashboard`:
- Growth cards render with badges.
- All three ApexCharts render; radial gauges show percentages.
- Toggle dark mode in settings → charts re-render with dark theme.
- No console errors.

- [ ] **Step 3: Report to user for commit**

Summarize changed files; user reviews and commits.
