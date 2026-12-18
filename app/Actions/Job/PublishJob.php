<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use App\Services\DuplicateDetectionService;
use App\Services\ScamHeuristicService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Submits a finished draft. Trusted companies (tier 2+) go live at once unless
 * the scam or duplicate checks flag the job; everyone else waits for a moderator.
 */
class PublishJob
{
    public function __construct(
        private ApproveJob $approve,
        private ScamHeuristicService $scam,
        private DuplicateDetectionService $duplicates,
    ) {}

    public function handle(Job $job, User $actor): Job
    {
        Gate::forUser($actor)->authorize('update', $job);
        Gate::forUser($actor)->authorize('create', Job::class); // company must still be approved

        if (! $job->status->isEditable()) {
            throw new InvalidArgumentException("Job {$job->id} is {$job->status->value} and cannot be submitted.");
        }

        if ($job->description === null || $job->city_id === null) {
            throw ValidationException::withMessages(['job' => __('Finish every step before you submit.')]);
        }

        $key = 'job-post:company:'.$job->company_id;
        $limit = config('rokz.jobs.posts_per_company_per_day');

        if (RateLimiter::tooManyAttempts($key, $limit)) {
            throw ValidationException::withMessages([
                'job' => __('Your company can submit :limit jobs a day. Try again tomorrow.', ['limit' => $limit]),
            ]);
        }

        RateLimiter::hit($key, 86400);

        return DB::transaction(function () use ($job, $actor) {
            $flags = $this->scam->flags($job);

            foreach ($this->duplicates->find($job) as $duplicate) {
                $flags[] = __('Looks like job #:id ":title"', ['id' => $duplicate->id, 'title' => $duplicate->title]);
            }

            $job->forceFill([
                'status' => JobStatus::PENDING,
                'submitted_at' => now(),
                'moderation_flags' => $flags ?: null,
            ])->save();

            activity('jobs')->performedOn($job)->causedBy($actor)
                ->withProperties(['flags' => $flags])
                ->log('submitted');

            // Trusted companies skip the queue, unless a check flagged something.
            if ($flags === [] && $job->company->trust_tier->value >= config('rokz.jobs.auto_approve_tier')) {
                $this->approve->handle($job);
            }

            return $job;
        });
    }
}
