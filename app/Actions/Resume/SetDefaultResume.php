<?php

namespace App\Actions\Resume;

use App\Models\Resume;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/** Makes one CV the default; the others stop being it. */
class SetDefaultResume
{
    public function handle(Resume $resume, User $candidate): void
    {
        Gate::forUser($candidate)->authorize('update', $resume);

        DB::transaction(function () use ($resume, $candidate) {
            User::query()->whereKey($candidate->id)->lockForUpdate()->first();
            $candidate->resumes()->whereKeyNot($resume->id)->where('is_default', true)->update(['is_default' => false]);
            $resume->forceFill(['is_default' => true])->save();
        });
    }
}
