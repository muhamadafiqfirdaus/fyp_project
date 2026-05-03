# Digital Alumni Engagement and Networking Platform - Current Plan

## Project Overview

**Student:** Muhamad Afiq Firdaus  
**Course:** CPT6314 FYP 2 - Bachelor of IT (Hons) Information Systems, MMU  
**Supervisor:** Dr. Mohana Muniandy

The platform connects MMU students, alumni, employers, and administrators through
profiles, alumni discovery, mentorship, job and internship postings, events, and
engagement tracking.

## Confirmed Technology Stack

- **Frontend:** Vue 3, TypeScript, Inertia.js, Tailwind CSS
- **Backend:** Laravel 13, PHP 8.3
- **Authentication:** Laravel Fortify
- **Database:** MySQL for local and production-like use
- **Development server:** Laravel Herd
- **Testing:** Pest, Laravel feature tests, ESLint, Prettier, TypeScript checks

## Current Data Model

The original plan used some placeholder table names. The current implementation
uses the following main tables and models:

| Area | Current implementation |
| --- | --- |
| Users | `users`, `UserRole`, `UserStatus` |
| Role profiles | `student_profiles`, `alumni_profiles`, `employer_profiles` |
| Jobs and internships | `postings`, `Posting`, `PostingStatus` |
| Mentorship | `mentorship_requests`, `mentorship_messages` |
| Events | `events`, `event_registrations`, notifications |
| Engagement points | `points_logs`, `PointsLogService` |

## Current Implementation Status

| Module | Status | Notes |
| --- | --- | --- |
| Foundation and configuration | Done | Role/status enums, middleware, MySQL migrations, Fortify integration, and active-user route protection exist. |
| Authentication and approval | Done | Role registration, pending accounts, admin user approval, login, verification, password reset, and two-factor pages are present. |
| Profile management | Partial | Role profile tables, settings pages, profile fields, avatar/company logo handling, and profile update tests exist. Needs final role-specific profile UX review. |
| Alumni directory | Done | Directory and profile show routes/pages exist with tests. Needs final UX polish only. |
| Jobs and internships | Mostly done | Posting create/manage/browse/detail flows exist for employers and alumni. Admin approval, search, type filtering, salary/location fields, company logo, expiry, and renew flow are implemented. |
| Mentorship | Mostly done | Request dashboard, accept/reject, message thread, mentorship messages table, and feature tests exist. Needs final UX and notification review. |
| Events | Mostly done | Admin event management, public event listing/detail, registration, poster/location fields, reminder command, and tests exist. Needs final UX check and attendance/admin reporting decisions. |
| Gamification | Partial | Points logging service and table exist. Badges, user badges, leaderboard, and visible points history are still pending. |
| Admin analytics dashboard | Pending | Admin approval pages exist, but a full analytics dashboard with charts, exports, and engagement metrics is not yet implemented. |
| Shared UI polish | In progress | Top navigation, auth screens, events, mentorship, and postings have received redesign work. Continue module-by-module cleanup. |
| Deployment readiness | Partial | Azure guidance/scripts exist, but production upload/storage, scheduler, queue worker, and environment verification still need final review. |

## Priority Plan

### Priority 1: Stabilize Jobs and Internships

Goal: make the job and internship portal reliable enough for demo and real use.

- Verify expiry migration is present in all environments.
- Keep the three-month vacancy rule: approval sets `expires_at` to three months
  after approval.
- Keep expired postings hidden from public browsing.
- Keep renew flow: employer/alumni can resubmit expired postings for admin
  approval.
- Add a scheduled command for automatic posting expiry instead of relying only
  on controller access.
- Review admin posting approval UX for renewed postings.
- Verify tests around approval, expiry, renewal, filtering, and role access.

### Priority 2: Finish Mentorship UX

Goal: make the alumni and student mentorship sides feel complete.

- Review alumni mentorship dashboard layout.
- Review student request flow and empty states.
- Confirm only accepted mentorships can use messaging.
- Improve message read/status feedback if needed.
- Decide whether notifications should be in-app only or also email-based.
- Add any missing feature tests for rejected/completed requests.

### Priority 3: Finish Event UX and Management

Goal: make event discovery and registration clear.

- Keep poster and event information visually separated on detail pages.
- Keep availability simple without unnecessary progress bars.
- Verify event capacity, duplicate registration prevention, and unregister flow.
- Decide whether admin needs attendance marking after an event.
- Review reminder command behavior and scheduler setup.
- Add admin reporting summary for registrations if needed.

### Priority 4: Build Gamification

Goal: turn the existing points log into a visible engagement feature.

- Define point rules for profile completion, event participation, mentorship,
  and job posting.
- Add `badges` and `user_badges` if badges are still required for FYP scope.
- Build leaderboard page.
- Build user points history page or dashboard widget.
- Show badges/points on relevant profile or dashboard surfaces.
- Add tests for point awarding rules to avoid duplicate awards.

### Priority 5: Build Admin Analytics Dashboard

Goal: give admin a real operating dashboard, not only approval lists.

- Show pending and active users by role.
- Show pending, approved, rejected, and expired postings.
- Show upcoming events and registration counts.
- Show mentorship request counts by status.
- Show engagement totals from `points_logs`.
- Add simple charts only where they help explain the FYP demo.
- Consider CSV export only if time allows.

### Priority 6: Deployment Readiness

Goal: make the project easier to run and deploy without last-minute fixes.

- Verify `.env.example` includes all required production variables.
- Confirm MySQL migrations run cleanly from an empty database.
- Confirm public storage link and upload paths work in production.
- Confirm Laravel scheduler covers reminders and posting expiry.
- Confirm queue worker requirements.
- Run `npm run build`, `php artisan test`, and `composer run ci:check` before
  demos, commits, or deployment.

## Verification Rules

After code, UI, route, migration, or instruction changes:

1. Run `npm run build`.
2. Run `php artisan test`.
3. Run `composer run ci:check`.

For focused backend work, also run the most relevant feature test file, for
example:

```bash
php artisan test tests/Feature/Employer/PostingManagementTest.php
php artisan test tests/Feature/Mentorship/MentorshipTest.php
php artisan test tests/Feature/Events/EventParticipationTest.php
```

## Current Risks and Follow-ups

- Posting expiry exists, but should be moved into a scheduled command for
  consistent background cleanup.
- Gamification is not yet complete beyond points logging.
- Admin analytics is not yet a full dashboard.
- Profile UX should be reviewed role-by-role.
- Production file uploads and public storage need final deployment validation.
- Browser-level UI checks should be done after each major redesign pass.

## Updated Success Criteria

### Core Functionality

- Users can register and login with role-based access.
- Admin can approve or reject user registrations.
- Students, alumni, and employers can manage relevant profile data.
- Students and alumni can browse alumni directory entries.
- Employers and alumni can post jobs or internships.
- Admin approval is required before postings become public.
- Approved postings expire after three months.
- Expired postings can be renewed by the owner and reviewed again by admin.
- Mentorship requests and messages work end to end.
- Events can be created, browsed, and joined.
- Points, badges, and leaderboard are visible if gamification remains in scope.
- Admin can see operational analytics for users, postings, events, mentorship,
  and engagement.

### Technical Requirements

- Role and status middleware protect restricted routes.
- Server-side validation exists for all forms that mutate data.
- Uploads are validated and stored through configured Laravel disks.
- Feature tests cover role access, approval flows, posting expiry, mentorship,
  and events.
- Frontend build, backend tests, and local CI checks pass before handoff.

### User Experience

- Navigation is clear for each role.
- Important actions have visible success and error feedback.
- Empty states explain what the user can do next.
- Forms show validation errors clearly.
- Pages are responsive on mobile and desktop.
- UI components use consistent spacing, typography, buttons, and cards.

---

**Plan Created:** 2026-04-05  
**Last Updated:** 2026-05-03  
**Status:** Active progress tracker
