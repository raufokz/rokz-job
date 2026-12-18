<?php

namespace App\Livewire\Employer;

use App\Models\Application;
use App\Models\Job;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();
        $company = $user->primaryCompany();

        return view('livewire.employer.dashboard', [
            'company' => $company,
            'activeJobsCount' => $company ? Job::withoutGlobalScopes()->where('company_id', $company->id)->where('status', 'approved')->count() : 0,
            'totalApplicantsCount' => $company ? Application::withoutGlobalScopes()->where('company_id', $company->id)->count() : 0,
        ])->layout('layouts.app');
    }
}
