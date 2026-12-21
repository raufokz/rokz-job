<?php

namespace App\Livewire\Employer;

use App\Actions\Company\JobAllowance;
use App\Actions\Job\ChangeJobLifecycle;
use App\Actions\Job\DuplicateJob;
use App\Enums\JobStatus;
use App\Models\Job;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class JobsIndex extends Component
{
    use WithPagination;

    /** Status groups an employer thinks in, rather than raw statuses. */
    public const FILTERS = [
        'all' => [],
        'live' => [JobStatus::APPROVED, JobStatus::PAUSED],
        'review' => [JobStatus::PENDING, JobStatus::CHANGES_REQUESTED, JobStatus::REJECTED],
        'drafts' => [JobStatus::DRAFT],
        'ended' => [JobStatus::CLOSED, JobStatus::EXPIRED],
    ];

    #[Url(as: 'show', except: 'all')]
    public string $filter = 'all';

    /** @var array{action: string, jobId: int}|null */
    public ?array $confirming = null;

    public ?string $status = null;

    public function mount(): void
    {
        // No company yet: the view shows an empty state instead of a 403.
        if (auth()->user()->primaryCompany() !== null) {
            Gate::authorize('viewAny', Job::class);
        }

        $this->status = session('status');

        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'all';
        }
    }

    public function updatedFilter(): void
    {
        if (! array_key_exists($this->filter, self::FILTERS)) {
            $this->filter = 'all';
        }

        $this->resetPage();
    }

    /** Opens the confirmation for close or delete; the dialog names what will happen. */
    public function ask(string $action, int $jobId): void
    {
        if (! in_array($action, ['close', 'delete'], true)) {
            return;
        }

        // The view opens the dialog once this call has finished rendering its text.
        $this->confirming = ['action' => $action, 'jobId' => $this->find($jobId)->id];
    }

    public function confirm(ChangeJobLifecycle $lifecycle): void
    {
        if (! $this->confirming) {
            return;
        }

        $job = $this->find($this->confirming['jobId']);

        if ($this->confirming['action'] === 'close') {
            $lifecycle->close($job, auth()->user());
            $this->status = __('":title" is closed.', ['title' => $job->title]);
        } else {
            $lifecycle->deleteDraft($job, auth()->user());
            $this->status = __('The draft ":title" was deleted.', ['title' => $job->title]);
        }

        $this->confirming = null;
    }

    public function pause(int $jobId, ChangeJobLifecycle $lifecycle): void
    {
        $job = $lifecycle->pause($this->find($jobId), auth()->user());
        $this->status = __('":title" is paused. Candidates cannot see it until you resume it.', ['title' => $job->title]);
    }

    public function resume(int $jobId, ChangeJobLifecycle $lifecycle): void
    {
        $job = $lifecycle->resume($this->find($jobId), auth()->user());
        $this->status = $job->status === JobStatus::EXPIRED
            ? __('":title" ran out of time while paused, so it is now expired.', ['title' => $job->title])
            : __('":title" is live again.', ['title' => $job->title]);
    }

    public function duplicate(int $jobId, DuplicateJob $duplicate): mixed
    {
        $copy = $duplicate->handle($this->find($jobId), auth()->user());

        return $this->redirectRoute('employer.jobs.edit', $copy);
    }

    /** CompanyScope limits this to the employer's own company; the policy is checked again. */
    private function find(int $jobId): Job
    {
        $job = Job::query()->withCount('applications')->findOrFail($jobId);
        Gate::authorize('view', $job);

        return $job;
    }

    public function render(): View
    {
        $statuses = self::FILTERS[$this->filter] ?? [];

        /** @var LengthAwarePaginator<int, Job> $jobs */
        $jobs = Job::query()
            ->with('city')
            ->withCount('applications')
            ->when($statuses, fn ($query) => $query->whereIn('status', $statuses))
            ->latest('updated_at')
            ->paginate(15);

        $company = auth()->user()->primaryCompany();
        $allowance = app(JobAllowance::class);

        $confirmJob = $this->confirming ? Job::query()->withCount('applications')->find($this->confirming['jobId']) : null;

        return view('livewire.employer.jobs-index', [
            'jobs' => $jobs,
            'hasCompany' => $company !== null,
            'slots' => $company ? [
                'open' => $allowance->openCount($company),
                'free' => JobAllowance::free(),
                'credits' => (int) $company->job_credits,
            ] : null,
            'confirmJob' => $confirmJob,
            'canPost' => auth()->user()->can('create', Job::class),
            'canManage' => auth()->user()->canManageHiringAt((int) auth()->user()->primaryCompany()?->id),
            'filters' => [
                'all' => __('All'),
                'live' => __('Live'),
                'review' => __('In review'),
                'drafts' => __('Drafts'),
                'ended' => __('Ended'),
            ],
        ])->layout('layouts.app', ['title' => __('Jobs')]);
    }
}
