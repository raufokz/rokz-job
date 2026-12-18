<?php

namespace App\Livewire\Admin;

use App\Models\Company;
use App\Models\Job;
use App\Models\User;
use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        return view('livewire.admin.dashboard', [
            'totalUsers' => User::count(),
            'totalJobs' => Job::withoutGlobalScopes()->count(),
            'totalCompanies' => Company::count(),
            'pendingJobs' => Job::withoutGlobalScopes()->where('status', 'pending')->count(),
            'pendingCompanies' => Company::where('status', 'pending')->count(),
        ])->layout('layouts.app');
    }
}
