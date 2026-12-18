<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** The employer's own status changes: pause, resume, close, and deleting a draft. */
class ChangeJobLifecycle
{
    public function pause(Job $job, User $actor): Job
    {
        return $this->move($job, $actor, [JobStatus::APPROVED], JobStatus::PAUSED, 'paused');
    }

    /** A paused job whose time ran out comes back as expired, not live. */
    public function resume(Job $job, User $actor): Job
    {
        $to = $job->expires_at?->isPast() ? JobStatus::EXPIRED : JobStatus::APPROVED;

        return $this->move($job, $actor, [JobStatus::PAUSED], $to, 'resumed');
    }

    public function close(Job $job, User $actor): Job
    {
        $job->closed_at = now();

        return $this->move($job, $actor, [JobStatus::APPROVED, JobStatus::PAUSED], JobStatus::CLOSED, 'closed');
    }

    /** Drafts only; a job that was ever submitted keeps its history. Soft delete. */
    public function deleteDraft(Job $job, User $actor): void
    {
        Gate::forUser($actor)->authorize('delete', $job);

        if ($job->status !== JobStatus::DRAFT) {
            throw new InvalidArgumentException("Job {$job->id} is not a draft.");
        }

        $job->delete();
        activity('jobs')->performedOn($job)->causedBy($actor)->log('draft deleted');
    }

    /** @param  list<JobStatus>  $from */
    private function move(Job $job, User $actor, array $from, JobStatus $to, string $event): Job
    {
        Gate::forUser($actor)->authorize('update', $job);

        if (! in_array($job->status, $from, true)) {
            throw new InvalidArgumentException("Job {$job->id} cannot be {$event} from {$job->status->value}.");
        }

        $job->forceFill(['status' => $to])->save();
        activity('jobs')->performedOn($job)->causedBy($actor)->log($event);

        return $job;
    }
}
