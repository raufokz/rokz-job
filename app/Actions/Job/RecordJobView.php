<?php

namespace App\Actions\Job;

use App\Enums\UserType;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Counts one view per visitor per job per day. Stores no IP: only an HMAC of IP and date, which
 * cannot be linked across days. Bots, the job's own company and admins are not counted.
 */
class RecordJobView
{
    private const BOTS = '/bot|crawl|spider|slurp|facebookexternalhit|embedly|preview|headless|lighthouse/i';

    public function handle(Job $job, ?User $viewer, ?string $ip, ?string $userAgent, ?string $referrer): bool
    {
        if ($ip === null || $userAgent === null || $userAgent === '' || preg_match(self::BOTS, $userAgent)) {
            return false;
        }

        if ($viewer !== null && ($viewer->user_type === UserType::ADMIN || $viewer->primaryCompany()?->id === $job->company_id)) {
            return false;
        }

        $hash = hash_hmac('sha256', $ip.'|'.now()->toDateString(), (string) config('app.key'));

        return DB::transaction(function () use ($job, $viewer, $hash, $referrer) {
            $seen = DB::table('job_views')
                ->where('job_id', $job->id)
                ->where('ip_hash', $hash)
                ->where('created_at', '>=', now()->startOfDay())
                ->exists();

            if ($seen) {
                return false;
            }

            DB::table('job_views')->insert([
                'job_id' => $job->id,
                'user_id' => $viewer?->id,
                'ip_hash' => $hash,
                'referrer' => $this->referrerHost($referrer),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('jobs')->where('id', $job->id)->increment('views_count');

            return true;
        });
    }

    /** Only the host: full referrer URLs can carry personal data in their query strings. */
    private function referrerHost(?string $referrer): ?string
    {
        $host = $referrer ? parse_url($referrer, PHP_URL_HOST) : null;

        return is_string($host) ? mb_substr($host, 0, 255) : null;
    }
}
