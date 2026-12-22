<?php

namespace App\Livewire\Candidate;

use App\Actions\Candidate\ProfileCompletion;
use App\Models\Application;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class Dashboard extends Component
{
    public function render(): View
    {
        /** @var User $user */
        $user = auth()->user();
        $user->loadCount(['resumes', 'applications', 'savedJobs'])->load('candidateProfile');

        return view('livewire.candidate.dashboard', [
            'user' => $user,
            'recent' => Application::query()->forCandidateList($user)->limit(3)->get(),
            'completion' => ProfileCompletion::for($user, $user->candidateProfile),
        ])->layout('layouts.app', ['title' => __('Dashboard')]);
    }
}
