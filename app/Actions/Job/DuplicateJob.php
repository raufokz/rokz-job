<?php

namespace App\Actions\Job;

use App\Enums\JobStatus;
use App\Models\Job;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Copies a job into a new draft of the same company. Nothing about its review comes along. */
class DuplicateJob
{
    public function handle(Job $job, User $actor): Job
    {
        Gate::forUser($actor)->authorize('view', $job);
        Gate::forUser($actor)->authorize('create', Job::class);

        $copy = new Job;
        $copy->fill($job->only($job->getFillable()));
        $copy->title = Str::limit(__('Copy of :title', ['title' => $job->title]), 120, '');
        $copy->slug = Str::slug($copy->title).'-'.Str::lower(Str::random(6));
        $copy->forceFill([
            'company_id' => $job->company_id,
            'created_by' => $actor->id,
            'status' => JobStatus::DRAFT,
            'quality_score' => $job->quality_score,
            'duplicate_hash' => null,
        ])->save();

        activity('jobs')->performedOn($copy)->causedBy($actor)
            ->withProperties(['from_job' => $job->id])
            ->log('duplicated');

        return $copy;
    }
}
