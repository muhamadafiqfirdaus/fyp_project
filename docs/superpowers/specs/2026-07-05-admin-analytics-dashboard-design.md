# Admin Analytics Dashboard v2 — Design

**Date:** 2026-07-05
**Goal:** Make the admin dashboard feel like a real analytics dashboard for the FYP demo: proper charts, growth indicators, and rate metrics instead of raw counts only.

## Decisions

- **Chart library:** ApexCharts (`apexcharts` + `vue3-apexcharts`).
- **Layout:** Single reorganized `/admin/dashboard` page (no separate analytics page).
- **Metrics chosen:** growth trends, engagement over time, rates & funnel. (Distribution donuts explicitly excluded.)

## 1. Backend

### New `app/Services/AdminDashboardService.php`

Move all data-assembly logic out of `App\Http\Controllers\Admin\DashboardController` into the service (matches existing `AlumniDashboardService` / `StudentDashboardService` / `EmployerDashboardService` pattern). The controller becomes a thin invokable that renders `admin/Dashboard` with the service payload.

### New data (added to the Inertia payload)

**Growth deltas** — each summary card becomes `{ value: int, change_pct: float|null }` comparing the current calendar month against the previous calendar month (created_at based). Metrics:
- new users this month
- new postings this month
- new events this month
- new mentorship requests this month

`change_pct` is `null` when the previous month count is 0 (avoid divide-by-zero; frontend shows "new" badge instead of a percentage). The existing action-oriented summary values (pending_users, pending_postings, upcoming_events, open_mentorship_requests) are kept as a second row of "needs attention" cards.

**Monthly activity trend** — `charts.monthly_activity`: last 6 months, one entry per month `{ label, postings, events, mentorship_requests }`, counting rows created in that month. Same bucketing approach as the existing `userRegistrationTrend()`.

**Engagement over time** — `charts.engagement_daily`: last 30 days, one entry per day `{ label, points }` summed from `PointsLog.awarded_on` (alumni only, consistent with existing `alumniPointsQuery()`). Plus:
- `engagement.points_by_action`: `{ action: string, points: int }[]` grouped by `PointsLog.action`
- `engagement.active_alumni_30d`: distinct alumni user count with any points in the last 30 days

**Rates** — `rates` object, each `float|null` percentage (null when denominator is 0):
- `mentorship_acceptance`: (accepted + completion_pending + completed) / (total − pending)
- `posting_approval`: approved / (approved + rejected)
- `event_fill`: total registrations on capped published events / total capacity of those events
- `email_verification`: users with `email_verified_at` / total users

All existing payload keys stay unchanged except `summary`, which gains the growth-delta shape described above (frontend updated in the same change, so no external compatibility concern).

## 2. Frontend

### Dependencies

`npm i apexcharts vue3-apexcharts`

### New `resources/js/components/ApexChart.vue`

Thin wrapper around `vue3-apexcharts` that injects theme-aware defaults (colors from CSS custom properties, dark/light mode from the `appearance` state, transparent background, consistent font). Charts pass only series + minimal per-chart options.

### `resources/js/pages/admin/Dashboard.vue` reorganized

Top → bottom:
1. **Growth summary cards** (4): value + change badge (green ↑ / red ↓ / neutral "new").
2. **Needs-attention cards** (4): pending users, pending postings, upcoming events, open mentorship requests (existing summary, restyled smaller).
3. **Chart row:** user registrations **area chart** (replaces hand-rolled div bars, same 6-month data) + engagement **30-day line chart**.
4. **Second chart row:** monthly activity **grouped bar chart** (postings / events / mentorship) + **rates panel** (4 cards, each with a small ApexCharts radial gauge + percentage label).
5. **Points by action** horizontal bar list + active-alumni stat.
6. Kept as-is: top contributors, recent users/postings/mentorship lists.

Dark mode: ApexChart wrapper reacts to appearance changes (re-render options on toggle).

## 3. Testing

- Feature test (`tests/Feature/Admin/DashboardTest.php` — extend existing if present, else create): seed users/postings/events/mentorship/points across two months, assert Inertia props contain new keys with correct values (growth deltas, rates math, daily engagement buckets).
- Edge cases: zero denominators → `null` rates, `null` change_pct; empty PointsLog → empty/zero series.

## Scope

- Backend: `AdminDashboardService` (new), `DashboardController` (slimmed), dashboard feature test.
- Frontend: `Dashboard.vue`, `ApexChart.vue` (new), `package.json`.
- No route, migration, or model changes.

## Out of scope

- Distribution donut charts.
- Separate analytics page.
- Export/reporting, date-range filters.
