<?php

namespace App\Livewire\Candidate;

use App\Actions\Application\WithdrawApplication;
use App\Models\Application;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One application: what was sent, and every step it has been through. */
class ApplicationDetail extends Component
{
    #[Locked]
    public int $applicationId;

    public ?string $notice = null;

    public function mount(int $application): void
    {
        $this->applicationId = $application;
        $this->application();
    }

    public function withdraw(WithdrawApplication $withdraw): void
    {
        $withdraw->handle($this->application(), auth()->user());
        $this->notice = __('Your application was withdrawn.');
    }

    /** Someone else's application is simply not found. */
    private function application(): Application
    {
        return Application::query()->forCandidateList(auth()->user())->findOrFail($this->applicationId);
    }

    public function render(): View
    {
        $application = $this->application()->load([
            'resume:id,title,deleted_at',
            // The note on a step belongs to the employer: it is never loaded here.
            'statusHistories' => fn ($q) => $q->select(['id', 'application_id', 'to_status', 'created_at'])->oldest()->oldest('id'),
        ]);

        return view('livewire.candidate.application-detail', ['application' => $application])
            ->layout('layouts.app', ['title' => __('Application')]);
    }
}
