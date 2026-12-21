<?php

namespace App\Livewire\Candidate;

use App\Actions\Job\SaveJob;
use App\Models\Job;
use App\Models\SavedJob;
use Illuminate\Contracts\View\View;
use Livewire\Component;
use Livewire\WithPagination;

class SavedJobs extends Component
{
    use WithPagination;

    public ?string $status = null;

    public function remove(int $jobId, SaveJob $action): void
    {
        $saved = SavedJob::query()->where('user_id', auth()->id())->where('job_id', $jobId)->with('job')->first();

        if ($saved?->job instanceof Job) {
            $action->unsave(auth()->user(), $saved->job);
            $this->status = __('":title" was removed from your saved jobs.', ['title' => $saved->job->title]);
        }
    }

    public function render(): View
    {
        $saved = SavedJob::query()
            ->where('user_id', auth()->id())
            ->whereHas('job')
            ->with(['job' => fn ($q) => $q->with(['company:id,name,slug,logo,is_verified,is_government,status', 'city:id,name,slug', 'jobType:id,name,slug'])])
            ->latest()
            ->paginate(15);

        return view('livewire.candidate.saved-jobs', ['saved' => $saved])
            ->layout('layouts.app', ['title' => __('Saved jobs')]);
    }
}
