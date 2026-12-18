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
