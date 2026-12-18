<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;

/**
 * Moves live and paused jobs past their expiry date to expired. Runs daily from the scheduler.
 * Platform-wide on purpose, so the company scope is lifted.
 */
class ExpireJobs
{
    /** @return int how many jobs expired */
    public function handle(): int
    {
        $expired = 0;

        Job::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->whereIn('status', [JobStatus::APPROVED, JobStatus::PAUSED])
            ->where('expires_at', '<=', now())
            ->select(['id', 'status', 'expires_at'])
            ->chunkById(500, function ($jobs) use (&$expired) {
                $ids = $jobs->pluck('id');

                // A plain update: status changes still only happen here, in an Action.
                Job::query()->withoutGlobalScope(CompanyScope::class)->whereKey($ids)
                    ->update(['status' => JobStatus::EXPIRED, 'updated_at' => now()]);

                $expired += $ids->count();
            });

        if ($expired > 0) {
            activity('jobs')->withProperties(['count' => $expired])->log('expired');
        }

        return $expired;
    }
}
