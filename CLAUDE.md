# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

**Digital Alumni Engagement and Networking Platform** for Multimedia University (MMU). A full-stack web app connecting students, alumni, and employers for mentorship, job postings, and professional networking.

**Stack:** Laravel 13 (PHP 8.3) + Vue 3 + TypeScript + Inertia.js + Tailwind CSS 4 + Vite + Pest

## Commands

### Development
```bash
composer run dev      # Start Laravel server, queue listener, and Vite concurrently
composer run setup    # First-time setup: install deps, .env, migrations, build
```

### Testing
```bash
composer test                                           # Lint check + full test suite
php artisan test                                        # Run all tests
php artisan test tests/Feature/Mentorship/MentorshipTest.php  # Single file
php artisan test --filter="test name"                   # By name pattern
```

### Linting & Formatting
```bash
composer run lint       # Auto-fix PHP (Laravel Pint)
composer run lint:check # Check PHP without fixing
npm run lint            # Auto-fix JS/Vue (ESLint)
npm run format          # Format with Prettier
npm run types:check     # TypeScript type checking
composer run ci:check   # Full CI validation (lint + types + tests)
```

### Build
```bash
npm run build      # Production frontend build
npm run build:ssr  # SSR build (client + server)
```

## Architecture

### Multi-Role System
Four roles (`UserRole` enum): `Student`, `Alumni`, `Employer`, `Admin`. Three statuses (`UserStatus` enum): `Pending`, `Active`, `Suspended`. Roles and statuses are cast on the `User` model and enforced by two custom middleware aliases:

- `role:alumni` → `CheckRole` middleware
- `status:active` → `CheckUserStatus` middleware (logs out suspended/pending users)

Route usage: `middleware(['auth', 'verified', 'status:active', 'role:employer'])`

### Inertia.js + Vue Layout System
Layout selection is automatic in [resources/js/app.ts](resources/js/app.ts) based on component name prefix:
- `Welcome*` → no layout
- `auth/*` → `AuthLayout`
- `settings/*` → `[AppLayout, SettingsLayout]` (nested)
- default → `AppLayout`

Shared props (user, sidebar state, app name) are injected via `HandleInertiaRequests` middleware.

### Wayfinder Route Helpers
Wayfinder auto-generates typed route and action helpers during `npm run dev` / `build`:
- `resources/js/routes/**` — route helpers
- `resources/js/actions/**` — action helpers

Always use these in Vue components instead of hardcoded URLs. ESLint ignores these generated files.

### Models & Database
Models use PHP 8.2+ attributes instead of property arrays:
- `#[Fillable([...])]` and `#[Hidden([...])]` at class level

Key models: `User`, `AlumniProfile`, `StudentProfile`, `EmployerProfile`, `Posting`, `MentorshipRequest`, `MentorshipMessage`, `PointsLog`

### Profile Completion
`User::profileCompletion()` returns `{ required, filled, percentage, complete }` with different required fields per role. Exposed via Inertia shared props.

### Core Modules
- **Admin:** User approval/suspension, job posting approval (`app/Http/Controllers/Admin/`)
- **Employer:** Posting CRUD with admin approval workflow (`PostingStatus` enum: pending/approved/rejected/closed)
- **Alumni Directory:** Searchable/filterable directory with role-gated visibility
- **Mentorship:** Request/accept/reject flow with messaging between mentor and mentee
- **Settings:** Profile, security (2FA via Fortify), appearance (dark/light mode via `appearance` cookie)

### Testing Patterns
- Feature tests use `RefreshDatabase` (SQLite in-memory, configured in `phpunit.xml`)
- User creation: `User::factory()->create(['role' => UserRole::Alumni, 'status' => UserStatus::Active])`
- Auth: `$this->actingAs($user)`
- Inertia assertions: `$response->assertInertia(fn (Assert $page) => $page->component('...'))`
- Fortify feature guards: `$this->skipUnlessFortifyHas(Features::twoFactorAuthentication())`

### Authentication
Laravel Fortify handles registration, login, email verification, password reset, and 2FA. Custom `CreateNewUser` action in `app/Actions/Fortify/` sets role from registration form and defaults status to `Pending`.

## Key Files
- [bootstrap/app.php](bootstrap/app.php) — Laravel 13 bootstrap: middleware aliases, route files, exception handling
- [routes/web.php](routes/web.php) — All application routes
- [routes/settings.php](routes/settings.php) — Auth-gated settings routes
- [app/Http/Middleware/HandleInertiaRequests.php](app/Http/Middleware/HandleInertiaRequests.php) — Global Inertia shared props
- [resources/js/app.ts](resources/js/app.ts) — Inertia app init and layout resolver
- [tests/Pest.php](tests/Pest.php) — Global test setup and custom expectations
