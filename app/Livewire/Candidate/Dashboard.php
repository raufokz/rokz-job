<?php

namespace App\Livewire\Candidate;

use Livewire\Component;

class Dashboard extends Component
{
    public function render()
    {
        $user = auth()->user();

        return view('livewire.candidate.dashboard', [
            'user' => $user,
            'resumesCount' => $user->resumes()->count(),
            'applicationsCount' => $user->applications()->count(),
        ])->layout('layouts.app');
    }
}
