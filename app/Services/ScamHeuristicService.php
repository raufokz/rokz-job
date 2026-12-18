<?php

namespace App\Services;

use App\Enums\ApplyMethod;
use App\Models\Job;
use Illuminate\Support\Str;

/**
 * Cheap signals that a job may be a scam. A flag never rejects a job by itself:
 * it keeps the job out of auto-approval and shows the moderator what to look at.
 */
class ScamHeuristicService
{
    private const MONEY_PHRASES = [
        'registration fee', 'registration charges', 'security deposit', 'training fee', 'processing fee',
        'refundable fee', 'pay to apply', 'joining fee', 'deposit of', 'investment required',
    ];

    private const SHORTENERS = ['bit.ly', 'tinyurl.com', 'goo.gl', 't.co', 'is.gd', 'cutt.ly', 'rb.gy'];

    /** @return list<string> plain-language flags for the moderator */
    public function flags(Job $job): array
    {
        $text = Str::lower(strip_tags(implode(' ', [
            $job->title, $job->description, $job->responsibilities, $job->requirements, $job->benefits,
        ])));

        $flags = [];

        foreach (self::MONEY_PHRASES as $phrase) {
            if (str_contains($text, $phrase)) {
                $flags[] = __('Mentions ":phrase"', ['phrase' => $phrase]);
            }
        }

        if (preg_match('/whats\s?app|telegram/i', $text)) {
            $flags[] = __('Asks candidates to move to WhatsApp or Telegram');
        }

        if (preg_match('/(\+?92|0)3\d{2}[\s-]?\d{7}/', $text)) {
            $flags[] = __('Contains a mobile number in the job text');
        }

        $freeDomains = config('rokz.companies.free_email_domains');
        $applyDomain = Str::lower(Str::after((string) $job->apply_email, '@'));

        if ($job->apply_method === ApplyMethod::EMAIL && in_array($applyDomain, $freeDomains, true)) {
            $flags[] = __('Applications go to a free email address (:domain)', ['domain' => $applyDomain]);
        }

        $host = Str::lower((string) parse_url((string) $job->external_url, PHP_URL_HOST));

        if ($host !== '' && in_array(Str::after($host, 'www.'), self::SHORTENERS, true)) {
            $flags[] = __('The application link uses a link shortener');
        }

        if ($job->salary_min !== null && $job->salary_max !== null
            && (float) $job->salary_min > 0 && (float) $job->salary_max > 5 * (float) $job->salary_min) {
            $flags[] = __('Salary range is unusually wide');
        }

        return $flags;
    }
}
