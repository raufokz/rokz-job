<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Enums\RejectionReason;
use App\Models\Job;
use App\Models\User;
use App\Notifications\JobReviewed;
use Illuminate\Support\Facades\Gate;
use InvalidArgumentException;

/** The two "not yet" outcomes of review. Both send the job back to the employer. */
class RejectJob
{
    public function reject(Job $job, User $moderator, RejectionReason $reason, ?string $note = null): Job
    {
        $note = $this->checkNote($reason->needsNote(), $note);

        return $this->decide($job, $moderator, JobStatus::REJECTED, $reason->value, $note, 'rejected');
    }

    public function requestChanges(Job $job, User $moderator, string $note): Job
    {
        return $this->decide($job, $moderator, JobStatus::CHANGES_REQUESTED, null, $this->checkNote(true, $note), 'changes requested');
    }

    private function checkNote(bool $required, ?string $note): ?string
    {
        $note = trim((string) $note) ?: null;

        if ($required && mb_strlen((string) $note) < 10) {
            throw new InvalidArgumentException('A note of at least 10 characters is required.');
        }

        return $note;
    }

    private function decide(Job $job, User $moderator, JobStatus $to, ?string $code, ?string $note, string $event): Job
    {
        Gate::forUser($moderator)->authorize('moderate', $job);

        if ($job->status !== JobStatus::PENDING) {
            throw new InvalidArgumentException("Job {$job->id} is {$job->status->value}, not pending.");
        }

        $job->forceFill([
            'status' => $to,
            'rejection_reason_code' => $code,
            'rejection_note' => $note,
        ])->save();

        activity('jobs')->performedOn($job)->causedBy($moderator)
            ->withProperties(array_filter(['reason' => $code, 'note' => $note]))
            ->log($event);

        $job->creator?->notify((new JobReviewed($job))->afterCommit());

        return $job;
    }
}
