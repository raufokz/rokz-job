<?php

namespace App\Livewire\Employer;

use App\Actions\Application\AddApplicationNote;
use App\Actions\Application\ChangeApplicationStatus;
use App\Actions\Application\MarkApplicationViewed;
use App\Actions\Resume\DownloadResume;
use App\Enums\ApplicationRejectionReason;
use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** One applicant: what they sent, the stage they are at and the team's notes. */
class ApplicantDetail extends Component
{
    #[Locked]
    public int $applicationId;

    public string $stage = '';

    public string $reason = '';

    public string $message = '';

    public string $note = '';

    public ?string $notice = null;

    public function mount(int $application, MarkApplicationViewed $viewed): void
    {
        $this->applicationId = $application;
        $viewed->handle($this->application(), auth()->user());
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['reason', 'message'], true)) {
            $this->validateOnly($property, ChangeApplicationStatus::rejectRules(), ChangeApplicationStatus::rejectMessages());
        }
    }

    public function download(DownloadResume $download): void
    {
        $application = $this->application();
        $resume = $application->resume;
        abort_if($resume === null, 404);

        $this->redirect($download->link($resume, auth()->user(), $application));
    }

    public function move(ChangeApplicationStatus $change): void
    {
        $to = ApplicationStatus::tryFrom($this->stage);
        if ($to === null) {
            $this->addError('stage', __('Choose a stage from the list.'));

            return;
        }

        $this->done($change->moveTo($this->application(), $to, auth()->user()));
    }

    public function reject(ChangeApplicationStatus $change): void
    {
        $this->done($change->reject($this->application(), ['reason' => $this->reason, 'message' => $this->message], auth()->user()));
        $this->dispatch('close-modal', name: 'reject');
    }

    public function addNote(AddApplicationNote $add): void
    {
        $add->handle($this->application(), $this->note, auth()->user());

        $this->reset('note');
        $this->resetErrorBag();
        $this->notice = __('Note added.');
    }

    private function done(Application $application): void
    {
        $this->reset('stage', 'reason', 'message');
        $this->resetErrorBag();
        $this->notice = __('Moved to ":stage". The candidate will get an email.', ['stage' => $application->status->label()]);
    }

    /** CompanyScope hides other companies' applications (404); the policy is checked again. */
    private function application(): Application
    {
        $application = Application::query()->findOrFail($this->applicationId);
        Gate::authorize('view', $application);

        return $application;
    }

    public function render(): View
    {
        $application = $this->application()->load([
            'candidate:id,name',
            'job' => fn ($q) => $q->withTrashed()->select(['id', 'title', 'salary_currency', 'deleted_at']),
            'resume',
            'statusHistories' => fn ($q) => $q->with('actor:id,name')->oldest()->oldest('id'),
            'notes' => fn ($q) => $q->with('author:id,name')->latest()->latest('id'),
        ]);

        return view('livewire.employer.applicant-detail', [
            'application' => $application,
            'canManage' => auth()->user()->can('changeStatus', $application),
            'canDownload' => $application->resume !== null && auth()->user()->can('download', $application->resume),
            'stages' => array_filter(ChangeApplicationStatus::stages(), fn (ApplicationStatus $s) => $s !== $application->status),
            'reasons' => ApplicationRejectionReason::options(),
        ])->layout('layouts.app', ['title' => __('Applicant')]);
    }
}
