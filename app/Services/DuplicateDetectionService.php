<?php

namespace App\Services;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use Illuminate\Support\Collection;

/** Finds jobs that look like the same posting submitted again. */
class DuplicateDetectionService
{
    /** @return Collection<int, Job> */
    public function find(Job $job): Collection
    {
        if ($job->duplicate_hash === null) {
            return collect();
        }

        // Duplicates are checked across the whole platform, so the company scope is lifted on purpose.
        return Job::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->whereKeyNot($job->id)
            ->where('duplicate_hash', $job->duplicate_hash)
            ->whereNotIn('status', [JobStatus::DRAFT, JobStatus::REJECTED])
            ->limit(5)
            ->get(['id', 'title', 'status', 'company_id']);
    }
}
