<?php

namespace App\Actions\Job;

use App\Models\Job;
use App\Models\SavedJob;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;

/** Candidates keep a list of jobs to come back to. Only open jobs can be added. */
class SaveJob
{
    public function save(User $user, Job $job): void
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates can save jobs.'));
        }

        if (! $job->isLive()) {
            throw new AuthorizationException(__('This job is no longer open.'));
        }

        if (! $this->isSaved($user, $job)) {
            (new SavedJob)->forceFill(['user_id' => $user->id, 'job_id' => $job->id])->save();
        }
    }

    public function unsave(User $user, Job $job): void
    {
        SavedJob::query()->where('user_id', $user->id)->where('job_id', $job->id)->delete();
    }

    public function isSaved(?User $user, Job $job): bool
    {
        return $user !== null && SavedJob::query()->where('user_id', $user->id)->where('job_id', $job->id)->exists();
    }
}
