<?php

namespace App\Livewire\Concerns;

use App\Actions\Resume\UploadResume;
use App\Models\Resume;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/** One-tap CV upload, with the view livewire.candidate.partials.cv-upload. */
trait UploadsResume
{
    use WithFileUploads;

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    abstract protected function resumeUploaded(Resume $resume): void;

    /** Choosing a file is the whole upload: no second button. */
    public function updatedFile(UploadResume $upload): void
    {
        $file = $this->file;

        try {
            $resume = $upload->handle(auth()->user(), $file);
        } finally {
            if ($file instanceof TemporaryUploadedFile) {
                $file->delete();
            }
            $this->file = null;
        }

        $this->resetErrorBag();
        $this->resumeUploaded($resume);
    }
}
