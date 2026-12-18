<?php

namespace App\Livewire\Employer;

use App\Enums\JobStatus;
use App\Models\Job;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        // Counts go through the company's own relations; CompanyScope still applies to both.
        $company = auth()->user()->primaryCompany()?->loadCount([
            'jobs as live_jobs_count' => fn ($query) => $query->where('status', JobStatus::APPROVED),
            'applications',
        ]);

        return view('livewire.employer.dashboard', [
            'company' => $company,
            'canPost' => auth()->user()->can('create', Job::class),
        ])
            ->layout('layouts.app', ['title' => __('Dashboard')]);
    }
}
