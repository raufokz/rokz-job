<?php

namespace App\Livewire\Candidate;

use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        $user = auth()->user()->loadCount(['resumes', 'applications', 'savedJobs']);

        return view('livewire.candidate.dashboard', ['user' => $user])
            ->layout('layouts.app', ['title' => __('Dashboard')]);
    }
}
