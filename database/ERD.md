# ROKZ — Database Entity Relationship Diagram (ERD) & Schema Specification

**Database:** MySQL 8.0 (InnoDB, `utf8mb4_0900_ai_ci`)
**Timezone:** All timestamps stored in UTC.

---

## 1. Identity & Access Management

### `users`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(255) | No | |
| `email` | VARCHAR(255) | No | UNIQUE |
| `email_verified_at` | TIMESTAMP | Yes | NULL |
| `password` | VARCHAR(255) | No | |
| `phone` | VARCHAR(50) | Yes | NULL |
| `avatar` | VARCHAR(255) | Yes | NULL |
| `user_type` | ENUM('candidate','employer','admin') | No | DEFAULT 'candidate', INDEX |
| `status` | ENUM('active','suspended','pending') | No | DEFAULT 'active', INDEX |
| `locale` | VARCHAR(10) | No | DEFAULT 'en' |
| `timezone` | VARCHAR(50) | No | DEFAULT 'UTC' |
| `last_login_at` | TIMESTAMP | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |
| `deleted_at` | TIMESTAMP | Yes | NULL (SoftDeletes) |

**Indexes:** `INDEX (user_type, status)`

### `oauth_accounts`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `provider` | VARCHAR(50) | No | e.g. 'google', 'linkedin' |
| `provider_user_id` | VARCHAR(255) | No | |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

**Constraints:** `UNIQUE (provider, provider_user_id)`

---

## 2. Company & Verification Engine

### `companies`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `owner_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE RESTRICT |
| `name` | VARCHAR(255) | No | |
| `slug` | VARCHAR(255) | No | UNIQUE, INDEX |
| `logo` | VARCHAR(255) | Yes | NULL |
| `cover_image` | VARCHAR(255) | Yes | NULL |
| `website` | VARCHAR(255) | Yes | NULL |
| `email` | VARCHAR(255) | Yes | NULL |
| `phone` | VARCHAR(50) | Yes | NULL |
| `about` | TEXT | Yes | NULL |
| `industry_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `industries(id)` ON DELETE SET NULL |
| `company_size` | VARCHAR(50) | Yes | NULL (e.g. '1-10', '11-50', '51-200') |
| `founded_year` | SMALLINT | Yes | NULL |
| `address` | TEXT | Yes | NULL |
| `city_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `cities(id)` ON DELETE SET NULL |
| `country_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `countries(id)` ON DELETE SET NULL |
| `linkedin` | VARCHAR(255) | Yes | NULL |
| `twitter` | VARCHAR(255) | Yes | NULL |
| `is_verified` | BOOLEAN | No | DEFAULT false, INDEX |
| `verified_at` | TIMESTAMP | Yes | NULL |
| `verification_method` | ENUM('domain','manual') | Yes | NULL |
| `trust_tier` | TINYINT UNSIGNED | No | DEFAULT 0 (0-3) |
| `status` | ENUM('pending','approved','suspended','rejected') | No | DEFAULT 'pending', INDEX |
| `job_credits` | INT UNSIGNED | No | DEFAULT 0 |
| `response_rate` | DECIMAL(5,2) | Yes | NULL |
| `median_response_hours` | INT UNSIGNED | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |
| `deleted_at` | TIMESTAMP | Yes | NULL |

**Indexes:** `INDEX (status, is_verified)`

### `company_user`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `company_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `companies(id)` ON DELETE CASCADE |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `role` | ENUM('owner','recruiter','interviewer') | No | DEFAULT 'owner' |
| `invited_by` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `users(id)` ON DELETE SET NULL |
| `invitation_token` | VARCHAR(100) | Yes | NULL |
| `invitation_expires_at` | TIMESTAMP | Yes | NULL |
| `joined_at` | TIMESTAMP | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

**Constraints:** `UNIQUE (company_id, user_id)`

### `company_verifications`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `company_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `companies(id)` ON DELETE CASCADE |
| `document_path` | VARCHAR(255) | No | Private R2 bucket path |
| `submitted_by` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `reviewed_by` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `users(id)` ON DELETE SET NULL |
| `status` | ENUM('pending','approved','rejected') | No | DEFAULT 'pending' |
| `note` | TEXT | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

---

## 3. Taxonomies

### `job_categories`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `parent_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `job_categories(id)` ON DELETE SET NULL |
| `name` | VARCHAR(255) | No | |
| `slug` | VARCHAR(255) | No | UNIQUE |
| `icon` | VARCHAR(100) | Yes | NULL |
| `jobs_count` | INT UNSIGNED | No | DEFAULT 0 |
| `is_featured` | BOOLEAN | No | DEFAULT false |
| `sort_order` | INT | No | DEFAULT 0 |

### `industries`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(255) | No | |
| `slug` | VARCHAR(255) | No | UNIQUE |

### `job_types`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `slug` | VARCHAR(100) | No | UNIQUE |

### `experience_levels`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `slug` | VARCHAR(100) | No | UNIQUE |
| `min_years` | TINYINT UNSIGNED | No | DEFAULT 0 |
| `max_years` | TINYINT UNSIGNED | Yes | NULL |

### `education_levels`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `slug` | VARCHAR(100) | No | UNIQUE |
| `rank` | TINYINT UNSIGNED | No | DEFAULT 0 |

### `countries`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `iso2` | CHAR(2) | No | UNIQUE |
| `currency` | CHAR(3) | No | e.g. 'PKR', 'USD' |
| `phone_code` | VARCHAR(10) | Yes | NULL |

### `cities`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `country_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `countries(id)` ON DELETE CASCADE |
| `name` | VARCHAR(100) | No | |
| `slug` | VARCHAR(100) | No | |
| `lat` | DECIMAL(10,8) | Yes | NULL |
| `lng` | DECIMAL(11,8) | Yes | NULL |
| `jobs_count` | INT UNSIGNED | No | DEFAULT 0 |

**Indexes:** `INDEX (country_id, slug)`

### `skills`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `slug` | VARCHAR(100) | No | UNIQUE |
| `category_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `job_categories(id)` ON DELETE SET NULL |
| `usage_count` | INT UNSIGNED | No | DEFAULT 0 |
| `is_approved` | BOOLEAN | No | DEFAULT true |

### `languages`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `name` | VARCHAR(100) | No | |
| `code` | VARCHAR(10) | No | UNIQUE |

---

## 4. Jobs & Listings

### `jobs`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `company_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `companies(id)` ON DELETE CASCADE |
| `created_by` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `title` | VARCHAR(255) | No | |
| `slug` | VARCHAR(255) | No | UNIQUE, INDEX |
| `description` | LONGTEXT | No | Purified HTML |
| `responsibilities` | LONGTEXT | Yes | Purified HTML |
| `requirements` | LONGTEXT | Yes | Purified HTML |
| `benefits` | LONGTEXT | Yes | Purified HTML |
| `job_category_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `job_categories(id)` ON DELETE RESTRICT |
| `job_type_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `job_types(id)` ON DELETE RESTRICT |
| `experience_level_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `experience_levels(id)` ON DELETE RESTRICT |
| `education_level_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `education_levels(id)` ON DELETE RESTRICT |
| `country_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `countries(id)` ON DELETE RESTRICT |
| `city_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `cities(id)` ON DELETE RESTRICT |
| `address` | TEXT | Yes | NULL |
| `is_remote` | BOOLEAN | No | DEFAULT false |
| `remote_type` | ENUM('onsite','hybrid','remote') | No | DEFAULT 'onsite' |
| `salary_min` | DECIMAL(12,2) | Yes | NULL |
| `salary_max` | DECIMAL(12,2) | Yes | NULL |
| `salary_currency` | CHAR(3) | No | DEFAULT 'PKR' |
| `salary_period` | ENUM('hour','day','month','year') | No | DEFAULT 'month' |
| `hide_salary` | BOOLEAN | No | DEFAULT false |
| `vacancies` | SMALLINT UNSIGNED | No | DEFAULT 1 |
| `min_experience_years` | TINYINT UNSIGNED | No | DEFAULT 0 |
| `status` | ENUM('draft','pending','approved','rejected','paused','closed','expired') | No | DEFAULT 'draft', INDEX |
| `approved_by` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `users(id)` ON DELETE SET NULL |
| `approved_at` | TIMESTAMP | Yes | NULL |
| `rejection_reason_code` | VARCHAR(50) | Yes | NULL |
| `rejection_note` | TEXT | Yes | NULL |
| `is_featured` | BOOLEAN | No | DEFAULT false |
| `featured_until` | TIMESTAMP | Yes | NULL |
| `is_urgent` | BOOLEAN | No | DEFAULT false |
| `apply_method` | ENUM('internal','external_url','email') | No | DEFAULT 'internal' |
| `external_url` | VARCHAR(255) | Yes | NULL |
| `apply_email` | VARCHAR(255) | Yes | NULL |
| `requires_cover_letter` | BOOLEAN | No | DEFAULT false |
| `requires_resume` | BOOLEAN | No | DEFAULT true |
| `quality_score` | TINYINT UNSIGNED | No | DEFAULT 0 |
| `duplicate_hash` | VARCHAR(64) | Yes | INDEX |
| `published_at` | TIMESTAMP | Yes | NULL |
| `expires_at` | TIMESTAMP | Yes | NULL |
| `closed_at` | TIMESTAMP | Yes | NULL |
| `views_count` | INT UNSIGNED | No | DEFAULT 0 |
| `applications_count` | INT UNSIGNED | No | DEFAULT 0 |
| `meta_title` | VARCHAR(255) | Yes | NULL |
| `meta_description` | TEXT | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |
| `deleted_at` | TIMESTAMP | Yes | NULL |

**Indexes:**
- `INDEX (status, published_at)`
- `INDEX (job_category_id, status)`
- `INDEX (city_id, status)`
- `INDEX (company_id, status)`
- `INDEX (status, expires_at)`
- `FULLTEXT (title, description, requirements)`

> **Explicitly excluded:** `gender_preference`, age, marital status, religion, nationality columns.

### `job_skill`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `skill_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `skills(id)` ON DELETE CASCADE |
| `is_required` | BOOLEAN | No | DEFAULT true |

**Primary Key:** `PRIMARY KEY (job_id, skill_id)`

### `job_views`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `user_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `users(id)` ON DELETE SET NULL |
| `ip_hash` | VARCHAR(64) | No | |
| `referrer` | VARCHAR(255) | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |

**Indexes:** `INDEX (job_id, created_at)`

### `job_reports`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `reported_by` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `reason_code` | VARCHAR(50) | No | e.g. 'scam', 'spam', 'misleading' |
| `description` | TEXT | Yes | NULL |
| `status` | ENUM('pending','investigating','resolved','dismissed') | No | DEFAULT 'pending' |
| `handled_by` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `users(id)` ON DELETE SET NULL |
| `handled_at` | TIMESTAMP | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

---

## 5. Candidate Profiles & Resumes

### `candidate_profiles`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | UNIQUE, FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `headline` | VARCHAR(255) | Yes | NULL |
| `summary` | TEXT | Yes | NULL |
| `country_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `countries(id)` ON DELETE SET NULL |
| `city_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `cities(id)` ON DELETE SET NULL |
| `address` | TEXT | Yes | NULL |
| `job_category_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `job_categories(id)` ON DELETE SET NULL |
| `experience_level_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `experience_levels(id)` ON DELETE SET NULL |
| `education_level_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `education_levels(id)` ON DELETE SET NULL |
| `total_experience_years` | TINYINT UNSIGNED | No | DEFAULT 0 |
| `expected_salary` | DECIMAL(12,2) | Yes | NULL |
| `salary_currency` | CHAR(3) | No | DEFAULT 'PKR' |
| `notice_period_days` | SMALLINT UNSIGNED | No | DEFAULT 0 |
| `availability` | ENUM('immediate','1_month','2_months','not_looking') | No | DEFAULT 'immediate' |
| `default_resume_id` | BIGINT UNSIGNED | Yes | NULL |
| `linkedin` | VARCHAR(255) | Yes | NULL |
| `github` | VARCHAR(255) | Yes | NULL |
| `portfolio_url` | VARCHAR(255) | Yes | NULL |
| `visibility` | ENUM('private','employers_applied','all_employers') | No | DEFAULT 'employers_applied' |
| `is_open_to_work` | BOOLEAN | No | DEFAULT true |
| `profile_completion` | TINYINT UNSIGNED | No | DEFAULT 0 |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

### Candidate Profile Sub-Tables
* `candidate_experiences` (`id`, `user_id`, `company_name`, `designation`, `job_type_id`, `city_id`, `start_date`, `end_date`, `is_current`, `description`, `sort_order`)
* `candidate_educations` (`id`, `user_id`, `education_level_id`, `institute`, `degree`, `field_of_study`, `start_date`, `end_date`, `is_current`, `grade`, `description`, `sort_order`)
* `candidate_projects` (`id`, `user_id`, `title`, `role`, `url`, `start_date`, `end_date`, `description`)
* `candidate_certifications` (`id`, `user_id`, `name`, `issuer`, `issue_date`, `expiry_date`, `credential_url`)
* `candidate_languages` (`id`, `user_id`, `language_id`, `proficiency`)
* `candidate_skill` (`user_id`, `skill_id`, `proficiency`, `years`) — `PRIMARY KEY (user_id, skill_id)`
* `candidate_blocked_companies` (`user_id`, `company_id`) — `PRIMARY KEY (user_id, company_id)`

---

## 6. CV Builder & Resumes

### `resumes`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `title` | VARCHAR(255) | No | |
| `type` | ENUM('built','uploaded') | No | DEFAULT 'built' |
| `is_default` | BOOLEAN | No | DEFAULT false |
| `file_path` | VARCHAR(255) | Yes | Private R2 bucket path (uploaded) |
| `file_name` | VARCHAR(255) | Yes | Original file name |
| `file_size` | INT UNSIGNED | Yes | NULL |
| `mime_type` | VARCHAR(100) | Yes | NULL |
| `template_key` | VARCHAR(50) | Yes | 'classic', 'modern', 'compact' |
| `content` | JSON | Yes | Structured JSON content |
| `ats_score` | TINYINT UNSIGNED | Yes | NULL (0-100) |
| `ats_report` | JSON | Yes | NULL (rubric breakdown + fixes) |
| `last_rendered_at` | TIMESTAMP | Yes | NULL |
| `rendered_pdf_path` | VARCHAR(255) | Yes | Private R2 bucket path |
| `parsed_data` | JSON | Yes | NULL |
| `downloads_count` | INT UNSIGNED | No | DEFAULT 0 |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |
| `deleted_at` | TIMESTAMP | Yes | NULL |

**Indexes:** `INDEX (user_id, is_default)`

### `resume_versions`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `resume_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `resumes(id)` ON DELETE CASCADE |
| `content` | JSON | No | |
| `created_at` | TIMESTAMP | Yes | NULL |

### `cover_letters`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `title` | VARCHAR(255) | No | |
| `content` | TEXT | No | |
| `is_default` | BOOLEAN | No | DEFAULT false |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

---

## 7. Applications & Screening

### `applications`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `company_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `companies(id)` ON DELETE CASCADE |
| `resume_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `resumes(id)` ON DELETE RESTRICT |
| `cover_letter_text` | TEXT | Yes | NULL |
| `expected_salary` | DECIMAL(12,2) | Yes | NULL |
| `available_from` | DATE | Yes | NULL |
| `status` | ENUM('applied','viewed','screening','shortlisted','interview','offered','hired','rejected','withdrawn') | No | DEFAULT 'applied' |
| `status_updated_at` | TIMESTAMP | Yes | NULL |
| `rating` | TINYINT UNSIGNED | Yes | NULL (1-5) |
| `source` | ENUM('easy_apply','standard','alert','recommended','external') | No | DEFAULT 'standard' |
| `is_viewed_by_employer` | BOOLEAN | No | DEFAULT false |
| `viewed_at` | TIMESTAMP | Yes | NULL |
| `rejection_reason_code` | VARCHAR(50) | Yes | NULL |
| `rejection_message` | TEXT | Yes | NULL |
| `applied_at` | TIMESTAMP | No | DEFAULT CURRENT_TIMESTAMP |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

**Constraints & Indexes:**
- `UNIQUE (job_id, user_id)`
- `INDEX (company_id, status)`
- `INDEX (job_id, status)`
- `INDEX (user_id, applied_at)`

### `application_status_histories`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `application_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `applications(id)` ON DELETE CASCADE |
| `from_status` | VARCHAR(50) | Yes | NULL |
| `to_status` | VARCHAR(50) | No | |
| `changed_by` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `note` | TEXT | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |

### `screening_questions`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `question` | TEXT | No | |
| `type` | ENUM('text','textarea','boolean','select','number') | No | DEFAULT 'text' |
| `options` | JSON | Yes | NULL (for select) |
| `is_required` | BOOLEAN | No | DEFAULT true |
| `is_knockout` | BOOLEAN | No | DEFAULT false |
| `expected_answer` | VARCHAR(255) | Yes | NULL |
| `sort_order` | INT | No | DEFAULT 0 |

### `application_answers`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `application_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `applications(id)` ON DELETE CASCADE |
| `screening_question_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `screening_questions(id)` ON DELETE CASCADE |
| `answer` | TEXT | No | |

### `application_notes`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `application_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `applications(id)` ON DELETE CASCADE |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `note` | TEXT | No | |
| `created_at` | TIMESTAMP | Yes | NULL |

### `saved_jobs`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `job_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `jobs(id)` ON DELETE CASCADE |
| `created_at` | TIMESTAMP | Yes | NULL |

**Constraints:** `UNIQUE (user_id, job_id)`

### `job_alerts`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `name` | VARCHAR(255) | No | |
| `keywords` | VARCHAR(255) | Yes | NULL |
| `job_category_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `job_categories(id)` ON DELETE SET NULL |
| `city_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `cities(id)` ON DELETE SET NULL |
| `job_type_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `job_types(id)` ON DELETE SET NULL |
| `experience_level_id` | BIGINT UNSIGNED | Yes | FOREIGN KEY -> `experience_levels(id)` ON DELETE SET NULL |
| `is_remote` | BOOLEAN | Yes | NULL |
| `salary_min` | DECIMAL(12,2) | Yes | NULL |
| `frequency` | ENUM('daily','weekly') | No | DEFAULT 'daily' |
| `is_active` | BOOLEAN | No | DEFAULT true |
| `last_sent_at` | TIMESTAMP | Yes | NULL |
| `created_at` | TIMESTAMP | Yes | NULL |
| `updated_at` | TIMESTAMP | Yes | NULL |

---

## 8. Platform, Communications & Monetization

### `email_suppressions`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `email` | VARCHAR(255) | No | UNIQUE |
| `reason` | ENUM('bounce','complaint','unsubscribe') | No | |
| `created_at` | TIMESTAMP | Yes | NULL |

### `notification_preferences`
| Column | Type | Nullable | Attributes / Constraints |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | No | AUTO_INCREMENT, PRIMARY KEY |
| `user_id` | BIGINT UNSIGNED | No | FOREIGN KEY -> `users(id)` ON DELETE CASCADE |
| `channel` | ENUM('email','in_app') | No | DEFAULT 'email' |
| `type` | VARCHAR(100) | No | e.g. 'application_status', 'job_alert' |
| `is_enabled` | BOOLEAN | No | DEFAULT true |

### Monetization Seams (Schema Now, UI Phase 3)
* `packages` (`id`, `name`, `slug`, `price`, `currency`, `job_slots`, `featured_credits`, `duration_days`, `is_active`)
* `subscriptions` (`id`, `company_id`, `package_id`, `starts_at`, `expires_at`, `status`)
* `transactions` (`id`, `company_id`, `package_id`, `amount`, `currency`, `payment_method`, `transaction_ref`, `status`, `created_at`)
