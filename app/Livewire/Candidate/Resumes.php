<?php

namespace App\Livewire\Candidate;

use App\Actions\Resume\DeleteResume;
use App\Actions\Resume\DownloadResume;
use App\Actions\Resume\RenameResume;
use App\Actions\Resume\SetDefaultResume;
use App\Livewire\Concerns\UploadsResume;
use App\Models\Resume;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** My CVs: upload, rename, choose the default, download, delete. */
class Resumes extends Component
{
    use UploadsResume;

    public ?string $status = null;

    #[Locked]
    public ?int $renamingId = null;

    public string $title = '';

    #[Locked]
    public ?int $deletingId = null;

    public function updatingFile(): void
    {
        $this->status = null;
    }

    protected function resumeUploaded(Resume $resume): void
    {
        $this->status = $resume->is_default
            ? __('":title" is uploaded and is your default CV.', ['title' => $resume->title])
            : __('":title" is uploaded.', ['title' => $resume->title]);
    }

    public function startRename(int $id): void
    {
        $this->renamingId = $id;
        $this->title = $this->own($id)->title;
        $this->resetErrorBag();
        $this->dispatch('open-modal', name: 'cv-rename');
    }

    public function updatedTitle(): void
    {
        $this->validateOnly('title', RenameResume::rules(), RenameResume::messages());
    }

    public function rename(RenameResume $rename): void
    {
        $rename->handle($this->own((int) $this->renamingId), $this->title, auth()->user());

        $this->resetErrorBag();
        $this->status = __('CV renamed.');
        $this->dispatch('close-modal', name: 'cv-rename');
    }

    public function makeDefault(int $id, SetDefaultResume $action): void
    {
        $resume = $this->own($id);
        $action->handle($resume, auth()->user());

        $this->status = __('":title" is now your default CV.', ['title' => $resume->title]);
    }

    public function download(int $id, DownloadResume $download): void
    {
        $this->redirect($download->link($this->own($id), auth()->user()));
    }

    public function confirmDelete(int $id): void
    {
        $this->deletingId = $this->own($id)->id;
        $this->dispatch('open-modal', name: 'cv-delete');
    }

    public function delete(DeleteResume $delete): void
    {
        $resume = $this->own((int) $this->deletingId);
        $delete->handle($resume, auth()->user());

        $this->deletingId = null;
        $this->status = __('":title" was deleted.', ['title' => $resume->title]);
    }

    /** Someone else's CV is simply not found. */
    private function own(int $id): Resume
    {
        return auth()->user()->resumes()->findOrFail($id);
    }

    public function render(): View
    {
        $resumes = auth()->user()->resumes()->withCount('applications')
            ->orderByDesc('is_default')->latest()->latest('id')->get();

        return view('livewire.candidate.resumes', [
            'resumes' => $resumes,
            'deleting' => $resumes->firstWhere('id', $this->deletingId),
            'max' => (int) config('rokz.cvs.max_per_candidate'),
        ])->layout('layouts.app', ['title' => __('My CVs')]);
    }
}
