<?php

namespace App\Policies;

use App\Enums\CompanyStatus;
use App\Models\Job;
use App\Models\User;

/**
 * Employer access to their own company's jobs. Public browsing of approved jobs
 * does not go through this policy; approval and moderation belong to admins.
 */
class JobPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || ($user->isEmployer() && $user->primaryCompany() !== null);
    }

    public function view(User $user, Job $job): bool
    {
        return $user->isAdmin() || $user->isStaffOf($job->company_id);
    }

    /** Only an approved company can post; a new company waits for a moderator. */
    public function create(User $user): bool
    {
        $company = $user->primaryCompany();

        // Spec: register, verify email, then post.
        return $company !== null
            && $user->hasVerifiedEmail()
            && $company->status === CompanyStatus::APPROVED
            && $user->canManageHiringAt($company->id);
    }

    public function update(User $user, Job $job): bool
    {
        return $user->canManageHiringAt($job->company_id);
    }

    public function delete(User $user, Job $job): bool
    {
        return $user->canManageHiringAt($job->company_id);
    }

    /** Approve, reject or feature a job. Admin only. */
    public function moderate(User $user, Job $job): bool
    {
        return $user->isAdmin();
    }
}
