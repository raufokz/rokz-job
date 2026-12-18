<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

/**
 * Submits a finished draft. Trusted companies (tier 2+) go live at once;
 * everyone else waits in the moderator queue.
 */
class PublishJob
{
    public function __construct(private ApproveJob $approve) {}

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
            $job->forceFill(['status' => JobStatus::PENDING])->save();
            activity('jobs')->performedOn($job)->causedBy($actor)->log('submitted');

            $tier = $job->company->trust_tier;

            if ($tier->value >= config('rokz.jobs.auto_approve_tier')) {
                $this->approve->handle($job);
            }

            return $job;
        });
    }
}
