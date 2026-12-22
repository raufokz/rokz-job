<?php

namespace App\Livewire\Candidate;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/** Every job the candidate applied for, newest first. */
class Applications extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $status = '';

    public function filter(string $group): void
    {
        $this->status = array_key_exists($group, ApplicationStatus::groups()) ? $group : '';
        $this->resetPage();
    }

    public function render(): View
    {
        $groups = ApplicationStatus::groups();
        $statuses = $groups[$this->status]['statuses'] ?? null;

        $applications = Application::query()->forCandidateList(auth()->user())
            ->when($statuses, fn ($q) => $q->whereIn('status', $statuses))
            ->paginate(15);

        return view('livewire.candidate.applications', [
            'applications' => $applications,
            'groups' => $groups,
            'filtered' => $statuses !== null,
        ])->layout('layouts.app', ['title' => __('Applications')]);
    }
}
