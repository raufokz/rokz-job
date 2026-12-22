<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\Resume;
use App\Models\Scopes\CompanyScope;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ResumePolicy
{
    public function view(User $user, Resume $resume): bool
    {
        return $this->download($user, $resume);
    }

    public function create(User $user): bool
    {
        return $user->isCandidate();
    }

    /**
     * A CV can be downloaded by its owner, by staff of a company the candidate
     * applied to with this CV, or by a super admin. Moderators cannot.
     * A company the candidate has blocked cannot either, even after an application.
     */
    public function download(User $user, Resume $resume): bool
    {
        if ($user->id === $resume->user_id || $user->isSuperAdmin()) {
            return true;
        }

        if (! $user->isEmployer()) {
            return false;
        }

        $blocked = DB::table('candidate_blocked_companies')->where('user_id', $resume->user_id)->select('company_id');

        // The company filter is explicit here, so the scope (primary company only) is lifted.
        return Application::query()
            ->withoutGlobalScope(CompanyScope::class)
            ->where('resume_id', $resume->id)
            ->where('user_id', $resume->user_id)
            ->whereIn('company_id', $user->companies()->select('companies.id'))
            ->whereNotIn('company_id', $blocked)
            ->exists();
    }

    public function update(User $user, Resume $resume): bool
    {
        return $user->id === $resume->user_id;
    }

    public function delete(User $user, Resume $resume): bool
    {
        return $user->id === $resume->user_id;
    }
}
