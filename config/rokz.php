<?php

return [

    'jobs' => [
        // An approved job expires this many days after it goes live.
        'lifetime_days' => (int) env('ROKZ_JOB_LIFETIME_DAYS', 60),

        // Jobs a company may submit per day (CLAUDE.md rate limits).
        'posts_per_company_per_day' => 20,

        // Companies at this trust tier or above skip the review queue.
        'auto_approve_tier' => 2,
    ],

    'search' => [
        // Driver behind JobSearchService. MVP: MySQL FULLTEXT only (CLAUDE.md rule 7).
        'driver' => env('ROKZ_SEARCH_DRIVER', 'mysql'),
        'per_page' => 20,
        // CLAUDE.md rate limit: search 60/min per IP.
        'per_minute' => 60,
        // The minimum-salary filter compares pay converted to a month.
        'hours_per_month' => 176,
        'days_per_month' => 22,
    ],

    'seo' => [
        // Spec §13: a programmatic landing page is indexed (and in the sitemap) only with this many live jobs.
        'landing_min_jobs' => 3,
        // A category shows in the salary guide only with this many live jobs that show a PKR salary.
        'salary_guide_min_jobs' => 5,
        // Rebuilt daily by rokz:sitemap; robots.txt links to it once it exists.
        'sitemap_path' => env('ROKZ_SITEMAP_PATH', public_path('sitemap.xml')),
    ],

    'articles' => [
        // Guards against thin content: a shorter article cannot be published.
        'min_words_to_publish' => 300,
        'per_page' => 12,
    ],

    'cvs' => [
        'disk' => env('ROKZ_CV_DISK', 'cvs-local'),
        'max_kb' => 5120,
        // Signed download links and the storage URLs behind them live this long.
        'url_minutes' => 5,
    ],

    'companies' => [
        // Email domains that never prove ownership of a company website.
        'free_email_domains' => [
            'gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'hotmail.com', 'outlook.com',
            'live.com', 'msn.com', 'icloud.com', 'me.com', 'aol.com', 'proton.me', 'protonmail.com',
            'zoho.com', 'gmx.com', 'mail.com', 'yandex.com',
        ],

        'logo' => [
            'disk' => env('ROKZ_LOGO_DISK', 'public'),
            'max_kb' => 1024,
        ],
    ],

];
