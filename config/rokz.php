<?php

return [

    'jobs' => [
        // An approved job expires this many days after it goes live.
        'lifetime_days' => (int) env('ROKZ_JOB_LIFETIME_DAYS', 60),

        // Jobs a company may submit per day (CLAUDE.md rate limits).
        'posts_per_company_per_day' => 20,

        // Companies at this trust tier or above skip the review queue when no check flags
        // the job. 0: every company goes live at once (product ruling, spec §3.16).
        'auto_approve_tier' => 0,

        // Live and pending jobs a company may have at once without spending job credits.
        'free_open_jobs' => 3,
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

    'applications' => [
        'per_hour' => 30,
        'per_day' => 100,
    ],

    'alerts' => [
        'max_per_candidate' => 10,
        // New jobs listed per alert in one email; the rest are behind a link.
        'jobs_per_alert' => 10,
        // Emails go out in the morning, and "today" and "Monday" are counted, in this timezone.
        'timezone' => 'Asia/Karachi',
        'send_at' => '08:00',
    ],

    'cvs' => [
        'disk' => env('ROKZ_CV_DISK', 'cvs-local'),
        'max_kb' => 5120,
        'max_per_candidate' => 10,
        // Signed download links and the storage URLs behind them live this long.
        'url_minutes' => 5,
        // The design tokens ink, slate, line and primary-dark: a PDF cannot read the stylesheet.
        'pdf_colors' => ['text' => '#0B1220', 'soft' => '#475569', 'line' => '#E2E8F0', 'accent' => '#1747C4'],
    ],

    'companies' => [
        // Email domains that never prove ownership of a company website.
        'free_email_domains' => [
            'gmail.com', 'googlemail.com', 'yahoo.com', 'ymail.com', 'hotmail.com', 'outlook.com',
            'live.com', 'msn.com', 'icloud.com', 'me.com', 'aol.com', 'proton.me', 'protonmail.com',
            'zoho.com', 'gmx.com', 'mail.com', 'yandex.com',
        ],

        // Throwaway inboxes: refused at employer signup (App\Rules\PermanentEmail). Subdomains count.
        'disposable_email_domains' => [
            '10minutemail.com', '10minutemail.net', '20minutemail.com', 'anonaddy.me', 'burnermail.io',
            'byom.de', 'discard.email', 'dispostable.com', 'dropmail.me', 'emailondeck.com',
            'fakeinbox.com', 'fakemail.net', 'getairmail.com', 'getnada.com', 'guerrillamail.biz',
            'guerrillamail.com', 'guerrillamail.de', 'guerrillamail.info', 'guerrillamail.net', 'guerrillamail.org',
            'guerrillamailblock.com', 'harakirimail.com', 'inboxbear.com', 'incognitomail.org', 'mailcatch.com',
            'maildrop.cc', 'mailinator.com', 'mailinator.net', 'mailnesia.com', 'mailpoof.com',
            'mailsac.com', 'mailtemp.net', 'mintemail.com', 'moakt.com', 'mohmal.com',
            'mytemp.email', 'nada.email', 'sharklasers.com', 'spam4.me', 'spambox.us',
            'spamgourmet.com', 'temp-mail.io', 'temp-mail.org', 'tempail.com', 'tempinbox.com',
            'tempm.com', 'tempmail.dev', 'tempmail.net', 'tempmailo.com', 'tempr.email',
            'throwawaymail.com', 'tmail.ws', 'tmpmail.net', 'tmpmail.org', 'trashmail.com',
            'trashmail.de', 'trashmail.net', 'yopmail.com', 'yopmail.fr', 'yopmail.net',
        ],

        'logo' => [
            'disk' => env('ROKZ_LOGO_DISK', 'public'),
            'max_kb' => 1024,
        ],
    ],

];
