<?php

namespace App\Actions\Resume;

use App\Actions\Candidate\ProfileCompletion;
use App\Enums\ResumeType;
use App\Models\Resume;
use App\Models\User;
use App\Rules\CvFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Stores an uploaded CV on the private disk. A candidate's first CV becomes the default. */
class UploadResume
{
    public function handle(User $candidate, mixed $file): Resume
    {
        Gate::forUser($candidate)->authorize('create', Resume::class);
        Validator::make(['file' => $file], ['file' => ['required', new CvFile]], ['required' => __('Choose a CV to upload.')])->validate();
        /** @var UploadedFile $file */
        $this->ensureRoom($candidate);

        $disk = Storage::disk((string) config('rokz.cvs.disk'));
        $name = $file->getClientOriginalName();
        $extension = strtolower($file->getClientOriginalExtension());
        // The stored name is random: the candidate's file name never reaches the disk.
        $path = $candidate->id.'/'.Str::uuid().'.'.$extension;

        $stream = fopen((string) $file->getRealPath(), 'r');
        try {
            $disk->put($path, $stream);
        } finally {
            if (is_resource($stream)) {
                fclose($stream);
            }
        }

        try {
            $resume = DB::transaction(function () use ($candidate, $file, $name, $path) {
                // One upload at a time per candidate, so the limit and the default hold.
                User::query()->whereKey($candidate->id)->lockForUpdate()->first();
                $this->ensureRoom($candidate);

                $resume = new Resume(['title' => $this->title($name)]);
                $resume->forceFill([
                    'user_id' => $candidate->id,
                    'type' => ResumeType::UPLOADED,
                    'is_default' => ! $candidate->resumes()->where('is_default', true)->exists(),
                    'file_path' => $path,
                    'file_name' => Str::limit($name, 250, ''),
                    'file_size' => $file->getSize(),
                    'mime_type' => $file->getMimeType(),
                ])->save();

                return $resume;
            });
        } catch (\Throwable $e) {
            $disk->delete($path);

            throw $e;
        }

        ProfileCompletion::store($candidate);

        return $resume;
    }

    private function ensureRoom(User $candidate): void
    {
        $max = (int) config('rokz.cvs.max_per_candidate');

        if ($candidate->resumes()->count() >= $max) {
            throw ValidationException::withMessages(['file' => __('You can keep up to :max CVs. Delete one to upload another.', ['max' => $max])]);
        }
    }

    private function title(string $fileName): string
    {
        $title = Str::squish((string) preg_replace('/[\p{C}_]+/u', ' ', pathinfo($fileName, PATHINFO_FILENAME)));

        return $title === '' ? __('My CV') : Str::limit($title, RenameResume::MAX_TITLE, '');
    }
}
