# ROKZ — Phase 1 Build Order (Dependency-Correct Sequence)

This document outlines the strict execution order for migrations, Enums, Models, Policies, Seeders, Actions, and Components. No entity appears before its dependencies.

---

## Step 1: Core Scaffolding & Configuration
1. Project Scaffold via Laravel 12 Installer / Composer
2. Package Installations (`spatie/laravel-permission`, `spatie/laravel-medialibrary`, `spatie/laravel-sluggable`, `spatie/laravel-activitylog`, `mews/purifier`, `barryvdh/laravel-dompdf`, `intervention/image`)
3. Development Tooling Installation (`pestphp/pest`, `laravel/pint`, `phpstan/phpstan` level 5)
4. Tailwind CSS Token Configuration (`tailwind.config.js` with ROKZ tokens)
5. Inter Font setup (self-hosted variable font)

---

## Step 2: Enums (Zero Dependencies)
Create in `app/Enums/`:
1. `UserType.php` (`candidate`, `employer`, `admin`)
2. `UserStatus.php` (`active`, `suspended`, `pending`)
3. `CompanyTrustTier.php` (`tier_0`, `tier_1`, `tier_2`, `tier_3`)
4. `CompanyStatus.php` (`pending`, `approved`, `suspended`, `rejected`)
5. `JobStatus.php` (`draft`, `pending`, `approved`, `rejected`, `paused`, `closed`, `expired`)
6. `RemoteType.php` (`onsite`, `hybrid`, `remote`)
7. `SalaryPeriod.php` (`hour`, `day`, `month`, `year`)
8. `ApplyMethod.php` (`internal`, `external_url`, `email`)
9. `ApplicationStatus.php` (`applied`, `viewed`, `screening`, `shortlisted`, `interview`, `offered`, `hired`, `rejected`, `withdrawn`)
10. `ResumeType.php` (`built`, `uploaded`)

---

## Step 3: Base Migrations & Models

### Sequence Group 3A: Taxonomies (Independent)
1. `create_job_categories_table` -> Model `JobCategory`
2. `create_industries_table` -> Model `Industry`
3. `create_job_types_table` -> Model `JobType`
4. `create_experience_levels_table` -> Model `ExperienceLevel`
5. `create_education_levels_table` -> Model `EducationLevel`
6. `create_countries_table` -> Model `Country`
7. `create_cities_table` (depends on `countries`) -> Model `City`
8. `create_skills_table` (depends on `job_categories`) -> Model `Skill`
9. `create_languages_table` -> Model `Language`

### Sequence Group 3B: Users & Roles
1. Spatie Permission migrations
2. Update `users` migration (add `user_type`, `status`, `timezone`, `last_login_at`) -> Model `User`
3. `create_oauth_accounts_table` (depends on `users`) -> Model `OAuthAccount`

### Sequence Group 3C: Companies
1. `create_companies_table` (depends on `users`, `industries`, `cities`, `countries`) -> Model `Company`
2. `create_company_user_table` (depends on `companies`, `users`) -> Model `CompanyUser`
3. `create_company_verifications_table` (depends on `companies`, `users`) -> Model `CompanyVerification`

### Sequence Group 3D: Resumes & Profiles
1. `create_candidate_profiles_table` (depends on `users`, `countries`, `cities`, `job_categories`, `experience_levels`, `education_levels`) -> Model `CandidateProfile`
2. `create_resumes_table` (depends on `users`) -> Model `Resume`
3. `create_cover_letters_table` (depends on `users`) -> Model `CoverLetter`

### Sequence Group 3E: Jobs & Applications
1. `create_jobs_table` (depends on `companies`, `users`, `job_categories`, `job_types`, `experience_levels`, `education_levels`, `countries`, `cities`) -> Model `Job`
2. `create_job_skill_table` (depends on `jobs`, `skills`)
3. `create_applications_table` (depends on `jobs`, `users`, `companies`, `resumes`) -> Model `Application`
4. `create_application_status_histories_table` (depends on `applications`, `users`) -> Model `ApplicationStatusHistory`
5. `create_screening_questions_table` (depends on `jobs`) -> Model `ScreeningQuestion`
6. `create_application_answers_table` (depends on `applications`, `screening_questions`) -> Model `ApplicationAnswer`

---

## Step 4: Scopes & Policies
1. `app/Models/Scopes/CompanyScope.php`
2. `app/Policies/JobPolicy.php`
3. `app/Policies/ApplicationPolicy.php`
4. `app/Policies/ResumePolicy.php`
5. `app/Policies/CompanyPolicy.php`

---

## Step 5: Seeders (Taxonomy & Roles)
1. `PermissionSeeder.php` (Roles: `super_admin`, `moderator`, `candidate`, `employer`)
2. `JobCategorySeeder.php` (15 real categories)
3. `JobTypeSeeder.php` (Full-time, Part-time, Contract, Internship, Remote)
4. `ExperienceLevelSeeder.php` (Entry, Mid, Senior, Executive)
5. `EducationLevelSeeder.php` (High School, Bachelor, Master, PhD)
6. `CountrySeeder.php` & `CitySeeder.php` (Top 20 Pakistani cities)
7. `SkillSeeder.php` (100 real tech/business skills)
8. `DatabaseSeeder.php` (combines all taxonomy seeders)

---

## Step 6: UI Component Library (`x-ui.*`)
1. `button.blade.php`
2. `input.blade.php`
3. `select.blade.php`
4. `textarea.blade.php`
5. `card.blade.php`
6. `badge.blade.php`
7. `empty-state.blade.php`
8. `skeleton.blade.php`
9. `modal.blade.php`
10. `sheet.blade.php`
11. `confirm-dialog.blade.php`
12. `alert.blade.php`
13. `pagination.blade.php`
14. `job-card.blade.php`
15. `stat.blade.php`

---

## Step 7: Auth, Middleware & Dashboard Shells
1. Breeze Livewire Auth Scaffolding
2. Custom Registration Controllers / Livewire Components for Candidate and Employer
3. Role-based redirect logic post-login
4. Dashboard Shell Layouts & Views (`/candidate/dashboard`, `/employer/dashboard`)
5. Filament 4 Admin setup at `/admin`
6. Local-only `/style-guide` route rendering component states

---

## Step 8: Phase 1 Verification Tests
1. `RegistrationTest.php` (Candidate & Employer)
2. `EmailVerificationTest.php`
3. `RoleRedirectTest.php`
4. `AccessControlMatrixTest.php` (route x role matrix)
