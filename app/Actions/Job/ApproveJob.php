<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Notifications\JobReviewed;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** Puts a job live. A null moderator means auto-approval for a trusted company. */
class ApproveJob
{
    public function handle(Job $job, ?User $moderator = null): Job
    {
        if ($moderator) {
            Gate::forUser($moderator)->authorize('moderate', $job);
        }

        if ($job->status !== JobStatus::PENDING) {
            throw new InvalidArgumentException("Job {$job->id} is {$job->status->value}, not pending.");
        }

        $now = now();

        $job->forceFill([
            'status' => JobStatus::APPROVED,
            'approved_by' => $moderator?->id,
            'approved_at' => $now,
            'published_at' => $job->published_at ?? $now,
            'expires_at' => $now->copy()->addDays(config('rokz.jobs.lifetime_days')),
            'rejection_reason_code' => null,
            'rejection_note' => null,
        ])->save();

        activity('jobs')->performedOn($job)->causedBy($moderator)
            ->withProperties(['auto' => $moderator === null])
            ->log('approved');

        $job->creator?->notify((new JobReviewed($job))->afterCommit());

        return $job;
    }
}
