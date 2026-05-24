# Claude Continuation Notes

This file is a handoff note for continuing work in
`C:\Users\acer\Herd\fyp_project`.

## Current Context

- Repository: Laravel 13 + Inertia + Vue 3 application.
- Backend code: `app/`, `routes/`, `config/`, `database/`.
- Frontend code: `resources/js/`, with pages, components, layouts,
  composables, and types.
- Shared CSS: `resources/css/app.css`.
- Tests: `tests/Feature` and `tests/Unit`.
- Generated Wayfinder helpers may appear under `resources/js/routes/` and
  `resources/js/actions/`; treat them as generated output.

## Important Working Rules

- Read the relevant current files before editing. Do not rely only on old
  context.
- Preserve the existing Laravel/Inertia/Vue stack unless the user explicitly
  asks for an architecture change.
- Keep edits scoped to the requested feature or bug.
- Do not revert unrelated user changes.
- For UI work, follow existing components, layouts, spacing, and design
  patterns before introducing new abstractions.
- Use concise imperative commit messages if committing, for example:
  `Add employer posting approval filters`.

## Verification Required Before Handoff

After making code, UI, or instruction changes, run:

```powershell
npm run build
php artisan test
composer run ci:check
```

Useful narrower checks:

```powershell
composer test
npm run lint
npm run format
php artisan test tests/Feature/Mentorship/MentorshipTest.php
```

Notes:

- `composer test` can fail at Pint before backend tests. Treat formatting-gate
  failures separately from runtime or test regressions.
- Feature tests use Pest with Laravel integration and in-memory SQLite through
  `phpunit.xml`.

## Repo-Specific Pointers

- Shared authenticated shell chrome has lived in
  `resources/js/layouts/AppLayout.vue`.
- Auth shell entrypoint has lived in
  `resources/js/layouts/auth/AuthSimpleLayout.vue`.
- Student-facing alumni list surface has lived in
  `resources/js/pages/alumni/Directory.vue`.
- Auth/login behavior has involved:
  - `app/Providers/FortifyServiceProvider.php`
  - `resources/js/pages/auth/Login.vue`
  - `tests/Feature/Auth/AuthenticationTest.php`
- Screenshot-driven cleanup work previously touched:
  - `resources/js/pages/postings/Index.vue`
  - `resources/js/components/AppLogo.vue`
  - `resources/js/components/AppSidebarHeader.vue`

Re-check these paths before changing them because the app may have moved on.

## User Preference

The user prefers direct, repo-grounded implementation. If they provide an
exact error string, screenshot, or file path, investigate that specific path
first before widening the scope. For report/documentation requests, convert
verified repo findings into concise paragraph prose.

