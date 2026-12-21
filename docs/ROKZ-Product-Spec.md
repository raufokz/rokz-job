# ROKZ — Unified Product Specification & Implementation Plan

**Version:** 1.0 (pre-build)
**Status:** Planning complete. No production code until Section 25 decisions are signed off.
**Inputs merged:** ROKZ Master Brief + 4 submitted roadmaps (R1–R4). R4 was submitted twice — treated as one source.
**Stack verdict:** Laravel 12 (PHP 8.3) · Blade + Livewire 3 + Alpine + Tailwind · MySQL 8 · Filament 4 admin · Redis · Cloudflare R2 (private).

---

## 0. How to read this document

| Section | Deliverable requested in brief |
|---|---|
| 1–5 | Product requirements document |
| 2 | Feature comparison across roadmaps |
| 3 | Conflict resolutions |
| 4 | Missing-feature gap analysis |
| 5 | Final feature list |
| 6 | MVP / Phase 2 / Phase 3 |
| 7 | Roles & permissions |
| 8 | User journeys |
| 9 | Database architecture |
| 10 | API architecture |
| 11 | Page / site map |
| 12 | UI/UX system + brand identity |
| 13 | SEO + GEO architecture |
| 14 | Security architecture |
| 15 | Admin architecture |
| 16 | CV builder architecture |
| 17 | Job application architecture |
| 18 | Employer recruitment workflow |
| 19 | Notification system |
| 20 | Monetization architecture (future) |
| 21 | Development roadmap |
| 22 | Testing strategy |
| 23 | Deployment strategy |
| 24 | Launch checklist + success metrics |
| 25 | Open decisions — needs your answer before Week 1 |

**Source labels used throughout:**
- **BRIEF** — the ROKZ master brief (highest authority; overrides roadmaps on conflict)
- **R1** — "Laravel Job Portal — Complete Roadmap" (the deepest one: 7 roles, ATS pipeline, kanban, screening questions)
- **R2** — "Complete Job Portal Roadmap (Laravel)" (6 roles, cover-letter tables, plan pricing)
- **R3** — the HTML roadmap (4–5 roles, CV Builder + DomPDF, PKR monetization)
- **R4** — the short roadmap (3 roles, simplest schema, OAuth, company reviews) — submitted twice

---

## 1. Product thesis

### 1.1 The one-sentence product

> ROKZ is the job platform where a person with no CV can build an ATS-ready one, find a real job, and apply in under 10 minutes — free — and where an employer can post a job and receive qualified applicants the same day.

### 1.2 Why this wins (the strategic wedge)

Every roadmap you were given describes a *Rozee.pk/Indeed clone*. Cloning a job board is a losing position — job boards win on **inventory** (who has more jobs), and you start at zero inventory. You cannot out-inventory Indeed.

The brief contains the actual wedge, and it should be treated as the core product, not a feature:

**The free ATS CV builder is the acquisition engine. The job board is the monetization engine.**

Reasoning:
- "ATS resume checker", "free CV maker", "ATS friendly resume" are enormous, high-intent, evergreen search categories. Zety, Resume.io, Novoresume and Enhancv are billion-rupee businesses built purely on that intent — and almost all of them paywall the PDF download at the last step, which users hate.
- ROKZ gives the PDF away free (BRIEF mandates free-first). That is a genuine, defensible differentiator and a PR/word-of-mouth hook.
- Every CV built = a structured candidate profile = a warm apply-ready user = the exact asset employers pay for.
- CV-builder traffic converts to job-seeker traffic at near-zero cost. Job-seeker density is what makes employers post. Employer posts create job pages. Job pages create Google-for-Jobs traffic. That is the flywheel.

**Positioning statement (internal):**
For job seekers who don't know why they're being rejected, ROKZ is a free career platform that builds an ATS-ready CV and shows exactly where each application stands — unlike job boards that take your application and go silent.

**Tagline direction:** `ROKZ — Connect. Work. Grow.` (from BRIEF; keep). Working sub-line for the homepage H1: *"Build an ATS-ready CV. Find real jobs. Track every application. Free."*

### 1.3 Non-goals for v1 (say no to these on purpose)

- Not a social network (no feed, no posts, no connections)
- Not a freelance marketplace (no bidding, no escrow)
- Not an assessment/testing platform
- Not a full enterprise ATS (no offer letters, no onboarding, no HRIS)
- Not a salary-data company (salary guide = SEO content, not a data product, until we have volume)

---

## 2. Feature comparison across roadmaps

Legend: ✅ specified · ⚠️ partial/vague · ❌ absent · 🔴 conflicts with BRIEF

| Capability | BRIEF | R1 | R2 | R3 | R4 | Ruling |
|---|:--:|:--:|:--:|:--:|:--:|---|
| **Roles** | 3 min | 7 | 6 | 4–5 | 3 | **3 account types + 3 team sub-roles** (§3.1) |
| Guest browse/search | ✅ | ✅ | ✅ | ✅ | ✅ | In MVP |
| Guest apply | ❌ | ⚠️ optional | ❌ | ❌ | ❌ | **Rejected** (§3.9) |
| Email/password auth | ✅ | ✅ | ✅ | ✅ | ✅ | MVP |
| Google/LinkedIn OAuth | ⚠️ | ❌ | ❌ | ⚠️ optional | ✅ | **Google in MVP**, LinkedIn P2 (§4) |
| Email verification | ✅ | ✅ | ✅ | ✅ | ✅ | MVP — required before apply |
| 2FA | ❌ | ✅ optional | ❌ | ❌ | ❌ | P2, employer/admin only |
| **CV upload (PDF/DOCX)** | ⚠️ | ✅ | ✅ | ✅ | ✅ | MVP |
| **ATS CV builder (form → PDF)** | ✅ **core** | ❌ | ❌ | ✅ | ⚠️ | **MVP — the wedge** (§16) |
| Multiple CVs + default | ⚠️ | ✅ | ✅ | ✅ | ✅ | MVP |
| ATS score / checker | ✅ | ❌ | ❌ | ❌ | ❌ | **MVP, rubric-based** (§16.5) |
| CV templates | ✅ ATS-safe | ❌ | ⚠️ | ✅ 3–4 | ❌ | MVP: 3 ATS-safe templates |
| Resume parsing (upload → prefill) | ❌ | ✅ paid API | ⚠️ | ✅ | ❌ | P2 (§4) |
| Cover letters | ⚠️ | ✅ per-application | ✅ CRUD table | ✅ generator | ✅ | MVP: per-application + saved library |
| AI cover letter generator | ❌ | ⚠️ | ⚠️ | ✅ | ❌ | P3, optional |
| **Job search + filters** | ✅ 13 filters | ✅ 12 | ✅ 8 | ✅ 7 | ✅ 7 | MVP: 11 filters (§5) |
| Filter counts (facets) | ❌ | ✅ cached | ⚠️ | ❌ | ❌ | P2 with Meilisearch |
| URL query params for filters | ❌ | ✅ | ⚠️ | ✅ | ❌ | **MVP — SEO critical** |
| Saved jobs | ✅ | ✅ | ✅ | ✅ | ✅ | MVP |
| Job alerts (email digest) | ✅ | ✅ | ✅ | ✅ | ❌ | MVP (daily/weekly only) |
| Recommended jobs | ✅ | ✅ | ✅ | ✅ | ❌ | MVP: rules-based (§5) |
| **Easy / one-click apply** | ✅ | ✅ full logic | ✅ | ✅ | ✅ | MVP (§17) |
| Screening questions | ❌ | ✅ + knockout | ❌ | ❌ | ❌ | **MVP — adopt from R1** (§17.4) |
| Duplicate-apply block | ⚠️ | ✅ DB unique | ✅ | ✅ | ⚠️ | MVP |
| Application withdrawal | ✅ | ✅ status | ❌ | ❌ | ❌ | MVP |
| Application status tracking | ✅ 7 states | ✅ 9 | ✅ 5 | ✅ 4 | ✅ 5 | **8 states** (§17.3) |
| Status history / audit | ❌ | ✅ | ✅ | ❌ | ❌ | MVP |
| "Employer viewed" signal | ❌ | ✅ | ⚠️ paid | ❌ | ❌ | **MVP, free** (§3.6) |
| **Job posting (multi-step)** | ✅ | ✅ | ✅ | ✅ | ✅ | MVP |
| Draft / preview / publish | ✅ | ✅ | ✅ | ⚠️ | ✅ | MVP |
| Duplicate job | ✅ | ❌ | ❌ | ✅ | ✅ | MVP |
| Close / pause / expire | ✅ | ✅ | ✅ | ✅ | ✅ | MVP + daily scheduler |
| External apply URL / email | ❌ | ✅ | ❌ | ❌ | ❌ | MVP (§17.6) — with warning UI |
| **Job approval workflow** | ✅ | ✅ + auto-approve | ✅ | ✅ | ✅ | **MVP, trust-tiered** (§18.1) |
| Rejection reasons (predefined) | ❌ | ✅ | ✅ | ✅ | ⚠️ | MVP |
| Applicant kanban pipeline | ❌ | ✅ | ✅ | ❌ | ❌ | **MVP (simple list + status)**, kanban P2 |
| Internal notes on applicants | ✅ | ✅ | ✅ | ❌ | ❌ | MVP |
| Interview scheduling | ⚠️ | ✅ | ⚠️ | ✅ | ⚠️ | P2 (§6) |
| Scorecards / interviewer feedback | ❌ | ✅ | ❌ | ❌ | ❌ | P3 |
| Employer team members | ❌ | ✅ 3 sub-roles | ✅ 3 | ❌ | ❌ | **P2** (§3.1) |
| Company profile page | ✅ | ✅ | ✅ | ✅ | ✅ | MVP |
| Company reviews (Glassdoor-style) | ❌ | ❌ | ❌ | ❌ | ✅ | **P3 / likely never** (§3.11) |
| Employer verification | ✅ | ✅ | ✅ | ✅ | ⚠️ | MVP (§14.6) |
| Resume database search (employer) | ❌ | ✅ paid | ✅ paid | ✅ paid | ❌ | P3, opt-in only (§20) |
| Candidate ↔ employer chat | ❌ | ❌ | ❌ | ✅ Pusher | ❌ | P3 |
| **Admin panel** | ✅ | ✅ Filament | ✅ Filament | ✅ custom | ✅ | MVP — Filament |
| Reports / moderation queue | ✅ | ✅ | ✅ | ✅ | ⚠️ | MVP |
| Activity / audit log | ❌ | ✅ | ✅ | ❌ | ❌ | MVP |
| **JobPosting schema** | ✅ | ✅ detailed | ✅ | ✅ | ✅ | MVP — non-negotiable |
| Programmatic SEO pages | ❌ | ✅ city×category | ❌ | ❌ | ❌ | **MVP (controlled)** (§13.4) |
| Sitemap / robots / canonical | ✅ | ✅ | ✅ | ⚠️ | ✅ | MVP |
| Blog / career content | ❌ | ✅ | ⚠️ | ❌ | ❌ | MVP-lite (§13.6) |
| Accessibility (WCAG) | ✅ | ❌ | ❌ | ❌ | ❌ | **MVP — nobody else covered it** |
| GDPR export / delete account | ❌ | ✅ | ⚠️ | ❌ | ❌ | MVP |
| Rate limiting / captcha | ✅ | ✅ | ⚠️ | ✅ | ⚠️ | MVP |
| Private CV storage + signed URLs | ✅ | ✅ | ✅ | ⚠️ local | ✅ | MVP — non-negotiable |
| **Monetization** | later | Phase 7, skip in MVP | Week 7 | Phase 6 | Phase 8 optional | **Phase 3, schema-ready now** (§20) |

---

## 3. Conflicts between roadmaps — and the ruling on each

### 3.1 Conflict: number of roles (3 vs 4 vs 5 vs 6 vs 7)
R4 says 3. R3 says 4–5. R2 says 6. R1 says 7. BRIEF says "minimum: seeker, employer, admin".

**Ruling — separate *account types* from *team roles*.** R1 and R2 conflated them, which is why the count exploded.

- **3 account types** (what a user signs up as): `candidate`, `employer`, `admin`
- **3 employer team roles** (a dimension *inside* an employer account): `owner`, `recruiter`, `interviewer`
- **2 admin tiers**: `super_admin`, `moderator`
- Guest is not a role, it's the absence of one.

MVP ships account types + `owner` only. Team roles land in Phase 2 with the invite flow. This keeps the permission surface small on day one without a migration later — the `company_user` pivot exists from day one with `role` defaulting to `owner`.

### 3.2 Conflict: is the CV uploaded or built?
R1, R2, R4 assume **upload only**. R3 has a builder. BRIEF makes the ATS builder a headline requirement.

**Ruling — both, builder-first.** A candidate can (a) build a CV in ROKZ, (b) upload their own file, or (c) both. Applications reference a `resume` record that may be either `type: built` or `type: uploaded`. Built CVs render to PDF on demand and are versioned; uploaded CVs are stored as-is. Only built CVs get an ATS score in MVP (uploaded-file scoring needs parsing → Phase 2).

### 3.3 Conflict: Livewire vs Inertia+Vue/React
R1 says Livewire and argues SEO. R2, R3, R4 say "either".

**Ruling — Blade + Livewire 3 + Alpine + Tailwind.** Server-rendered HTML is non-negotiable for a business whose entire acquisition model is organic search and Google for Jobs.

### 3.4 Conflict: Meilisearch/Scout from day one, or MySQL first?
R2 and R3 install Scout + Meilisearch in Week 2. R1 defers it to Phase 5.

**Ruling — R1 is right. MySQL 8 FULLTEXT + indexed filter columns for MVP.**

### 3.5 Conflict: free-tier application limits
R2 proposes 5 applications/day free, unlimited on a paid seeker plan. BRIEF explicitly forbids paywalling basic functionality.

**Ruling — rejected. Candidates never pay to apply, ever.**

### 3.6 Conflict: is "employer viewed your application" a paid feature?
R2 lists application-seen tracking as a premium seeker feature.

**Ruling — free, always.**

### 3.7 Conflict: Google AdSense on job detail pages (R3)
**Ruling — rejected for v1, and probably permanently on job pages.**

### 3.8 Conflict: seed fake jobs vs no fake content
R4 says seed 50 fake jobs. R1 says seed 100–200 *real* jobs. BRIEF forbids fake listings.

**Ruling — factory-generated data in local/staging only; production launches with real inventory.**

### 3.9 Conflict: guest apply
R1 mentions optional guest apply.

**Ruling — no.** Guest apply destroys application tracking; login is required (apply intent preserved through signup).

### 3.10 Conflict: `gender_preference` field on jobs (R1 schema)
**Ruling — removed from the schema entirely.** No column may exist for gender, age, marital status, religion, or nationality preference.

### 3.11 Conflict: company reviews (R4)
**Ruling — Phase 3 at the earliest, behind a hard gate.**

### 3.12 Conflict: monetization timing
**Ruling — Phase 3. Build tables now, UI later.**

### 3.13 Conflict: PostgreSQL vs MySQL
**Ruling — MySQL 8.**

### 3.14 Conflict: file storage location
**Ruling — Cloudflare R2, private bucket, signed 5-minute URLs.**

### 3.15 Conflict: admin panel — Filament vs custom vs Nova
**Ruling — Filament 4 at `/admin`.**

### 3.16 Product ruling (2026-12-22): open posting, free allowance, verified perks
Owner's decision; it replaces "auto-approve for trust tier ≥ 2" (§5.6, §18.1).
- **Open posting.** A new company is approved on signup. Once the email is verified, its jobs go live on submit. A job the scam or duplicate checks flag still waits for a moderator. Moderators act after the fact: suspend a company, or close a reported job.
- **Signup email.** Free providers (gmail.com etc.) are allowed but never verify a company. Disposable inboxes (`rokz.companies.disposable_email_domains`) are refused.
- **Free allowance.** A company may have `rokz.jobs.free_open_jobs` (3) open jobs at once: pending, changes requested, live or paused. Each job beyond that spends one `job_credits`, granted by a moderator in `/admin` and logged. Checkout stays Phase 3 (§20).
- **Verified perks** (`is_verified`, trust tier ≥ 1): the Verified badge, ranking above unverified jobs in search when relevance ties, and JobPosting structured data. Unverified jobs stay indexable but carry no JobPosting.

### 3.17 Product ruling (2026-12-22): government jobs and aggregated listings
Answers §25 point 5, in part.
- **Government jobs.** Staff copy each one by hand in `/admin` from an official advertisement or portal. The job must link the source and name where it appeared (`source_url`, `source_reference`). A department is a company flagged `is_government`, created by staff and verified. Government jobs go live at once, close at the end of the last date (Pakistan time), take no free-allowance slot, carry JobPosting, and apply on the official site or as the advertisement says. `/government-jobs` follows the landing-page gate (§13).
- **Aggregated feeds** (job APIs, employers' ATS feeds) only under a written partner agreement or the employer's permission, and only as those terms allow. Nothing is scraped. Until then, none are imported.

---

## 4. Gap analysis — missing features

Launch-blocking gaps: Faceted-navigation crawl control, expired-job SEO, email deliverability, bounce/complaint handling, WCAG accessibility plan, scam defence, employer domain verification, duplicate job detection, notification preferences + RFC 8058 unsubscribe, candidate privacy controls.

---

## 5. Final feature list (master)

### 5.1 Identity & accounts
- Email/password + Google OAuth, email verification, password reset, soft delete + 30-day purge, JSON data export.

### 5.2 Candidate: profile & CV
- Multi-section profile editor, completion meter, privacy controls (block specific companies, visibility levels), ATS CV builder (autosave, 3 ATS templates, live preview, PDF render), rubric-based ATS score, private CV upload (5MB, signed URLs), cover letter library.

### 5.3 Job discovery
- 11 filters with URL query params, pagination, MySQL FULLTEXT search, JobPosting schema, related jobs, save job, report job, rules-based recommendations, job alerts (daily/weekly).

### 5.4 Applying
- Easy Apply, Guided Apply, screening questions + knockouts, duplicate prevention, apply-intent preservation, application timeline, employer-viewed indicator, external apply interstitial.

### 5.5 Employer
- Company profile, job posting wizard (draft, preview, publish, duplicate, close, pause), quality meter + salary nudge, applicant list (statuses, notes, ratings, bulk reject with templates), basic analytics.

### 5.6 Admin & trust
- Filament 4 queue (approve/reject/request changes), trust-tiered auto-approval, company verification (domain + manual), report moderation, taxonomy management, scam heuristics flagging, audit log.

### 5.7 Platform
- In-app + email queued notifications, preference centre, WCAG 2.1 AA a11y, RBAC + global `company_id` scoping, rate limits, security, i18n scaffolding, UTC timestamps.

---

## 6. MVP / Phase 2 / Phase 3

### 6.1 MVP definition

> **Candidate:** land on ROKZ → build an ATS CV → find a relevant job → apply in 2 taps → see exactly where it stands.
> **Employer:** register → verify → post a job → get approved fast → review applicants and move them through statuses.

---

## 7. Roles & permissions

### 7.1 Role model
- Account types (`user_type`): `candidate`, `employer`, `admin`.
- Employer sub-roles (`company_user.role`): `owner`, `recruiter`, `interviewer`.
- Admin tiers (`spatie role`): `super_admin`, `moderator`.

---

## 8. User journeys

Detailing candidate, employer, admin, and trust/safety journeys.

---

## 9. Database architecture

MySQL 8, InnoDB, `utf8mb4_0900_ai_ci`.
Tables: `users`, `oauth_accounts`, `companies`, `company_user`, `company_verifications`, `job_categories`, `industries`, `job_types`, `experience_levels`, `education_levels`, `countries`, `cities`, `skills`, `languages`, `jobs`, `job_skill`, `job_views`, `job_reports`, `candidate_profiles`, `candidate_experiences`, `candidate_educations`, `candidate_projects`, `candidate_certifications`, `candidate_languages`, `candidate_skill`, `candidate_blocked_companies`, `resumes`, `resume_versions`, `cover_letters`, `cv_templates`, `applications`, `application_status_histories`, `screening_questions`, `application_answers`, `application_notes`, `saved_jobs`, `job_alerts`, `job_alert_logs`, `followed_companies`, `notifications`, `notification_preferences`, `email_suppressions`, `activity_log`, `settings`, `packages`, `subscriptions`, `transactions`.

---

## 10. API architecture

Internal signed/authenticated routes in MVP. Sanctum public API in Phase 2/3.

---

## 11. Site map & routes

Public: `/`, `/jobs`, `/jobs/{slug}`, `/companies`, `/companies/{slug}`, `/categories`, `/locations/{city}`, `/{category}-jobs-in-{city}`, `/cv-builder`, `/cv-templates`, `/ats-resume-checker`, `/salary-guide`, `/for-employers`, `/login`, `/register`, `/forgot-password`, `/verify-email`.
Candidate: `/candidate/dashboard`, `/candidate/profile`, `/candidate/cv`, `/candidate/cv/build/{id?}`, `/candidate/applications`, `/candidate/saved-jobs`, `/candidate/alerts`, `/candidate/settings`.
Employer: `/employer/dashboard`, `/employer/company`, `/employer/jobs`, `/employer/jobs/create`, `/employer/jobs/{id}/applicants`, `/employer/applicants/{id}`, `/employer/settings`.
Admin: `/admin` (Filament 4).

---

## 12. UI/UX system & brand identity

Design tokens:
`ink #0B1220`, `slate #475569`, `mute #94A3B8`, `line #E2E8F0`, `canvas #FFFFFF`, `wash #F7F9FC`, `primary #1E5EFF`, `primary-dark #1747C4`, `primary-wash #EEF3FF`, `success #0E8F5A`, `warn #B45309`, `danger #C0342B`, `accent #0FB5A5`.
Font: Inter variable. Icons: Lucide 1.5px. Mobile-first (375px layout first).
Four required states: Loading, Empty, Error, Success.

---

## 13. SEO & GEO architecture

Server-rendered HTML, `JobPosting`, `Organization`, `BreadcrumbList` schemas. Controlled programmatic pages (≥3 live jobs indexation gate). Faceted navigation canonical/noindex rules. Expired job handling (HTTP 200, strip schema, banner, similar jobs).

---

## 14. Security architecture

Private R2 bucket + signed 5-minute URLs for CVs. Global `company_id` Eloquent scope on all employer models. Strict mass-assignment protection (`status`, `approved_by`, `company_id` not fillable). HTMLPurifier on employer rich text. Rate limits on auth, apply, posting, search. Anti-scam heuristics + report handling. Employer trust tiers (0 to 3).

---

## 15. Admin architecture

Filament 4 at `/admin`. Real data only. High-speed approval queue with auto-flags, keyboard shortcuts (A/R/C), bulk approve/reject. Activity log on all privileged actions.

---

## 16. CV builder architecture

Free ATS CV builder. Step-by-step wizard with autosave. 3 ATS-safe templates (`classic`, `modern`, `compact`). DomPDF text-layer PDF output (never rasterised). Deterministic 100-point rubric ATS score with specific actionable fixes and honesty caveat.

---

## 17. Job application architecture

Easy Apply & Guided Apply. Apply-intent preservation. Screening questions (max 10, required + knockout). Single DB transaction per submit. 9-state application status model.

---

## 18. Employer recruitment workflow

4-step job posting wizard with live quality meter & salary disclosure nudge. Approval workflow (draft → pending → approved/rejected/request-changes). Auto-approve for trust tier ≥ 2. Applicant list view with status filters, candidate details, CV viewer, notes, 1-5 rating, bulk reject. Closing prompt with candidate rejection note.

---

## 19. Notification system

Queued email & in-app notifications. Notification preference centre + RFC 8058 one-click unsubscribe. Bounce/complaint webhook → `email_suppressions`. Capped alert frequencies (daily/weekly).

---

## 20. Monetization architecture (future)

Schema ready in MVP (`packages`, `subscriptions`, `transactions`, `company.job_credits`), UI & checkout in Phase 3. Candidates never pay.

---

## 21. Development roadmap

Phase 0: Kickoff & setup plan.
Phase 1: Skeleton & scaffolding.
Phase 2: Companies & jobs.
Phase 3: Public discovery & SEO.
Phase 4: Candidate profile & CV builder.
Phase 5: Applications & ATS pipeline.
Phase 6: Trust, alerts & polish.
Phase 7: Hardening.
Phase 8: Launch readiness.

---

## 22. Testing strategy

Pest framework. 10 must-have test groups including cross-company isolation, role access, apply flow, approval workflow, CV security, CV builder, expiry & SEO, notifications, rate limits, privacy.

---

## 23. Deployment strategy

Laravel Forge on Hetzner/DigitalOcean. MySQL 8, Redis + Horizon, Cloudflare R2, Resend/Postmark, Sentry, spatie/laravel-backup. Zero-downtime deploy script & OPcache reset.

---

## 24. Launch checklist & success metrics

Pre-launch gate checklist (150+ real jobs, 10-15 employers, mobile verification, PDF ATS test, Search Console, email DNS, a11y, backups restored, load test 500 concurrent).

---

## 25. Open decisions

1. Launch geography: Pakistan-first (Karachi/Lahore/Islamabad), PKR + USD.
2. Launch niche: IT/software + digital marketing + sales.
3. Portal vs Marketplace: Marketplace.
4. Domain: ROKZ.
5. Sourcing initial employers & aggregated listings policy.
