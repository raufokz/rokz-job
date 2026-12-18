<?php

namespace App\Livewire\Public;

use App\Actions\Job\ReportJob;
use App\Actions\Job\SaveJob;
use App\Enums\JobReportReason;
use App\Models\Job;
use App\Models\Scopes\CompanyScope;
use Illuminate\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Save and Report on a job page. Thin: validates, calls the Actions. */
class JobActions extends Component
{
    #[Locked]
    public int $jobId;

    public string $reason = '';

    public string $description = '';

    public bool $reported = false;

    public ?string $status = null;

    public function mount(Job $job): void
    {
        $this->jobId = $job->id;
    }

    public function toggleSave(SaveJob $action): void
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $job = $this->job();
        if ($action->isSaved($user, $job)) {
            $action->unsave($user, $job);
            $this->status = __('Removed from your saved jobs.');
        } else {
            $action->save($user, $job);
            $this->status = __('Saved. Find it under Saved jobs in your account.');
        }
    }

    public function report(ReportJob $action): void
    {
        $user = auth()->user();
        abort_if($user === null, 403);

        $data = $this->validate(ReportJob::rules(), ReportJob::messages());

        $action->handle($user, $this->job(), JobReportReason::from($data['reason']), $data['description'] ?? null);

        $this->reset('reason', 'description');
        $this->reported = true;
        $this->dispatch('close-modal', name: 'report-job');
        $this->status = __('Thank you. A moderator will review this job.');
    }

    public function render(SaveJob $save): View
    {
        $user = auth()->user();
        $job = $this->job();

        return view('livewire.public.job-actions', [
            'job' => $job,
            'canSave' => $user === null || $user->isCandidate(),
            'saved' => $save->isSaved($user, $job),
            'ownCompany' => $user !== null && $user->primaryCompany()?->id === $job->company_id,
            'reasons' => JobReportReason::options(),
        ]);
    }

    private function job(): Job
    {
        return Job::query()->withoutGlobalScope(CompanyScope::class)->with('company:id,status')->findOrFail($this->jobId);
    }
}
