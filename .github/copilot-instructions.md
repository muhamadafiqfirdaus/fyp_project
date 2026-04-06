# Copilot Instructions

## Build, test, and lint commands

### Setup and local development
- `composer run setup` - install PHP/Node deps, copy `.env`, generate app key, run migrations, and build assets.
- `composer run dev` - starts Laravel server, queue listener, and Vite dev server together.

### Build
- `npm run build` - production frontend build.
- `npm run build:ssr` - client + SSR build.

### Lint and formatting
- `composer run lint` - Laravel Pint auto-format for PHP.
- `composer run lint:check` - Pint check mode.
- `npm run lint` - ESLint auto-fix.
- `npm run lint:check` - ESLint check mode.
- `npm run format` / `npm run format:check` - Prettier for `resources/`.
- `npm run types:check` - Vue TypeScript type-check.

### Tests
- `composer test` - clears config, runs Pint check, then runs `php artisan test`.
- `php artisan test` - run full backend test suite.
- `php artisan test tests/Feature/Settings/SecurityTest.php` - run a single test file.
- `php artisan test --filter="security page is displayed"` - run a single test by name.
- `.\vendor\bin\pest tests\Feature\Settings\SecurityTest.php` - direct Pest single-file run (Windows).

## High-level architecture

- This is a Laravel 13 + Inertia + Vue 3 TypeScript app. Backend route/controller responses render Inertia pages, and frontend page components live in `resources/js/pages/**`.
- Auth is implemented via Laravel Fortify, but Fortify views are mapped to Inertia pages in `app/Providers/FortifyServiceProvider.php` (e.g., `auth/Login`, `auth/Register`, `auth/TwoFactorChallenge`).
- Global app middleware and aliases are configured in `bootstrap/app.php` (not `Http/Kernel.php`), including custom aliases:
  - `role` -> `App\Http\Middleware\CheckRole`
  - `status` -> `App\Http\Middleware\CheckUserStatus`
- Route organization is split:
  - `routes/web.php` for home/dashboard shell routes
  - `routes/settings.php` for profile/security/appearance routes
- Shared Inertia props are centralized in `app/Http/Middleware/HandleInertiaRequests.php` (`auth.user`, `name`, and `sidebarOpen`).
- Frontend layout selection is centralized in `resources/js/app.ts` and depends on Inertia page name prefixes:
  - `Welcome` -> no layout
  - `auth/*` -> `AuthLayout`
  - `settings/*` -> `[AppLayout, SettingsLayout]`
  - everything else -> `AppLayout`

## Key repository-specific conventions

- **Use enums for user role/status**: `App\Enums\UserRole` and `App\Enums\UserStatus` are cast on `App\Models\User`.
- **Status-gated access is expected**: protected routes (e.g., dashboard) use `status:active`; `CheckUserStatus` logs users out and redirects with an auth error when status is not allowed.
- **Fortify feature-flag awareness in tests**: tests call `skipUnlessFortifyHas(...)` (defined in `tests/TestCase.php`) before feature-dependent assertions.
- **Feature tests use RefreshDatabase by default**: configured globally in `tests/Pest.php` for `tests/Feature`.
- **Testing DB is SQLite in-memory**: set in `phpunit.xml`, regardless of local dev database settings.
- **Wayfinder-generated route/action helpers are the frontend source of truth**:
  - route helpers in `resources/js/routes/**`
  - controller action helpers in `resources/js/actions/**`
  - Vite/Wayfinder plugin generates/updates these artifacts during dev/build; prefer using these helpers over hardcoded URLs in Vue components.
- **Model metadata uses PHP attributes** in places such as `App\Models\User` (`#[Fillable(...)]`, `#[Hidden(...)]`) rather than the traditional `$fillable` / `$hidden` properties.
