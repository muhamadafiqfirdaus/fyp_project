# UI Redesign — "Clean Institutional"

**Date:** 2026-07-04
**Status:** Approved design, pending implementation plan
**Scope:** Presentational redesign of the whole app (all ~30 pages). No route, controller, or data changes.

## Goal

The current UI reads as "vibe coded": a stock shadcn blue theme (`--primary #2563eb`) fighting a red accent (`--accent #dc2626`), display fonts (Satoshi/Manrope) that are declared but never loaded so they fall back to system, inconsistent per-page layouts, hand-rolled stat/status boxes duplicated across pages, and decorative icons sprinkled without a rule.

Redesign to a **clean institutional** look: one MMU navy brand color, a warm amber accent (no clash), calm neutrals, a real loaded webfont, strong type hierarchy, generous whitespace, restrained iconography, and a small set of shared components so every page speaks one design language.

## Decisions (locked)

- **Direction:** Clean institutional (professional, MMU-branded, restrained).
- **Scope:** Foundation + all pages. Build tokens/components first, then sweep every page.
- **Brand color:** MMU navy `#1e3a8a` primary, amber `#f59e0b` accent.
- **Dark mode:** Keep (infra already exists via `appearance` cookie + `.dark`).
- **Font:** Instrument Sans, loaded via `@fontsource-variable/instrument-sans` (replaces unloaded Satoshi/Manrope).

## Phase 1 — Design foundation

### 1.1 Design tokens (`resources/css/app.css`)

Rewrite `:root` and `.dark` custom properties. Target values (light mode):

| Token | Current | New | Rationale |
|---|---|---|---|
| `--primary` | `#2563eb` | `#1e3a8a` | Navy, institutional, less generic |
| `--primary-foreground` | `#ffffff` | `#ffffff` | unchanged |
| `--accent` | `#dc2626` (red) | `#f59e0b` (amber) | Removes blue+red clash |
| `--accent-foreground` | `#ffffff` | `#1f2937` | Legible on amber |
| `--background` | `#f3f7fb` | `#f8fafc` | Calmer, less blue-tinted |
| `--secondary` | `#dff4ff` | `#eef2f7` (neutral) | Stop tinting everything cyan |
| `--ring` | `#2563eb` | `#1e3a8a` | Match primary |
| `--radius` | `0.5rem` | `0.625rem` | Softer, consistent |

Add **semantic status tokens** (light + dark), so priority/status coloring stops being ad-hoc per page:

- `--success` / `--success-foreground` (green)
- `--warning` / `--warning-foreground` (amber)
- `--info` / `--info-foreground` (blue)
- `--danger` reuses existing `--destructive`

Register these in the `@theme inline` block as `--color-success`, `--color-warning`, `--color-info` so Tailwind utilities (`bg-success`, `text-warning`, etc.) resolve.

Dark mode: derive matching navy/amber/status values that keep AA contrast on the dark `--card #182033` surfaces.

### 1.2 Font loading

- Add `@fontsource-variable/instrument-sans` dependency.
- Import it in `resources/js/app.ts` (or CSS `@import`).
- Update `--font-sans` in `app.css` to lead with `'Instrument Sans'` and drop the never-loaded `'Satoshi'`/`'Manrope'` references.

### 1.3 Shared components (`resources/js/components/ui/` or a new `resources/js/components/patterns/`)

Small reusable set to replace duplicated markup and enforce consistency:

- **`PageHeader.vue`** — props: `eyebrow`, `title`, `subtitle`; `actions` slot. Replaces the copy-pasted header `<section>` in dashboards and index pages.
- **`StatCard.vue`** — props: `label`, `value`, optional `icon`, optional `hint`. Replaces the ~20 hand-rolled `rounded-md border p-3` stat boxes.
- **`SectionCard.vue`** — props: `title`, optional `description`, optional `linkHref` + `linkLabel`; default slot for body. Wraps the repeated `surface-card` + header-row pattern.
- **`StatusBadge.vue`** — props: `status` or `priority`; maps to semantic token classes in one place. Replaces `priorityClass()` helpers and inline `border px-2 py-0.5` pills across pages.
- **`EmptyState.vue`** — props: `message`, optional `icon`. Unifies the "No X yet" dashed boxes.

**Icon rule:** one icon per nav item and per card header maximum — no decorative sprinkles. Define a fixed domain→icon map (mentorship → `MessageCircle`, jobs → `Briefcase`, events → `Calendar`, engagement → `Award`, etc.) referenced everywhere so icon choice is consistent, not random.

### 1.4 Layout / spacing conventions

- Standard page container: consistent padding (`p-6`) and one vertical rhythm (`gap-6`).
- One card padding value (`p-6`) instead of the current mix of `p-3`/`p-4`/`p-5`/`p-6`.
- Tighter type scale: fewer distinct sizes, clear h1 / h2 / label / body steps.
- Sidebar and header restyled to the navy brand (active item = navy, hover = neutral).

## Phase 2 — Rollout to all pages

Apply tokens + shared components page-by-page, grouped by role so each group can be verified independently:

1. **Shared/layout:** `AppSidebar`, `AppHeader`, `AppLogo`, `AppShell`, breadcrumb.
2. **Dashboards:** `Dashboard.vue` (alumni/student/employer branches), `admin/Dashboard.vue`.
3. **Alumni:** `alumni/Directory.vue`, `alumni/Show.vue`, `alumni/Engagement.vue`.
4. **Postings/Employer:** `postings/Index`, `postings/Show`, `employer/Postings`, `employer/CreatePosting`.
5. **Events:** `events/Index`, `events/Show`, `admin/Events`.
6. **Mentorship & Messages:** `mentorship/Index`, `mentorship/Messages`, `messages/Index`.
7. **Admin:** `admin/UserApprovals`, `admin/PostingApprovals`, `admin/Mentorship`.
8. **Auth & Settings:** `auth/*`, `settings/*`, `Home.vue`.

Each page: swap duplicated blocks for shared components, apply spacing conventions, remove decorative icons, verify status/priority coloring uses `StatusBadge`.

## What this redesign is NOT

- No changes to routes, controllers, services, models, or Inertia props.
- No new features or data.
- No landing-page/cinematic scroll effects (wrong fit for a dashboard app).
- No unrelated refactors beyond extracting the shared presentational components.

## Verification

Purely presentational, so existing Pest feature tests (which assert Inertia component names + props, not markup) stay green. After each phase / role group:

- `npm run build`
- `npm run lint`
- `npm run types:check`

Full check before finishing: `composer run ci:check`.

## Risks

- **Dark-mode contrast:** navy + amber must stay AA-legible on dark surfaces — verify both modes per page.
- **Wayfinder helpers:** keep using generated route/action helpers, not hardcoded URLs, when touching `Link` targets.
- **Scope creep:** resist redesigning data/flows; presentational only.
