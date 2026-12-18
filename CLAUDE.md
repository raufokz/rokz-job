# ROKZ — Project Constitution

You are building ROKZ, a two-sided job platform. The full specification is at `docs/ROKZ-Product-Spec.md`.
**Read the relevant section of that spec before writing any code for a feature.** It is the source of truth.
If this file and the spec conflict, this file wins. If you believe the spec is wrong, say so and stop — do not silently deviate.

## What ROKZ is
A free career platform: candidates build an ATS-ready CV, find jobs, apply in two taps, and track every application.
Employers post jobs, get approved, and manage applicants. Admins moderate.

The free ATS CV builder is the acquisition engine — treat it as a first-class product, not a side feature.

## Stack — do not substitute anything
- Laravel 12, PHP 8.3
- Blade + Livewire 3 + Alpine.js + Tailwind CSS (NO React, NO Vue, NO Inertia, NO SPA — SEO depends on server-rendered HTML)
- MySQL 8 (InnoDB, utf8mb4_0900_ai_ci)
- Filament 4 for `/admin` ONLY. Candidate and employer dashboards are custom Livewire.
- Redis + Horizon for queue and cache
- Cloudflare R2 (S3 driver) private bucket for all user files
- spatie: laravel-permission, laravel-medialibrary, laravel-sluggable, laravel-activitylog, laravel-sitemap, laravel-backup
- mews/purifier, barryvdh/laravel-dompdf, intervention/image
- Pest for tests, Pint for style, Larastan level 5

Do NOT install: Scout, Meilisearch, Cashier, Sanctum, Nova, or any paid package during MVP.
Do NOT add a package without telling me first and explaining why.

## Architecture rules — non-negotiable
1. **Business logic lives in `app/Actions/`.** Livewire components and controllers are thin: validate, call an Action, return a result. No queries or business rules inside Livewire component methods.
2. **Every employer-side query is scoped by `company_id`** via a global Eloquent scope PLUS a Policy check. Never rely on remembering a `where` clause. Cross-company data leakage is the most severe bug class in this project.
3. **Status changes go through Actions only.** `status`, `approved_by`, `is_featured`, `company_id`, `user_id` are NEVER in `$fillable`.
4. **Use PHP enums** for `JobStatus`, `ApplicationStatus`, `RemoteType`, `UserType`, `CompanyTrustTier`. No magic strings.
5. **Every list query eager-loads.** `with([...])` from the first commit. If Debugbar shows N+1, it is a bug, not an optimisation opportunity.
6. **All emails and notifications are queued.** Never send synchronously in a request cycle.
7. **Search goes through `JobSearchService`** with a driver interface. MVP driver = MySQL FULLTEXT. Do not add Meilisearch.
8. **All user-facing strings go through `__()`** even though only English ships.
9. **Store all timestamps in UTC.** Display in the user's timezone.
10. Directory shape:
```
app/Actions/        SubmitApplication, ApproveJob, PublishJob, ChangeApplicationStatus,
                    ScoreResume, RenderResumePdf, VerifyCompany, ExpireJobs
app/Services/       JobSearchService, AtsScoreService, RecommendationService,
                    DuplicateDetectionService, ScamHeuristicService
app/Models/         + app/Models/Scopes/CompanyScope.php
app/Policies/       JobPolicy, ApplicationPolicy, ResumePolicy, CompanyPolicy
app/Enums/
app/Livewire/       Public/, Candidate/, Employer/
app/Filament/       Admin resources
app/Notifications/  app/Jobs/  app/Observers/
```

## Security rules — treat a violation as a build failure
- Company logos are the one exception to private storage: they live on the public logo disk (`config/rokz.php`, a public R2 bucket in production), re-encoded to WebP on upload. Everything else stays private.
- CV/resume files: **private R2 bucket only**. Never `public/`, never `storage/app/public`. Download exclusively via a `signed` + `auth` route that returns `temporaryUrl(now()->addMinutes(5))`.
- A CV is downloadable only by: the owning candidate, staff of a company the candidate actually applied to, or a super admin. Log every download (actor, IP, timestamp).
- File uploads: `mimes:pdf,doc,docx`, `max:5120`, real MIME sniff (not extension trust), reject on mismatch.
- All employer-supplied rich text (job description, responsibilities, requirements, benefits) passes through HTMLPurifier before storage AND is only rendered with `{!! !!}` after purification.
- `FormRequest` validation on every write. No inline `$request->validate()` for anything non-trivial.
- Rate limits: login 5/min, register 5/hr per IP, apply 30/hr + 100/day per user, job post 20/day per company, search 60/min per IP.
- Candidate profiles are NEVER publicly indexable. All `/candidate/*`, `/employer/*`, `/admin/*` routes emit `noindex`.
- No column may exist for gender, age, marital status, religion, or nationality preference. If you see one in older code, remove it.

## UI/UX rules — a violation is a bug
Design tokens (define in `tailwind.config.js`, never hardcode hex values in Blade):
```
ink #0B1220 · slate #475569 · mute #94A3B8 · line #E2E8F0
canvas #FFFFFF · wash #F7F9FC
primary #1E5EFF · primary-dark #1747C4 · primary-wash #EEF3FF
success #0E8F5A · warn #B45309 · danger #C0342B · accent #0FB5A5 (CV builder only)
```
- Font: Inter (variable). Body 16px minimum. Line height 1.6 body / 1.2 headings.
- Spacing scale: 4/8/12/16/24/32/48/64 only. Radius: 8px controls, 12px cards, 999px pills.
- Two shadow levels only (`sm` cards, `md` overlays). No gradients. No glow. No coloured shadows.
- Motion: 150ms ease-out interactive, 200ms overlays. Nothing animates on scroll. Respect `prefers-reduced-motion`.
- Icons: Lucide, 1.5px stroke, 20px default. Every icon has a label or `aria-label`.
- **Mobile-first. Always build the 375px layout first, then widen.** 70% of traffic is mobile.
- Build these as reusable components before any page uses them, and use them everywhere:
  `x-ui.button`, `x-ui.input`, `x-ui.select`, `x-ui.textarea`, `x-ui.card`, `x-ui.badge`,
  `x-ui.empty-state`, `x-ui.skeleton`, `x-ui.modal`, `x-ui.sheet`, `x-ui.confirm-dialog`,
  `x-ui.alert`, `x-ui.pagination`, `x-ui.job-card`, `x-ui.stat`
- **Every data view must handle four states: loading (skeleton, never a spinner), empty (icon + one-line explanation + one CTA), error (what happened + what to do + retry), success.** A page that only handles the happy path is unfinished.
- Destructive confirmations must name the consequence: "Close this job? 42 applicants will no longer be able to apply."
- Forms: label on every input, inline validation on blur (not on keystroke), errors linked via `aria-describedby`, error summary at the top of the form.
- Never `outline: none`. Focus ring = 2px primary, 2px offset, visible on every interactive element.
- Touch targets ≥ 44×44px. Text contrast ≥ 4.5:1, UI ≥ 3:1.
- Forbidden: fake statistics, fake testimonials, fake job listings, placeholder lorem ipsum in committed code, decorative stock illustrations, hover-only affordances, forced popups, countdown pressure timers.

## Definition of Done — no task is complete until ALL of these pass
1. `./vendor/bin/pint` clean
2. `./vendor/bin/phpstan analyse` (level 5) clean
3. `php artisan test` — all green, including new tests for this feature
4. No N+1 queries (check Debugbar on every new list view)
5. Loading, empty, error and success states all implemented
6. Works at 375px width, one-handed, no horizontal scroll
7. Keyboard-only operable; visible focus on every control
8. No hardcoded colours, spacing, or strings outside the token system and `__()`
9. `php artisan route:list` shows correct middleware on new routes
10. You have manually described how you verified it works — not just that the code compiles

## Workflow rules
- **Plan before you code.** For any task larger than one file, output a numbered plan and wait for my approval.
- Work in small commits. One logical change per commit, conventional commit messages.
- Write the test with the feature, never after.
- If you are unsure about a product decision, ask. Do not invent requirements.
- If you hit an error you cannot resolve in two attempts, stop and explain what you tried.
- Never mark something complete that you have not verified running.
- Never create files unless necessary. Never write documentation files unless I ask.
- Do not create seeders with fake job listings or fake companies for production. Factory data is for local and testing only.

## Current phase
PHASE: 0 — not started
