# Repository Guidelines

## Project Structure & Module Organization
This repository is a Laravel 13 + Inertia + Vue 3 application. Backend code lives in `app/`, route definitions in `routes/`, configuration in `config/`, and database migrations/seeders/factories in `database/`. Frontend code is under `resources/js/`, organized by `pages/`, `components/`, `layouts/`, `composables/`, and `types/`. Shared styles live in `resources/css/app.css`. Tests are split into `tests/Feature` and `tests/Unit`. Generated Wayfinder helpers may appear in `resources/js/routes/` and `resources/js/actions/`; treat them as generated output.

## Build, Test, and Development Commands
Use `composer run setup` for first-time setup: install PHP and Node dependencies, create `.env`, generate the app key, migrate, and build assets. Use `composer run dev` for local development; it starts the Laravel server, queue listener, and Vite together. Use `npm run build` for a production frontend build and `npm run build:ssr` when SSR output is needed.

After making code, UI, or instruction changes, always run `npm run build`, test the backend, and test the CI/CD checks before handing the work back. Use `php artisan test` for backend verification, and use `composer run ci:check` for the full local CI check unless the user asks for a narrower verification.

Run quality checks before opening a PR:
- `composer test` runs Pint checks and the Laravel test suite.
- `composer run ci:check` runs ESLint, Prettier checks, TypeScript checks, and tests.
- `npm run lint` and `npm run format` auto-fix frontend issues.

## Coding Style & Naming Conventions
Follow `.editorconfig`: UTF-8, LF line endings, and 4-space indentation. Prettier enforces `singleQuote: true`, semicolons, and 80-column wrapping for frontend files. PHP formatting uses Laravel Pint (`pint.json` preset: `laravel`). Vue and TypeScript use ESLint with import ordering and top-level type imports enforced. Keep Vue page and component names in PascalCase (`Dashboard.vue`, `RequestForm.vue`); keep PHP classes and test files in `*Test.php` form.

## Testing Guidelines
Tests use Pest with Laravel integration. Feature tests use `RefreshDatabase` and run against in-memory SQLite via `phpunit.xml`. Add feature coverage for new routes, controllers, and role-based flows; add unit tests for isolated service or model logic. Run a focused file with `php artisan test tests/Feature/Mentorship/MentorshipTest.php`.

## Commit & Pull Request Guidelines
Recent history mixes short lowercase commits and merge commits, so prefer clearer messages going forward: use concise imperative summaries such as `Add employer posting approval filters`. Keep each commit scoped to one change. PRs should include a short description, linked issue if available, test notes, and screenshots for UI changes. Before requesting review, run `composer run ci:check`.

## Security & Configuration Tips
Use `.env.example` as the template for local configuration and never commit secrets. Authentication and role/status checks are central to this app, so validate authorization paths when changing `routes/`, middleware, or admin/employer/alumni flows.
