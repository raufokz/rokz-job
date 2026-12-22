<?php

namespace App\Actions\Resume;

use App\Actions\Candidate\ProfileCompletion;
use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Removes a CV from the candidate's list. One that was never sent is erased, file included.
 * One sent with an application is only hidden from the candidate: that employer keeps it.
 */
class DeleteResume
{
    public function handle(Resume $resume, User $candidate): void
    {
        Gate::forUser($candidate)->authorize('delete', $resume);

        $erased = DB::transaction(function () use ($resume, $candidate) {
            User::query()->whereKey($candidate->id)->lockForUpdate()->first();

            $sent = $resume->applications()->exists();
            $wasDefault = $resume->is_default;

            if ($sent) {
                $resume->forceFill(['is_default' => false])->save();
                $resume->delete();
            } else {
                $resume->forceDelete();
            }

            if ($wasDefault) {
                $candidate->resumes()->latest()->latest('id')->first()?->forceFill(['is_default' => true])->save();
            }

            return ! $sent;
        });

        if ($erased) {
            Storage::disk((string) config('rokz.cvs.disk'))
                ->delete(array_values(array_filter([$resume->file_path, $resume->rendered_pdf_path])));
        }

        ProfileCompletion::store($candidate);
    }
}
