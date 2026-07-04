# UI Redesign Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Redesign the whole app to a "clean institutional" look — MMU navy brand, amber accent, real webfont, strong hierarchy, and a small set of shared presentational components applied across all ~30 pages.

**Architecture:** Two phases. Phase 1 rewrites the design tokens (`resources/css/app.css`), loads a real font, and builds five shared pattern components. Phase 2 sweeps every page group to consume those tokens/components. Purely presentational — no routes, controllers, services, models, or Inertia props change.

**Tech Stack:** Laravel 13 + Inertia + Vue 3 + TypeScript + Tailwind CSS 4 (`@theme inline` tokens) + shadcn-vue (reka-ui) + class-variance-authority + lucide-vue-next + Vite.

## Global Constraints

- No changes to routes, controllers, services, models, or Inertia props — presentational only.
- Use Wayfinder generated helpers (`@/routes/**`, `@/actions/**`) for `Link` targets, never hardcoded URLs.
- Brand: `--primary #1e3a8a` navy, `--accent #f59e0b` amber. No red accent.
- Keep dark mode working (`.dark` class, `appearance` cookie). Every visual change must be verified in both light and dark.
- Font: Instrument Sans via `@fontsource-variable/instrument-sans`.
- Follow existing shadcn-vue conventions: `cn()` from `@/lib/utils`, `cva` for variants, `data-slot` attributes, `<script setup lang="ts">`.
- After each task: `npm run lint` and `npm run types:check` must pass. After each phase: `npm run build` must succeed.
- Existing Pest tests assert Inertia component names + props (not markup) — they must stay green (`php artisan test`).

---

## Phase 1 — Design Foundation

### Task 1: Rewrite design tokens

**Files:**
- Modify: `resources/css/app.css` (`:root` block lines ~92-127, `.dark` block lines ~129-163, `@theme inline` block lines ~10-62)

**Interfaces:**
- Produces: CSS custom properties `--primary`, `--accent`, `--background`, `--secondary`, `--ring`, `--radius`, plus new `--success`, `--warning`, `--info` (and `-foreground` pairs); Tailwind color utilities `bg-success`, `text-warning`, `bg-info`, etc. via `@theme inline`.

- [ ] **Step 1: Replace the `:root` block** (`resources/css/app.css`)

Replace the existing `:root { ... }` (lines ~92-127) with:

```css
:root {
    --background: #f8fafc;
    --foreground: #0f172a;
    --card: #ffffff;
    --card-foreground: #0f172a;
    --popover: #ffffff;
    --popover-foreground: #0f172a;
    --primary: #1e3a8a;
    --primary-foreground: #ffffff;
    --secondary: #eef2f7;
    --secondary-foreground: #1e293b;
    --muted: #f1f5f9;
    --muted-foreground: #64748b;
    --accent: #f59e0b;
    --accent-foreground: #1f2937;
    --destructive: #b91c1c;
    --destructive-foreground: #ffffff;
    --success: #15803d;
    --success-foreground: #ffffff;
    --warning: #b45309;
    --warning-foreground: #ffffff;
    --info: #1e3a8a;
    --info-foreground: #ffffff;
    --border: #e2e8f0;
    --input: #cbd5e1;
    --ring: #1e3a8a;
    --chart-1: #1e3a8a;
    --chart-2: #0891b2;
    --chart-3: #15803d;
    --chart-4: #f59e0b;
    --chart-5: #7c3aed;
    --radius: 0.625rem;
    --sidebar-background: #ffffff;
    --sidebar-foreground: #0f172a;
    --sidebar-primary: #1e3a8a;
    --sidebar-primary-foreground: #ffffff;
    --sidebar-accent: #eef2f7;
    --sidebar-accent-foreground: #1e293b;
    --sidebar-border: #e2e8f0;
    --sidebar-ring: #1e3a8a;
    --sidebar: #ffffff;
}
```

- [ ] **Step 2: Replace the `.dark` block** (`resources/css/app.css`)

Replace the existing `.dark { ... }` (lines ~129-163) with:

```css
.dark {
    --background: #0b1220;
    --foreground: #f8fafc;
    --card: #131c2e;
    --card-foreground: #f8fafc;
    --popover: #131c2e;
    --popover-foreground: #f8fafc;
    --primary: #93b4f5;
    --primary-foreground: #0b1220;
    --secondary: #1e293b;
    --secondary-foreground: #f8fafc;
    --muted: #1a2436;
    --muted-foreground: #94a3b8;
    --accent: #fbbf24;
    --accent-foreground: #1f2937;
    --destructive: #ef4444;
    --destructive-foreground: #ffffff;
    --success: #4ade80;
    --success-foreground: #0b1220;
    --warning: #fbbf24;
    --warning-foreground: #1f2937;
    --info: #93b4f5;
    --info-foreground: #0b1220;
    --border: #273349;
    --input: #273349;
    --ring: #93b4f5;
    --chart-1: #93b4f5;
    --chart-2: #22d3ee;
    --chart-3: #4ade80;
    --chart-4: #fbbf24;
    --chart-5: #a78bfa;
    --sidebar-background: #131c2e;
    --sidebar-foreground: #f8fafc;
    --sidebar-primary: #93b4f5;
    --sidebar-primary-foreground: #0b1220;
    --sidebar-accent: #1e293b;
    --sidebar-accent-foreground: #f8fafc;
    --sidebar-border: #273349;
    --sidebar-ring: #93b4f5;
    --sidebar: #131c2e;
}
```

- [ ] **Step 3: Register new semantic colors in `@theme inline`** (`resources/css/app.css`)

In the `@theme inline { ... }` block, after the `--color-accent-foreground: var(--accent-foreground);` line (~line 39), add:

```css
    --color-success: var(--success);
    --color-success-foreground: var(--success-foreground);
    --color-warning: var(--warning);
    --color-warning-foreground: var(--warning-foreground);
    --color-info: var(--info);
    --color-info-foreground: var(--info-foreground);
```

- [ ] **Step 4: Verify build and lint**

Run: `npm run build`
Expected: build succeeds, no CSS errors.

Run: `npm run lint`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add resources/css/app.css
git commit -m "style: rewrite design tokens to MMU navy + amber palette"
```

---

### Task 2: Load Instrument Sans webfont

**Files:**
- Modify: `package.json` (add dependency)
- Modify: `resources/js/app.ts:1` (import font)
- Modify: `resources/css/app.css` (`--font-sans` in `@theme inline` ~lines 11-14 and in `@layer utilities` ~lines 85-88)

**Interfaces:**
- Produces: `'Instrument Sans'` rendered as the actual UI font instead of a system fallback.

- [ ] **Step 1: Install the font package**

Run: `npm install @fontsource-variable/instrument-sans`
Expected: package added to `dependencies` in `package.json`.

- [ ] **Step 2: Import the font in `app.ts`** (`resources/js/app.ts`)

Add as the first line of the file:

```ts
import '@fontsource-variable/instrument-sans';
```

- [ ] **Step 3: Update `--font-sans` in `app.css`**

In the `@theme inline` block, replace the `--font-sans:` value (~lines 11-14) with:

```css
    --font-sans:
        'Instrument Sans', ui-sans-serif, system-ui, sans-serif,
        'Apple Color Emoji', 'Segoe UI Emoji', 'Segoe UI Symbol',
        'Noto Color Emoji';
```

Apply the identical replacement to the `--font-sans:` inside `@layer utilities` (~lines 85-88).

- [ ] **Step 4: Verify build, types, lint**

Run: `npm run build`
Expected: succeeds, font asset bundled.

Run: `npm run types:check`
Expected: PASS.

Run: `npm run lint`
Expected: PASS.

- [ ] **Step 5: Commit**

```bash
git add package.json package-lock.json resources/js/app.ts resources/css/app.css
git commit -m "style: load Instrument Sans webfont"
```

---

### Task 3: Build `StatusBadge` component

**Files:**
- Create: `resources/js/components/patterns/StatusBadge.vue`
- Create: `resources/js/components/patterns/statusBadge.ts`

**Interfaces:**
- Consumes: `cn` from `@/lib/utils`, `cva` from `class-variance-authority`.
- Produces: `<StatusBadge :tone="'success' | 'warning' | 'info' | 'danger' | 'neutral'">text</StatusBadge>`, plus `statusTone(value: string): Tone` mapping helper that maps posting/mentorship/priority strings to a tone.

- [ ] **Step 1: Create the variants + mapping file** (`resources/js/components/patterns/statusBadge.ts`)

```ts
import type { VariantProps } from 'class-variance-authority';
import { cva } from 'class-variance-authority';

export const statusBadgeVariants = cva(
    'inline-flex items-center justify-center gap-1 rounded-full border px-2.5 py-0.5 text-xs font-medium w-fit whitespace-nowrap capitalize',
    {
        variants: {
            tone: {
                neutral: 'border-border bg-muted text-muted-foreground',
                info: 'border-transparent bg-info/10 text-info',
                success: 'border-transparent bg-success/10 text-success',
                warning: 'border-transparent bg-warning/10 text-warning',
                danger: 'border-transparent bg-destructive/10 text-destructive',
            },
        },
        defaultVariants: {
            tone: 'neutral',
        },
    },
);

export type StatusBadgeVariants = VariantProps<typeof statusBadgeVariants>;
export type Tone = NonNullable<StatusBadgeVariants['tone']>;

// Maps domain status/priority strings to a visual tone.
export function statusTone(value: string | null | undefined): Tone {
    switch ((value ?? '').toLowerCase()) {
        case 'approved':
        case 'active':
        case 'completed':
        case 'accepted':
        case 'low':
            return 'success';
        case 'pending':
        case 'expiring_soon':
        case 'medium':
            return 'warning';
        case 'rejected':
        case 'expired':
        case 'suspended':
        case 'closed':
        case 'high':
            return 'danger';
        case 'online':
        case 'offline':
            return 'info';
        default:
            return 'neutral';
    }
}
```

- [ ] **Step 2: Create the component** (`resources/js/components/patterns/StatusBadge.vue`)

```vue
<script setup lang="ts">
import type { HTMLAttributes } from 'vue';
import { cn } from '@/lib/utils';
import { statusBadgeVariants, type StatusBadgeVariants } from './statusBadge';

const props = defineProps<{
    tone?: StatusBadgeVariants['tone'];
    class?: HTMLAttributes['class'];
}>();
</script>

<template>
    <span :class="cn(statusBadgeVariants({ tone: props.tone }), props.class)">
        <slot />
    </span>
</template>
```

- [ ] **Step 3: Verify types and lint**

Run: `npm run types:check`
Expected: PASS.

Run: `npm run lint`
Expected: PASS.

- [ ] **Step 4: Commit**

```bash
git add resources/js/components/patterns/StatusBadge.vue resources/js/components/patterns/statusBadge.ts
git commit -m "feat: add StatusBadge pattern component"
```

---

### Task 4: Build `PageHeader`, `StatCard`, `SectionCard`, `EmptyState`

**Files:**
- Create: `resources/js/components/patterns/PageHeader.vue`
- Create: `resources/js/components/patterns/StatCard.vue`
- Create: `resources/js/components/patterns/SectionCard.vue`
- Create: `resources/js/components/patterns/EmptyState.vue`
- Create: `resources/js/components/patterns/index.ts`

**Interfaces:**
- Consumes: `cn` from `@/lib/utils`, `Link` from `@inertiajs/vue3`, lucide icon type.
- Produces:
  - `<PageHeader eyebrow? title subtitle?>` with `#actions` slot.
  - `<StatCard label value :icon? hint?>`.
  - `<SectionCard title description? linkHref? linkLabel?>` with default slot.
  - `<EmptyState message :icon?>`.
  - barrel `index.ts` re-exporting all patterns incl. `StatusBadge`.

- [ ] **Step 1: Create `PageHeader.vue`** (`resources/js/components/patterns/PageHeader.vue`)

```vue
<script setup lang="ts">
defineProps<{
    eyebrow?: string;
    title: string;
    subtitle?: string;
}>();
</script>

<template>
    <section
        class="flex flex-col gap-4 border-b border-border pb-6 lg:flex-row lg:items-end lg:justify-between"
    >
        <div class="min-w-0">
            <p
                v-if="eyebrow"
                class="text-xs font-medium tracking-[0.14em] text-muted-foreground uppercase"
            >
                {{ eyebrow }}
            </p>
            <h1
                class="mt-1 text-2xl font-semibold tracking-tight text-foreground md:text-3xl"
            >
                {{ title }}
            </h1>
            <p v-if="subtitle" class="mt-2 text-sm text-muted-foreground">
                {{ subtitle }}
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <slot name="actions" />
        </div>
    </section>
</template>
```

- [ ] **Step 2: Create `StatCard.vue`** (`resources/js/components/patterns/StatCard.vue`)

```vue
<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    label: string;
    value: string | number;
    icon?: Component;
    hint?: string;
}>();
</script>

<template>
    <div class="rounded-lg border border-border bg-card p-4">
        <div class="flex items-center justify-between gap-2">
            <p class="text-xs font-medium text-muted-foreground">{{ label }}</p>
            <component
                :is="icon"
                v-if="icon"
                class="size-4 shrink-0 text-muted-foreground"
            />
        </div>
        <p class="mt-2 text-2xl font-semibold tracking-tight text-foreground">
            {{ value }}
        </p>
        <p v-if="hint" class="mt-1 text-xs text-muted-foreground">{{ hint }}</p>
    </div>
</template>
```

- [ ] **Step 3: Create `SectionCard.vue`** (`resources/js/components/patterns/SectionCard.vue`)

```vue
<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

defineProps<{
    title: string;
    description?: string;
    linkHref?: string;
    linkLabel?: string;
}>();
</script>

<template>
    <article class="rounded-xl border border-border bg-card p-6 shadow-sm">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="text-base font-semibold text-foreground">
                    {{ title }}
                </h2>
                <p v-if="description" class="mt-1 text-sm text-muted-foreground">
                    {{ description }}
                </p>
            </div>
            <Link
                v-if="linkHref"
                :href="linkHref"
                class="shrink-0 text-sm font-medium text-primary hover:underline"
            >
                {{ linkLabel ?? 'Open' }}
            </Link>
        </div>
        <div class="mt-4">
            <slot />
        </div>
    </article>
</template>
```

- [ ] **Step 4: Create `EmptyState.vue`** (`resources/js/components/patterns/EmptyState.vue`)

```vue
<script setup lang="ts">
import type { Component } from 'vue';

defineProps<{
    message: string;
    icon?: Component;
}>();
</script>

<template>
    <div
        class="flex flex-col items-center gap-2 rounded-lg border border-dashed border-border px-4 py-8 text-center"
    >
        <component
            :is="icon"
            v-if="icon"
            class="size-5 text-muted-foreground"
        />
        <p class="text-sm text-muted-foreground">{{ message }}</p>
    </div>
</template>
```

- [ ] **Step 5: Create the barrel** (`resources/js/components/patterns/index.ts`)

```ts
export { default as PageHeader } from './PageHeader.vue';
export { default as StatCard } from './StatCard.vue';
export { default as SectionCard } from './SectionCard.vue';
export { default as EmptyState } from './EmptyState.vue';
export { default as StatusBadge } from './StatusBadge.vue';
export { statusTone } from './statusBadge';
```

- [ ] **Step 6: Verify types, lint, build**

Run: `npm run types:check`
Expected: PASS.

Run: `npm run lint`
Expected: PASS.

Run: `npm run build`
Expected: succeeds.

- [ ] **Step 7: Commit**

```bash
git add resources/js/components/patterns/
git commit -m "feat: add PageHeader, StatCard, SectionCard, EmptyState patterns"
```

---

### Task 5: Restyle shared layout (sidebar, header, logo, progress bar)

**Files:**
- Modify: `resources/js/app.ts:24` (Inertia progress color)
- Modify: `resources/js/components/AppSidebar.vue` (nav icon consistency — no structural change)
- Review: `resources/js/components/AppLogo.vue`, `resources/js/components/AppLogoIcon.vue`, `resources/js/components/NavMain.vue`, `resources/js/components/NavUser.vue`

**Interfaces:**
- Consumes: tokens from Task 1.
- Produces: navy-branded chrome. Sidebar already binds to `--sidebar-*` tokens, so it recolors automatically; this task fixes the one hardcoded color and confirms nav icons follow the one-icon-per-item rule.

- [ ] **Step 1: Fix hardcoded Inertia progress color** (`resources/js/app.ts`)

Change line ~24:

```ts
    progress: {
        color: '#1e3a8a',
    },
```

- [ ] **Step 2: Confirm sidebar recolors correctly**

Read `resources/js/components/AppSidebar.vue`. Confirm it uses `bg-sidebar`, `border-sidebar-border`, and `NavMain` — no hardcoded hex colors. It binds to `--sidebar-*` tokens (updated in Task 1), so no markup change is needed. If any hardcoded color (`#`, `blue-`, `red-`) is present, replace it with the token utility (`text-primary`, `bg-sidebar-accent`, etc.).

- [ ] **Step 3: Verify build in both themes manually**

Run: `composer run dev` (or `npm run dev`), open the app, toggle appearance light/dark via settings, confirm sidebar/header/active-nav render navy with readable contrast.

Run: `npm run lint` and `npm run types:check`
Expected: PASS.

- [ ] **Step 4: Commit**

```bash
git add resources/js/app.ts resources/js/components/AppSidebar.vue
git commit -m "style: brand app chrome navy"
```

---

## Phase 2 — Page Sweep

Phase 2 applies a fixed set of **transformation rules** to each page group. The rules are the complete spec; each task lists the exact files and runs the same recipe, then verifies.

### Transformation rules (apply to every page in Phase 2)

Import patterns at the top of each `<script setup>`:

```ts
import {
    PageHeader,
    StatCard,
    SectionCard,
    StatusBadge,
    EmptyState,
    statusTone,
} from '@/components/patterns';
```

1. **Page header:** Replace the hand-rolled top `<section>` header block (the `eyebrow <p>` + `<h1>` + subtitle + actions pattern) with:

   ```vue
   <PageHeader
       eyebrow="Alumni dashboard"
       :title="`Welcome back, ${user.name}`"
       :subtitle="alumniHeadline"
   >
       <template #actions>
           <!-- existing action Links, unchanged -->
       </template>
   </PageHeader>
   ```

2. **Stat boxes:** Replace every hand-rolled `<div class="rounded-md border border-border p-3"><p class="text-xs...">Label</p><p class="...text-2xl font-semibold">{{ n }}</p></div>` with:

   ```vue
   <StatCard label="Pending" :value="alumniDashboard.mentorship.pending_requests" />
   ```

3. **Section cards:** Replace `<article class="surface-card p-5">` + its header row (`<h2>` + "Open/Manage" `<Link>`) with:

   ```vue
   <SectionCard title="Mentorship" link-href="/mentorship" link-label="Open">
       <!-- existing body, unchanged -->
   </SectionCard>
   ```

4. **Status / priority pills:** Replace inline pills and `priorityClass()` output with:

   ```vue
   <StatusBadge :tone="statusTone(posting.status)">{{ posting.status }}</StatusBadge>
   ```

   Delete now-unused local `priorityClass` helpers.

5. **Empty states:** Replace `<p ... border-dashed ...>No X yet</p>` and `<div class="... border-dashed ...">` with:

   ```vue
   <EmptyState message="No urgent actions." />
   ```

6. **Icon discipline:** Remove decorative icons that sit next to text purely for flair. Keep at most one icon per card header or list-row leading position. Trim the lucide import list to only the icons still used.

7. **Spacing:** Ensure the outer page wrapper uses `flex h-full flex-1 flex-col gap-6 p-6` (was a mix of `gap-5 p-5`). Ensure card bodies use `gap-6`/`space-y-3` consistently.

8. **No hardcoded colors:** Replace any `bg-red-50`, `text-amber-900`, `#2563eb`, `blue-600`, etc. with token utilities (`bg-destructive/10`, `text-warning`, `text-primary`).

After editing each group: `npm run lint`, `npm run types:check`, and `php artisan test` (confirm feature tests still green), then commit.

---

### Task 6: Sweep dashboards

**Files:**
- Modify: `resources/js/pages/Dashboard.vue`
- Modify: `resources/js/pages/admin/Dashboard.vue`

**Interfaces:**
- Consumes: all patterns from Tasks 3-4.

- [ ] **Step 1:** Apply transformation rules 1-8 to `resources/js/pages/Dashboard.vue` (all three role branches: alumni, student, employer, plus the fallback). The alumni "Next actions" cards and their `priorityClass()` become `StatCard`/`SectionCard` + `StatusBadge`; the ~20 stat boxes become `StatCard`.
- [ ] **Step 2:** Apply rules 1-8 to `resources/js/pages/admin/Dashboard.vue`.
- [ ] **Step 3:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 4:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 5:** Run `php artisan test --filter=Dashboard` — Expected: PASS (component + props unchanged).
- [ ] **Step 6:** Commit
  ```bash
  git add resources/js/pages/Dashboard.vue resources/js/pages/admin/Dashboard.vue
  git commit -m "style: redesign dashboards with shared patterns"
  ```

---

### Task 7: Sweep alumni pages

**Files:**
- Modify: `resources/js/pages/alumni/Directory.vue`
- Modify: `resources/js/pages/alumni/Show.vue`
- Modify: `resources/js/pages/alumni/Engagement.vue`

- [ ] **Step 1:** Apply transformation rules 1-8 to each of the three files.
- [ ] **Step 2:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 3:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 4:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 5:** Commit
  ```bash
  git add resources/js/pages/alumni/
  git commit -m "style: redesign alumni pages with shared patterns"
  ```

---

### Task 8: Sweep postings & employer pages

**Files:**
- Modify: `resources/js/pages/postings/Index.vue`
- Modify: `resources/js/pages/postings/Show.vue`
- Modify: `resources/js/pages/employer/Postings.vue`
- Modify: `resources/js/pages/employer/CreatePosting.vue`

- [ ] **Step 1:** Apply transformation rules 1-8 to each file. Posting status pills → `StatusBadge :tone="statusTone(posting.status)"`.
- [ ] **Step 2:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 3:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 4:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 5:** Commit
  ```bash
  git add resources/js/pages/postings/ resources/js/pages/employer/
  git commit -m "style: redesign postings and employer pages"
  ```

---

### Task 9: Sweep events pages

**Files:**
- Modify: `resources/js/pages/events/Index.vue`
- Modify: `resources/js/pages/events/Show.vue`
- Modify: `resources/js/pages/admin/Events.vue`

- [ ] **Step 1:** Apply transformation rules 1-8 to each file. Event mode (online/offline) → `StatusBadge :tone="statusTone(event.mode)"`.
- [ ] **Step 2:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 3:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 4:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 5:** Commit
  ```bash
  git add resources/js/pages/events/ resources/js/pages/admin/Events.vue
  git commit -m "style: redesign events pages"
  ```

---

### Task 10: Sweep mentorship & messages pages

**Files:**
- Modify: `resources/js/pages/mentorship/Index.vue`
- Modify: `resources/js/pages/mentorship/Messages.vue`
- Modify: `resources/js/pages/messages/Index.vue`

- [ ] **Step 1:** Apply transformation rules 1-8 to each file. Mentorship status → `StatusBadge`.
- [ ] **Step 2:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 3:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 4:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 5:** Commit
  ```bash
  git add resources/js/pages/mentorship/ resources/js/pages/messages/
  git commit -m "style: redesign mentorship and messages pages"
  ```

---

### Task 11: Sweep admin approval pages

**Files:**
- Modify: `resources/js/pages/admin/UserApprovals.vue`
- Modify: `resources/js/pages/admin/PostingApprovals.vue`
- Modify: `resources/js/pages/admin/Mentorship.vue`

- [ ] **Step 1:** Apply transformation rules 1-8 to each file. User/posting status → `StatusBadge`.
- [ ] **Step 2:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 3:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 4:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 5:** Commit
  ```bash
  git add resources/js/pages/admin/UserApprovals.vue resources/js/pages/admin/PostingApprovals.vue resources/js/pages/admin/Mentorship.vue
  git commit -m "style: redesign admin approval pages"
  ```

---

### Task 12: Sweep auth, settings, and home pages

**Files:**
- Modify: `resources/js/pages/auth/*.vue` (Login, Register, RegisterEmployer, ForgotPassword, ResetPassword, ConfirmPassword, VerifyEmailOtp, TwoFactorChallenge)
- Modify: `resources/js/pages/settings/*.vue` (Profile, Security, Appearance)
- Modify: `resources/js/pages/Home.vue`
- Review: `resources/js/layouts/auth/*.vue`

- [ ] **Step 1:** Apply transformation rules 6 (icon discipline) and 8 (no hardcoded colors) to all auth pages and the auth layouts; auth pages mostly need color-token cleanup, not `PageHeader`. Replace any `.auth-spotlight`/hardcoded blue with token utilities.
- [ ] **Step 2:** Apply rules 1, 6, 8 to `settings/*` and `Home.vue`.
- [ ] **Step 3:** Run `npm run lint` — Expected: PASS.
- [ ] **Step 4:** Run `npm run types:check` — Expected: PASS.
- [ ] **Step 5:** Run `php artisan test` — Expected: PASS.
- [ ] **Step 6:** Commit
  ```bash
  git add resources/js/pages/auth/ resources/js/pages/settings/ resources/js/pages/Home.vue resources/js/layouts/auth/
  git commit -m "style: redesign auth, settings, and home pages"
  ```

---

### Task 13: Final full-app verification

**Files:** none (verification only)

- [ ] **Step 1:** Grep for stragglers.
  Run: `grep -rn "surface-card\|priorityClass\|#2563eb\|bg-red-50\|bg-amber-50\|text-red-900" resources/js/pages resources/js/components`
  Expected: no matches (or only intentional ones). Fix any remaining with the transformation rules and re-commit into the relevant group.
- [ ] **Step 2:** Run full CI validation.
  Run: `composer run ci:check`
  Expected: lint + types + tests all PASS.
- [ ] **Step 3:** Run `npm run build`
  Expected: production build succeeds.
- [ ] **Step 4:** Manual smoke test — `composer run dev`, log in as each role (student/alumni/employer/admin), visit every top-nav page in both light and dark mode; confirm no clashing colors, no broken layout, consistent headers/cards/badges.
- [ ] **Step 5:** Commit any final fixes.
  ```bash
  git add -A
  git commit -m "style: final redesign cleanup and verification"
  ```

---

## Self-Review Notes

- **Spec coverage:** tokens (Task 1), font (Task 2), five shared components (Tasks 3-4), chrome (Task 5), all page groups from the spec's Phase 2 list 1-8 (Tasks 5-12), verification (Task 13). All spec sections mapped.
- **Type consistency:** `statusTone()` and `StatusBadge` `tone` prop use the same `Tone` union across all consumer tasks; `PageHeader`/`StatCard`/`SectionCard`/`EmptyState` prop names are fixed in Task 4 and reused verbatim in the transformation rules.
- **No routes/props touched:** every Phase 2 task re-runs `php artisan test` to prove Inertia component/prop assertions stay green.
