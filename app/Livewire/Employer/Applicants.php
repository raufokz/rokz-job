<?php

namespace App\Livewire\Employer;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Job;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Everyone who applied to the company, newest first. CompanyScope limits every query here. */
class Applicants extends Component
{
    use WithPagination;

    /** Stages an employer thinks in, rather than the nine statuses. */
    public const FILTERS = [
        'all' => [],
        'new' => [ApplicationStatus::APPLIED],
        'review' => [ApplicationStatus::VIEWED, ApplicationStatus::SCREENING],
        'shortlisted' => [ApplicationStatus::SHORTLISTED],
        'interview' => [ApplicationStatus::INTERVIEW],
        'offer' => [ApplicationStatus::OFFERED, ApplicationStatus::HIRED],
        'closed' => [ApplicationStatus::REJECTED, ApplicationStatus::WITHDRAWN],
    ];

    #[Url(as: 'show', except: 'all')]
    public string $filter = 'all';

    #[Url(except: '')]
    public string $job = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function clear(): void
    {
        $this->reset('filter', 'job');
        $this->resetPage();
    }

    public function render(): View
    {
        $company = auth()->user()->primaryCompany();
        $statuses = self::FILTERS[$this->filter] ?? [];

        $applications = Application::query()
            // The scope already limits this; said again because a leak here is the worst bug there is.
            ->where('applications.company_id', (int) $company?->id)
            ->with(['candidate:id,name', 'job' => fn ($q) => $q->withTrashed()->select(['id', 'title', 'deleted_at'])])
            ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
            ->when($this->job !== '', fn ($q) => $q->where('job_id', (int) $this->job))
            ->latest('applied_at')->latest('id')
            ->paginate(20);

        return view('livewire.employer.applicants', [
            'hasCompany' => $company !== null,
            'applications' => $applications,
            'filtered' => $statuses !== [] || $this->job !== '',
            'jobs' => Job::query()->where('company_id', (int) $company?->id)->whereHas('applications')->orderBy('title')->pluck('title', 'id'),
            'canPost' => auth()->user()->can('create', Job::class),
            'filters' => [
                'all' => __('All'),
                'new' => __('New'),
                'review' => __('In review'),
                'shortlisted' => __('Shortlisted'),
                'interview' => __('Interview'),
                'offer' => __('Offer'),
                'closed' => __('Closed'),
            ],
        ])->layout('layouts.app', ['title' => __('Applicants')]);
    }
}
